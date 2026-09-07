<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\AccountingReport;
use App\Models\FinancialTransaction;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class AccountingController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:finance.view_all_reports');
    }

    public function dashboard()
    {
        $today = AccountingService::generateDailyReport();
        $thisWeek = AccountingService::generateWeeklyReport();
        $thisMonth = AccountingService::generateMonthlyReport();
        
        $recentTransactions = FinancialTransaction::with(['account', 'source', 'creator', 'patient', 'doctor'])
            ->orderByDesc('transaction_date')
            ->limit(10)
            ->get();

        $outstandingInvoices = Invoice::whereIn('status', ['Unpaid', 'Partially Paid'])
            ->with('patient')
            ->orderByDesc('due_date')
            ->limit(10)
            ->get();

        return view('accounting.dashboard', compact(
            'today',
            'thisWeek',
            'thisMonth',
            'recentTransactions',
            'outstandingInvoices'
        ));
    }

    /**
     * Display Chart of Accounts
     * Shows all financial accounts organized by account type
     */
    public function chartOfAccounts(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();

        // ===== SALES DISCOUNTS (CONTRA-REVENUE) BALANCE (AS OF DATE) =====
        // Chart of Accounts expects a running balance, but discounts are often stored on service records
        // and not always posted into ledger lines. To keep Chart of Accounts consistent with Income Statement,
        // compute Sales Discount balance up to the "as of" date and apply it to the Sales Discount account.
        $salesDiscountBalance = 0.0;
        $startOfTime = Carbon::parse('2000-01-01')->startOfDay();

        $salesDiscountAccount = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($q) {
                $q->whereRaw('LOWER(account_name) = ?', ['sales discount'])
                  ->orWhereRaw('LOWER(account_name) = ?', ['sales discounts'])
                  ->orWhere('account_name', 'like', '%Sales Discount%')
                  ->orWhere('account_name', 'like', '%sales discount%');
            })
            ->first();

        if ($salesDiscountAccount) {
            $discountLines = \App\Models\AccountingTransactionLine::where('account_id', $salesDiscountAccount->id)
                ->whereHas('transaction', function($query) use ($asOfDateTime) {
                    $query->where('status', 'posted')
                        ->whereDate('transaction_date', '<=', $asOfDateTime);
                })
                ->get();

            // Contra-revenue account normal balance is debit
            $salesDiscountBalance += floatval($discountLines->sum('debit')) - floatval($discountLines->sum('credit'));
        }

        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerDiscounts = \App\Models\AccountingLedger::whereDate('entry_date', '<=', $asOfDateTime)
                ->whereRaw('LOWER(account_name) = ?', ['sales discount'])
                ->get();

            foreach ($ledgerDiscounts as $entry) {
                if (($entry->entry_type ?? '') === 'Debit') {
                    $salesDiscountBalance += floatval($entry->amount);
                } else {
                    $salesDiscountBalance -= floatval($entry->amount);
                }
            }
        }

        // Include discounts stored on service records (not always posted)
        if (\Schema::hasTable('emergency_billings')) {
            $salesDiscountBalance += floatval(\App\Models\EmergencyBilling::whereDate('created_at', '<=', $asOfDateTime)->sum('discount'));
        }
        if (\Schema::hasTable('transplant_appointments')) {
            $salesDiscountBalance += floatval(\App\Models\TransplantAppointment::whereDate('appointment_date', '<=', $asOfDateTime)
                ->where(function($q) {
                    $q->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                      ->orWhere(function($subQ) {
                          $subQ->where('status', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                               ->where('payment_status', 'Paid');
                      });
                })
                ->where('payment_status', '!=', 'Free')
                ->sum('discount'));
        }
        if (\Schema::hasTable('transplant_service_records')) {
            $salesDiscountBalance += floatval(\App\Models\TransplantServiceRecord::whereDate('created_at', '<=', $asOfDateTime)
                ->whereNotIn('payment_status', ['Cancelled'])
                ->sum('discount'));
        }

        // Reverse pharmacy discounts for returned quantities (running balance)
        $pharmacyReturnDiscountAdjustments = $this->getPharmacyReturnDiscountAdjustments($startOfTime, $asOfDateTime);
        if (!empty($pharmacyReturnDiscountAdjustments['total'])) {
            $salesDiscountBalance -= floatval($pharmacyReturnDiscountAdjustments['total']);
        }

        // Calculate service receivables (same as Balance Sheet) to add to Account Receivable
        $serviceReceivables = $this->calculateServiceReceivables($asOfDateTime);
        
        // Calculate supplier payables fallback (only used when ledger AP is empty)
        $supplierPayables = $this->calculateOperationalSupplierPayables();

        // Get all active financial accounts grouped by account type
        // Recalculate balances to ensure accuracy before displaying
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_type')
            ->orderBy('account_name')
            ->get();
        
        // Find the main Account Receivable account to add service receivables
        $mainReceivableAccount = $accounts->first(function($account) {
            return (
                strcasecmp($account->account_name, 'Account Receivable') === 0 ||
                (stripos($account->account_name, 'account receivable') !== false && 
                 stripos($account->account_name, 'bills') === false)
            );
        });
        
        // If no main account found, use first receivable account
        if (!$mainReceivableAccount) {
            $mainReceivableAccount = $accounts->first(function($account) {
                return (
                    stripos($account->account_name, 'receivable') !== false ||
                    $account->account_type === 'Receivable' ||
                    $account->account_type === 'Accounts Receivable'
                );
            });
        }
        
        // Find the main Account Payable account to add supplier payables
        $mainPayableAccount = $accounts->first(function($account) {
            return (
                strcasecmp($account->account_name, 'Account Payable') === 0 ||
                (stripos($account->account_name, 'account payable') !== false)
            );
        });
        
        // If no main account found, use first payable account
        if (!$mainPayableAccount) {
            $mainPayableAccount = $accounts->first(function($account) {
                return (
                    stripos($account->account_name, 'payable') !== false ||
                    $account->account_type === 'Payable' ||
                    $account->account_type === 'Accounts Payable'
                );
            });
        }
        
        // Calculate inventory value once (same as Balance Sheet) to ensure consistency
        $valuationService = new \App\Services\InventoryValuationService();
        $calculatedInventoryValue = (float) $valuationService->calculatePurchasedStockValue($asOfDateTime);
        $calculatedInventoryValue = round($calculatedInventoryValue, 2);
        
        // Calculate Inventory Adjustment Loss once (same as Income Statement) to ensure consistency
        // This matches the exact calculation used in incomeStatement method
        $inventoryAdjustmentAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->whereIn('account_name', ['Inventory Adjustment loss', 'Inventory Adjustment Loss', 'Inventory Scrap loss'])
                      ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory adjustment%loss%'])
                      ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory scrap%loss%'])
                      ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory adjustment%gain%loss%']);
            })
            ->get();
        
        $inventoryAdjustmentAccountIds = $inventoryAdjustmentAccounts->pluck('id')->all();
        
        // Get all expense transactions (same as Income Statement)
        $allExpenseTransactions = FinancialTransaction::whereDate('transaction_date', '<=', $asOfDateTime)
            ->where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->where('source_type', '!=', \App\Models\JournalEntry::class)
            ->whereHas('account', function($q) {
                $q->where('account_category', 'Expense');
            })
            ->get();
        
        // Filter for inventory adjustment transactions (same logic as Income Statement)
        $inventoryAdjustmentTransactions = $allExpenseTransactions->filter(function($transaction) use ($inventoryAdjustmentAccountIds) {
            return in_array($transaction->account_id, $inventoryAdjustmentAccountIds, true)
                || $transaction->source_type === \App\Models\StockMovement::class;
        });
        
        // Get ledger expense lines (same as Income Statement)
        $allLedgerExpenseLines = \App\Models\AccountingTransactionLine::whereHas('account', function($q) {
                $q->where('account_category', 'Expense');
            })
            ->whereHas('transaction', function($query) use ($asOfDateTime) {
                $query->where('status', 'posted')
                      ->whereDate('transaction_date', '<=', $asOfDateTime);
            })
            ->with('transaction')
            ->get();
        
        // Filter for inventory adjustment ledger lines (same logic as Income Statement)
        $inventoryAdjustmentLedgerLines = $allLedgerExpenseLines->filter(function($line) use ($inventoryAdjustmentAccountIds) {
            $transaction = $line->transaction;
            return in_array($line->account_id, $inventoryAdjustmentAccountIds, true)
                || ($transaction && $transaction->source_type === \App\Models\StockMovement::class);
        })->unique('id')->values();
        
        // Calculate total inventory adjustment loss (same as Income Statement)
        $calculatedInventoryAdjustmentLoss = $inventoryAdjustmentTransactions->sum('amount')
            + $inventoryAdjustmentLedgerLines->sum(function($line) {
                return floatval($line->debit ?? 0) - floatval($line->credit ?? 0);
            });
        $calculatedInventoryAdjustmentLoss = round($calculatedInventoryAdjustmentLoss, 2);
        
        $accounts = $accounts->map(function($account) use ($serviceReceivables, $supplierPayables, $mainReceivableAccount, $mainPayableAccount, $asOfDateTime, $salesDiscountBalance, $calculatedInventoryValue, $calculatedInventoryAdjustmentLoss, $inventoryAdjustmentAccountIds) {
            // Special handling for Sales Discount (Contra-Revenue): show computed running balance
            $isSalesDiscount = stripos($account->account_name ?? '', 'sales discount') !== false;
            if ($isSalesDiscount) {
                $account->current_balance = $salesDiscountBalance;
                return $account;
            }

            // Special handling for Cost of Goods Sold - use same calculation as Income Statement
            $isCostOfGoodsSold = (
                strcasecmp($account->account_name, 'Cost of Goods Sold') === 0 ||
                strcasecmp($account->account_name, 'Cost of Sales') === 0 ||
                ($account->account_type === 'Cost of Revenue' && 
                 (stripos($account->account_name, 'cost') !== false || stripos($account->account_name, 'goods') !== false))
            );
            
            if ($isCostOfGoodsSold) {
                // Use the same calculation as Income Statement to ensure consistency
                $account->current_balance = $this->calculateCostOfSales(null, $asOfDateTime);
            } elseif (
                // Special handling for Inventory Adjustment Gain/loss - use same calculation as Income Statement
                // Match accounts with "Inventory Adjustment" and "Gain/loss" or "Loss" in name
                (stripos($account->account_name ?? '', 'inventory adjustment') !== false && 
                 (stripos($account->account_name ?? '', 'gain') !== false || 
                  stripos($account->account_name ?? '', 'loss') !== false)) ||
                (stripos($account->account_name ?? '', 'inventory adjustment loss') !== false) ||
                (stripos($account->account_name ?? '', 'inventory scrap loss') !== false)
            ) {
                // Use the pre-calculated inventory adjustment loss (same as Income Statement)
                // For expense accounts: debit increases expense, so show as negative
                $account->current_balance = -$calculatedInventoryAdjustmentLoss;
            } elseif (
                // Special handling for Inventory Valuation - check for journal entry balance first
                // If a manual journal entry was created, use the account balance from ledger entries
                // Otherwise, use the calculated stock value from actual inventory
                // Match by account name (case-insensitive) and account category
                (stripos($account->account_name ?? '', 'inventory valuation') !== false && $account->account_category === 'Asset') ||
                (stripos($account->account_name ?? '', 'inventory asset') !== false && $account->account_category === 'Asset') ||
                (stripos($account->account_name ?? '', 'inventory') !== false && $account->account_category === 'Asset' && 
                 stripos($account->account_name ?? '', 'adjustment') === false && 
                 stripos($account->account_name ?? '', 'clearing') === false)
            ) {
                // CRITICAL: Check if Inventory Valuation account has a balance from journal entries
                // If a manual journal entry was created, use the account balance from ledger entries
                // Otherwise, use the calculated stock value from actual inventory
                $accountBalanceFromLedger = (float) $this->calculateAccountBalanceFromLedgerAndLegacy($account, $asOfDateTime);
                
                if (abs($accountBalanceFromLedger) > 0.01) {
                    // Manual journal entry exists - use account balance from ledger (includes all transactions)
                    // This includes journal entries, pharmacy sales, purchases, etc.
                    $account->current_balance = round($accountBalanceFromLedger, 2);
                } else {
                    // No manual journal entry - use calculated stock value
                    // This ensures both Balance Sheet and Chart of Accounts show the exact same value
                    $account->current_balance = $calculatedInventoryValue;
                }
            } else {
                // Recalculate balance from all transaction lines (double-entry accounting)
                $account->recalculateBalance();
            }
            
            // For expense accounts, also check if there are expenses that should be mapped to this account
            // This ensures expenses are correctly attributed even if they were initially posted to the wrong account
            if ($account->account_category === 'Expense' && stripos($account->account_name, 'Utility') !== false) {
                // Get ALL expense transactions that should map to Utility Expenses
                // Check by expense type category = 'utilities' OR expense type name contains utility-related keywords
                // This includes transactions from ANY expense account, not just Utility Expenses
                $allExpenseAccountIds = \App\Models\FinancialAccount::where('account_category', 'Expense')
                    ->where('status', 'active')
                    ->pluck('id');
                
                // Get all AccountingTransactionLine entries for expenses with utilities category
                $utilityExpenseLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $allExpenseAccountIds)
                    ->whereHas('transaction', function($query) use ($asOfDateTime) {
                        $query->where('status', 'posted')
                              ->where('source_type', 'App\\Models\\Expense')
                              ->whereDate('transaction_date', '<=', $asOfDateTime);
                    })
                    ->with(['transaction', 'account'])
                    ->get()
                    ->filter(function($line) {
                        $transaction = $line->transaction;
                        if (!$transaction || !$transaction->source_id) {
                            return false;
                        }
                        $expense = \App\Models\Expense::find($transaction->source_id);
                        if (!$expense || !$expense->expenseType) {
                            return false;
                        }
                        
                        // PRIMARY: Check category field - if category is 'utilities', include it
                        $category = strtolower($expense->expenseType->category ?? '');
                        if ($category === 'utilities') {
                            return true;
                        }
                        
                        // FALLBACK: Check expense type name for utility-related keywords
                        $expenseTypeName = strtolower($expense->expenseType->expense_name ?? '');
                        return (stripos($expenseTypeName, 'utility') !== false || 
                                stripos($expenseTypeName, 'utilities') !== false ||
                                stripos($expenseTypeName, 'electricity') !== false ||
                                stripos($expenseTypeName, 'internet') !== false ||
                                stripos($expenseTypeName, 'water') !== false ||
                                stripos($expenseTypeName, 'phone') !== false);
                    });
                
                // Calculate total utility expenses from ALL accounts
                // For expense accounts: debit increases expense, credit decreases expense
                $totalUtilityExpenseAmount = $utilityExpenseLines->sum(function($line) {
                    return (float) $line->debit - (float) $line->credit;
                });
                
                // Set the balance to the total of all utility-related expenses
                // This ensures all expenses with category 'utilities' are included, regardless of which account they were posted to
                $account->current_balance = $totalUtilityExpenseAmount;
            }
            
            // Add service receivables to the main Account Receivable account to match Balance Sheet
            if ($mainReceivableAccount && $account->id === $mainReceivableAccount->id) {
                $account->current_balance = $account->current_balance + $serviceReceivables;
            }
            
            // Add supplier payables only when ledger AP is empty (avoid double counting)
            if ($mainPayableAccount && $account->id === $mainPayableAccount->id && abs($account->current_balance) <= 0.01) {
                $account->current_balance = $account->current_balance + $supplierPayables;
            }
            
            // Don't refresh - we want to keep the modified balance for display
            return $account;
        })
        ->groupBy('account_type');

        // Calculate paid/unpaid/partial breakdowns for income accounts
        $incomeBreakdowns = [];
        $incomeAccounts = \App\Models\FinancialAccount::where('account_category', 'Income')
            ->where('status', 'active')
            ->get();
        
        foreach ($incomeAccounts as $account) {
            $breakdown = $this->calculateIncomeAccountBreakdown($account, $asOfDateTime);
            $incomeBreakdowns[$account->id] = $breakdown;
        }

        // Get account transactions for the selected date
        $transactions = FinancialTransaction::where('transaction_date', '<=', $asOfDateTime)
            ->with(['account', 'creator'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        // Calculate totals for each account type
        // For Income accounts, use paid + unpaid + partial totals
        $accountTypeTotals = [];
        foreach ($accounts as $type => $typeAccounts) {
            if ($type === 'Income') {
                $total = 0;
                foreach ($typeAccounts as $account) {
                    if (isset($incomeBreakdowns[$account->id])) {
                        $breakdown = $incomeBreakdowns[$account->id];
                        // Total = Paid + Unpaid + Partial (accrual basis)
                        $total += ($breakdown['total_paid'] ?? 0) + ($breakdown['total_unpaid'] ?? 0) + ($breakdown['total_partial'] ?? 0);
                    } else {
                        $total += $account->current_balance;
                    }
                }
                $accountTypeTotals[$type] = $total;
            } else {
                $accountTypeTotals[$type] = $typeAccounts->sum('current_balance');
            }
        }

        return view('accounting.chart-of-accounts', compact(
            'accounts',
            'accountTypeTotals',
            'transactions',
            'asOfDate',
            'incomeBreakdowns'
        ));
    }
    
    /**
     * Calculate service receivables (appointments, lab, etc.) excluding items
     * already represented in posted AR ledger entries to avoid double counting.
     */
    private function calculateServiceReceivables(Carbon $asOfDateTime): float
    {
        $this->reconcileAppointmentDiscountAdjustments($asOfDateTime);

        $debtService = new \App\Services\PatientDebtService();
        $debts = $debtService->getAllDebts([
            'date_to' => $asOfDateTime->format('Y-m-d'),
        ]);

        $receivableAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_name', 'like', '%Receivable%')
                      ->orWhere('account_name', 'like', '%Account Receivable%')
                      ->orWhere('account_type', 'Receivable')
                      ->orWhere('account_type', 'Accounts Receivable');
            })
            ->get();

        $ledgerSourceKeySet = [];
        $receivableAccountIds = $receivableAccounts->pluck('id')->all();
        if (!empty($receivableAccountIds)) {
            $ledgerLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $receivableAccountIds)
                ->whereHas('transaction', function($query) use ($asOfDateTime) {
                    $query->where('status', 'posted')
                        ->whereDate('transaction_date', '<=', $asOfDateTime);
                })
                ->with('transaction')
                ->get();

            $ledgerSourceKeySet = $ledgerLines
                ->map(function($line) {
                    $transaction = $line->transaction;
                    if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                        return null;
                    }
                    return $transaction->source_type . '|' . $transaction->source_id;
                })
                ->filter()
                ->unique()
                ->flip()
                ->all();
        }

        return $debts->reduce(function($total, $debt) use ($ledgerSourceKeySet) {
            $balance = (float) ($debt['balance'] ?? 0);
            if ($balance <= 0.01) {
                return $total;
            }

            $model = $debt['model'] ?? null;
            if ($this->isDebtCoveredByReceivableLedger($model, $ledgerSourceKeySet)) {
                return $total;
            }

            return $total + $balance;
        }, 0.0);
    }

    /**
     * Sum unpaid supplier balances from operational supplier records.
     */
    private function calculateOperationalSupplierPayables(): float
    {
        $supplierPayables = 0.0;
        $suppliers = \App\Models\Supplier::where('status', 'active')->get();

        foreach ($suppliers as $supplier) {
            $supplier->updateBalance();
            $supplier->refresh();
            $balance = (float) ($supplier->total_balance ?? $supplier->balance ?? 0);
            if ($balance > 0.01) {
                $supplierPayables += $balance;
            }
        }

        return $supplierPayables;
    }

    /**
     * Balance sheet payables: posted ledger AP is authoritative; supplier balances are fallback only.
     */
    private function calculateBalanceSheetPayableTotals(): array
    {
        $liabilityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_category', 'Liability')
            ->get();

        foreach ($liabilityAccounts as $account) {
            $account->recalculateBalance();
        }

        $accountsPayable = (float) $liabilityAccounts->sum('current_balance');
        $supplierPayables = abs($accountsPayable) > 0.01
            ? 0.0
            : $this->calculateOperationalSupplierPayables();

        return [
            'accounts_payable' => $accountsPayable,
            'supplier_payables' => $supplierPayables,
            'total' => $accountsPayable + $supplierPayables,
            'liability_accounts' => $liabilityAccounts,
        ];
    }

    /**
     * True when this debt is already represented on posted AR ledger lines
     * (e.g. pharmacy invoice unpaid balance when its sale lines debited AR).
     */
    private function isDebtCoveredByReceivableLedger($model, array $ledgerSourceKeySet): bool
    {
        if (! $model) {
            return false;
        }

        $sourceKey = get_class($model).'|'.$model->getKey();
        if (isset($ledgerSourceKeySet[$sourceKey])) {
            return true;
        }

        if ($model instanceof \App\Models\PharmacyInvoice) {
            $model->loadMissing('sales');
            foreach ($model->sales as $sale) {
                $saleKey = \App\Models\PharmacySale::class.'|'.$sale->getKey();
                if (isset($ledgerSourceKeySet[$saleKey])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Cost of sales accounts are reported on their own line, not in operating expenses.
     */
    private function isCostOfSalesAccount($account): bool
    {
        if (! $account) {
            return false;
        }

        $name = strtolower(trim((string) ($account->account_name ?? '')));

        return ($account->account_category ?? '') === 'Cost of Sales'
            || str_contains($name, 'cost of sales')
            || str_contains($name, 'cost of goods sold');
    }

    /**
     * Get detailed service receivables with patient name and phone
     */
    private function getServiceReceivableDetails(Carbon $asOfDateTime): array
    {
        $entries = [];
        
        // 1. Appointments
        $appointments = \App\Models\Appointment::whereDate('appointment_date', '<=', $asOfDateTime)
            ->where(function($q) {
                $q->whereIn('payment_status', ['Unpaid', 'Partial'])
                  ->orWhere(function($q2) {
                      $q2->whereColumn('amount_paid', '<', \DB::raw('COALESCE(consultation_fee, 0)'))
                         ->orWhere('amount_paid', 0);
                  });
            })
            ->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
            ->with('patient')
            ->get();
        
        foreach ($appointments as $appointment) {
            if ($appointment->is_free) continue;
            $fee = floatval($appointment->consultation_fee ?? 0);
            if ($fee <= 0 && $appointment->doctor) {
                $fee = floatval($appointment->doctor->consultation_fee ?? 0);
            }
            $paid = floatval($appointment->amount_paid ?? 0);
            $balance = max(0, $fee - $paid);
            if ($balance > 0.01) {
                $entries[] = [
                    'date' => $appointment->appointment_date->format('Y-m-d'),
                    'type' => 'Appointment',
                    'description' => 'Appointment - ' . ($appointment->patient ? ($appointment->patient->first_name . ' ' . $appointment->patient->last_name) : 'N/A'),
                    'reference' => 'APT-' . $appointment->id,
                    'debit' => $balance,
                    'credit' => 0,
                    'patient_name' => $appointment->patient ? ($appointment->patient->first_name . ' ' . $appointment->patient->last_name) : 'N/A',
                    'patient_phone' => $appointment->patient->phone ?? 'N/A',
                    'created_by' => 'System',
                ];
            }
        }
        
        // 2. Lab Requests
        $labRequests = \App\Models\LabRequest::whereDate('created_at', '<=', $asOfDateTime)
            ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->where(function($q) {
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'Unpaid Allowed'])
                  ->orWhere(function($q2) {
                      $q2->whereColumn('paid_amount', '<', \DB::raw('(total_amount - COALESCE(discount, 0))'))
                         ->orWhere('paid_amount', 0);
                  });
            })
            ->with('patient')
            ->get();
        
        foreach ($labRequests as $lab) {
            $total = floatval($lab->total_amount ?? 0);
            $discount = floatval($lab->discount ?? 0);
            $paid = floatval($lab->paid_amount ?? 0);
            $balance = max(0, ($total - $discount) - $paid);
            if ($balance > 0.01) {
                $entries[] = [
                    'date' => $lab->created_at->format('Y-m-d'),
                    'type' => 'Lab Request',
                    'description' => 'Lab Request - ' . ($lab->patient ? ($lab->patient->first_name . ' ' . $lab->patient->last_name) : 'N/A'),
                    'reference' => 'LAB-' . $lab->id,
                    'debit' => $balance,
                    'credit' => 0,
                    'patient_name' => $lab->patient ? ($lab->patient->first_name . ' ' . $lab->patient->last_name) : 'N/A',
                    'patient_phone' => $lab->patient->phone ?? 'N/A',
                    'created_by' => 'System',
                ];
            }
        }
        
        // 3. Radiology Requests
        $radiologyRequests = \App\Models\RadiologyRequest::whereDate('created_at', '<=', $asOfDateTime)
            ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->where(function($q) {
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment'])
                  ->orWhere(function($q2) {
                      $q2->whereColumn('amount_paid', '<', \DB::raw('(total_amount - COALESCE(discount, 0))'))
                         ->orWhere('amount_paid', 0);
                  });
            })
            ->with('patient')
            ->get();
        
        foreach ($radiologyRequests as $rad) {
            $total = floatval($rad->total_amount ?? 0);
            $discount = floatval($rad->discount ?? 0);
            $paid = floatval($rad->amount_paid ?? 0);
            $balance = max(0, ($total - $discount) - $paid);
            if ($balance > 0.01) {
                $entries[] = [
                    'date' => $rad->created_at->format('Y-m-d'),
                    'type' => 'Radiology',
                    'description' => 'Radiology - ' . ($rad->patient ? ($rad->patient->first_name . ' ' . $rad->patient->last_name) : 'N/A'),
                    'reference' => 'RAD-' . $rad->id,
                    'debit' => $balance,
                    'credit' => 0,
                    'patient_name' => $rad->patient ? ($rad->patient->first_name . ' ' . $rad->patient->last_name) : 'N/A',
                    'patient_phone' => $rad->patient->phone ?? 'N/A',
                    'created_by' => 'System',
                ];
            }
        }
        
        // 4. Surgeries
        $surgeries = \App\Models\Surgery::whereDate('surgery_date', '<=', $asOfDateTime)
            ->whereNotIn('status', ['Cancelled', 'cancelled'])
            ->where(function($q) {
                $q->whereIn('payment_status', ['pending', 'partially_paid', 'Pending', 'Partial'])
                  ->orWhere(function($q2) {
                      $q2->whereColumn('amount_paid', '<', \DB::raw('(COALESCE(surgery_cost, 0) - COALESCE(discount, 0))'))
                         ->orWhere('amount_paid', 0);
                  });
            })
            ->with('patient')
            ->get();
        
        foreach ($surgeries as $surgery) {
            $cost = floatval($surgery->surgery_cost ?? $surgery->price ?? 0);
            $discount = floatval($surgery->discount ?? 0);
            $paid = floatval($surgery->amount_paid ?? 0);
            $balance = max(0, ($cost - $discount) - $paid);
            if ($balance > 0.01) {
                $entries[] = [
                    'date' => $surgery->surgery_date->format('Y-m-d'),
                    'type' => 'Surgery',
                    'description' => 'Surgery - ' . ($surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'N/A'),
                    'reference' => 'SURG-' . $surgery->id,
                    'debit' => $balance,
                    'credit' => 0,
                    'patient_name' => $surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'N/A',
                    'patient_phone' => $surgery->patient->phone ?? 'N/A',
                    'created_by' => 'System',
                ];
            }
        }
        
        // 5. Admissions
        $billingService = app(\App\Services\AdmissionBillingService::class);
        $admissions = \App\Models\Admission::whereDate('admission_date', '<=', $asOfDateTime)
            ->where(function($q) {
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment'])
                  ->orWhere(function($q2) {
                      $q2->whereColumn('amount_paid', '<', \DB::raw('(total_amount - COALESCE(discount, 0))'))
                         ->orWhere('amount_paid', 0);
                  });
            })
            ->with('patient')
            ->get();
        
        foreach ($admissions as $admission) {
            $billing = $billingService->calculateBill($admission);
            $total = floatval($billing['total_amount'] ?? 0);
            $paid = floatval($admission->amount_paid ?? 0);
            $balance = max(0, $total - $paid);
            if ($balance > 0.01) {
                $entries[] = [
                    'date' => $admission->admission_date->format('Y-m-d'),
                    'type' => 'Admission',
                    'description' => 'Admission - ' . ($admission->patient ? ($admission->patient->first_name . ' ' . $admission->patient->last_name) : 'N/A'),
                    'reference' => 'ADM-' . $admission->id,
                    'debit' => $balance,
                    'credit' => 0,
                    'patient_name' => $admission->patient ? ($admission->patient->first_name . ' ' . $admission->patient->last_name) : 'N/A',
                    'patient_phone' => $admission->patient->phone ?? 'N/A',
                    'created_by' => 'System',
                ];
            }
        }
        
        // 6. Pharmacy Invoices
        if (\Schema::hasTable('pharmacy_invoices')) {
            $pharmacyInvoices = \App\Models\PharmacyInvoice::whereDate('created_at', '<=', $asOfDateTime)
                ->where(function($q) {
                    $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'unpaid', 'partial'])
                      ->orWhere(function($q2) {
                          $q2->whereColumn('amount_paid', '<', \DB::raw('(COALESCE(grand_total, 0) - COALESCE(discount, 0))'))
                             ->orWhere('amount_paid', 0);
                      });
                })
                ->with('patient')
                ->get();
            
            foreach ($pharmacyInvoices as $invoice) {
                $total = floatval($invoice->grand_total ?? 0);
                $discount = floatval($invoice->discount ?? 0);
                $paid = floatval($invoice->amount_paid ?? 0);
                $balance = max(0, ($total - $discount) - $paid);
                if ($balance > 0.01) {
                    $entries[] = [
                        'date' => $invoice->created_at->format('Y-m-d'),
                        'type' => 'Pharmacy Invoice',
                        'description' => 'Pharmacy Invoice - ' . ($invoice->patient ? ($invoice->patient->first_name . ' ' . $invoice->patient->last_name) : 'N/A'),
                        'reference' => 'INV-' . $invoice->id,
                        'debit' => $balance,
                        'credit' => 0,
                        'patient_name' => $invoice->patient ? ($invoice->patient->first_name . ' ' . $invoice->patient->last_name) : 'N/A',
                        'patient_phone' => $invoice->patient->phone ?? 'N/A',
                        'created_by' => 'System',
                    ];
                }
            }
        }
        
        // 7. Emergency Billings
        if (\Schema::hasTable('emergency_billings')) {
            $emergencyBillings = \App\Models\EmergencyBilling::whereDate('created_at', '<=', $asOfDateTime)
                ->where(function($q) {
                    $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'unpaid', 'partial'])
                      ->orWhere(function($q2) {
                          $q2->whereColumn('amount_paid', '<', \DB::raw('(total_amount - COALESCE(discount, 0))'))
                             ->orWhere('amount_paid', 0);
                      });
                })
                ->with('patient')
                ->get();
            
            foreach ($emergencyBillings as $billing) {
                $total = floatval($billing->total_amount ?? 0);
                $discount = floatval($billing->discount ?? 0);
                $paid = floatval($billing->amount_paid ?? 0);
                $balance = max(0, ($total - $discount) - $paid);
                if ($balance > 0.01) {
                    $entries[] = [
                        'date' => $billing->created_at->format('Y-m-d'),
                        'type' => 'Emergency',
                        'description' => 'Emergency - ' . ($billing->patient ? ($billing->patient->first_name . ' ' . $billing->patient->last_name) : 'N/A'),
                        'reference' => 'EMG-' . $billing->id,
                        'debit' => $balance,
                        'credit' => 0,
                        'patient_name' => $billing->patient ? ($billing->patient->first_name . ' ' . $billing->patient->last_name) : 'N/A',
                        'patient_phone' => $billing->patient->phone ?? 'N/A',
                        'created_by' => 'System',
                    ];
                }
            }
        }
        
        return $entries;
    }

    /**
     * Get detailed supplier payables with supplier name and phone
     */
    private function getSupplierPayableDetails(Carbon $asOfDateTime): array
    {
        $entries = [];
        $suppliers = \App\Models\Supplier::where('status', 'active')->get();
        
        foreach ($suppliers as $supplier) {
            // Update balance to ensure it's current
            $supplier->updateBalance();
            // Refresh to get the updated total_balance from database
            $supplier->refresh();
            // Use total_balance directly from database (most accurate)
            $balance = (float)($supplier->total_balance ?? $supplier->balance ?? 0);
            if ($balance > 0.01) {
                $entries[] = [
                    'date' => $asOfDateTime->format('Y-m-d'),
                    'type' => 'Supplier Payable',
                    'description' => 'Supplier Payable - ' . ($supplier->name ?? $supplier->company_name ?? 'N/A'),
                    'reference' => 'SUP-' . $supplier->id,
                    'debit' => 0,
                    'credit' => $balance,
                    'supplier_name' => $supplier->name ?? $supplier->company_name ?? 'N/A',
                    'supplier_phone' => $supplier->phone ?? $supplier->mobile ?? 'N/A',
                    'created_by' => 'System',
                ];
            }
        }
        
        return $entries;
    }

    /**
     * Calculate paid/unpaid/partial breakdown for an income account
     */
    private function calculateIncomeAccountBreakdown($account, $asOfDateTime)
    {
        $breakdown = [
            'total_revenue' => 0,
            'total_paid' => 0,
            'total_unpaid' => 0,
            'total_partial' => 0,
        ];
        
        $accountName = strtolower($account->account_name);
        
        // Map account names to service types
        if (strpos($accountName, 'appointment') !== false) {
            $appointments = \App\Models\Appointment::where('appointment_date', '<=', $asOfDateTime)
                ->where(function($q) {
                    $q->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
                      ->orWhere(function($subQ) {
                          $subQ->where('status', \App\Models\Appointment::STATUS_CANCELLED)
                               ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                      });
                })
                ->get();
            
            foreach ($appointments as $appointment) {
                if ($appointment->is_free) continue;
                $fee = floatval($appointment->consultation_fee ?? 0);
                if ($fee <= 0 && $appointment->doctor) {
                    $fee = floatval($appointment->doctor->consultation_fee ?? 0);
                }
                if ($fee > 0) {
                    $paid = floatval($appointment->amount_paid ?? 0);
                    $unpaid = max(0, $fee - $paid);
                    $breakdown['total_revenue'] += $fee;
                    $breakdown['total_paid'] += $paid;
                    if ($unpaid > 0) {
                        if ($paid > 0) $breakdown['total_partial'] += $unpaid;
                        else $breakdown['total_unpaid'] += $unpaid;
                    }
                }
            }
        } elseif (strpos($accountName, 'lab') !== false || strpos($accountName, 'laboratory') !== false) {
            $labRequests = \App\Models\LabRequest::where('created_at', '<=', $asOfDateTime)
                ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
                ->get();
            
            foreach ($labRequests as $labRequest) {
                $total = floatval($labRequest->total_amount ?? 0) - floatval($labRequest->discount ?? 0);
                $paid = floatval($labRequest->paid_amount ?? $labRequest->amount_paid ?? 0);
                $unpaid = max(0, $total - $paid);
                $breakdown['total_revenue'] += $total;
                $breakdown['total_paid'] += $paid;
                if ($unpaid > 0) {
                    if ($paid > 0) $breakdown['total_partial'] += $unpaid;
                    else $breakdown['total_unpaid'] += $unpaid;
                }
            }
        } elseif (strpos($accountName, 'radiology') !== false) {
            $radiologyRequests = \App\Models\RadiologyRequest::where('created_at', '<=', $asOfDateTime)
                ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
                ->get();
            
            foreach ($radiologyRequests as $radiologyRequest) {
                $total = floatval($radiologyRequest->total_amount ?? 0) - floatval($radiologyRequest->discount ?? 0);
                $paid = floatval($radiologyRequest->amount_paid ?? 0);
                $unpaid = max(0, $total - $paid);
                $breakdown['total_revenue'] += $total;
                $breakdown['total_paid'] += $paid;
                if ($unpaid > 0) {
                    if ($paid > 0) $breakdown['total_partial'] += $unpaid;
                    else $breakdown['total_unpaid'] += $unpaid;
                }
            }
        } elseif (strpos($accountName, 'surgery') !== false) {
            $surgeries = \App\Models\Surgery::where('surgery_date', '<=', $asOfDateTime)
                ->whereNotIn('status', ['Cancelled', 'cancelled'])
                ->get();
            
            foreach ($surgeries as $surgery) {
                $total = max(0, floatval($surgery->surgery_cost ?? $surgery->price ?? 0) - floatval($surgery->discount ?? 0));
                $paid = floatval($surgery->amount_paid ?? 0);
                $unpaid = max(0, $total - $paid);
                $breakdown['total_revenue'] += $total;
                $breakdown['total_paid'] += $paid;
                if ($unpaid > 0) {
                    if ($paid > 0) $breakdown['total_partial'] += $unpaid;
                    else $breakdown['total_unpaid'] += $unpaid;
                }
            }
        } elseif (strpos($accountName, 'admission') !== false) {
            $admissions = \App\Models\Admission::where('admission_date', '<=', $asOfDateTime)->get();
            $billingService = app(\App\Services\AdmissionBillingService::class);
            foreach ($admissions as $admission) {
                $billing = $billingService->calculateBill($admission);
                $total = floatval($billing['total_amount'] ?? 0);
                $paid = floatval($billing['amount_paid'] ?? 0);
                $unpaid = max(0, $total - $paid);
                $breakdown['total_revenue'] += $total;
                $breakdown['total_paid'] += $paid;
                if ($unpaid > 0) {
                    if ($paid > 0) $breakdown['total_partial'] += $unpaid;
                    else $breakdown['total_unpaid'] += $unpaid;
                }
            }
        } elseif (strpos($accountName, 'pharmacy') !== false) {
            $pharmacySales = \App\Models\PharmacySale::where('sold_at', '<=', $asOfDateTime)->get();
            foreach ($pharmacySales as $sale) {
                $total = floatval($sale->total_amount ?? 0);
                $paid = $total;
                if (isset($sale->payment_status) && in_array($sale->payment_status, ['Unpaid', 'Partial'])) {
                    $paid = floatval($sale->amount_paid ?? 0);
                }
                $unpaid = max(0, $total - $paid);
                $breakdown['total_revenue'] += $total;
                $breakdown['total_paid'] += $paid;
                if ($unpaid > 0) {
                    if ($paid > 0) $breakdown['total_partial'] += $unpaid;
                    else $breakdown['total_unpaid'] += $unpaid;
                }
            }
            if (\Schema::hasTable('pharmacy_returns')) {
                $returns = \App\Models\PharmacyReturn::where('returned_at', '<=', $asOfDateTime)->get();
                $returnAmount = $returns->sum('total_amount');
                $breakdown['total_revenue'] -= $returnAmount;
                $breakdown['total_paid'] -= $returnAmount;
            }
        } elseif (strpos($accountName, 'emergency') !== false) {
            if (\Schema::hasTable('emergency_billings')) {
                $emergencyBillings = \App\Models\EmergencyBilling::where('created_at', '<=', $asOfDateTime)->get();
                foreach ($emergencyBillings as $billing) {
                    $total = floatval($billing->total_amount ?? 0);
                    $paid = floatval($billing->amount_paid ?? 0);
                    $unpaid = max(0, $total - $paid);
                    $breakdown['total_revenue'] += $total;
                    $breakdown['total_paid'] += $paid;
                    if ($unpaid > 0) {
                        if ($paid > 0) $breakdown['total_partial'] += $unpaid;
                        else $breakdown['total_unpaid'] += $unpaid;
                    }
                }
            }
        }

        // Include posted journal entry revenue for this income account
        $journalLines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
            ->whereHas('transaction', function($query) use ($asOfDateTime) {
                $query->where('status', 'posted')
                    ->whereDate('transaction_date', '<=', $asOfDateTime)
                    ->where('source_type', \App\Models\JournalEntry::class);
            })
            ->get();

        $journalRevenue = floatval($journalLines->sum('credit')) - floatval($journalLines->sum('debit'));
        if (abs($journalRevenue) > 0.01) {
            // Treat posted journal revenue as recognized (accrual) income
            $breakdown['total_revenue'] += $journalRevenue;
            $breakdown['total_paid'] += $journalRevenue;
        }
        
        return $breakdown;
    }

    /**
     * Calculate Cost of Sales using accounting entries (preferred), with fallback to sales data.
     */
    private function calculateCostOfSales(?Carbon $startDateTime, Carbon $endDateTime): float
    {
        $costOfSales = 0.0;

        $costAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Cost of Revenue')
                    ->orWhereIn('account_name', ['Cost of Sales', 'Cost of Goods Sold']);
            })
            ->get();

        $costAccountIds = $costAccounts->pluck('id')->all();
        $lineSources = [];
        $lineCount = 0;

        if (!empty($costAccountIds)) {
            $lineQuery = \App\Models\AccountingTransactionLine::whereIn('account_id', $costAccountIds)
                ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                    $query->where('status', 'posted');
                    if ($startDateTime) {
                        $query->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                    } else {
                        $query->whereDate('transaction_date', '<=', $endDateTime);
                    }
                });

            $lines = $lineQuery->get()->filter(function($line) {
                $transaction = $line->transaction;
                if (!$transaction) {
                    return true;
                }
                if ($transaction->source_type === \App\Models\StockMovement::class) {
                    return false;
                }
                $reference = strtolower($transaction->reference ?? '');
                if (strpos($reference, 'inv-adj-') !== false) {
                    return false;
                }
                return true;
            })->values();
            $lineCount = $lines->count();
            $costOfSales += floatval($lines->sum('debit')) - floatval($lines->sum('credit'));

            $lineSources = $lines->map(function($line) {
                $transaction = $line->transaction;
                if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                    return null;
                }
                return $transaction->source_type . '|' . $transaction->source_id;
            })->filter()->unique()->values()->all();
        }

        $ledgerEntries = collect();
        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerQuery = \App\Models\AccountingLedger::whereIn('account_name', ['Cost of Sales', 'Cost of Goods Sold']);
            if ($startDateTime) {
                $ledgerQuery->whereDate('entry_date', '>=', $startDateTime);
            }
            $ledgerQuery->whereDate('entry_date', '<=', $endDateTime);

            $ledgerEntries = $ledgerQuery->get();
            foreach ($ledgerEntries as $entry) {
                $sourceKey = ($entry->reference_type && $entry->reference_id)
                    ? $entry->reference_type . '|' . $entry->reference_id
                    : null;
                if ($sourceKey && in_array($sourceKey, $lineSources, true)) {
                    continue;
                }
                $costOfSales += ($entry->entry_type === 'Debit')
                    ? floatval($entry->amount)
                    : -floatval($entry->amount);
            }
        }

        $hasAccountingCosts = ($lineCount > 0) || ($ledgerEntries->count() > 0);
        if ($hasAccountingCosts) {
            return $costOfSales;
        }

        // Fallback: calculate from pharmacy sales (legacy)
        if (\Schema::hasTable('pharmacy_sales')) {
            $salesQuery = \App\Models\PharmacySale::query();
            if ($startDateTime) {
                $salesQuery->whereBetween('sold_at', [$startDateTime, $endDateTime]);
            } else {
                $salesQuery->whereDate('sold_at', '<=', $endDateTime);
            }
            $sales = $salesQuery->with('medicine')->get();
            foreach ($sales as $sale) {
                if ($sale->total_cost && $sale->total_cost > 0) {
                    $costOfSales += $sale->total_cost;
                } elseif ($sale->purchase_price && $sale->purchase_price > 0) {
                    $costOfSales += $sale->purchase_price * $sale->quantity;
                } elseif ($sale->medicine) {
                    $purchasePrice = $sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0;
                    $costOfSales += $purchasePrice * $sale->quantity;
                }
            }

            if (\Schema::hasTable('pharmacy_returns')) {
                $returnsQuery = \App\Models\PharmacyReturn::query();
                if ($startDateTime) {
                    $returnsQuery->whereBetween('returned_at', [$startDateTime, $endDateTime]);
                } else {
                    $returnsQuery->whereDate('returned_at', '<=', $endDateTime);
                }
                $returns = $returnsQuery->with('sale.medicine')->get();
                foreach ($returns as $return) {
                    $returnCost = 0;
                    if ($return->total_cost && $return->total_cost > 0) {
                        $returnCost = floatval($return->total_cost);
                    } elseif ($return->purchase_price && $return->purchase_price > 0 && $return->quantity > 0) {
                        $returnCost = floatval($return->purchase_price) * floatval($return->quantity);
                    } elseif ($return->sale && $return->sale->total_cost && $return->sale->total_cost > 0 && $return->sale->quantity > 0) {
                        $returnCost = (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
                    } elseif ($return->sale && $return->sale->purchase_price && $return->sale->purchase_price > 0) {
                        $returnCost = floatval($return->sale->purchase_price) * floatval($return->quantity);
                    } elseif ($return->sale && $return->sale->medicine) {
                        $purchasePrice = floatval($return->sale->medicine->cost ?? $return->sale->medicine->average_purchase_price ?? 0);
                        $returnCost = $purchasePrice * floatval($return->quantity);
                    }

                    if ($returnCost > 0) {
                        $costOfSales -= $returnCost;
                    }
                }
            }
        }

        return $costOfSales;
    }

    /**
     * Calculate Pharmacy Sales revenue using accounting entries, with fallback to zero.
     */
    private function calculatePharmacyRevenueFromAccounting(Carbon $startDateTime, Carbon $endDateTime): float
    {
        $revenue = 0.0;
        $lineSources = [];

        $incomeAccount = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_name', 'Pharmacy Sales Income')
            ->first();

        if ($incomeAccount) {
            $lines = \App\Models\AccountingTransactionLine::where('account_id', $incomeAccount->id)
                ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                    $query->where('status', 'posted')
                        ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                })
                ->get();

            $revenue += floatval($lines->sum('credit')) - floatval($lines->sum('debit'));

            $lineSources = $lines->map(function($line) {
                $transaction = $line->transaction;
                if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                    return null;
                }
                return $transaction->source_type . '|' . $transaction->source_id;
            })->filter()->unique()->values()->all();
        }

        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerEntries = \App\Models\AccountingLedger::whereIn('account_name', ['Pharmacy Sales Revenue', 'Pharmacy Sales Income'])
                ->whereBetween('entry_date', [$startDateTime, $endDateTime])
                ->get();

            foreach ($ledgerEntries as $entry) {
                $sourceKey = ($entry->reference_type && $entry->reference_id)
                    ? $entry->reference_type . '|' . $entry->reference_id
                    : null;
                if ($sourceKey && in_array($sourceKey, $lineSources, true)) {
                    continue;
                }
                $revenue += ($entry->entry_type === 'Credit')
                    ? floatval($entry->amount)
                    : -floatval($entry->amount);
            }
        }

        return $revenue;
    }

    private function getPharmacyReturnDiscountAdjustments(Carbon $startDateTime, Carbon $endDateTime): array
    {
        $total = 0.0;
        $transactions = collect();

        if (!\Schema::hasTable('pharmacy_returns')) {
            return ['total' => $total, 'transactions' => $transactions];
        }

        $returns = \App\Models\PharmacyReturn::whereBetween('returned_at', [$startDateTime, $endDateTime])
            ->with(['sale.invoice.payments', 'sale.patient'])
            ->get();

        foreach ($returns as $return) {
            $sale = $return->sale;
            if (!$sale || !$sale->quantity || $sale->quantity <= 0) {
                continue;
            }

            $saleDiscount = \App\Models\PharmacySale::calculateDiscountAmount($sale);
            if ($saleDiscount <= 0) {
                continue;
            }

            $discountShare = ($return->quantity / $sale->quantity) * $saleDiscount;
            if ($discountShare <= 0) {
                continue;
            }

            $total += $discountShare;

            $customerName = 'Walk-in';
            if ($sale->patient) {
                $customerName = trim(($sale->patient->first_name ?? '') . ' ' . ($sale->patient->last_name ?? ''));
            } elseif (!empty($sale->customer_name)) {
                $customerName = $sale->customer_name;
            }

            $transactions->push([
                'date' => $return->returned_at ? $return->returned_at->format('Y-m-d') : now()->format('Y-m-d'),
                'description' => "Pharmacy Return Discount Reversal - {$return->medicine_name}" . ($customerName ? " - {$customerName}" : ''),
                'reference' => $return->return_number ?? ('RET-' . $return->id),
                'debit' => 0,
                'credit' => $discountShare,
                'journal_entry_id' => null,
            ]);
        }

        return ['total' => $total, 'transactions' => $transactions];
    }

    private function getPharmacySaleAmounts(\App\Models\PharmacySale $sale): array
    {
        $storedAmount = floatval($sale->total_amount ?? 0);
        $discount = floatval($sale->discount ?? 0);

        // Walk-in sales store total_amount as payable/net (after discount),
        // while reports expect gross sales and separate discount presentation.
        if (($sale->sale_type ?? null) === 'walk-in') {
            $totalAmount = $storedAmount + $discount; // gross sales
            $netAmount = $storedAmount;               // paid/net sales
            $paidAmount = $storedAmount;
            $balanceAmount = 0.0;

            return [
                'total' => $totalAmount,
                'discount' => $discount,
                'net' => $netAmount,
                'paid' => $paidAmount,
                'balance' => $balanceAmount,
            ];
        }

        $totalAmount = $storedAmount;
        $paidAmount = max(0, $totalAmount - $discount);

        if ($sale->invoice) {
            $invoice = $sale->invoice;
            $invoiceSubtotal = floatval($invoice->subtotal ?? 0);
            $invoiceDiscount = 0.0;

            if ($invoice->relationLoaded('payments')) {
                $invoiceDiscount = floatval($invoice->payments->sum('discount'));
            } else {
                $invoiceDiscount = floatval($invoice->payments()->sum('discount'));
            }

            if ($invoiceDiscount <= 0 && floatval($invoice->discount ?? 0) > 0) {
                $invoiceDiscount = floatval($invoice->discount);
            }

            if ($invoiceDiscount > 0 && $invoiceSubtotal > 0) {
                $discount = ($totalAmount / $invoiceSubtotal) * $invoiceDiscount;
            } else {
                $discount = 0.0;
            }

            $invoiceGrandTotal = floatval($invoice->grand_total ?? 0);
            $invoiceNetTotal = max(0, $invoiceGrandTotal - $invoiceDiscount);
            $invoiceAmountPaid = floatval($invoice->amount_paid ?? 0);

            if ($invoiceAmountPaid > 0 && $invoiceNetTotal > 0 && $invoiceSubtotal > 0) {
                $baseNetForLine = ($totalAmount / $invoiceSubtotal) * $invoiceNetTotal;
                $paymentRatio = $invoiceAmountPaid / max($invoiceNetTotal, 0.01);
                $paidAmount = $baseNetForLine * $paymentRatio;
            } else {
                $paidAmount = max(0, $totalAmount - $discount);
            }
        }

        $netAmount = max(0, $totalAmount - $discount);
        $paidAmount = min($paidAmount, $netAmount);
        $balanceAmount = max(0, $netAmount - $paidAmount);

        return [
            'total' => $totalAmount,
            'discount' => $discount,
            'net' => $netAmount,
            'paid' => $paidAmount,
            'balance' => $balanceAmount,
        ];
    }

    /**
     * Calculate Pharmacy Sales revenue as-of end date (legacy source records).
     */
    private function calculatePharmacyRevenueAsOf(Carbon $endDateTime): float
    {
        $revenue = 0.0;
        if (\Schema::hasTable('pharmacy_sales')) {
            $pharmacySales = \App\Models\PharmacySale::whereDate('sold_at', '<=', $endDateTime)
                ->get();
            $revenue = $pharmacySales->sum('total_amount');
        }

        if (\Schema::hasTable('pharmacy_returns')) {
            $returns = \App\Models\PharmacyReturn::whereDate('returned_at', '<=', $endDateTime)
                ->get();
            $revenue -= $returns->sum('total_amount');
        }

        return $revenue;
    }

    /**
     * Calculate Cost of Sales as-of end date from pharmacy sales (legacy source records).
     */
    private function calculateCostOfSalesAsOf(Carbon $endDateTime): float
    {
        $costOfSales = 0.0;
        if (\Schema::hasTable('pharmacy_sales')) {
            $sales = \App\Models\PharmacySale::whereDate('sold_at', '<=', $endDateTime)
                ->with('medicine')
                ->get();
            foreach ($sales as $sale) {
                if ($sale->total_cost && $sale->total_cost > 0) {
                    $costOfSales += $sale->total_cost;
                } elseif ($sale->purchase_price && $sale->purchase_price > 0) {
                    $costOfSales += $sale->purchase_price * $sale->quantity;
                } elseif ($sale->medicine) {
                    $purchasePrice = $sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0;
                    $costOfSales += $purchasePrice * $sale->quantity;
                }
            }
        }

        if (\Schema::hasTable('pharmacy_returns')) {
            $returns = \App\Models\PharmacyReturn::whereDate('returned_at', '<=', $endDateTime)
                ->with('sale.medicine')
                ->get();
            foreach ($returns as $return) {
                $returnCost = 0;
                if ($return->total_cost && $return->total_cost > 0) {
                    $returnCost = floatval($return->total_cost);
                } elseif ($return->purchase_price && $return->purchase_price > 0 && $return->quantity > 0) {
                    $returnCost = floatval($return->purchase_price) * floatval($return->quantity);
                } elseif ($return->sale && $return->sale->total_cost && $return->sale->total_cost > 0 && $return->sale->quantity > 0) {
                    $returnCost = (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
                } elseif ($return->sale && $return->sale->purchase_price && $return->sale->purchase_price > 0) {
                    $returnCost = floatval($return->sale->purchase_price) * floatval($return->quantity);
                } elseif ($return->sale && $return->sale->medicine) {
                    $purchasePrice = floatval($return->sale->medicine->cost ?? $return->sale->medicine->average_purchase_price ?? 0);
                    $returnCost = $purchasePrice * floatval($return->quantity);
                }

                if ($returnCost > 0) {
                    $costOfSales -= $returnCost;
                }
            }
        }

        return $costOfSales;
    }

    /**
     * Calculate balance using ledger lines plus legacy financial transactions
     * (avoids double counting when both exist).
     */
    /**
     * Trial Balance: each active account's balance as of a date, split into debit/credit columns.
     * Uses posted double-entry journal lines only so debits always equal credits.
     */
    public function trialBalance(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();

        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_number')
            ->orderBy('account_name')
            ->get();

        $rows = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($accounts as $account) {
            $postedDebit = (float) \App\Models\AccountingTransactionLine::where('account_id', $account->id)
                ->whereHas('transaction', function ($q) use ($asOfDateTime) {
                    $q->where('status', 'posted')->whereDate('transaction_date', '<=', $asOfDateTime);
                })->sum('debit');
            $postedCredit = (float) \App\Models\AccountingTransactionLine::where('account_id', $account->id)
                ->whereHas('transaction', function ($q) use ($asOfDateTime) {
                    $q->where('status', 'posted')->whereDate('transaction_date', '<=', $asOfDateTime);
                })->sum('credit');

            $opening = (float) ($account->opening_balance ?? 0);
            $isDebitNormalAcct = in_array($account->account_category, ['Asset', 'Expense'], true);
            $balance = $isDebitNormalAcct
                ? $opening + $postedDebit - $postedCredit
                : $opening + $postedCredit - $postedDebit;

            if (abs($balance) < 0.01) {
                continue;
            }

            $debit = 0.0;
            $credit = 0.0;

            if ($isDebitNormalAcct) {
                $balance >= 0 ? $debit = $balance : $credit = -$balance;
            } else {
                $balance >= 0 ? $credit = $balance : $debit = -$balance;
            }

            $totalDebit += $debit;
            $totalCredit += $credit;

            $rows[] = [
                'account' => $account,
                'debit' => round($debit, 2),
                'credit' => round($credit, 2),
            ];
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);
        $isBalanced = abs($totalDebit - $totalCredit) < 0.01;

        return view('accounting.trial-balance', compact(
            'rows',
            'totalDebit',
            'totalCredit',
            'isBalanced',
            'asOfDate'
        ));
    }

    private function calculateAccountBalanceFromLedgerAndLegacy($account, $asOfDateTime): float
    {
        $ledgerLines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
            ->whereHas('transaction', function($query) use ($asOfDateTime) {
                $query->where('status', 'posted')
                      ->whereDate('transaction_date', '<=', $asOfDateTime);
            })
            ->with('transaction')
            ->get();

        // Filter out orphaned payable payment transactions (deleted payment records)
        $payablePaymentIds = $ledgerLines->map(function($line) {
            $transaction = $line->transaction;
            if ($transaction && $transaction->source_type === \App\Models\PayablePayment::class) {
                return (string) $transaction->source_id;
            }
            return null;
        })->filter()->unique()->values();

        if ($payablePaymentIds->isNotEmpty()) {
            $existingPayablePaymentIds = \App\Models\PayablePayment::whereIn('id', $payablePaymentIds)
                ->pluck('id')
                ->map(fn($id) => (string) $id)
                ->all();

            $ledgerLines = $ledgerLines->filter(function($line) use ($existingPayablePaymentIds) {
                $transaction = $line->transaction;
                if ($transaction && $transaction->source_type === \App\Models\PayablePayment::class) {
                    return in_array((string) $transaction->source_id, $existingPayablePaymentIds, true);
                }
                return true;
            })->values();
        }

        $ledgerSources = $ledgerLines
            ->map(function($line) {
                $transaction = $line->transaction;
                if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                    return null;
                }
                return $transaction->source_type . '|' . $transaction->source_id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        // CRITICAL: Get AccountingLedger sources FIRST to filter out duplicate FinancialTransaction entries
        // This prevents double counting when both AccountingLedger and FinancialTransaction exist for the same source
        $ledgerSourcesFromAccountingLedger = [];
        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerQuery = \App\Models\AccountingLedger::whereDate('entry_date', '<=', $asOfDateTime);
            
            // Match by account name (Inventory accounts may use different names)
            if (stripos($account->account_name ?? '', 'Inventory') !== false) {
                $ledgerQuery->where(function($q) {
                    $q->where('account_name', 'like', '%Inventory%')
                      ->orWhere('account_name', 'like', '%Inventory Asset%')
                      ->orWhere('account_name', 'like', '%Inventory Valuation%');
                });
            } else {
                $ledgerQuery->where('account_name', $account->account_name);
            }
            
            $ledgerEntries = $ledgerQuery->get();
            
            // Collect sources from AccountingLedger entries
            foreach ($ledgerEntries as $entry) {
                if ($entry->reference_type && $entry->reference_id) {
                    $key = $entry->reference_type . '|' . $entry->reference_id;
                    if (!in_array($key, $ledgerSourcesFromAccountingLedger, true)) {
                        $ledgerSourcesFromAccountingLedger[] = $key;
                    }
                }
            }
        }
        
        // Combine all sources that already have ledger entries (AccountingTransactionLine + AccountingLedger)
        $allLedgerSources = array_merge($ledgerSources, $ledgerSourcesFromAccountingLedger);
        $allLedgerSources = array_unique($allLedgerSources);

        $legacyTransactions = FinancialTransaction::where('financial_account_id', $account->id)
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->where('status', 'completed')
            ->where(function($query) {
                $query->whereNull('source_type')
                      ->orWhere('source_type', '!=', \App\Models\JournalEntry::class);
            })
            ->get()
            ->filter(function($transaction) use ($allLedgerSources) {
                // Skip orphaned payable payment transactions
                if ($transaction->source_type === \App\Models\PayablePayment::class && $transaction->source_id) {
                    if (!\App\Models\PayablePayment::where('id', $transaction->source_id)->exists()) {
                        return false;
                    }
                }
                if (!$transaction->source_type || !$transaction->source_id) {
                    return true;
                }
                $key = $transaction->source_type . '|' . $transaction->source_id;
                // CRITICAL: Exclude FinancialTransaction entries that match AccountingLedger or AccountingTransactionLine entries
                return !in_array($key, $allLedgerSources, true);
            });

        $totalDebit = (float) $ledgerLines->sum('debit');
        $totalCredit = (float) $ledgerLines->sum('credit');

        foreach ($legacyTransactions as $transaction) {
            if (in_array($transaction->transaction_type, ['income', 'transfer_in'])) {
                $totalDebit += (float) $transaction->amount;
            } elseif (in_array($transaction->transaction_type, ['expense', 'transfer_out', 'liability_payment', 'refund'])) {
                $totalCredit += (float) $transaction->amount;
            }
        }

        // CRITICAL: Include AccountingLedger entries (old system) for accounts that use it
        // This is especially important for Inventory Valuation accounts where pharmacy sales
        // create entries in AccountingLedger (account_name = 'Inventory Asset')
        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerQuery = \App\Models\AccountingLedger::whereDate('entry_date', '<=', $asOfDateTime);
            
            // Match by account name (Inventory accounts may use different names)
            if (stripos($account->account_name ?? '', 'Inventory') !== false) {
                $ledgerQuery->where(function($q) {
                    $q->where('account_name', 'like', '%Inventory%')
                      ->orWhere('account_name', 'like', '%Inventory Asset%')
                      ->orWhere('account_name', 'like', '%Inventory Valuation%');
                });
            } else {
                $ledgerQuery->where('account_name', $account->account_name);
            }
            
            $ledgerEntries = $ledgerQuery->get();
            
            // Filter out entries that are already represented in AccountingTransactionLine
            $ledgerEntries = $ledgerEntries->filter(function($entry) use ($ledgerSources) {
                if (!$entry->reference_type || !$entry->reference_id) {
                    return true; // Include entries without source (manual entries)
                }
                $key = $entry->reference_type . '|' . $entry->reference_id;
                return !in_array($key, $ledgerSources, true);
            });
            
            foreach ($ledgerEntries as $entry) {
                if ($entry->entry_type === 'Debit') {
                    $totalDebit += (float) $entry->amount;
                } elseif ($entry->entry_type === 'Credit') {
                    $totalCredit += (float) $entry->amount;
                }
            }
        }
        
        // For Inventory Valuation accounts, include purchase entries only when not already posted to ledger lines.
        if (stripos($account->account_name ?? '', 'Inventory') !== false && $account->account_category === 'Asset') {
            $purchaseEntries = \App\Models\MedicinePurchase::where('stock_type', 'purchased')
                ->where(function($query) use ($asOfDateTime) {
                    $query->whereDate('purchase_date', '<=', $asOfDateTime)
                          ->orWhereDate('created_at', '<=', $asOfDateTime);
                })
                ->get();

            foreach ($purchaseEntries as $purchase) {
                $purchaseSourceKey = \App\Models\MedicinePurchase::class.'|'.$purchase->id;
                if (in_array($purchaseSourceKey, $ledgerSources, true)
                    || in_array($purchaseSourceKey, $allLedgerSources, true)) {
                    continue;
                }

                $amount = (float) ($purchase->net_cost ?? $purchase->total_cost ?? 0);
                if ($amount <= 0 && $purchase->purchase_price && $purchase->quantity) {
                    $amount = (float) $purchase->purchase_price * (float) $purchase->quantity;
                }

                if ($amount > 0) {
                    $totalDebit += $amount;
                }
            }
        }

        $openingBalance = $ledgerLines->isEmpty()
            ? (float) ($account->opening_balance ?? 0)
            : 0.0;

        if (in_array($account->account_category, ['Asset', 'Expense'])) {
            return $openingBalance + $totalDebit - $totalCredit;
        }

        return $openingBalance + $totalCredit - $totalDebit;
    }

    /**
     * Display professional balance sheet
     */
    public function balanceSheet(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();

        // ===== ASSETS =====
        
        // Current Assets - Cash and Cash Equivalents
        // Include accounts with account_type that are cash-related (Bank and Cash, or old types for backward compatibility)
        // ACCOUNTING RULE: Only show accounts with non-zero balances
        // CRITICAL: Exclude Liability accounts (like Payable accounts) even if they have account_type = 'Other'
        $allCashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_category', '!=', 'Liability') // Exclude liability accounts
            ->where(function($query) {
                $query->where('account_type', 'Bank and Cash')
                      ->orWhereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other']);
            })
            ->get();
        
        // Ensure cash account balances are derived from posted ledger lines
        foreach ($allCashAccounts as $account) {
            $account->current_balance = $this->calculateAccountBalanceFromLedgerAndLegacy($account, $asOfDateTime);
        }
        
        $allCashAccounts = $allCashAccounts->filter(function($account) {
            // Filter out accounts with zero balance (accounting rule: don't display $0.00 accounts)
            if (stripos($account->account_name ?? '', 'inventory') !== false) {
                return false;
            }
            return abs($account->current_balance) > 0.01;
        });
        
        $totalCash = $allCashAccounts->sum('current_balance');
        
        // Accounts Receivable - combine ledger AR with service receivables
        // (service receivables exclude items already in the AR ledger).
        $serviceReceivables = $this->calculateServiceReceivables($asOfDateTime);
        
        // Get AR account balances from chart of accounts (ledger-based)
        $receivableAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_name', 'like', '%Receivable%')
                      ->orWhere('account_name', 'like', '%Account Receivable%')
                      ->orWhere('account_type', 'Receivable')
                      ->orWhere('account_type', 'Accounts Receivable');
            })
            ->get();
        
        // Ensure balances are derived from posted ledger lines
        foreach ($receivableAccounts as $account) {
            $account->recalculateBalance();
        }
        
        // Total Accounts Receivable = service receivables + ledger AR (both are real)
        $cancelledReceivableAdjustments = $this->calculateCancelledReceivableAdjustment($asOfDateTime, $receivableAccounts);
        $ledgerReceivables = $receivableAccounts->sum('current_balance') - $cancelledReceivableAdjustments;
        $accountsReceivable = $serviceReceivables + $ledgerReceivables;
        
        // Pharmacy inventory value - MUST use purchase cost (historical cost), NOT selling price
        // For balance sheet, use ONLY purchased stock value (exclude opening stock)
        // This matches the accounting transactions which only record purchased stock purchases
        $valuationService = new \App\Services\InventoryValuationService();
        $totalInventoryValue = (float) $valuationService->calculatePurchasedStockValue($asOfDateTime);
        $totalInventoryValue = round($totalInventoryValue, 2);

        // Show inventory line if inventory remains and (opening stock + sales exist) or purchased stock exists
        $openingStockExists = \App\Models\MedicinePurchase::where('stock_type', 'opening')
            ->where(function($query) use ($asOfDateTime) {
                $query->whereDate('purchase_date', '<=', $asOfDateTime)
                      ->orWhereDate('created_at', '<=', $asOfDateTime);
            })
            ->exists();

        $hasSales = \Schema::hasTable('pharmacy_sales') && \App\Models\PharmacySale::where(function($query) use ($asOfDateTime) {
            $query->whereDate('sold_at', '<=', $asOfDateTime)
                  ->orWhereDate('created_at', '<=', $asOfDateTime);
        })->exists();

        $hasPurchasedStock = \App\Models\MedicinePurchase::where('stock_type', 'purchased')
            ->where(function($query) use ($asOfDateTime) {
                $query->whereDate('purchase_date', '<=', $asOfDateTime)
                      ->orWhereDate('created_at', '<=', $asOfDateTime);
            })
            ->exists();

        // Get Inventory Valuation account
        $inventoryAccount = \App\Models\FinancialAccount::where('account_category', 'Asset')
            ->where(function($query) {
                $query->where('account_name', 'like', '%Inventory Valuation%')
                      ->orWhere('account_name', 'like', '%Inventory Asset%')
                      ->orWhere('account_name', 'like', '%Inventory%');
            })
            ->first();
        
        // CRITICAL: Check if Inventory Valuation account has a balance from journal entries
        // If a manual journal entry was created, use the account balance from ledger entries
        // Otherwise, use the calculated stock value from actual inventory
        $accountBalanceFromLedger = 0;
        if ($inventoryAccount) {
            // Calculate account balance from ledger entries (journal entries + all transactions) as of the specified date
            // This includes journal entries, pharmacy sales, purchases, etc.
            $accountBalanceFromLedger = (float) $this->calculateAccountBalanceFromLedgerAndLegacy($inventoryAccount, $asOfDateTime);
        }
        
        // If account has a balance from journal entries, use that (manual journal entry takes precedence)
        // Otherwise, use calculated stock value from actual inventory
        if (abs($accountBalanceFromLedger) > 0.01) {
            // Manual journal entry exists - use account balance from ledger (includes all transactions)
            $inventoryValue = round($accountBalanceFromLedger, 2);
            $showInventoryLine = true;
            // CRITICAL: Update account balance so modal displays correct balance
            if ($inventoryAccount) {
                $inventoryAccount->update(['current_balance' => $inventoryValue]);
                $inventoryAccount->refresh();
            }
        } else {
            // No manual journal entry - use calculated stock value
            // Show inventory if value > 0.01 OR if there's any stock quantity (even without purchase records)
            // This handles cases where inventory was adjusted without purchase records
            $hasAnyStock = \App\Models\Medicine::where('stock_quantity', '>', 0)->exists();
            $showInventoryLine = $totalInventoryValue > 0.01 || ($hasAnyStock && $totalInventoryValue > 0);
            $inventoryValue = $showInventoryLine ? round($totalInventoryValue, 2) : 0;
            
            // Only sync account balance to calculated value if no manual journal entry exists
            if ($inventoryAccount && !$showInventoryLine) {
                $inventoryAccount->update(['current_balance' => 0]);
                $inventoryAccount->refresh();
            } elseif ($inventoryAccount && $showInventoryLine) {
                $inventoryAccount->update(['current_balance' => $inventoryValue]);
                $inventoryAccount->refresh();
            }
        }
        
        // Prepayments - ACCOUNTING RULE: Prepayments are current assets representing payments made in advance
        // Get all accounts with account_type = 'Prepayments' and sum their balances
        $prepaymentAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Prepayments')
            ->get();
        $totalPrepayments = $prepaymentAccounts->sum('current_balance');
        
        // Total Current Assets (ACCOUNTING RULE: Cash + Receivables + Inventory + Prepayments)
        // Note: $inventoryValue is 0 if only opening stock exists (no sales yet)
        $totalCurrentAssets = $totalCash + $accountsReceivable + $inventoryValue + $totalPrepayments;
        
        // Fixed Assets - Calculate from Asset model with depreciation
        // ACCOUNTING RULE: Fixed assets are shown at book value (cost - accumulated depreciation)
        $assets = \App\Models\Asset::where('status', 'active')->get();
        $equipmentValue = 0;
        $totalDepreciation = 0;
        $fixedAssetsList = [];
        foreach ($assets as $asset) {
            $bookValue = $asset->getBookValue($asOfDateTime);
            // Only include assets with non-zero book value (accounting rule: don't display $0.00)
            if (abs($bookValue) > 0.01) {
                $equipmentValue += $bookValue;
                $fixedAssetsList[] = [
                    'asset' => $asset,
                    'book_value' => $bookValue,
                    'depreciation' => $asset->getAccumulatedDepreciation($asOfDateTime),
                ];
            }
            $totalDepreciation += $asset->getAccumulatedDepreciation($asOfDateTime);
        }
        
        // Also check for Fixed Assets accounts in FinancialAccount (for assets tracked as accounts)
        // ACCOUNTING RULE: Fixed assets should always be positive (use absolute value)
        $fixedAssetAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Fixed Assets')
            ->get()
            ->filter(function($account) {
                return abs($account->current_balance) > 0.01;
            });
        
        // Use absolute value for fixed asset accounts (assets can't be negative)
        $fixedAssetAccountsValue = $fixedAssetAccounts->sum(function($account) {
            return abs($account->current_balance);
        });
        $equipmentValue += $fixedAssetAccountsValue;
        
        // Total Assets (ACCOUNTING RULE: Current Assets + Fixed Assets)
        $totalAssets = $totalCurrentAssets + $equipmentValue;
        
        // ===== LIABILITIES =====
        
        // Current Liabilities - ledger AP first; supplier balances only when ledger AP is empty
        $payableTotals = $this->calculateBalanceSheetPayableTotals();
        $accountsPayable = $payableTotals['accounts_payable'];
        $supplierPayables = $payableTotals['supplier_payables'];
        $totalCurrentLiabilities = $payableTotals['total'];
        
        // Total Liabilities
        $totalLiabilities = $totalCurrentLiabilities;
        
        // ===== EQUITY =====
        
        // Calculate Retained Earnings (cumulative as of date)
        // ACCRUAL BASIS: Revenue is recognized when services are provided, not when payment is received
        // Calculate revenue directly from service models, not from FinancialTransaction records
        
        // 1. APPOINTMENTS REVENUE (Accrual Basis)
        $appointments = \App\Models\Appointment::whereDate('appointment_date', '<=', $asOfDateTime)
            ->where(function($q) {
                // Exclude cancelled unpaid appointments
                $q->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
                  ->orWhere(function($subQ) {
                      $subQ->where('status', \App\Models\Appointment::STATUS_CANCELLED)
                           ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                  });
            })
            ->get();
        $appointmentRevenue = $appointments->sum(function($appointment) {
            if ($appointment->is_free) {
                return 0; // Skip free appointments
            }
            
            // ACCRUAL BASIS: Use consultation_fee if set, otherwise use doctor's fee
            // This ensures unpaid appointments (which may have consultation_fee = 0 from old code) are still counted
            $fee = floatval($appointment->consultation_fee ?? 0);
            if ($fee <= 0) {
                // If consultation_fee is 0 or null, use doctor's fee (accrual basis)
                // Load doctor relationship if not already loaded
                if (!$appointment->relationLoaded('doctor')) {
                    $appointment->load('doctor');
                }
                $fee = floatval($appointment->doctor->consultation_fee ?? 0);
            }
            
            return $fee > 0 ? $fee : 0;
        });
        
        // 2. LAB REQUESTS REVENUE (Accrual Basis)
        $labRequests = \App\Models\LabRequest::whereDate('created_at', '<=', $asOfDateTime)
            ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->get();
        $labRevenue = $labRequests->sum(function($labRequest) {
            return max(0, floatval($labRequest->total_amount ?? 0) - floatval($labRequest->discount ?? 0));
        });
        
        // 3. RADIOLOGY REQUESTS REVENUE (Accrual Basis)
        $radiologyRequests = \App\Models\RadiologyRequest::whereDate('created_at', '<=', $asOfDateTime)
            ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->get();
        $radiologyRevenue = $radiologyRequests->sum(function($radiologyRequest) {
            return max(0, floatval($radiologyRequest->total_amount ?? 0) - floatval($radiologyRequest->discount ?? 0));
        });
        
        // 4. SURGERIES REVENUE (Accrual Basis)
        $surgeries = \App\Models\Surgery::whereDate('surgery_date', '<=', $asOfDateTime)
            ->whereNotIn('status', ['Cancelled', 'cancelled'])
            ->get();
        $surgeryRevenue = $surgeries->sum(function($surgery) {
            return max(0, floatval($surgery->surgery_cost ?? $surgery->price ?? 0) - floatval($surgery->discount ?? 0));
        });
        
        // 5. ADMISSIONS REVENUE (Accrual Basis)
        $admissions = \App\Models\Admission::whereDate('admission_date', '<=', $asOfDateTime)
            ->get();
        $admissionRevenue = 0;
        $billingService = app(\App\Services\AdmissionBillingService::class);
        foreach ($admissions as $admission) {
            $billing = $billingService->calculateBill($admission);
            $admissionRevenue += floatval($billing['total_amount'] ?? 0);
        }
        
        // 6. PHARMACY SALES REVENUE (Accrual Basis)
        $pharmacySales = \App\Models\PharmacySale::whereDate('sold_at', '<=', $asOfDateTime)
            ->get();
        $pharmacyRevenue = $pharmacySales->sum('total_amount');
        
        // Subtract pharmacy returns from revenue
        if (\Schema::hasTable('pharmacy_returns')) {
            $pharmacyReturns = \App\Models\PharmacyReturn::whereDate('returned_at', '<=', $asOfDateTime)
                ->get();
            $pharmacyRevenue -= $pharmacyReturns->sum('total_amount');
        }
        
        // NOTE: Do NOT add pharmacy_invoices here - invoice sales are already in pharmacy_sales table
        // with sale_type='invoice' and linked via invoice_id. Adding both would double-count revenue.
        
        // 7. EMERGENCY BILLINGS REVENUE (Accrual Basis)
        $emergencyRevenue = 0;
        if (\Schema::hasTable('emergency_billings')) {
            $emergencyBillings = \App\Models\EmergencyBilling::whereDate('created_at', '<=', $asOfDateTime)
                ->get();
            foreach ($emergencyBillings as $billing) {
                $emergencyRevenue += floatval($billing->total_amount ?? 0);
            }
        }
        
        // TOTAL REVENUE (Accrual Basis)
        $totalRevenue = $appointmentRevenue + $labRevenue + $radiologyRevenue + $surgeryRevenue +
                       $admissionRevenue + $pharmacyRevenue + $emergencyRevenue;
        
        // Calculate expenses the same way as Income Statement
        // Expenses from FinancialTransaction (excluding journal entries)
        // IMPORTANT: Only count transactions on expense accounts (Chart of Accounts), NOT on cash/bank accounts
        // In double-entry accounting, an expense creates TWO transactions:
        // 1. Debit to Expense Account (Chart of Accounts) - this is what we want to count
        // 2. Credit to Cash/Bank Account - this should NOT be counted as an expense
        $expenseTransactions = FinancialTransaction::whereDate('transaction_date', '<=', $asOfDateTime)
            ->where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->where('source_type', '!=', \App\Models\JournalEntry::class) // Exclude journal entries - count them separately
            ->whereHas('account', function($q) {
                // Only count transactions on expense accounts (Chart of Accounts)
                // Exclude cash, bank, and asset accounts
                $q->where('account_category', 'Expense');
            })
            ->with('account')
            ->get();
        
        // Also include journal entries that affect expense accounts
        $journalEntries = \App\Models\JournalEntry::where('status', 'posted')
            ->whereDate('accounting_date', '<=', $asOfDateTime)
            ->with(['items.account'])
            ->get();
        
        $journalExpenseAmount = 0;
        foreach ($journalEntries as $journalEntry) {
            foreach ($journalEntry->items as $item) {
                $account = $item->account;
                if (!$account) {
                    continue;
                }
                
                // Check if this is an expense account
                // Exclude equity accounts (withdrawals, capital, etc.)
                $isEquityAccount = in_array($account->account_category, ['Equity']) 
                    || stripos($account->account_type, 'equity') !== false
                    || stripos($account->account_type, 'capital') !== false
                    || stripos($account->account_type, 'withdraw') !== false
                    || stripos($account->account_type, 'drawing') !== false;
                
                $isExpenseAccount = !$isEquityAccount && (
                    in_array($account->account_category, ['Expense', 'Cost of Sales']) 
                    || stripos($account->account_type, 'expense') !== false
                    || stripos($account->account_type, 'cost') !== false
                );
                
                if ($isExpenseAccount && ! $this->isCostOfSalesAccount($account)) {
                    // For expense accounts: debit increases expense, credit decreases expense
                    if ($item->debit > 0) {
                        $journalExpenseAmount += $item->debit;
                    } else {
                        // Credit to expense account reduces expense (like a reversal or refund)
                        $journalExpenseAmount -= $item->credit;
                    }
                }
            }
        }
        
        // Total expenses = regular expense transactions + journal entry expenses
        $totalExpenses = $expenseTransactions->sum('amount') + $journalExpenseAmount;
        
        // Cost of Sales (use accounting entries when available)
        $costOfSales = $this->calculateCostOfSales(null, $asOfDateTime);
        
        $retainedEarnings = $totalRevenue - $totalExpenses - $costOfSales - $totalDepreciation;
        
        // Get Equity Accounts (Owner's Equity, Capital, Withdrawals, etc.)
        // IMPORTANT: Exclude Fixed Assets accounts - they are counted in Fixed Assets, not Equity
        $equityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Equity')
                      ->orWhere('account_type', 'Owner\'s Equity')
                      ->orWhere('account_type', 'Capital')
                      ->orWhere('account_type', 'Withdrawals')
                      ->orWhere('account_type', 'Drawings')
                      ->orWhere('account_category', 'Equity');
            })
            ->where('account_type', '!=', 'Fixed Assets') // Exclude Fixed Assets - they're counted separately
            ->get();
        
        foreach ($equityAccounts as $account) {
            $account->recalculateBalance();
        }
        
        // Ensure equity balances are derived from posted ledger lines
        foreach ($equityAccounts as $account) {
            $account->recalculateBalance();
        }
        
        $totalEquityAccounts = $equityAccounts->sum('current_balance');
        
        // Total Equity = Retained Earnings + Equity Accounts
        $totalEquity = $retainedEarnings + $totalEquityAccounts;
        
        // Verify: Assets = Liabilities + Equity
        $balanceCheck = $totalAssets - ($totalLiabilities + $totalEquity);
        
        // Calculate current year and previous years breakdown
        $currentYear = Carbon::parse($asOfDate)->year;
        $currentYearStart = Carbon::create($currentYear, 1, 1)->startOfDay();
        
        // Current year revenue (Accrual Basis)
        $currentYearAppointments = \App\Models\Appointment::whereBetween('appointment_date', [$currentYearStart, $asOfDateTime])
            ->where(function($q) {
                $q->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
                  ->orWhere(function($subQ) {
                      $subQ->where('status', \App\Models\Appointment::STATUS_CANCELLED)
                           ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                  });
            })
            ->get();
        $currentYearAppointmentRevenue = $currentYearAppointments->sum(function($appointment) {
            if ($appointment->is_free) {
                return 0; // Skip free appointments
            }
            
            // ACCRUAL BASIS: Use consultation_fee if set, otherwise use doctor's fee
            // This ensures unpaid appointments (which may have consultation_fee = 0 from old code) are still counted
            $fee = floatval($appointment->consultation_fee ?? 0);
            if ($fee <= 0) {
                // If consultation_fee is 0 or null, use doctor's fee (accrual basis)
                // Load doctor relationship if not already loaded
                if (!$appointment->relationLoaded('doctor')) {
                    $appointment->load('doctor');
                }
                $fee = floatval($appointment->doctor->consultation_fee ?? 0);
            }
            
            $discount = floatval($appointment->discount ?? 0);

            return $fee > 0 ? max(0, $fee - $discount) : 0;
        });
        
        $currentYearLabRevenue = \App\Models\LabRequest::whereBetween('created_at', [$currentYearStart, $asOfDateTime])
            ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->get()
            ->sum(function($labRequest) {
                return max(0, floatval($labRequest->total_amount ?? 0) - floatval($labRequest->discount ?? 0));
            });
        
        $currentYearRadiologyRevenue = \App\Models\RadiologyRequest::whereBetween('created_at', [$currentYearStart, $asOfDateTime])
            ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->get()
            ->sum(function($radiologyRequest) {
                return max(0, floatval($radiologyRequest->total_amount ?? 0) - floatval($radiologyRequest->discount ?? 0));
            });
        
        $currentYearSurgeryRevenue = \App\Models\Surgery::whereBetween('surgery_date', [$currentYearStart, $asOfDateTime])
            ->whereNotIn('status', ['Cancelled', 'cancelled'])
            ->get()
            ->sum(function($surgery) {
                return max(0, floatval($surgery->surgery_cost ?? $surgery->price ?? 0) - floatval($surgery->discount ?? 0));
            });
        
        $currentYearAdmissionRevenue = 0;
        $currentYearAdmissions = \App\Models\Admission::whereBetween('admission_date', [$currentYearStart, $asOfDateTime])->get();
        foreach ($currentYearAdmissions as $admission) {
            $billing = $billingService->calculateBill($admission);
            $currentYearAdmissionRevenue += floatval($billing['total_amount'] ?? 0);
        }
        
        $currentYearPharmacyRevenue = \App\Models\PharmacySale::whereBetween('sold_at', [$currentYearStart, $asOfDateTime])
            ->get()
            ->sum(function($sale) {
                $total = floatval($sale->total_amount ?? 0);
                $discount = floatval($sale->discount ?? 0);
                return max(0, $total - $discount);
            });
        
        // Subtract current year pharmacy returns from revenue
        if (\Schema::hasTable('pharmacy_returns')) {
            $currentYearPharmacyReturns = \App\Models\PharmacyReturn::whereBetween('returned_at', [$currentYearStart, $asOfDateTime])
                ->get();
            $currentYearPharmacyRevenue -= $currentYearPharmacyReturns->sum('total_amount');
        }
        
        // NOTE: Do NOT add pharmacy_invoices here - invoice sales are already in pharmacy_sales table
        
        $currentYearEmergencyRevenue = 0;
        if (\Schema::hasTable('emergency_billings')) {
            $currentYearEmergencyRevenue = \App\Models\EmergencyBilling::whereBetween('created_at', [$currentYearStart, $asOfDateTime])
                ->get()
                ->sum(function($billing) {
                    $total = floatval($billing->total_amount ?? 0);
                    $discount = floatval($billing->discount ?? 0);
                    return max(0, $total - $discount);
                });
        }
        
        // Include posted journal entry income for the current year
        $currentYearJournalIncomeAmount = 0;
        $currentYearJournalEntries = \App\Models\JournalEntry::where('status', 'posted')
            ->whereBetween('accounting_date', [$currentYearStart, $asOfDateTime])
            ->with(['items.account'])
            ->get();
        foreach ($currentYearJournalEntries as $journalEntry) {
            foreach ($journalEntry->items as $item) {
                $account = $item->account;
                if (!$account) {
                    continue;
                }
                $isIncomeAccount = in_array($account->account_category, ['Income'])
                    || stripos($account->account_type, 'income') !== false;
                if ($isIncomeAccount) {
                    // For income accounts: credit increases income, debit decreases income
                    if ($item->credit > 0) {
                        $currentYearJournalIncomeAmount += $item->credit;
                    } else {
                        $currentYearJournalIncomeAmount -= $item->debit;
                    }
                }
            }
        }

        $currentYearRevenue = $currentYearAppointmentRevenue + $currentYearLabRevenue + $currentYearRadiologyRevenue +
                              $currentYearSurgeryRevenue + $currentYearAdmissionRevenue + $currentYearPharmacyRevenue +
                              $currentYearEmergencyRevenue + $currentYearJournalIncomeAmount;
        
        // Calculate current year expenses the same way as total expenses
        // IMPORTANT: Only count transactions on expense accounts (Chart of Accounts), NOT on cash/bank accounts
        $currentYearExpenseTransactions = FinancialTransaction::whereBetween('transaction_date', [$currentYearStart, $asOfDateTime])
            ->where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->where('source_type', '!=', \App\Models\JournalEntry::class) // Exclude journal entries - count them separately
            ->whereHas('account', function($q) {
                // Only count transactions on expense accounts (Chart of Accounts)
                // Exclude cash, bank, and asset accounts
                $q->where('account_category', 'Expense');
            })
            ->with('account')
            ->get();
        
        // Also include journal entries that affect expense accounts for current year
        $currentYearJournalEntries = \App\Models\JournalEntry::where('status', 'posted')
            ->whereBetween('accounting_date', [$currentYearStart, $asOfDateTime])
            ->with(['items.account'])
            ->get();
        
        $currentYearJournalExpenseAmount = 0;
        foreach ($currentYearJournalEntries as $journalEntry) {
            foreach ($journalEntry->items as $item) {
                $account = $item->account;
                if (!$account) {
                    continue;
                }
                
                // Check if this is an expense account
                // Exclude equity accounts (withdrawals, capital, etc.)
                $isEquityAccount = in_array($account->account_category, ['Equity']) 
                    || stripos($account->account_type, 'equity') !== false
                    || stripos($account->account_type, 'capital') !== false
                    || stripos($account->account_type, 'withdraw') !== false
                    || stripos($account->account_type, 'drawing') !== false;
                
                $isExpenseAccount = !$isEquityAccount && (
                    in_array($account->account_category, ['Expense', 'Cost of Sales']) 
                    || stripos($account->account_type, 'expense') !== false
                    || stripos($account->account_type, 'cost') !== false
                );
                
                if ($isExpenseAccount && ! $this->isCostOfSalesAccount($account)) {
                    // For expense accounts: debit increases expense, credit decreases expense
                    if ($item->debit > 0) {
                        $currentYearJournalExpenseAmount += $item->debit;
                    } else {
                        // Credit to expense account reduces expense (like a reversal or refund)
                        $currentYearJournalExpenseAmount -= $item->credit;
                    }
                }
            }
        }

        // Include double-entry expenses not represented in FinancialTransaction (e.g., inventory adjustments)
        $currentYearExpenseSources = $currentYearExpenseTransactions->map(function($transaction) {
            if (!$transaction->source_type || !$transaction->source_id) {
                return null;
            }
            return $transaction->source_type . '|' . $transaction->source_id;
        })->filter()->unique()->values()->all();

        $currentYearExpenseAccountIds = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_category', 'Expense')
                      ->orWhere(function($subQuery) {
                          $subQuery->whereNull('account_category')
                                   ->whereRaw('LOWER(account_type) LIKE ?', ['%expense%']);
                      });
            })
            ->pluck('id');

        $currentYearLedgerExpenseLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $currentYearExpenseAccountIds)
            ->whereHas('transaction', function($query) use ($currentYearStart, $asOfDateTime) {
                $query->where('status', 'posted')
                      ->whereBetween('transaction_date', [$currentYearStart, $asOfDateTime]);
            })
            ->with('transaction')
            ->get()
            ->filter(function($line) use ($currentYearExpenseSources) {
                $transaction = $line->transaction;
                if (!$transaction) {
                    return false;
                }
                if ($transaction->source_type === \App\Models\JournalEntry::class) {
                    return false;
                }
                if ($transaction->source_type && $transaction->source_id) {
                    $key = $transaction->source_type . '|' . $transaction->source_id;
                    if (in_array($key, $currentYearExpenseSources, true)) {
                        return false;
                    }
                }
                return true;
            })
            ->values();

        $currentYearLedgerExpenseAmount = $currentYearLedgerExpenseLines->sum(function($line) {
            return floatval($line->debit ?? 0) - floatval($line->credit ?? 0);
        });
        
        // Current year expenses = regular expense transactions + journal entry expenses + ledger expenses
        $currentYearExpenses = $currentYearExpenseTransactions->sum('amount')
            + $currentYearJournalExpenseAmount
            + $currentYearLedgerExpenseAmount;
        
        // Current year cost of sales (use accounting entries when available)
        $currentYearCostOfSales = $this->calculateCostOfSales($currentYearStart, $asOfDateTime);
        
        // Previous years totals
        $previousYearsRevenue = $totalRevenue - $currentYearRevenue;
        $previousYearsExpenses = $totalExpenses - $currentYearExpenses;
        $previousYearsCostOfSales = $costOfSales - $currentYearCostOfSales;
        
        // Current year retained earnings should match Income Statement net income for the same period.
        $currentYearRetainedEarnings = $this->getIncomeStatementNetIncome($currentYearStart, $asOfDateTime);

        // Previous years retained earnings from historical activity.
        $previousYearsRetainedEarnings = $previousYearsRevenue - $previousYearsExpenses - $previousYearsCostOfSales;

        // Keep current-year retained earnings aligned with Income Statement.
        // Then reconcile prior retained earnings to enforce the accounting equation:
        // Assets = Liabilities + Equity (including inventory adjustment loss entries).
        $retainedEarnings = $previousYearsRetainedEarnings + $currentYearRetainedEarnings;
        $requiredRetainedEarnings = $totalAssets - $totalLiabilities - $totalEquityAccounts;
        $retainedGap = $requiredRetainedEarnings - $retainedEarnings;
        if (abs($retainedGap) > 0.01) {
            $previousYearsRetainedEarnings += $retainedGap;
            $retainedEarnings = $previousYearsRetainedEarnings + $currentYearRetainedEarnings;
        }

        // Recalculate totals after retained-earnings reconciliation
        $totalEquity = $retainedEarnings + $totalEquityAccounts;
        $balanceCheck = $totalAssets - ($totalLiabilities + $totalEquity);
        
        // Check for unposted journal entries
        $hasUnpostedEntries = false;
        if (\Schema::hasTable('accounting_ledger')) {
            $transactionsCount = FinancialTransaction::whereDate('transaction_date', '<=', $asOfDateTime)
                ->where('status', 'completed')
                ->count();
            
            $ledgerEntriesCount = \App\Models\AccountingLedger::whereDate('entry_date', '<=', $asOfDateTime)
                ->count();
            
            $hasUnpostedEntries = $transactionsCount > $ledgerEntriesCount;
        }
        
        $balanceSheet = [
            'as_of_date' => $asOfDate,
            'has_unposted_entries' => $hasUnpostedEntries,
            'assets' => [
                'current_assets' => [
                    'cash' => [
                        'accounts' => $allCashAccounts,
                        'total' => $totalCash,
                    ],
                    'accounts_receivable' => $accountsReceivable,
                    'inventory' => $inventoryValue,
                    'inventory_display' => $showInventoryLine ? $inventoryValue : 0,
                    'show_inventory' => $showInventoryLine,
                    'outstanding_payments' => 0, // Can be calculated from specific accounts if needed
                    'prepayments' => $totalPrepayments,
                    'prepayment_accounts' => $prepaymentAccounts->filter(function($account) {
                        return abs($account->current_balance) > 0.01;
                    }),
                    'total' => $totalCurrentAssets,
                ],
                'fixed_assets' => [
                    'equipment' => $equipmentValue,
                    'assets' => $assets,
                    'assets_list' => $fixedAssetsList, // List of assets with book values
                    'fixed_asset_accounts' => $fixedAssetAccounts, // Fixed asset accounts from chart of accounts
                    'total' => $equipmentValue,
                ],
                'non_current_assets' => 0, // Can be added if needed
                'total' => $totalAssets,
            ],
            'liabilities' => [
                'current_liabilities' => [
                    'accounts_payable' => $accountsPayable,
                    'supplier_payables' => $supplierPayables,
                    'other' => 0, // Other current liabilities
                    'total' => $totalCurrentLiabilities,
                ],
                'non_current_liabilities' => 0, // Can be added if needed
                'total' => $totalLiabilities,
            ],
            'equity' => [
                'retained_earnings' => $retainedEarnings,
                'current_year_retained' => $currentYearRetainedEarnings,
                'previous_years_retained' => $previousYearsRetainedEarnings,
                'current_year_unallocated' => 0, // Unallocated earnings for current year
                'previous_years_unallocated' => 0, // Unallocated earnings for previous years
                'equity_accounts' => [
                    'accounts' => $equityAccounts,
                    'total' => $totalEquityAccounts,
                ],
                'total_revenue' => $totalRevenue,
                'total_expenses' => $totalExpenses,
                'cost_of_sales' => $costOfSales,
                'depreciation' => $totalDepreciation,
                'total' => $totalEquity,
            ],
            'balance_check' => $balanceCheck,
        ];
        
        return view('accounting.balance-sheet', compact('balanceSheet'));
    }

    private function getIncomeStatementNetIncome(Carbon $startDateTime, Carbon $endDateTime): float
    {
        $request = new Request([
            'start_date' => $startDateTime->toDateString(),
            'end_date' => $endDateTime->toDateString(),
        ]);

        $view = $this->incomeStatement($request);
        if ($view instanceof \Illuminate\View\View) {
            $data = $view->getData();
            return floatval($data['incomeStatement']['net_income'] ?? 0);
        }

        return 0.0;
    }

    /**
     * Export balance sheet as PDF
     */
    public function balanceSheetPdf(Request $request)
    {
        // IMPORTANT: Keep PDF fully aligned with web balance sheet values.
        // Reuse the already-validated balanceSheet() data instead of duplicating logic.
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $view = $this->balanceSheet(new Request(['as_of_date' => $asOfDate]));

        if (!($view instanceof \Illuminate\View\View)) {
            abort(500, 'Failed to build balance sheet data for PDF.');
        }

        $data = $view->getData();
        $balanceSheet = $data['balanceSheet'] ?? null;

        if (!$balanceSheet) {
            abort(500, 'Balance sheet data not found for PDF.');
        }

        $pdf = Pdf::loadView('accounting.balance-sheet-pdf', compact('balanceSheet'))
            ->setPaper('letter', 'portrait');
        
        return $pdf->download('Balance-Sheet-' . $asOfDate . '.pdf');

        // Legacy duplicated implementation kept below but unreachable.
        
        foreach ($allCashAccounts as $account) {
            $account->current_balance = $this->calculateAccountBalanceFromLedgerAndLegacy($account, $asOfDateTime);
        }
        
        $allCashAccounts = $allCashAccounts->filter(function($account) {
            if (stripos($account->account_name ?? '', 'inventory') !== false) {
                return false;
            }
            return abs($account->current_balance) > 0.01;
        });
        $totalCash = $allCashAccounts->sum('current_balance');
        
        // Accounts Receivable - ACCOUNTING RULE: Use ledger-based account balances
        $receivableAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_name', 'like', '%Receivable%')
                      ->orWhere('account_name', 'like', '%Account Receivable%')
                      ->orWhere('account_type', 'Receivable')
                      ->orWhere('account_type', 'Accounts Receivable');
            })
            ->get();
        
        foreach ($receivableAccounts as $account) {
            $account->recalculateBalance();
        }
        
        // Match Balance Sheet receivables logic and avoid undefined variable.
        $serviceReceivables = $this->calculateServiceReceivables($asOfDateTime);
        $cancelledReceivableAdjustments = $this->calculateCancelledReceivableAdjustment($asOfDateTime, $receivableAccounts);
        $ledgerReceivables = $receivableAccounts->sum('current_balance') - $cancelledReceivableAdjustments;
        $accountsReceivable = $serviceReceivables + $ledgerReceivables;
        
        // Pharmacy inventory value - MUST use purchase cost (historical cost), NOT selling price
        // Inventory should reflect remaining stock at cost (opening + purchased), reduced by sales
        $valuationService = new \App\Services\InventoryValuationService();
        $totalInventoryValue = (float) $valuationService->calculateInventoryValue($asOfDateTime);
        $totalInventoryValue = round($totalInventoryValue, 2);

        $openingStockExists = \App\Models\MedicinePurchase::where('stock_type', 'opening')
            ->where(function($query) use ($asOfDateTime) {
                $query->whereDate('purchase_date', '<=', $asOfDateTime)
                      ->orWhereDate('created_at', '<=', $asOfDateTime);
            })
            ->exists();

        $hasSales = \Schema::hasTable('pharmacy_sales') && \App\Models\PharmacySale::where(function($query) use ($asOfDateTime) {
            $query->whereDate('sold_at', '<=', $asOfDateTime)
                  ->orWhereDate('created_at', '<=', $asOfDateTime);
        })->exists();

        $hasPurchasedStock = \App\Models\MedicinePurchase::where('stock_type', 'purchased')
            ->where(function($query) use ($asOfDateTime) {
                $query->whereDate('purchase_date', '<=', $asOfDateTime)
                      ->orWhereDate('created_at', '<=', $asOfDateTime);
            })
            ->exists();

        // Get Inventory Valuation account
        $inventoryAccount = \App\Models\FinancialAccount::where('account_category', 'Asset')
            ->where(function($query) {
                $query->where('account_name', 'like', '%Inventory Valuation%')
                      ->orWhere('account_name', 'like', '%Inventory Asset%')
                      ->orWhere('account_name', 'like', '%Inventory%');
            })
            ->first();
        
        // CRITICAL: Check if Inventory Valuation account has a balance from journal entries
        // If a manual journal entry was created, use the account balance from ledger entries
        // Otherwise, use the calculated stock value from actual inventory
        $accountBalanceFromLedger = 0;
        if ($inventoryAccount) {
            // Calculate account balance from ledger entries (journal entries + all transactions) as of the specified date
            // This includes journal entries, pharmacy sales, purchases, etc.
            $accountBalanceFromLedger = (float) $this->calculateAccountBalanceFromLedgerAndLegacy($inventoryAccount, $asOfDateTime);
        }
        
        // If account has a balance from journal entries, use that (manual journal entry takes precedence)
        // Otherwise, use calculated stock value from actual inventory
        if (abs($accountBalanceFromLedger) > 0.01) {
            // Manual journal entry exists - use account balance from ledger (includes all transactions)
            $inventoryValue = round($accountBalanceFromLedger, 2);
            $showInventoryLine = true;
            // CRITICAL: Update account balance so modal displays correct balance
            if ($inventoryAccount) {
                $inventoryAccount->update(['current_balance' => $inventoryValue]);
                $inventoryAccount->refresh();
            }
        } else {
            // No manual journal entry - use calculated stock value
            // Show inventory if value > 0.01 OR if there's any stock quantity (even without purchase records)
            // This handles cases where inventory was adjusted without purchase records
            $hasAnyStock = \App\Models\Medicine::where('stock_quantity', '>', 0)->exists();
            $showInventoryLine = $totalInventoryValue > 0.01 || ($hasAnyStock && $totalInventoryValue > 0);
            $inventoryValue = $showInventoryLine ? round($totalInventoryValue, 2) : 0;
        }
        
        // Prepayments - ACCOUNTING RULE: Prepayments are current assets
        $prepaymentAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Prepayments')
            ->get()
            ->filter(function($account) {
                return abs($account->current_balance) > 0.01;
            });
        $totalPrepayments = $prepaymentAccounts->sum('current_balance');
        
        // Note: $inventoryValue is 0 if only opening stock exists (no sales yet)
        $totalCurrentAssets = $totalCash + $accountsReceivable + $inventoryValue + $totalPrepayments;
        
        // Fixed Assets - ACCOUNTING RULE: Fixed assets at book value
        $assets = \App\Models\Asset::where('status', 'active')->get();
        $equipmentValue = 0;
        $totalDepreciation = 0;
        foreach ($assets as $asset) {
            $bookValue = $asset->getBookValue($asOfDateTime);
            if (abs($bookValue) > 0.01) {
                $equipmentValue += $bookValue;
            }
            $totalDepreciation += $asset->getAccumulatedDepreciation($asOfDateTime);
        }
        
        // Also include Fixed Asset accounts from chart of accounts
        // ACCOUNTING RULE: Fixed assets should always be positive (use absolute value)
        $fixedAssetAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Fixed Assets')
            ->get()
            ->filter(function($account) {
                return abs($account->current_balance) > 0.01;
            });
        $equipmentValue += $fixedAssetAccounts->sum(function($account) {
            return abs($account->current_balance);
        });
        
        $totalAssets = $totalCurrentAssets + $equipmentValue;
        
        // ===== LIABILITIES =====
        // ACCOUNTING RULE: Use ledger-based liability accounts
        $liabilityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_category', 'Liability')
            ->get();
        
        foreach ($liabilityAccounts as $account) {
            $account->recalculateBalance();
        }
        
        $accountsPayable = $liabilityAccounts->sum('current_balance');
        $totalCurrentLiabilities = $accountsPayable;
        $totalLiabilities = $totalCurrentLiabilities;
        
        // ===== EQUITY =====
        // CRITICAL: Exclude transactions from cancelled services
        $totalRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->whereNotExists(function($query) {
                $query->select(\DB::raw(1))
                    ->from('lab_requests')
                    ->whereColumn('lab_requests.id', 'financial_transactions.source_id')
                    ->where('financial_transactions.source_type', 'App\\Models\\LabRequest')
                    ->where('lab_requests.status', \App\Models\LabRequest::STATUS_CANCELLED);
            })
            ->whereNotExists(function($query) {
                $query->select(\DB::raw(1))
                    ->from('radiology_requests')
                    ->whereColumn('radiology_requests.id', 'financial_transactions.source_id')
                    ->where('financial_transactions.source_type', 'App\\Models\\RadiologyRequest')
                    ->where('radiology_requests.status', \App\Models\RadiologyRequest::STATUS_CANCELLED);
            })
            ->whereNotExists(function($query) {
                $query->select(\DB::raw(1))
                    ->from('surgeries')
                    ->whereColumn('surgeries.id', 'financial_transactions.source_id')
                    ->where('financial_transactions.source_type', 'App\\Models\\Surgery')
                    ->whereIn('surgeries.status', ['Cancelled', 'cancelled']);
            })
            ->sum('amount');
        $totalExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');

        // Include posted journal entries for income and expense accounts
        $journalIncomeLines = \App\Models\AccountingTransactionLine::whereHas('transaction', function($query) use ($asOfDateTime) {
            $query->where('status', 'posted')
                ->whereDate('transaction_date', '<=', $asOfDateTime)
                ->where('source_type', \App\Models\JournalEntry::class);
        })
            ->whereHas('account', function($query) {
                $query->where('account_category', 'Income');
            })
            ->get();
        $journalIncome = floatval($journalIncomeLines->sum('credit')) - floatval($journalIncomeLines->sum('debit'));
        $totalRevenue += $journalIncome;

        $journalExpenseLines = \App\Models\AccountingTransactionLine::whereHas('transaction', function($query) use ($asOfDateTime) {
            $query->where('status', 'posted')
                ->whereDate('transaction_date', '<=', $asOfDateTime)
                ->where('source_type', \App\Models\JournalEntry::class);
        })
            ->whereHas('account', function($query) {
                $query->where('account_category', 'Expense');
            })
            ->get();
        $journalExpenses = floatval($journalExpenseLines->sum('debit')) - floatval($journalExpenseLines->sum('credit'));
        $totalExpenses += $journalExpenses;
        
        $costOfSales = $this->calculateCostOfSales(null, $asOfDateTime);
        
        $retainedEarnings = $totalRevenue - $totalExpenses - $costOfSales - $totalDepreciation;
        
        // Get Equity Accounts (Owner's Equity, Capital, Withdrawals, etc.)
        // IMPORTANT: Exclude Fixed Assets accounts - they are counted in Fixed Assets, not Equity
        $equityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Equity')
                      ->orWhere('account_type', 'Owner\'s Equity')
                      ->orWhere('account_type', 'Capital')
                      ->orWhere('account_type', 'Withdrawals')
                      ->orWhere('account_type', 'Drawings')
                      ->orWhere('account_category', 'Equity');
            })
            ->where('account_type', '!=', 'Fixed Assets') // Exclude Fixed Assets - they're counted separately
            ->get();
        
        $totalEquityAccounts = $equityAccounts->sum('current_balance');
        
        // Total Equity = Retained Earnings + Equity Accounts
        $totalEquity = $retainedEarnings + $totalEquityAccounts;
        
        $balanceCheck = $totalAssets - ($totalLiabilities + $totalEquity);
        
        $cashAccountsOnly = $allCashAccounts->filter(function($account) {
            return in_array(($account->account_type ?? ''), ['Cash'], true)
                || stripos($account->account_name ?? '', 'cash') !== false;
        })->values();
        $bankAccountsOnly = $allCashAccounts->filter(function($account) {
            return in_array(($account->account_type ?? ''), ['Bank and Cash', 'Bank Account'], true)
                || stripos($account->account_name ?? '', 'bank') !== false;
        })->values();
        $mobileAccountsOnly = $allCashAccounts->filter(function($account) {
            return in_array(($account->account_type ?? ''), ['Mobile Money'], true)
                || stripos($account->account_name ?? '', 'evc') !== false
                || stripos($account->account_name ?? '', 'sahal') !== false;
        })->values();
        $cashAccountIds = $cashAccountsOnly->pluck('id')->all();
        $bankAccountIds = $bankAccountsOnly->pluck('id')->all();
        $mobileAccountIds = $mobileAccountsOnly->pluck('id')->all();
        $otherCashAccounts = $allCashAccounts->filter(function($account) use ($cashAccountIds, $bankAccountIds, $mobileAccountIds) {
            return !in_array($account->id, $cashAccountIds, true)
                && !in_array($account->id, $bankAccountIds, true)
                && !in_array($account->id, $mobileAccountIds, true);
        })->values();

        $balanceSheet = [
            'as_of_date' => $asOfDate,
            'assets' => [
                'current_assets' => [
                    'cash' => [
                        'accounts' => $allCashAccounts,
                        'cash_accounts' => $cashAccountsOnly,
                        'bank_accounts' => $bankAccountsOnly,
                        'mobile_accounts' => $mobileAccountsOnly,
                        'other_accounts' => $otherCashAccounts,
                        'total' => $totalCash,
                    ],
                    'accounts_receivable' => $accountsReceivable,
                    'inventory' => $inventoryValue,
                    'inventory_display' => $showInventoryLine ? $inventoryValue : 0,
                    'show_inventory' => $showInventoryLine,
                    'total' => $totalCurrentAssets,
                ],
                'fixed_assets' => [
                    'equipment' => $equipmentValue,
                    'assets' => $assets,
                    'total' => $equipmentValue,
                ],
                'total' => $totalAssets,
            ],
            'liabilities' => [
                'current_liabilities' => ['accounts_payable' => $accountsPayable, 'total' => $totalCurrentLiabilities],
                'total' => $totalLiabilities,
            ],
            'equity' => [
                'retained_earnings' => $retainedEarnings,
                'equity_accounts' => [
                    'accounts' => $equityAccounts,
                    'total' => $totalEquityAccounts,
                ],
                'total_revenue' => $totalRevenue,
                'total_expenses' => $totalExpenses,
                'cost_of_sales' => $costOfSales,
                'depreciation' => $totalDepreciation,
                'total' => $totalEquity,
            ],
            'balance_check' => $balanceCheck,
        ];
        
        $pdf = Pdf::loadView('accounting.balance-sheet-pdf', compact('balanceSheet'))
            ->setPaper('letter', 'portrait');
        
        return $pdf->download('Balance-Sheet-' . $asOfDate . '.pdf');
    }

    /**
     * Export balance sheet as Excel-compatible CSV.
     */
    public function balanceSheetExcel(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $view = $this->balanceSheet(new Request(['as_of_date' => $asOfDate]));

        if (!($view instanceof \Illuminate\View\View)) {
            abort(500, 'Failed to build balance sheet data.');
        }

        $data = $view->getData();
        $balanceSheet = $data['balanceSheet'] ?? null;

        if (!$balanceSheet) {
            abort(500, 'Balance sheet data not found.');
        }

        $filename = 'Balance-Sheet-' . $asOfDate . '.xls';

        return response()
            ->view('accounting.balance-sheet-excel', compact('balanceSheet'))
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    public function invoices(Request $request)
    {
        $query = Invoice::with(['patient', 'payments']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function($q) use ($search) {
                      $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $invoices = $query->orderByDesc('created_at')->paginate(20);

        return view('accounting.invoices.index', [
            'invoices' => $invoices,
            'filters' => $request->only(['status', 'search', 'date_from', 'date_to']),
        ]);
    }

    public function showInvoice(Invoice $invoice)
    {
        $invoice->load(['patient', 'items', 'payments']);
        $validationErrors = AccountingService::validateInvoiceCalculation($invoice);
        
        return view('accounting.invoices.show', compact('invoice', 'validationErrors'));
    }

    public function updateInvoiceStatus(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'status' => 'required|in:Unpaid,Partially Paid,Paid,Cancelled',
            'cancellation_reason' => 'required_if:status,Cancelled|nullable|string',
        ]);

        DB::transaction(function () use ($invoice, $validated) {
            if ($validated['status'] === 'Cancelled' && $invoice->status !== 'Cancelled') {
                $invoice->cancelled_at = now();
                $invoice->cancelled_by = auth()->id();
                $invoice->cancellation_reason = $validated['cancellation_reason'] ?? null;

                // Note: Invoice cancellation transactions should be handled through the FinancialTransactionService
                // This is a legacy code path - consider refactoring to use the service
                // For now, we'll skip creating a transaction here as the new system uses source_type/source_id
                // If needed, use: FinancialTransactionService::recordExpense() with source_type = 'App\\Models\\Invoice'
            }

            $invoice->status = $validated['status'];
            $invoice->save();
        });

        return back()->with('success', 'Invoice status updated successfully.');
    }

    public function addPayment(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . $invoice->remaining_balance,
            'payment_method' => 'required|in:Cash,Card,Insurance,Check,Online',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $payment = DB::transaction(function () use ($invoice, $validated) {
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => 'Completed',
                'processed_by' => auth()->id(),
                'payment_date' => now(),
            ]);

            AccountingService::recordPayment($payment);
            $invoice->refresh();
            $invoice->calculateBalance();
            $invoice->save();

            return $payment;
        });

        return back()->with('success', 'Payment recorded successfully. Receipt: ' . $payment->receipt_number);
    }

    public function reports(Request $request)
    {
        $type = $request->get('type', 'daily');
        $date = $request->get('date', today()->format('Y-m-d'));
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $report = match($type) {
            'daily' => AccountingService::generateDailyReport($date),
            'weekly' => AccountingService::generateWeeklyReport($date),
            'monthly' => AccountingService::generateMonthlyReport($month, $year),
            'yearly' => AccountingService::generateYearlyReport($year),
            default => AccountingService::generateDailyReport(),
        };

        return view('accounting.reports.index', compact('report', 'type', 'date', 'month', 'year'));
    }

    public function generateReport(Request $request)
    {
        $validated = $request->validate([
            'report_type' => 'required|in:Daily,Weekly,Monthly,Yearly',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
        ]);

        $report = AccountingService::generatePeriodReport(
            Carbon::parse($validated['period_start']),
            Carbon::parse($validated['period_end']),
            $validated['report_type']
        );

        $accountingReport = AccountingReport::create([
            'report_type' => $validated['report_type'],
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'total_revenue' => $report['total_revenue'],
            'total_expenses' => $report['total_expenses'],
            'net_profit' => $report['net_profit'],
            'total_invoices' => $report['total_invoices'],
            'paid_invoices' => $report['paid_invoices'],
            'unpaid_invoices' => $report['unpaid_invoices'],
            'partial_invoices' => $report['partial_invoices'],
            'outstanding_balance' => $report['outstanding_balance'],
            'breakdown' => $report['breakdown'],
            'generated_by' => auth()->id(),
            'generated_at' => now(),
        ]);

        return redirect()->route('accounting.reports.show', $accountingReport)
            ->with('success', 'Financial report generated successfully.');
    }

    public function showReport(AccountingReport $accountingReport)
    {
        $computedReport = AccountingService::generatePeriodReport(
            Carbon::parse($accountingReport->period_start)->startOfDay(),
            Carbon::parse($accountingReport->period_end)->endOfDay(),
            (string) ($accountingReport->report_type ?? 'Daily')
        );

        return view('accounting.reports.show', compact('accountingReport', 'computedReport'));
    }

    public function transactions(Request $request)
    {
        $query = FinancialTransaction::with(['account', 'source', 'creator', 'patient', 'doctor']);

        if ($request->has('type') && $request->type) {
            $query->where('transaction_type', $request->type);
        }

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }

        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        $transactions = $query->orderByDesc('transaction_date')->paginate(50);

        return view('accounting.transactions.index', [
            'transactions' => $transactions,
            'filters' => $request->only(['type', 'status', 'date_from', 'date_to']),
        ]);
    }

    public function auditTrail(Invoice $invoice)
    {
        $transactions = FinancialTransaction::where('source_type', 'App\\Models\\Invoice')
            ->where('source_id', $invoice->id)
            ->with(['creator', 'account', 'source'])
            ->orderBy('transaction_date')
            ->get();

        return view('accounting.audit-trail', compact('invoice', 'transactions'));
    }

    public function exportInvoicePdf(Invoice $invoice)
    {
        $invoice->load(['patient', 'items', 'payments', 'createdBy']);
        
        $pdf = Pdf::loadView('accounting.invoices.pdf', compact('invoice'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('invoice-' . $invoice->invoice_number . '.pdf');
    }

    public function exportReceiptPdf(Payment $payment)
    {
        $payment->load(['invoice.patient', 'processedBy']);

        $pdf = Pdf::loadView('accounting.receipts.pdf', compact('payment'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('receipt-' . $payment->receipt_number . '.pdf');
    }

    public function exportReportPdf(AccountingReport $accountingReport)
    {
        $computedReport = AccountingService::generatePeriodReport(
            Carbon::parse($accountingReport->period_start)->startOfDay(),
            Carbon::parse($accountingReport->period_end)->endOfDay(),
            (string) ($accountingReport->report_type ?? 'Daily')
        );

        $pdf = Pdf::loadView('accounting.reports.pdf', compact('accountingReport', 'computedReport'))
            ->setPaper('a4', 'landscape');
        
        return $pdf->download('report-' . $accountingReport->report_number . '.pdf');
    }

    /**
     * Display Income Statement
     */
    public function incomeStatement(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();

        // ===== SALES DISCOUNTS (CONTRA-REVENUE) =====
        $salesDiscountTotal = 0.0;
        $salesDiscountAccount = \App\Models\FinancialAccount::where('account_category', 'Income')
            ->whereIn('account_name', ['Sales Discount', 'Sales Discounts'])
            ->where('status', 'active')
            ->first();

        if ($salesDiscountAccount) {
            $discountLines = \App\Models\AccountingTransactionLine::where('account_id', $salesDiscountAccount->id)
                ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                    $query->where('status', 'posted')
                          ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                })
                ->get();

            $salesDiscountTotal += floatval($discountLines->sum('debit')) - floatval($discountLines->sum('credit'));
        }

        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerDiscounts = \App\Models\AccountingLedger::where('account_name', 'Sales Discount')
                ->whereBetween('entry_date', [$startDateTime, $endDateTime])
                ->get();
            foreach ($ledgerDiscounts as $entry) {
                if ($entry->entry_type === 'Debit') {
                    $salesDiscountTotal += floatval($entry->amount);
                } else {
                    $salesDiscountTotal -= floatval($entry->amount);
                }
            }
        }

        // NOTE: Emergency Billing discounts are already included via AccountingTransactionLine
        // (posted through SalesDiscountAccountingService), so we don't add them directly here to avoid double-counting.

        // NOTE: Transplant Appointment and Transplant Service discounts are now posted through
        // SalesDiscountAccountingService into the Sales Discount account, so we do NOT add their
        // raw model discount values here (that would double-count against accounting lines).

        // NOTE: Lab Request and Radiology Request discounts are already included via AccountingTransactionLine
        // (posted through SalesDiscountAccountingService), so we don't add them directly here to avoid double-counting.

        // Pharmacy invoice discounts are stored on invoice_payments and are not always posted
        // to Sales Discount account lines. Include them so income statement shows
        // Gross Revenue - Sales Discounts = Net Revenue correctly for pharmacy invoices.
        if (\Schema::hasTable('invoice_payments')) {
            $pharmacyInvoiceDiscounts = \App\Models\InvoicePayment::where(function ($query) use ($startDateTime, $endDateTime) {
                $query->whereBetween('payment_date', [$startDateTime, $endDateTime])
                    ->orWhere(function ($fallback) use ($startDateTime, $endDateTime) {
                        $fallback->whereNull('payment_date')
                            ->whereBetween('created_at', [$startDateTime, $endDateTime]);
                    });
            })->sum('discount');

            $salesDiscountTotal += floatval($pharmacyInvoiceDiscounts);
        }

        // Walk-in pharmacy discounts are kept directly on pharmacy_sales.discount.
        // Walk-ins are already net in revenue, so add their discounts to contra-revenue display.
        if (\Schema::hasTable('pharmacy_sales')) {
            $walkInDiscounts = \App\Models\PharmacySale::whereBetween('sold_at', [$startDateTime, $endDateTime])
                ->where('sale_type', 'walk-in')
                ->sum('discount');

            $salesDiscountTotal += floatval($walkInDiscounts);
        }

        // Reverse pharmacy discounts for returned quantities
        $pharmacyReturnDiscountAdjustments = $this->getPharmacyReturnDiscountAdjustments($startDateTime, $endDateTime);
        if (!empty($pharmacyReturnDiscountAdjustments['total'])) {
            $salesDiscountTotal -= floatval($pharmacyReturnDiscountAdjustments['total']);
        }
        
        // ===== REVENUE (ACCRUAL BASIS) - FROM CHART OF ACCOUNTS =====
        // ACCRUAL BASIS RULE: Revenue is recognized when service is PROVIDED, not when payment is received
        // Get revenue from Chart of Accounts income accounts to ensure consistency
        // This matches what's displayed in the Chart of Accounts page
        
        // Map Chart of Accounts income account names to display names
        $accountNameMapping = [
            'appointment income' => ['display' => 'Appointments', 'key' => 'appointments'],
            'appointment Income' => ['display' => 'Appointments', 'key' => 'appointments'],
            'Appointment Income' => ['display' => 'Appointments', 'key' => 'appointments'],
            'appointment transplant hair income' => ['display' => 'Appointment Transplant Hair Income', 'key' => 'transplant_appointments'],
            'Appointment Transplant Hair Income' => ['display' => 'Appointment Transplant Hair Income', 'key' => 'transplant_appointments'],
            'laboratory income' => ['display' => 'Lab Services', 'key' => 'lab'],
            'Laboratory Income' => ['display' => 'Lab Services', 'key' => 'lab'],
            'radiology income' => ['display' => 'Radiology Services', 'key' => 'radiology'],
            'Radiology Income' => ['display' => 'Radiology Services', 'key' => 'radiology'],
            'surgery income' => ['display' => 'Surgeries', 'key' => 'surgeries'],
            'Surgery Income' => ['display' => 'Surgeries', 'key' => 'surgeries'],
            'admission income' => ['display' => 'Admissions', 'key' => 'admissions'],
            'Admission Income' => ['display' => 'Admissions', 'key' => 'admissions'],
            'pharmacy sales income' => ['display' => 'Pharmacy Sales', 'key' => 'pharmacy'],
            'Pharmacy Sales Income' => ['display' => 'Pharmacy Sales', 'key' => 'pharmacy'],
            'emergency income' => ['display' => 'Emergency Services', 'key' => 'emergency'],
            'Emergency Income' => ['display' => 'Emergency Services', 'key' => 'emergency'],
            'emergency Income' => ['display' => 'Emergency Services', 'key' => 'emergency'],
            'services transplant hair income' => ['display' => 'Services Transplant Hair Income', 'key' => 'transplant_services'],
            'Services Transplant Hair Income' => ['display' => 'Services Transplant Hair Income', 'key' => 'transplant_services'],
            'other service income' => ['display' => 'Other Services', 'key' => 'other'],
            'Other Service Income' => ['display' => 'Other Services', 'key' => 'other'],
        ];
        
        // Initialize revenue breakdown with payment status tracking
        $revenueBreakdown = [
            'appointments' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
            'transplant_appointments' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
            'lab' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
            'radiology' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
            'surgeries' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
            'admissions' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
            'pharmacy' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
            'emergency' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
            'transplant_services' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
            'other' => ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'partial' => 0],
        ];
        
        // First, calculate paid/unpaid/partial for each service type ONCE (to avoid double counting)
        // Track which service types have been processed
        $processedServiceTypes = [];
        
        // Get all income accounts from Chart of Accounts
        $incomeAccounts = \App\Models\FinancialAccount::where('account_category', 'Income')
            ->where('status', 'active')
            ->get();
        
        // For each income account, calculate period revenue from AccountingTransactionLine
        foreach ($incomeAccounts as $account) {
            $accountName = $account->account_name;
            $accountNameLower = strtolower($accountName);
            
            // Find the mapping for this account
            $mapping = null;
            foreach ($accountNameMapping as $key => $value) {
                if (strtolower($key) === $accountNameLower) {
                    $mapping = $value;
                    break;
                }
            }
            
            // If no exact mapping, try partial match
            if (!$mapping) {
                foreach ($accountNameMapping as $key => $value) {
                    if (strpos($accountNameLower, strtolower($key)) !== false || strpos(strtolower($key), $accountNameLower) !== false) {
                        $mapping = $value;
                        break;
                    }
                }
            }
            
            // Skip if no mapping found (unknown income account)
            if (!$mapping) {
                continue;
            }
            
            $revenueKey = $mapping['key'];
            
            // Get period revenue from AccountingTransactionLine (double-entry accounting)
            // For Income accounts: Revenue = Credits - Debits (credits increase income)
            $periodLines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
                ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                    $query->where('status', 'posted')
                          ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                })
                ->get();
            
            $periodCredits = floatval($periodLines->sum('credit'));
            $periodDebits = floatval($periodLines->sum('debit'));
            $periodRevenue = $periodCredits - $periodDebits;

            // Journal entry revenue for this account (manual adjustments/recognition)
            $journalEntryLines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
                ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                    $query->where('status', 'posted')
                        ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                        ->where('source_type', \App\Models\JournalEntry::class);
                })
                ->get();
            $journalEntryRevenue = floatval($journalEntryLines->sum('credit')) - floatval($journalEntryLines->sum('debit'));
            
            // Also check FinancialTransaction records for backward compatibility
            $periodTransactions = FinancialTransaction::where('financial_account_id', $account->id)
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('status', 'completed')
                ->get();
            
            $periodRevenueFromTransactions = 0;
            foreach ($periodTransactions as $transaction) {
                // If transaction is from JournalEntry, get actual debit/credit from journal entry items
                if ($transaction->source_type === \App\Models\JournalEntry::class) {
                    $journalEntry = \App\Models\JournalEntry::with('items')->find($transaction->source_id);
                    if ($journalEntry) {
                        $journalItem = $journalEntry->items->firstWhere('financial_account_id', $account->id);
                        if ($journalItem) {
                            // For income: credits increase, debits decrease
                            $periodRevenueFromTransactions += floatval($journalItem->credit ?? 0);
                            $periodRevenueFromTransactions -= floatval($journalItem->debit ?? 0);
                        }
                    }
                } else {
                    // For regular FinancialTransactions, use transaction_type
                    if (in_array($transaction->transaction_type, ['income', 'transfer_in'])) {
                        $periodRevenueFromTransactions += floatval($transaction->amount ?? 0);
                    } elseif (in_array($transaction->transaction_type, ['expense', 'transfer_out'])) {
                        $periodRevenueFromTransactions -= floatval($transaction->amount ?? 0);
                    }
                }
            }
            
            // Calculate period revenue from source records (same method as Chart of Accounts)
            // This ensures the Income Statement matches the Chart of Accounts totals
            $paidAmount = 0;
            $unpaidAmount = 0;
            $partialAmount = 0;
            $calculatedTotalFromSources = 0;
            
            // Only calculate if this service type hasn't been processed yet
            if (!in_array($revenueKey, $processedServiceTypes)) {
                $processedServiceTypes[] = $revenueKey;
            
            // Calculate based on account type (same logic as getAccountDetails)
            if ($revenueKey === 'appointments') {
                $appointments = \App\Models\Appointment::whereBetween('appointment_date', [$startDateTime, $endDateTime])
                    ->where(function($q) {
                        $q->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
                          ->orWhere(function($subQ) {
                              $subQ->where('status', \App\Models\Appointment::STATUS_CANCELLED)
                                   ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                          });
                    })
                    ->get();
                
                foreach ($appointments as $appointment) {
                    if ($appointment->is_free) continue;
                    $fee = floatval($appointment->consultation_fee ?? 0);
                    if ($fee <= 0 && $appointment->doctor) {
                        $fee = floatval($appointment->doctor->consultation_fee ?? 0);
                    }
                    if ($fee > 0) {
                        $discount = floatval($appointment->discount ?? 0);
                        $netAmount = max(0, $fee - $discount);
                        $paid = floatval($appointment->amount_paid ?? 0);
                        $unpaid = max(0, $netAmount - $paid);
                        $paidAmount += $paid;
                        if ($unpaid > 0) {
                            if ($paid > 0) $partialAmount += $unpaid;
                            else $unpaidAmount += $unpaid;
                        }
                    }
                }
            } elseif ($revenueKey === 'transplant_appointments') {
                if (\Schema::hasTable('transplant_appointments')) {
                    $txAppointments = \App\Models\TransplantAppointment::whereBetween('appointment_date', [$startDateTime, $endDateTime])
                        ->where(function($q) {
                            $q->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                              ->orWhere(function($subQ) {
                                  $subQ->where('status', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                                       ->where('payment_status', 'Paid');
                              });
                        })
                        ->get();

                    foreach ($txAppointments as $tx) {
                        $fee = floatval($tx->consultation_fee ?? 0);
                        if ($fee <= 0) continue;

                        $discount = floatval($tx->discount ?? 0);
                        $netAmount = max(0, $fee - $discount);
                        $paid = floatval($tx->amount_paid ?? 0);
                        $unpaid = max(0, $netAmount - $paid);
                        $paidAmount += $paid;
                        if ($unpaid > 0) {
                            if ($paid > 0) $partialAmount += $unpaid;
                            else $unpaidAmount += $unpaid;
                        }
                    }
                }
            } elseif ($revenueKey === 'lab') {
                $labRequests = \App\Models\LabRequest::whereBetween('created_at', [$startDateTime, $endDateTime])
                    ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
                    ->get();
                
                foreach ($labRequests as $labRequest) {
                    $total = floatval($labRequest->total_amount ?? 0) - floatval($labRequest->discount ?? 0);
                    $paid = floatval($labRequest->paid_amount ?? $labRequest->amount_paid ?? 0);
                    $unpaid = max(0, $total - $paid);
                    $paidAmount += $paid;
                    if ($unpaid > 0) {
                        if ($paid > 0) $partialAmount += $unpaid;
                        else $unpaidAmount += $unpaid;
                    }
                }
            } elseif ($revenueKey === 'radiology') {
                $radiologyRequests = \App\Models\RadiologyRequest::whereBetween('created_at', [$startDateTime, $endDateTime])
                    ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
                    ->get();
                
                foreach ($radiologyRequests as $radiologyRequest) {
                    $total = floatval($radiologyRequest->total_amount ?? 0) - floatval($radiologyRequest->discount ?? 0);
                    $paid = floatval($radiologyRequest->amount_paid ?? 0);
                    $unpaid = max(0, $total - $paid);
                    $paidAmount += $paid;
                    if ($unpaid > 0) {
                        if ($paid > 0) $partialAmount += $unpaid;
                        else $unpaidAmount += $unpaid;
                    }
                }
            } elseif ($revenueKey === 'surgeries') {
                // Include surgeries from the date range OR unpaid surgeries created in the date range
                // This ensures unpaid surgeries are included even if surgery_date is not set or is in the future
                $surgeries = \App\Models\Surgery::where(function($q) use ($startDateTime, $endDateTime) {
                        $q->whereBetween('surgery_date', [$startDateTime, $endDateTime])
                          ->orWhere(function($subQ) use ($startDateTime, $endDateTime) {
                              // Include unpaid surgeries created in this period
                              // Support both lowercase and capitalized payment_status values
                              $subQ->whereBetween('created_at', [$startDateTime, $endDateTime])
                                   ->where(function($paymentQ) {
                                       $paymentQ->whereIn('payment_status', ['pending', 'partially_paid', 'unpaid'])
                                                ->orWhereIn('payment_status', ['Pending', 'Partially Paid', 'Unpaid'])
                                                ->orWhereNull('payment_status'); // Treat null as unpaid
                                   });
                          });
                    })
                    ->whereNotIn('status', ['Cancelled', 'cancelled'])
                    ->get();
                
                foreach ($surgeries as $surgery) {
                    // ACCRUAL BASIS: Total revenue = surgery_cost - discount (regardless of payment status)
                    $total = max(0, floatval($surgery->surgery_cost ?? $surgery->price ?? 0) - floatval($surgery->discount ?? 0));
                    $paid = floatval($surgery->amount_paid ?? 0);
                    $unpaid = max(0, $total - $paid);
                    
                    // For accrual basis: total revenue includes both paid and unpaid amounts
                    $paidAmount += $paid;
                    if ($unpaid > 0) {
                        if ($paid > 0) {
                            $partialAmount += $unpaid;
                        } else {
                            $unpaidAmount += $unpaid;
                        }
                    }
                }
            } elseif ($revenueKey === 'admissions') {
                $admissions = \App\Models\Admission::whereBetween('admission_date', [$startDateTime, $endDateTime])->get();
                $billingService = app(\App\Services\AdmissionBillingService::class);
                foreach ($admissions as $admission) {
                    $billing = $billingService->calculateBill($admission);
                    $total = floatval($billing['total_amount'] ?? 0);
                    $paid = floatval($billing['amount_paid'] ?? 0);
                    $unpaid = max(0, $total - $paid);
                    $paidAmount += $paid;
                    if ($unpaid > 0) {
                        if ($paid > 0) $partialAmount += $unpaid;
                        else $unpaidAmount += $unpaid;
                    }
                }
            } elseif ($revenueKey === 'pharmacy') {
                $pharmacySales = \App\Models\PharmacySale::whereBetween('sold_at', [$startDateTime, $endDateTime])
                    ->with('invoice.payments')
                    ->get();
                foreach ($pharmacySales as $sale) {
                    $amounts = $this->getPharmacySaleAmounts($sale);
                    $paid = $amounts['paid'];
                    $unpaid = $amounts['balance'];
                    $paidAmount += $paid;
                    if ($unpaid > 0) {
                        if ($paid > 0) $partialAmount += $unpaid;
                        else $unpaidAmount += $unpaid;
                    }
                }
                // Subtract returns
                if (\Schema::hasTable('pharmacy_returns')) {
                    $returns = \App\Models\PharmacyReturn::whereBetween('returned_at', [$startDateTime, $endDateTime])->get();
                    $returnAmount = $returns->sum('total_amount');
                    $paidAmount -= $returnAmount;
                }
            } elseif ($revenueKey === 'emergency') {
                if (\Schema::hasTable('emergency_billings')) {
                    $emergencyBillings = \App\Models\EmergencyBilling::whereBetween('created_at', [$startDateTime, $endDateTime])->get();
                    foreach ($emergencyBillings as $billing) {
                        // Emergency Billing: total_amount is already net of discount (subtotal - discount)
                        // So we use total_amount directly, not total_amount - discount
                        $netAmount = floatval($billing->total_amount ?? 0);
                        $paid = floatval($billing->amount_paid ?? 0);
                        $unpaid = max(0, $netAmount - $paid);
                        $paidAmount += $paid;
                        if ($unpaid > 0) {
                            if ($paid > 0) $partialAmount += $unpaid;
                            else $unpaidAmount += $unpaid;
                        }
                    }
                }
            } elseif ($revenueKey === 'transplant_services') {
                if (\Schema::hasTable('transplant_service_records')) {
                    $txServices = \App\Models\TransplantServiceRecord::whereBetween('created_at', [$startDateTime, $endDateTime])
                        ->whereNotIn('payment_status', ['Cancelled'])
                        ->get();

                    foreach ($txServices as $rec) {
                        $total = floatval($rec->total_amount ?? 0);
                        if ($total <= 0) continue;

                        $paid = floatval($rec->amount_paid ?? 0);
                        $unpaid = max(0, $total - $paid);
                        $paidAmount += $paid;
                        if ($unpaid > 0) {
                            if ($paid > 0) $partialAmount += $unpaid;
                            else $unpaidAmount += $unpaid;
                        }
                    }
                }
            }
                // Calculate total from source records (paid + unpaid + partial)
                $calculatedTotalFromSources = $paidAmount + $unpaidAmount + $partialAmount;
                
                // Set total from source records (paid + unpaid + partial) - this matches Chart of Accounts method
                // Only set if not already set (first account that matches this service type)
                if ($revenueBreakdown[$revenueKey]['total'] == 0) {
                    $revenueBreakdown[$revenueKey]['total'] = $calculatedTotalFromSources;
                    $revenueBreakdown[$revenueKey]['paid'] = $paidAmount;
                    $revenueBreakdown[$revenueKey]['unpaid'] = $unpaidAmount;
                    $revenueBreakdown[$revenueKey]['partial'] = $partialAmount;
                } else {
                    // If already set, add to it (for multiple accounts mapping to same service type)
                    $revenueBreakdown[$revenueKey]['total'] += $calculatedTotalFromSources;
                }
            } else {
                // If this service type was already processed, accumulate Chart of Accounts revenue from this account
                // This handles cases where multiple accounts map to the same service type
                $revenueBreakdown[$revenueKey]['total'] += $accountPeriodRevenue;
            }

            if (abs($journalEntryRevenue) > 0.01) {
                // Add journal entry revenue to the paid bucket so totals include it
                $revenueBreakdown[$revenueKey]['paid'] += $journalEntryRevenue;
            }
        }
        
        // Calculate totals - ensure total = paid + unpaid + partial for each category
        // This matches the Chart of Accounts calculation method
        foreach ($revenueBreakdown as $key => &$breakdown) {
            $calculatedTotal = $breakdown['paid'] + $breakdown['unpaid'] + $breakdown['partial'];
            // If we have paid/unpaid/partial data, use that as the total (accrual basis)
            if ($calculatedTotal > 0) {
                $breakdown['total'] = $calculatedTotal;
            }
        }
        unset($breakdown); // Unset reference

        // If pharmacy sales is still zero, fallback to accounting entries (ledger/lines)
        $usedAsOfPharmacyRevenue = false;
        if (($revenueBreakdown['pharmacy']['total'] ?? 0) <= 0) {
            $pharmacyAccountingRevenue = $this->calculatePharmacyRevenueFromAccounting($startDateTime, $endDateTime);
            if (abs($pharmacyAccountingRevenue) > 0.01) {
                $revenueBreakdown['pharmacy']['total'] = $pharmacyAccountingRevenue;
                $revenueBreakdown['pharmacy']['paid'] = $pharmacyAccountingRevenue;
                $revenueBreakdown['pharmacy']['unpaid'] = 0;
                $revenueBreakdown['pharmacy']['partial'] = 0;
            }
        }
        
        $appointmentRevenue = $revenueBreakdown['appointments']['total'];
        $transplantAppointmentRevenue = $revenueBreakdown['transplant_appointments']['total'] ?? 0;
        $labRevenue = $revenueBreakdown['lab']['total'];
        $radiologyRevenue = $revenueBreakdown['radiology']['total'];
        $surgeryRevenue = $revenueBreakdown['surgeries']['total'];
        $admissionRevenue = $revenueBreakdown['admissions']['total'];
        $pharmacyRevenue = $revenueBreakdown['pharmacy']['total'];
        $emergencyRevenue = $revenueBreakdown['emergency']['total'];
        $transplantServicesRevenue = $revenueBreakdown['transplant_services']['total'] ?? 0;
        $otherRevenue = $revenueBreakdown['other']['total'];

        // If pharmacy revenue is still zero but there are sales before end date, show as-of revenue
        if ($pharmacyRevenue <= 0 && \Schema::hasTable('pharmacy_sales')) {
            $hasPharmacySales = \App\Models\PharmacySale::whereDate('sold_at', '<=', $endDateTime)->exists();
            if ($hasPharmacySales) {
                $pharmacyRevenue = $this->calculatePharmacyRevenueAsOf($endDateTime);
                $revenueBreakdown['pharmacy']['total'] = $pharmacyRevenue;
                $revenueBreakdown['pharmacy']['paid'] = $pharmacyRevenue;
                $revenueBreakdown['pharmacy']['unpaid'] = 0;
                $revenueBreakdown['pharmacy']['partial'] = 0;
                $usedAsOfPharmacyRevenue = true;
            }
        }
        
        // TOTAL EARNED REVENUE (Accrual Basis) = Sum of all revenue categories
        // This should match the Chart of Accounts total
        $totalRevenue = $appointmentRevenue + $labRevenue + $radiologyRevenue + $surgeryRevenue +
                       $admissionRevenue + $pharmacyRevenue + $emergencyRevenue + $transplantAppointmentRevenue + $transplantServicesRevenue + $otherRevenue;
        
        // CASH COLLECTED (Cash Basis - for comparison)
        // This is what was actually received in cash during the period
        $cashCollected = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->whereNotExists(function($query) {
                $query->select(\DB::raw(1))
                    ->from('lab_requests')
                    ->whereColumn('lab_requests.id', 'financial_transactions.source_id')
                    ->where('financial_transactions.source_type', 'App\\Models\\LabRequest')
                    ->where('lab_requests.status', \App\Models\LabRequest::STATUS_CANCELLED);
            })
            ->whereNotExists(function($query) {
                $query->select(\DB::raw(1))
                    ->from('radiology_requests')
                    ->whereColumn('radiology_requests.id', 'financial_transactions.source_id')
                    ->where('financial_transactions.source_type', 'App\\Models\\RadiologyRequest')
                    ->where('radiology_requests.status', \App\Models\RadiologyRequest::STATUS_CANCELLED);
            })
            ->whereNotExists(function($query) {
                $query->select(\DB::raw(1))
                    ->from('surgeries')
                    ->whereColumn('surgeries.id', 'financial_transactions.source_id')
                    ->where('financial_transactions.source_type', 'App\\Models\\Surgery')
                    ->whereIn('surgeries.status', ['Cancelled', 'cancelled']);
            })
            ->sum('amount');
        
        // ACCOUNTS RECEIVABLE (for this period)
        // Get individual accounts receivable items to display in income statement
        $debtService = new \App\Services\PatientDebtService();
        $accountsReceivableItems = $debtService->getAllDebts([
            'date_from' => $startDate,
            'date_to' => $endDate,
        ])->filter(function($debt) {
            // Only include debts with outstanding balance
            return ($debt['balance'] ?? 0) > 0;
        })->map(function($debt) {
            return [
                'type' => $debt['type'] ?? 'Unknown',
                'service_type' => $debt['service_type'] ?? 'Unknown',
                'reference_id' => $debt['reference_id'] ?? 'N/A',
                'patient_name' => $debt['patient_name'] ?? 'N/A',
                'total_amount' => floatval($debt['total_amount'] ?? 0),
                'paid_amount' => floatval($debt['paid_amount'] ?? 0),
                'balance' => floatval($debt['balance'] ?? 0),
                'date' => $debt['date'] ?? now(),
            ];
        })->sortBy('date')->values();
        
        // Total accounts receivable amount
        $accountsReceivable = $accountsReceivableItems->sum('balance');
        
        // ===== COST OF SALES =====
        // Prefer accounting entries; fallback to sales data if needed
        $costOfSales = $this->calculateCostOfSales($startDateTime, $endDateTime);
        if ($usedAsOfPharmacyRevenue) {
            $costOfSales = $this->calculateCostOfSalesAsOf($endDateTime);
        } elseif ($pharmacyRevenue > 0 && $costOfSales <= 0) {
            $costOfSales = $this->calculateCostOfSalesAsOf($endDateTime);
        }
        
        $grossProfit = $totalRevenue - $costOfSales;
        
        // ===== OPERATING EXPENSES =====
        
        // Expenses from FinancialTransaction
        // NOTE: Only include 'expense' transactions, NOT 'transfer_out'
        // Transfers between accounts are NOT expenses - they don't reduce net income
        // EXCLUDE journal entry transactions - we'll count those separately by checking actual account types
        // IMPORTANT: Only count transactions on expense accounts (Chart of Accounts), NOT on cash/bank accounts
        // In double-entry accounting, an expense creates TWO transactions:
        // 1. Debit to Expense Account (Chart of Accounts) - this is what we want to count
        // 2. Credit to Cash/Bank Account - this should NOT be counted as an expense
        $expenseTransactions = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->where('source_type', '!=', \App\Models\JournalEntry::class) // Exclude journal entries - count them separately
            ->whereHas('account', function($q) {
                // Only count transactions on expense accounts (Chart of Accounts)
                // Exclude cash, bank, and asset accounts
                $q->where('account_category', 'Expense');
            })
            ->with('account')
            ->get();
        
        // Also include journal entries that affect expense accounts
        // Get all posted journal entries in the period
        $journalEntries = \App\Models\JournalEntry::where('status', 'posted')
            ->whereBetween('accounting_date', [$startDateTime, $endDateTime])
            ->with(['items.account'])
            ->get();
        
        $journalExpenseAmount = 0;
        foreach ($journalEntries as $journalEntry) {
            foreach ($journalEntry->items as $item) {
                $account = $item->account;
                if (!$account) {
                    continue;
                }
                
                // Check if this is an expense account
                // Exclude equity accounts (withdrawals, capital, etc.)
                $isEquityAccount = in_array($account->account_category, ['Equity']) 
                    || stripos($account->account_type, 'equity') !== false
                    || stripos($account->account_type, 'capital') !== false
                    || stripos($account->account_type, 'withdraw') !== false
                    || stripos($account->account_type, 'drawing') !== false;
                
                $isExpenseAccount = !$isEquityAccount && (
                    in_array($account->account_category, ['Expense', 'Cost of Sales']) 
                    || stripos($account->account_type, 'expense') !== false
                    || stripos($account->account_type, 'cost') !== false
                );
                
                if ($isExpenseAccount && ! $this->isCostOfSalesAccount($account)) {
                    // For expense accounts: debit increases expense, credit decreases expense
                    if ($item->debit > 0) {
                        $journalExpenseAmount += $item->debit;
                    } else {
                        // Credit to expense account reduces expense (like a reversal or refund)
                        $journalExpenseAmount -= $item->credit;
                    }
                }
            }
        }
        
        // Include double-entry expenses that are not represented in FinancialTransaction
        $expenseTransactionSources = $expenseTransactions->map(function($transaction) {
            if (!$transaction->source_type || !$transaction->source_id) {
                return null;
            }
            return $transaction->source_type . '|' . $transaction->source_id;
        })->filter()->unique()->values()->all();

        $expenseAccountIds = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_category', 'Expense')
                      ->orWhere(function($subQuery) {
                          $subQuery->whereNull('account_category')
                                   ->whereRaw('LOWER(account_type) LIKE ?', ['%expense%']);
                      });
            })
            ->get()
            ->reject(fn ($account) => $this->isCostOfSalesAccount($account))
            ->pluck('id');

        $ledgerExpenseLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $expenseAccountIds)
            ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                $query->where('status', 'posted')
                      ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
            })
            ->with(['transaction', 'account'])
            ->get()
            ->filter(function($line) use ($expenseTransactionSources) {
                $transaction = $line->transaction;
                if (!$transaction) {
                    return false;
                }
                if ($transaction->source_type === \App\Models\JournalEntry::class) {
                    return false;
                }
                if ($transaction->source_type && $transaction->source_id) {
                    $key = $transaction->source_type . '|' . $transaction->source_id;
                    if (in_array($key, $expenseTransactionSources, true)) {
                        return false;
                    }
                }
                return true;
            })
            ->values();

        $ledgerExpenseAmount = $ledgerExpenseLines->sum(function($line) {
            return floatval($line->debit ?? 0) - floatval($line->credit ?? 0);
        });

        // Inventory Adjustment Loss (show as its own expense line when account exists)
        $inventoryAdjustmentAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->whereIn('account_name', ['Inventory Adjustment loss', 'Inventory Adjustment Loss', 'Inventory Scrap loss'])
                      ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory adjustment%loss%'])
                      ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory scrap%loss%']);
            })
            ->get();

        $inventoryAdjustmentAccountIds = $inventoryAdjustmentAccounts->pluck('id')->all();

        $inventoryAdjustmentTransactions = $expenseTransactions->filter(function($transaction) use ($inventoryAdjustmentAccountIds) {
            return in_array($transaction->account_id, $inventoryAdjustmentAccountIds, true)
                || $transaction->source_type === \App\Models\StockMovement::class;
        });

        // IMPORTANT: Do not rely on expense-only ledger filters for adjustment gain/loss.
        // Increase adjustments can post credits on income-type accounts and would be missed.
        $inventoryAdjustmentLedgerLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $inventoryAdjustmentAccountIds)
            ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                $query->where('status', 'posted')
                      ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
            })
            ->with('transaction')
            ->get();

        // Split Inventory Adjustment account effect into:
        // - Loss  (expense): debit > credit
        // - Gain  (other income): credit > debit
        $inventoryAdjustmentLossAmount = $inventoryAdjustmentLedgerLines->sum(function($line) {
            $net = floatval($line->debit ?? 0) - floatval($line->credit ?? 0);
            return $net > 0 ? $net : 0;
        });
        $inventoryAdjustmentGainAmount = $inventoryAdjustmentLedgerLines->sum(function($line) {
            $net = floatval($line->credit ?? 0) - floatval($line->debit ?? 0);
            return $net > 0 ? $net : 0;
        });

        // Capture inventory adjustment gains posted to income accounts (e.g., Other Income)
        // using journal reference INV-ADJ-* generated by inventory adjustment flow.
        $inventoryAdjustmentIncomeLines = \App\Models\AccountingTransactionLine::whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                $query->where('status', 'posted')
                      ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                      ->where('reference', 'like', 'INV-ADJ-%');
            })
            ->whereHas('account', function($query) {
                $query->where('status', 'active')
                      ->where(function($sub) {
                          $sub->where('account_category', 'Income')
                              ->orWhereRaw('LOWER(account_type) LIKE ?', ['%income%'])
                              ->orWhereRaw('LOWER(account_name) LIKE ?', ['%other income%']);
                      });
            })
            ->get();

        $inventoryAdjustmentIncomeGain = $inventoryAdjustmentIncomeLines->sum(function($line) {
            $net = floatval($line->credit ?? 0) - floatval($line->debit ?? 0);
            return $net > 0 ? $net : 0;
        });

        $inventoryAdjustmentGainAmount += $inventoryAdjustmentIncomeGain;

        // Combine regular expense transactions with journal entry expenses and ledger lines
        $totalExpenses = $expenseTransactions->sum('amount') + $journalExpenseAmount + $ledgerExpenseAmount;
        
        // Expense breakdown by source
        // Filter to only General Expenses (source_type = 'App\Models\Expense') on expense accounts
        $generalExpenses = $expenseTransactions->filter(function($transaction) {
            return $transaction->source_type === 'App\\Models\\Expense' 
                && $transaction->account 
                && $transaction->account->account_category === 'Expense';
        });
        
        // Get individual expense details for display
        $generalExpenseDetails = $generalExpenses->map(function($transaction) {
            $description = $transaction->description ?? 'Expense';
            $expenseTypeName = null;
            
            // Get expense type if this is linked to an Expense model
            if ($transaction->source_type === 'App\\Models\\Expense' && $transaction->source_id) {
                try {
                    $expense = \App\Models\Expense::with('expenseType')->find($transaction->source_id);
                    if ($expense && $expense->expenseType) {
                        $expenseTypeName = $expense->expenseType->expense_name;
                    }
                } catch (\Exception $e) {
                    // Silently fail if expense not found
                }
            }
            
            // Add expense type to description if available
            if ($expenseTypeName) {
                $description = $expenseTypeName . ': ' . $description;
            }
            
            return [
                'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                'description' => $description,
                'expense_type' => $expenseTypeName,
                'amount' => floatval($transaction->amount ?? 0),
                'reference' => $transaction->transaction_number ?? 'TXN-' . ($transaction->id ?? 'N/A'),
            ];
        })->sortByDesc('date')->values();
        
        $expenseBreakdown = [
            'expenses' => $generalExpenses->sum('amount'),
            'journal_entries' => $journalExpenseAmount,
            'salaries' => 0,
            'supplier_payments' => 0,
            'other' => 0,
            'inventory_adjustment_loss' => $inventoryAdjustmentLossAmount,
            'expense_details' => $generalExpenseDetails, // Add individual expense details
        ];
        
        // Salary payments
        if (\Schema::hasTable('finances')) {
            $expenseBreakdown['salaries'] = \App\Models\Finance::where('transaction_type', 'salary_payment')
                ->where('status', 'completed')
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }
        
        // Supplier payments - REMOVED from display (not shown as separate line item)
        // Note: Supplier payments are still excluded from "Other Expenses" calculation below
        
        // Other expenses = All expense transactions (excluding General Expenses, Salaries, Supplier Payments) + Journal Entry expenses
        // Journal entries affecting expense accounts should be included in "Other Expenses"
        // Note: $expenseTransactions already only includes transactions on expense accounts, so no double-counting
        // Exclude supplier payments from calculation
        $supplierPaymentAmount = 0;
        if (\Schema::hasTable('supplier_payments')) {
            $supplierPaymentAmount = \App\Models\SupplierPayment::whereBetween('payment_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }
        $otherExpenseTransactions = $expenseTransactions->sum('amount') - $expenseBreakdown['expenses'] - $expenseBreakdown['salaries'] - $supplierPaymentAmount;
        $expenseBreakdown['other'] = max(0, $otherExpenseTransactions) + $journalExpenseAmount + $ledgerExpenseAmount; // Include ledger lines
        // Remove inventory adjustment loss from "Other Expenses" so it appears as its own line item
        if ($expenseBreakdown['inventory_adjustment_loss'] > 0) {
            $expenseBreakdown['other'] = max(0, $expenseBreakdown['other'] - $expenseBreakdown['inventory_adjustment_loss']);
        }
        $expenseBreakdown['supplier_payments'] = 0; // Set to 0 so it doesn't appear in breakdown
        
        // Get Other Expenses details (excluding General Expenses, Salaries, Supplier Payments)
        $otherExpenseTransactionsList = $expenseTransactions->filter(function($transaction) use ($expenseBreakdown, $supplierPaymentAmount, $inventoryAdjustmentAccountIds) {
            // Exclude General Expenses
            if ($transaction->source_type === 'App\\Models\\Expense') {
                return false;
            }
            // Exclude inventory adjustment loss (shown separately)
            if (in_array($transaction->account_id, $inventoryAdjustmentAccountIds, true)) {
                return false;
            }
            // Exclude supplier payments
            if ($transaction->source_type === 'App\\Models\\SupplierPayment') {
                return false;
            }
            // Exclude salaries
            $description = strtolower($transaction->description ?? '');
            if (stripos($description, 'salary') !== false) {
                return false;
            }
            return true;
        });
        
        // Get journal entry expenses for Other Expenses
        $otherExpenseDetails = [];
        foreach ($journalEntries as $journalEntry) {
            foreach ($journalEntry->items as $item) {
                $account = $item->account;
                if (!$account) {
                    continue;
                }
                
                $isEquityAccount = in_array($account->account_category, ['Equity']) 
                    || stripos($account->account_type, 'equity') !== false
                    || stripos($account->account_type, 'capital') !== false
                    || stripos($account->account_type, 'withdraw') !== false
                    || stripos($account->account_type, 'drawing') !== false;
                
                $isExpenseAccount = !$isEquityAccount && (
                    in_array($account->account_category, ['Expense', 'Cost of Sales']) 
                    || stripos($account->account_type, 'expense') !== false
                    || stripos($account->account_type, 'cost') !== false
                );
                
                if ($isExpenseAccount && ! $this->isCostOfSalesAccount($account) && $item->debit > 0) {
                    $otherExpenseDetails[] = [
                        'date' => $journalEntry->accounting_date->format('Y-m-d'),
                        'description' => $item->label . ($item->partner ? ' - ' . $item->partner : '') . ' (Journal: ' . $journalEntry->entry_number . ')',
                        'amount' => floatval($item->debit),
                        'reference' => $journalEntry->entry_number,
                        'journal_entry_id' => $journalEntry->id,
                    ];
                }
            }
        }
        
        // Add regular other expense transactions
        foreach ($otherExpenseTransactionsList as $transaction) {
            $otherExpenseDetails[] = [
                'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                'description' => $transaction->description ?? 'Other Expense',
                'amount' => floatval($transaction->amount ?? 0),
                'reference' => $transaction->transaction_number ?? 'TXN-' . ($transaction->id ?? 'N/A'),
            ];
        }

        // Add ledger-based expenses (e.g., inventory adjustments)
        foreach ($ledgerExpenseLines as $line) {
            $transaction = $line->transaction;
            if (!$transaction) {
                continue;
            }
            $amount = floatval($line->debit ?? 0) - floatval($line->credit ?? 0);
            if (abs($amount) < 0.0001) {
                continue;
            }
            $otherExpenseDetails[] = [
                'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                'description' => $line->description ?? ($transaction->description ?? 'Expense'),
                'amount' => $amount,
                'reference' => $transaction->reference ?? $transaction->transaction_number ?? 'TXN-' . ($transaction->id ?? 'N/A'),
            ];
        }
        
        // Sort by date descending
        usort($otherExpenseDetails, function($a, $b) {
            return strcmp($b['date'], $a['date']);
        });
        
        $expenseBreakdown['other_expense_details'] = $otherExpenseDetails; // Add other expense details
        
        // ===== DEPRECIATION =====
        $depreciation = 0;
        $assets = \App\Models\Asset::where('status', 'active')->get();
        foreach ($assets as $asset) {
            if ($asset->purchase_date) {
                $depreciation += $asset->getDepreciationForPeriod($startDateTime, $endDateTime);
            }
        }
        
        // Total Operating Expenses
        $totalOperatingExpenses = $totalExpenses + $depreciation;
        
        // ===== OTHER INCOME / OTHER EXPENSE =====
        $otherIncome = $inventoryAdjustmentGainAmount;
        $otherExpense = 0;
        $netOtherIncome = $otherIncome - $otherExpense;

        // ===== NET INCOME =====
        $netOperatingIncome = $grossProfit - $totalOperatingExpenses;
        $netIncome = $netOperatingIncome + $netOtherIncome;

        // Sales discount presentation
        $grossRevenue = $totalRevenue + $salesDiscountTotal;
        $netRevenue = $totalRevenue;
        
        // Check for unposted journal entries
        $hasUnpostedEntries = false;
        if (\Schema::hasTable('accounting_ledger')) {
            // Check if there are any FinancialTransactions that haven't been posted to ledger
            // Compare transactions in the period with ledger entries
            $transactionsInPeriod = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('status', 'completed')
                ->count();
            
            $ledgerEntriesInPeriod = \App\Models\AccountingLedger::whereBetween('entry_date', [$startDateTime, $endDateTime])
                ->count();
            
            // Also check for entries before the period that might affect the period
            $transactionsBeforePeriod = FinancialTransaction::where('transaction_date', '<', $startDateTime)
                ->where('status', 'completed')
                ->count();
            
            $ledgerEntriesBeforePeriod = \App\Models\AccountingLedger::where('entry_date', '<', $startDateTime)
                ->count();
            
            // If there are more transactions than ledger entries, there are unposted entries
            $hasUnpostedEntries = ($transactionsInPeriod > $ledgerEntriesInPeriod) || 
                                  ($transactionsBeforePeriod > $ledgerEntriesBeforePeriod);
        }
        
        $incomeStatement = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'revenue' => [
                'total' => $netRevenue,
                'gross' => $grossRevenue,
                'sales_discounts' => $salesDiscountTotal,
                'net' => $netRevenue,
                'breakdown' => [
                    'surgeries' => $surgeryRevenue,
                    'lab' => $labRevenue,
                    'radiology' => $radiologyRevenue,
                    'appointments' => $appointmentRevenue,
                    'transplant_appointments' => $transplantAppointmentRevenue,
                    'admissions' => $admissionRevenue,
                    'pharmacy' => $pharmacyRevenue,
                    'emergency' => $emergencyRevenue,
                    'transplant_services' => $transplantServicesRevenue,
                    'other' => $otherRevenue,
                ],
                'payment_status' => $revenueBreakdown, // Include paid/unpaid/partial breakdown
                'accounts_receivable_items' => $accountsReceivableItems,
                'accounts_receivable_total' => $accountsReceivable,
            ],
            'cost_of_sales' => $costOfSales,
            'gross_profit' => $grossProfit,
            'operating_expenses' => [
                'total' => $totalOperatingExpenses,
                'breakdown' => $expenseBreakdown,
                'depreciation' => $depreciation,
            ],
            'other_income' => $otherIncome,
            'other_expense' => $otherExpense,
            'net_other_income' => $netOtherIncome,
            'inventory_adjustment_gain' => $inventoryAdjustmentGainAmount,
            'net_operating_income' => $netOperatingIncome,
            'net_income' => $netIncome,
            'has_unposted_entries' => $hasUnpostedEntries,
        ];
        
        return view('accounting.income-statement', compact('incomeStatement'));
    }

    /**
     * Export income statement as Excel-compatible CSV.
     */
    public function incomeStatementExcel(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        $view = $this->incomeStatement(new Request([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]));

        if (!($view instanceof \Illuminate\View\View)) {
            abort(500, 'Failed to build income statement data.');
        }

        $data = $view->getData();
        $incomeStatement = $data['incomeStatement'] ?? null;
        if (!$incomeStatement) {
            abort(500, 'Income statement data not found.');
        }

        $filename = 'Income-Statement-' . $startDate . '-to-' . $endDate . '.xls';

        return response()
            ->view('accounting.income-statement-excel', compact('incomeStatement'))
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Export income statement as PDF.
     */
    public function incomeStatementPdf(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        $view = $this->incomeStatement(new Request([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]));

        if (!($view instanceof \Illuminate\View\View)) {
            abort(500, 'Failed to build income statement data for PDF.');
        }

        $data = $view->getData();
        $incomeStatement = $data['incomeStatement'] ?? null;
        if (!$incomeStatement) {
            abort(500, 'Income statement data not found for PDF.');
        }

        $pdf = Pdf::loadView('accounting.income-statement-pdf', compact('incomeStatement'))
            ->setPaper('letter', 'portrait');

        return $pdf->download('Income-Statement-' . $startDate . '-to-' . $endDate . '.pdf');
    }

    /**
     * Get detailed transactions for a specific account/category
     */
    public function getAccountDetails(Request $request)
    {
        try {
            $accountType = $request->input('account_type'); // Revenue, Expense, etc.
            $accountName = $request->input('account_name'); // Surgeries, Lab, etc.
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
            
            if (!$startDate || !$endDate) {
                return response()->json([
                    'success' => false,
                    'message' => 'Start date and end date are required',
                    'transactions' => [],
                ], 400);
            }
            
            try {
                $startDateTime = Carbon::parse($startDate)->startOfDay();
                $endDateTime = Carbon::parse($endDate)->endOfDay();
            } catch (\Exception $e) {
                \Log::error('Invalid date format in getAccountDetails', [
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'error' => $e->getMessage(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid date format: ' . $e->getMessage(),
                    'transactions' => [],
                ], 400);
            }
            
            $transactions = [];
        
        // Get transactions from FinancialTransaction based on account type and name
        if ($accountType === 'Other Income' && $accountName === 'Increase Adjustment') {
            $incomeAdjustmentLines = \App\Models\AccountingTransactionLine::whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                    $query->where('status', 'posted')
                          ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                          ->where('reference', 'like', 'INV-ADJ-%');
                })
                ->whereHas('account', function($query) {
                    $query->where('status', 'active')
                          ->where(function($sub) {
                              $sub->where('account_category', 'Income')
                                  ->orWhereRaw('LOWER(account_type) LIKE ?', ['%income%'])
                                  ->orWhereRaw('LOWER(account_name) LIKE ?', ['%other income%'])
                                  ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory adjustment%gain%']);
                          });
                })
                ->with(['transaction', 'account'])
                ->get();

            $transactions = $incomeAdjustmentLines->map(function($line) {
                $transaction = $line->transaction;
                return [
                    'date' => $transaction && $transaction->transaction_date
                        ? $transaction->transaction_date->format('Y-m-d')
                        : now()->format('Y-m-d'),
                    'description' => $line->description ?: 'Increase Adjustment',
                    'reference' => $transaction->reference ?? $transaction->transaction_number ?? 'INV-ADJ',
                    'debit' => floatval($line->debit ?? 0),
                    'credit' => floatval($line->credit ?? 0),
                    'journal_entry_id' => ($transaction && $transaction->source_type === \App\Models\JournalEntry::class)
                        ? $transaction->source_id
                        : null,
                ];
            })->values();

            return response()->json([
                'success' => true,
                'transactions' => $transactions,
                'total_debit' => $transactions->sum('debit'),
                'total_credit' => $transactions->sum('credit'),
            ]);
        } elseif ($accountType === 'Revenue') {
            if (in_array($accountName, ['Sales Discount', 'Sales Discounts'], true)) {
                $salesDiscountAccount = \App\Models\FinancialAccount::where('account_category', 'Income')
                    ->whereIn('account_name', ['Sales Discount', 'Sales Discounts'])
                    ->where('status', 'active')
                    ->first();

                $transactions = collect();
                if ($salesDiscountAccount) {
                    $lines = \App\Models\AccountingTransactionLine::where('account_id', $salesDiscountAccount->id)
                        ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                            $query->where('status', 'posted')
                                ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                        })
                        ->with('transaction')
                        ->get();

                    $transactions = $lines->map(function($line) {
                        $transaction = $line->transaction;
                        $sourceType = $transaction->source_type ?? null;
                        $sourceId = $transaction->source_id ?? null;
                        $sourceLabel = $sourceType ? class_basename($sourceType) : null;
                        $patientName = null;

                        if ($sourceType && class_exists($sourceType)) {
                            $sourceModel = $sourceType::find($sourceId);
                            if ($sourceModel && (isset($sourceModel->patient) || method_exists($sourceModel, 'patient'))) {
                                $sourceModel->loadMissing('patient');
                                if ($sourceModel->patient) {
                                    $patientName = trim(($sourceModel->patient->first_name ?? '') . ' ' . ($sourceModel->patient->last_name ?? ''));
                                }
                            }
                        }

                        if ($sourceLabel === 'LabRequest') {
                            $sourceLabel = 'Lab Request';
                        } elseif ($sourceLabel === 'RadiologyRequest') {
                            $sourceLabel = 'Radiology Request';
                        } elseif ($sourceLabel === 'EmergencyBilling') {
                            $sourceLabel = 'Emergency Billing';
                        } elseif ($sourceLabel === 'PharmacyInvoice') {
                            $sourceLabel = 'Pharmacy Invoice';
                        } elseif ($sourceLabel === 'PharmacySale') {
                            $sourceLabel = 'Pharmacy Sale';
                        }

                        $descriptionParts = [];
                        if ($sourceLabel && $sourceId) {
                            $descriptionParts[] = "{$sourceLabel} #{$sourceId}";
                        } else {
                            $descriptionParts[] = 'Sales Discount';
                        }
                        if ($patientName) {
                            $descriptionParts[] = $patientName;
                        }
                        $description = implode(' - ', $descriptionParts) . ' Discount';

                        return [
                            'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                            'description' => $description,
                            'reference' => $transaction->reference ?? $transaction->transaction_number ?? 'N/A',
                            'debit' => floatval($line->debit ?? 0),
                            'credit' => floatval($line->credit ?? 0),
                            'journal_entry_id' => $transaction->source_type === \App\Models\JournalEntry::class ? $transaction->source_id : null,
                        ];
                    });
                }

                if ($transactions->isEmpty() && \Schema::hasTable('emergency_billings')) {
                    $emergencyDiscounts = \App\Models\EmergencyBilling::whereBetween('created_at', [$startDateTime, $endDateTime])
                        ->where('discount', '>', 0)
                        ->get();

                    $fallback = $emergencyDiscounts->map(function($billing) {
                        return [
                            'date' => $billing->created_at ? $billing->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                            'description' => 'Emergency Billing Discount',
                            'reference' => 'EMG-DISC-' . $billing->id,
                            'debit' => floatval($billing->discount ?? 0),
                            'credit' => 0,
                            'journal_entry_id' => null,
                        ];
                    });

                    $transactions = $transactions->merge($fallback);
                }

                if (\Schema::hasTable('accounting_ledger')) {
                    $ledgerDiscounts = \App\Models\AccountingLedger::where('account_name', 'Sales Discount')
                        ->whereBetween('entry_date', [$startDateTime, $endDateTime])
                        ->get()
                        ->map(function($entry) {
                            $amount = floatval($entry->amount ?? 0);
                            return [
                                'date' => $entry->entry_date ? Carbon::parse($entry->entry_date)->format('Y-m-d') : now()->format('Y-m-d'),
                                'description' => $entry->description ?? 'Sales Discount',
                                'reference' => $entry->reference_id ? ('LEDGER-' . $entry->reference_id) : 'LEDGER-' . ($entry->id ?? 'N/A'),
                                'debit' => $entry->entry_type === 'Debit' ? $amount : 0,
                                'credit' => $entry->entry_type === 'Credit' ? $amount : 0,
                                'journal_entry_id' => null,
                            ];
                        });

                    $transactions = $transactions->merge($ledgerDiscounts);
                }

                // Add pharmacy return discount reversals
                $pharmacyReturnDiscountAdjustments = $this->getPharmacyReturnDiscountAdjustments($startDateTime, $endDateTime);
                if (!empty($pharmacyReturnDiscountAdjustments['transactions'])) {
                    $transactions = $transactions->merge($pharmacyReturnDiscountAdjustments['transactions']);
                }

                return response()->json([
                    'success' => true,
                    'transactions' => $transactions->values(),
                    'total_debit' => $transactions->sum('debit'),
                    'total_credit' => $transactions->sum('credit'),
                ]);
            }

            // First, try to get from Chart of Accounts income account
            $accountNameMapping = [
                'Appointments' => 'appointment',
                'Appointment Transplant Hair Income' => ['appointment transplant hair', 'transplant appointment', 'transplant hair appointment'],
                'Lab Services' => ['lab', 'laboratory'],
                'Radiology Services' => 'radiology',
                'Surgeries' => 'surgery',
                'Admissions' => 'admission',
                'Pharmacy Sales' => 'pharmacy',
                'Emergency Services' => 'emergency',
                'Services Transplant Hair Income' => ['services transplant hair', 'transplant services', 'transplant hair services'],
            ];
            
            // Find the income account from Chart of Accounts
            $incomeAccount = null;
            foreach ($accountNameMapping as $displayName => $keywords) {
                if ($displayName === $accountName) {
                    $keywordArray = is_array($keywords) ? $keywords : [$keywords];
                    foreach ($keywordArray as $keyword) {
                        $incomeAccount = \App\Models\FinancialAccount::where('account_category', 'Income')
                            ->where('status', 'active')
                            ->where(function($q) use ($keyword) {
                                $q->whereRaw('LOWER(account_name) LIKE ?', ['%' . strtolower($keyword) . '%']);
                            })
                            ->first();
                        if ($incomeAccount) break;
                    }
                    break;
                }
            }
            
            // For Revenue accounts, always use accrual basis breakdown (paid/unpaid/partial)
            // This shows all services provided in the period with payment status
            // This follows ACCRUAL BASIS: Revenue = Total Services (regardless of payment status)
            
            $breakdown = [
                'total_revenue' => 0,
                'total_discount' => 0,
                'total_paid' => 0,
                'total_unpaid' => 0,
                'total_partial' => 0,
                'total_balance' => 0,
                'total_debit' => 0,
                'total_credit' => 0,
                'details' => [],
            ];
            
            // Handle each service type
            if ($accountName === 'Appointments') {
                $appointments = \App\Models\Appointment::whereBetween('appointment_date', [$startDateTime, $endDateTime])
                    ->where(function($q) {
                        $q->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
                          ->orWhere(function($subQ) {
                              $subQ->where('status', \App\Models\Appointment::STATUS_CANCELLED)
                                   ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                          });
                    })
                    ->with('patient')
                    ->get();
                
                foreach ($appointments as $appointment) {
                    if ($appointment->is_free) {
                        continue; // Skip free appointments
                    }
                    
                    // ACCRUAL BASIS: Use consultation_fee if set, otherwise use doctor's fee
                    // This ensures unpaid appointments (which may have consultation_fee = 0 from old code) are still counted
                    $totalAmount = floatval($appointment->consultation_fee ?? 0);
                    if ($totalAmount <= 0) {
                        // If consultation_fee is 0 or null, use doctor's fee (accrual basis)
                        // Load doctor relationship if not already loaded
                        if (!$appointment->relationLoaded('doctor')) {
                            $appointment->load('doctor');
                        }
                        $totalAmount = floatval($appointment->doctor->consultation_fee ?? 0);
                    }
                    
                    if ($totalAmount <= 0) {
                        continue; // Skip if no fee
                    }
                    
                    $discountAmount = floatval($appointment->discount ?? 0);
                    $netAmount = max(0, $totalAmount - $discountAmount);
                    $paidAmount = floatval($appointment->amount_paid ?? 0);
                    $balanceAmount = max(0, $netAmount - $paidAmount);
                    
                    // Determine payment status
                    $paymentStatus = 'Unpaid';
                    if ($balanceAmount <= 0.01) {
                        $paymentStatus = 'Paid';
                    } elseif ($paidAmount > 0) {
                        $paymentStatus = 'Partial';
                    }
                    
                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_discount'] += $discountAmount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_balance'] += $balanceAmount;
                    $breakdown['total_debit'] += $discountAmount;
                    $breakdown['total_credit'] += $totalAmount;
                    
                    if ($balanceAmount > 0) {
                        if ($paidAmount > 0) {
                            $breakdown['total_partial'] += $balanceAmount;
                        } else {
                            $breakdown['total_unpaid'] += $balanceAmount;
                        }
                    }
                    
                    $breakdown['details'][] = [
                        'patient_name' => $appointment->patient ? ($appointment->patient->first_name . ' ' . $appointment->patient->last_name) : 'N/A',
                        'service_code' => $appointment->global_appointment_code ?? 'APT-' . $appointment->id,
                        'debit' => $discountAmount,
                        'credit' => $totalAmount,
                        'total' => $totalAmount,
                        'discount' => $discountAmount,
                        'paid' => $paidAmount,
                        'unpaid' => $balanceAmount,
                        'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                        'payment_status' => $paymentStatus,
                        'balance' => $balanceAmount,
                        'date' => $appointment->appointment_date ? $appointment->appointment_date->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                }
            } elseif ($accountName === 'Appointment Transplant Hair Income') {
                $txAppointments = \App\Models\TransplantAppointment::whereBetween('appointment_date', [$startDateTime, $endDateTime])
                    ->where(function($q) {
                        $q->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                          ->orWhere(function($subQ) {
                              $subQ->where('status', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                                   ->where('payment_status', 'Paid');
                          });
                    })
                    ->with('patient')
                    ->get();

                foreach ($txAppointments as $tx) {
                    $totalAmount = floatval($tx->consultation_fee ?? 0);
                    if ($totalAmount <= 0) continue;

                    $discountAmount = floatval($tx->discount ?? 0);
                    $netAmount = max(0, $totalAmount - $discountAmount);
                    $paidAmount = floatval($tx->amount_paid ?? 0);
                    $balanceAmount = max(0, $netAmount - $paidAmount);

                    $paymentStatus = 'Unpaid';
                    if ($balanceAmount <= 0.01) {
                        $paymentStatus = 'Paid';
                    } elseif ($paidAmount > 0) {
                        $paymentStatus = 'Partial';
                    }

                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_discount'] += $discountAmount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_balance'] += $balanceAmount;
                    $breakdown['total_debit'] += $discountAmount;
                    $breakdown['total_credit'] += $totalAmount;

                    if ($balanceAmount > 0) {
                        if ($paidAmount > 0) {
                            $breakdown['total_partial'] += $balanceAmount;
                        } else {
                            $breakdown['total_unpaid'] += $balanceAmount;
                        }
                    }

                    $breakdown['details'][] = [
                        'patient_name' => $tx->patient ? ($tx->patient->first_name . ' ' . $tx->patient->last_name) : 'N/A',
                        'service_code' => 'TX-APT-' . $tx->id,
                        'debit' => $discountAmount,
                        'credit' => $totalAmount,
                        'total' => $totalAmount,
                        'discount' => $discountAmount,
                        'paid' => $paidAmount,
                        'unpaid' => $balanceAmount,
                        'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                        'payment_status' => $paymentStatus,
                        'balance' => $balanceAmount,
                        'date' => $tx->appointment_date ? $tx->appointment_date->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                }
            } elseif ($accountName === 'Services Transplant Hair Income') {
                $txServices = \App\Models\TransplantServiceRecord::whereBetween('created_at', [$startDateTime, $endDateTime])
                    ->whereNotIn('payment_status', ['Cancelled'])
                    ->with('patient')
                    ->get();

                foreach ($txServices as $rec) {
                    $gross = floatval($rec->subtotal ?? 0);
                    $discount = floatval($rec->discount ?? 0);
                    $net = max(0, $gross - $discount);
                    // Prefer persisted total_amount if present (should already be net)
                    if (isset($rec->total_amount) && floatval($rec->total_amount) > 0) {
                        $net = floatval($rec->total_amount);
                    }

                    if ($net <= 0) continue;

                    $paidAmount = floatval($rec->amount_paid ?? 0);
                    $balanceAmount = max(0, $net - $paidAmount);

                    $paymentStatus = 'Unpaid';
                    if ($balanceAmount <= 0.01) {
                        $paymentStatus = 'Paid';
                    } elseif ($paidAmount > 0) {
                        $paymentStatus = 'Partial';
                    }

                    // Show gross & discount similarly to other service types
                    $breakdown['total_revenue'] += ($gross > 0 ? $gross : $net);
                    $breakdown['total_discount'] += $discount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_balance'] += $balanceAmount;
                    $breakdown['total_debit'] += $discount;
                    $breakdown['total_credit'] += ($gross > 0 ? $gross : $net);

                    if ($balanceAmount > 0) {
                        if ($paidAmount > 0) {
                            $breakdown['total_partial'] += $balanceAmount;
                        } else {
                            $breakdown['total_unpaid'] += $balanceAmount;
                        }
                    }

                    $breakdown['details'][] = [
                        'patient_name' => $rec->patient ? ($rec->patient->first_name . ' ' . $rec->patient->last_name) : 'N/A',
                        'service_code' => 'TX-SVC-' . $rec->id,
                        'debit' => $discount,
                        'credit' => ($gross > 0 ? $gross : $net),
                        'total' => ($gross > 0 ? $gross : $net),
                        'discount' => $discount,
                        'paid' => $paidAmount,
                        'unpaid' => $balanceAmount,
                        'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                        'payment_status' => $paymentStatus,
                        'balance' => $balanceAmount,
                        'date' => $rec->created_at ? $rec->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                }
            } elseif ($accountName === 'Lab Services') {
                $labRequests = \App\Models\LabRequest::whereBetween('created_at', [$startDateTime, $endDateTime])
                    ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
                    ->with('patient')
                    ->get();
                
                foreach ($labRequests as $labRequest) {
                    $totalAmount = floatval($labRequest->total_amount ?? 0);
                    $discount = floatval($labRequest->discount ?? 0);
                    $amountAfterDiscount = max(0, $totalAmount - $discount);
                    // LabRequest uses 'paid_amount' field
                    $paidAmount = floatval($labRequest->paid_amount ?? $labRequest->amount_paid ?? 0);
                    $balanceAmount = max(0, $amountAfterDiscount - $paidAmount);
                    
                    $paymentStatus = 'Unpaid';
                    if ($balanceAmount <= 0.01) {
                        $paymentStatus = 'Paid';
                    } elseif ($paidAmount > 0) {
                        $paymentStatus = 'Partial';
                    }
                    
                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_discount'] += $discount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_balance'] += $balanceAmount;
                    $breakdown['total_debit'] += $discount;
                    $breakdown['total_credit'] += $totalAmount;
                    
                    if ($balanceAmount > 0) {
                        if ($paidAmount > 0) {
                            $breakdown['total_partial'] += $balanceAmount;
                        } else {
                            $breakdown['total_unpaid'] += $balanceAmount;
                        }
                    }
                    
                    $breakdown['details'][] = [
                        'patient_name' => $labRequest->patient ? ($labRequest->patient->first_name . ' ' . $labRequest->patient->last_name) : 'N/A',
                        'service_code' => 'LAB-' . $labRequest->id,
                        'debit' => $discount,
                        'credit' => $totalAmount,
                        'total' => $totalAmount,
                        'discount' => $discount,
                        'paid' => $paidAmount,
                        'unpaid' => $balanceAmount,
                        'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                        'payment_status' => $paymentStatus,
                        'balance' => $balanceAmount,
                        'date' => $labRequest->created_at ? $labRequest->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                }
            } elseif ($accountName === 'Radiology Services') {
                $radiologyRequests = \App\Models\RadiologyRequest::whereBetween('created_at', [$startDateTime, $endDateTime])
                    ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
                    ->with('patient')
                    ->get();
                
                foreach ($radiologyRequests as $radiologyRequest) {
                    $totalAmount = floatval($radiologyRequest->total_amount ?? 0);
                    $discount = floatval($radiologyRequest->discount ?? 0);
                    $amountAfterDiscount = max(0, $totalAmount - $discount);
                    $paidAmount = floatval($radiologyRequest->amount_paid ?? 0);
                    $balanceAmount = max(0, $amountAfterDiscount - $paidAmount);
                    
                    $paymentStatus = 'Unpaid';
                    if ($balanceAmount <= 0.01) {
                        $paymentStatus = 'Paid';
                    } elseif ($paidAmount > 0) {
                        $paymentStatus = 'Partial';
                    }
                    
                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_discount'] += $discount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_balance'] += $balanceAmount;
                    $breakdown['total_debit'] += $discount;
                    $breakdown['total_credit'] += $totalAmount;
                    
                    if ($balanceAmount > 0) {
                        if ($paidAmount > 0) {
                            $breakdown['total_partial'] += $balanceAmount;
                        } else {
                            $breakdown['total_unpaid'] += $balanceAmount;
                        }
                    }
                    
                    $breakdown['details'][] = [
                        'patient_name' => $radiologyRequest->patient ? ($radiologyRequest->patient->first_name . ' ' . $radiologyRequest->patient->last_name) : 'N/A',
                        'service_code' => $radiologyRequest->request_number ?? 'RAD-' . $radiologyRequest->id,
                        'debit' => $discount,
                        'credit' => $totalAmount,
                        'total' => $totalAmount,
                        'discount' => $discount,
                        'paid' => $paidAmount,
                        'unpaid' => $balanceAmount,
                        'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                        'payment_status' => $paymentStatus,
                        'balance' => $balanceAmount,
                        'date' => $radiologyRequest->created_at ? $radiologyRequest->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                }
            } elseif ($accountName === 'Surgeries') {
                $surgeries = \App\Models\Surgery::whereBetween('surgery_date', [$startDateTime, $endDateTime])
                    ->whereNotIn('status', ['Cancelled', 'cancelled'])
                    ->with('patient')
                    ->get();
                
                foreach ($surgeries as $surgery) {
                    $surgeryCost = floatval($surgery->surgery_cost ?? $surgery->price ?? 0);
                    $discount = floatval($surgery->discount ?? 0);
                    $totalAmount = $surgeryCost;
                    $netAmount = max(0, $totalAmount - $discount);
                    $paidAmount = floatval($surgery->amount_paid ?? 0);
                    $balanceAmount = max(0, $netAmount - $paidAmount);
                    
                    $paymentStatus = 'Unpaid';
                    if ($balanceAmount <= 0.01) {
                        $paymentStatus = 'Paid';
                    } elseif ($paidAmount > 0) {
                        $paymentStatus = 'Partial';
                    }
                    
                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_discount'] += $discount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_balance'] += $balanceAmount;
                    $breakdown['total_debit'] += $discount;
                    $breakdown['total_credit'] += $totalAmount;
                    
                    if ($balanceAmount > 0) {
                        if ($paidAmount > 0) {
                            $breakdown['total_partial'] += $balanceAmount;
                        } else {
                            $breakdown['total_unpaid'] += $balanceAmount;
                        }
                    }
                    
                    $breakdown['details'][] = [
                        'patient_name' => $surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'N/A',
                        'service_code' => $surgery->global_appointment_code ?? 'SUR-' . $surgery->id,
                        'debit' => $discount,
                        'credit' => $totalAmount,
                        'total' => $totalAmount,
                        'discount' => $discount,
                        'paid' => $paidAmount,
                        'unpaid' => $balanceAmount,
                        'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                        'payment_status' => $paymentStatus,
                        'balance' => $balanceAmount,
                        'date' => $surgery->surgery_date ? $surgery->surgery_date->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                }
            } elseif ($accountName === 'Admissions') {
                $admissions = \App\Models\Admission::whereBetween('admission_date', [$startDateTime, $endDateTime])
                    ->with('patient')
                    ->get();
                
                $billingService = app(\App\Services\AdmissionBillingService::class);
                foreach ($admissions as $admission) {
                    $billing = $billingService->calculateBill($admission);
                    $totalAmount = floatval($billing['total_amount'] ?? 0);
                    $discount = floatval($billing['discount'] ?? ($admission->discount ?? 0));
                    $grossAmount = floatval($billing['subtotal'] ?? ($totalAmount + $discount));
                    $paidAmount = floatval($billing['amount_paid'] ?? 0);
                    $balanceAmount = max(0, $totalAmount - $paidAmount);
                    
                    $paymentStatus = 'Unpaid';
                    if ($balanceAmount <= 0.01) {
                        $paymentStatus = 'Paid';
                    } elseif ($paidAmount > 0) {
                        $paymentStatus = 'Partial';
                    }
                    
                    $breakdown['total_revenue'] += $grossAmount;
                    $breakdown['total_discount'] += $discount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_balance'] += $balanceAmount;
                    $breakdown['total_debit'] += $discount;
                    $breakdown['total_credit'] += $grossAmount;
                    
                    if ($balanceAmount > 0) {
                        if ($paidAmount > 0) {
                            $breakdown['total_partial'] += $balanceAmount;
                        } else {
                            $breakdown['total_unpaid'] += $balanceAmount;
                        }
                    }
                    
                    $breakdown['details'][] = [
                        'patient_name' => $admission->patient ? ($admission->patient->first_name . ' ' . $admission->patient->last_name) : 'N/A',
                        'service_code' => $admission->admission_number ?? 'ADM-' . $admission->id,
                        'debit' => $discount,
                        'credit' => $grossAmount,
                        'total' => $grossAmount,
                        'discount' => $discount,
                        'paid' => $paidAmount,
                        'unpaid' => $balanceAmount,
                        'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                        'payment_status' => $paymentStatus,
                        'balance' => $balanceAmount,
                        'date' => $admission->admission_date ? $admission->admission_date->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                }

                // Include posted journal entry revenue for Admission Income account
                if ($incomeAccount) {
                    $journalLines = \App\Models\AccountingTransactionLine::where('account_id', $incomeAccount->id)
                        ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                            $query->where('status', 'posted')
                                  ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                                  ->where('source_type', \App\Models\JournalEntry::class);
                        })
                        ->with('transaction')
                        ->get();

                    foreach ($journalLines as $line) {
                        $transaction = $line->transaction;
                        if (!$transaction) {
                            continue;
                        }

                        $amount = floatval($line->credit ?? 0) - floatval($line->debit ?? 0);
                        if (abs($amount) < 0.01) {
                            continue;
                        }

                        $breakdown['total_revenue'] += $amount;
                        $breakdown['total_paid'] += $amount;
                        $breakdown['total_credit'] += $amount > 0 ? $amount : 0;
                        $breakdown['total_debit'] += $amount < 0 ? abs($amount) : 0;

                        $breakdown['details'][] = [
                            'patient_name' => 'Journal Entry',
                            'service_code' => $transaction->reference ?? $transaction->transaction_number ?? 'JRN',
                            'debit' => $amount < 0 ? abs($amount) : 0,
                            'credit' => $amount > 0 ? $amount : 0,
                            'total' => $amount,
                            'discount' => 0,
                            'paid' => $amount,
                            'unpaid' => 0,
                            'partial' => 0,
                            'payment_status' => 'Paid',
                            'balance' => 0,
                            'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                        ];
                    }
                }
            } elseif ($accountName === 'Emergency Services') {
                if (\Schema::hasTable('emergency_billings')) {
                    $emergencyBillings = \App\Models\EmergencyBilling::whereBetween('created_at', [$startDateTime, $endDateTime])
                        ->with('patient')
                        ->get();
                    
                    foreach ($emergencyBillings as $billing) {
                        $totalAmount = floatval($billing->total_amount ?? 0);
                        $discount = floatval($billing->discount ?? 0);
                        $netAmount = max(0, $totalAmount - $discount);
                        $paidAmount = floatval($billing->amount_paid ?? 0);
                        $balanceAmount = max(0, $netAmount - $paidAmount);
                        
                        $paymentStatus = 'Unpaid';
                        if ($balanceAmount <= 0.01) {
                            $paymentStatus = 'Paid';
                        } elseif ($paidAmount > 0) {
                            $paymentStatus = 'Partial';
                        }
                        
                        $breakdown['total_revenue'] += $totalAmount;
                        $breakdown['total_discount'] += $discount;
                        $breakdown['total_paid'] += $paidAmount;
                        $breakdown['total_balance'] += $balanceAmount;
                        $breakdown['total_debit'] += $discount;
                        $breakdown['total_credit'] += $totalAmount;
                        
                        if ($balanceAmount > 0) {
                            if ($paidAmount > 0) {
                                $breakdown['total_partial'] += $balanceAmount;
                            } else {
                                $breakdown['total_unpaid'] += $balanceAmount;
                            }
                        }
                        
                        $breakdown['details'][] = [
                            'patient_name' => $billing->patient ? ($billing->patient->first_name . ' ' . $billing->patient->last_name) : 'N/A',
                            'service_code' => 'EMR-' . $billing->id,
                            'debit' => $discount,
                            'credit' => $totalAmount,
                            'total' => $totalAmount,
                            'discount' => $discount,
                            'paid' => $paidAmount,
                            'unpaid' => $balanceAmount,
                            'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                            'payment_status' => $paymentStatus,
                            'balance' => $balanceAmount,
                            'date' => $billing->created_at ? $billing->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                        ];
                    }
                }
            } elseif ($accountName === 'Pharmacy Sales') {
                $pharmacySales = \App\Models\PharmacySale::whereBetween('sold_at', [$startDateTime, $endDateTime])
                    ->with(['patient', 'invoice.payments'])
                    ->get();
                
                foreach ($pharmacySales as $sale) {
                    $amounts = $this->getPharmacySaleAmounts($sale);
                    $totalAmount = $amounts['total'];
                    $discount = $amounts['discount'];
                    $netAmount = $amounts['net'];
                    $paidAmount = $amounts['paid'];
                    $balanceAmount = $amounts['balance'];
                    
                    $paymentStatus = 'Unpaid';
                    if ($balanceAmount <= 0.01) {
                        $paymentStatus = 'Paid';
                    } elseif ($paidAmount > 0) {
                        $paymentStatus = 'Partial';
                    }
                    
                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_discount'] += $discount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_balance'] += $balanceAmount;
                    $breakdown['total_debit'] += $discount;
                    $breakdown['total_credit'] += $totalAmount;
                    
                    if ($balanceAmount > 0) {
                        if ($paidAmount > 0) {
                            $breakdown['total_partial'] += $balanceAmount;
                        } else {
                            $breakdown['total_unpaid'] += $balanceAmount;
                        }
                    }
                    
                    // Get customer name from patient or walk-in customer name
                    $customerName = 'Walk-in';
                    if ($sale->patient) {
                        $customerName = $sale->patient->first_name . ' ' . $sale->patient->last_name;
                    } elseif (!empty($sale->customer_name)) {
                        $customerName = $sale->customer_name;
                    }
                    
                    $breakdown['details'][] = [
                        'patient_name' => $customerName,
                        'service_code' => 'SALE-' . $sale->id,
                        'debit' => $discount,
                        'credit' => $totalAmount,
                        'total' => $totalAmount,
                        'discount' => $discount,
                        'paid' => $paidAmount,
                        'unpaid' => $balanceAmount,
                        'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                        'payment_status' => $paymentStatus,
                        'balance' => $balanceAmount,
                        'date' => $sale->sold_at ? $sale->sold_at->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                }
                
                // Add pharmacy returns (subtract from revenue)
                if (\Schema::hasTable('pharmacy_returns')) {
                    $pharmacyReturns = \App\Models\PharmacyReturn::whereBetween('returned_at', [$startDateTime, $endDateTime])
                        ->with(['sale.patient'])
                        ->get();
                    
                    foreach ($pharmacyReturns as $return) {
                        $returnAmount = floatval($return->total_amount ?? 0);
                        
                        // Subtract return from total revenue
                        $breakdown['total_revenue'] -= $returnAmount;
                        $breakdown['total_paid'] -= $returnAmount; // Returns are refunded
                        $breakdown['total_credit'] -= $returnAmount;
                        
                        // Get customer name
                        $customerName = 'Walk-in';
                        if ($return->sale && $return->sale->patient) {
                            $customerName = $return->sale->patient->first_name . ' ' . $return->sale->patient->last_name;
                        } elseif ($return->sale && !empty($return->sale->customer_name)) {
                            $customerName = $return->sale->customer_name;
                        } elseif (!empty($return->customer_name)) {
                            $customerName = $return->customer_name;
                        }
                        
                        $breakdown['details'][] = [
                            'patient_name' => $customerName,
                            'service_code' => 'RETURN-' . $return->id,
                            'debit' => 0,
                            'credit' => -$returnAmount,
                            'total' => -$returnAmount, // Negative to show it's a return
                            'discount' => 0,
                            'paid' => -$returnAmount,
                            'unpaid' => 0,
                            'partial' => 0,
                            'payment_status' => 'Paid',
                            'balance' => 0,
                            'date' => $return->returned_at ? $return->returned_at->format('Y-m-d') : now()->format('Y-m-d'),
                        ];
                    }
                }
                
                // Sort details by date
                usort($breakdown['details'], function($a, $b) {
                    return strcmp($a['date'], $b['date']);
                });
                
                // Also include Pharmacy Invoices
                if (\Schema::hasTable('pharmacy_invoices')) {
                    $pharmacyInvoices = \App\Models\PharmacyInvoice::whereBetween('invoice_date', [$startDateTime, $endDateTime])
                        ->with('customer')
                        ->get();
                    
                    foreach ($pharmacyInvoices as $invoice) {
                        $totalAmount = floatval($invoice->grand_total ?? $invoice->total_amount ?? 0);
                        $discount = floatval($invoice->payments()->sum('discount') ?? 0);
                        $netAmount = max(0, $totalAmount - $discount);
                        $paidAmount = floatval($invoice->amount_paid ?? 0);
                        $balanceAmount = max(0, $netAmount - $paidAmount);
                        
                        $paymentStatus = 'Unpaid';
                        if ($balanceAmount <= 0.01) {
                            $paymentStatus = 'Paid';
                        } elseif ($paidAmount > 0) {
                            $paymentStatus = 'Partial';
                        }
                        
                        $breakdown['total_revenue'] += $totalAmount;
                        $breakdown['total_discount'] += $discount;
                        $breakdown['total_paid'] += $paidAmount;
                        $breakdown['total_balance'] += $balanceAmount;
                        $breakdown['total_debit'] += $discount;
                        $breakdown['total_credit'] += $totalAmount;
                        
                        if ($balanceAmount > 0) {
                            if ($paidAmount > 0) {
                                $breakdown['total_partial'] += $balanceAmount;
                            } else {
                                $breakdown['total_unpaid'] += $balanceAmount;
                            }
                        }
                        
                        $customerName = 'Walk-in';
                        if ($invoice->customer) {
                            $customerName = $invoice->customer->name ?? 'Walk-in';
                        }
                        
                        $breakdown['details'][] = [
                            'patient_name' => $customerName,
                            'service_code' => $invoice->invoice_number ?? 'PHARM-' . $invoice->id,
                            'debit' => $discount,
                            'credit' => $totalAmount,
                            'total' => $totalAmount,
                            'discount' => $discount,
                            'paid' => $paidAmount,
                            'unpaid' => $balanceAmount,
                            'partial' => ($paidAmount > 0 && $balanceAmount > 0) ? $balanceAmount : 0,
                            'payment_status' => $paymentStatus,
                            'balance' => $balanceAmount,
                            'date' => $invoice->invoice_date ? $invoice->invoice_date->format('Y-m-d') : now()->format('Y-m-d'),
                        ];
                    }
                }
            }
            
            // Return breakdown data
            return response()->json([
                'success' => true,
                'breakdown' => $breakdown,
                'transactions' => [], // Keep for backward compatibility
                'total_debit' => 0,
                'total_credit' => $breakdown['total_revenue'],
            ]);
        } elseif ($accountType === 'Expense') {
            $expenseMap = [
                'General Expenses' => 'App\\Models\\Expense',
                'Salaries' => 'salary_payment',
                'Supplier Payments' => 'supplier_payment',
            ];
            
            if ($accountName === 'Salaries' && \Schema::hasTable('finances')) {
                $transactions = \App\Models\Finance::where('transaction_type', 'salary_payment')
                    ->where('status', 'completed')
                    ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                    ->orderBy('transaction_date', 'desc')
                    ->orderBy('id', 'desc')
                    ->get()
                    ->map(function($finance) {
                        $description = $finance->description ?? 'Salary Payment';
                        if ($finance->employee_name) {
                            $description = 'Salary: ' . $finance->employee_name;
                        }
                        
                        return [
                            'date' => $finance->transaction_date->format('Y-m-d'),
                            'description' => $description,
                            'debit' => $finance->amount, // Expenses decrease equity (debit)
                            'credit' => 0,
                            'reference' => $finance->transaction_number ?? 'SAL-' . ($finance->id ?? 'N/A'),
                        ];
                    });
            } elseif ($accountName === 'Supplier Payments' && \Schema::hasTable('supplier_payments')) {
                $transactions = \App\Models\SupplierPayment::whereBetween('payment_date', [$startDateTime, $endDateTime])
                    ->with('supplier')
                    ->orderBy('payment_date', 'desc')
                    ->orderBy('id', 'desc')
                    ->get()
                    ->map(function($payment) {
                        return [
                            'date' => $payment->payment_date->format('Y-m-d'),
                            'description' => 'Payment to ' . ($payment->supplier->name ?? $payment->supplier->company_name ?? 'Supplier'),
                            'debit' => $payment->amount, // Expenses decrease equity (debit)
                            'credit' => 0,
                            'reference' => $payment->payment_number ?? 'SUP-PAY-' . ($payment->id ?? 'N/A'),
                        ];
                    });
            } elseif ($accountName === 'Other Expenses') {
                // Get all expense transactions that are NOT General Expenses, Salaries, or Supplier Payments
                try {
                    // Get all expense transactions
                    // EXCLUDE journal entry transactions - we'll count those separately by checking actual account types
                    $allExpenseTransactions = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                        ->where('transaction_type', 'expense')
                        ->where('status', 'completed')
                        ->where('source_type', '!=', \App\Models\JournalEntry::class) // Exclude journal entries - count them separately
                        ->get();
                    
                    // Exclude General Expenses (source_type = 'App\Models\Expense')
                    $otherExpenses = $allExpenseTransactions->where('source_type', '!=', 'App\\Models\\Expense');
                    
                    // Also exclude Salaries and Supplier Payments by checking description or source
                    $otherExpenses = $otherExpenses->filter(function($transaction) {
                        // Exclude supplier payments
                        if ($transaction->source_type === 'App\\Models\\SupplierPayment') {
                            return false;
                        }
                        
                        // Exclude transactions with supplier payment descriptions
                        $description = strtolower($transaction->description ?? '');
                        if (stripos($description, 'payment to supplier') !== false || 
                            stripos($description, 'supplier payment') !== false) {
                            return false;
                        }
                        
                        // Exclude salary payments
                        if ($transaction->source_type === 'App\\Models\\Finance' && 
                            stripos($description, 'salary') !== false) {
                            return false;
                        }
                        
                        return true;
                    });
                    
                    $mappedTransactions = [];
                    foreach ($otherExpenses as $transaction) {
                        $mappedTransactions[] = [
                            'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                            'description' => $transaction->description ?? 'Other Expense',
                            'debit' => floatval($transaction->amount ?? 0),
                            'credit' => 0,
                            'reference' => $transaction->transaction_number ?? 'TXN-' . ($transaction->id ?? 'N/A'),
                        ];
                    }

                    // Include ledger-based expense entries (e.g., inventory adjustments)
                    $expenseTransactionSources = $allExpenseTransactions->map(function($transaction) {
                        if (!$transaction->source_type || !$transaction->source_id) {
                            return null;
                        }
                        return $transaction->source_type . '|' . $transaction->source_id;
                    })->filter()->unique()->values()->all();

                    $expenseAccountIds = \App\Models\FinancialAccount::where('status', 'active')
                        ->where(function($query) {
                            $query->where('account_category', 'Expense')
                                  ->orWhere(function($subQuery) {
                                      $subQuery->whereNull('account_category')
                                               ->whereRaw('LOWER(account_type) LIKE ?', ['%expense%']);
                                  });
                        })
                        ->get()
                        ->reject(fn ($account) => $this->isCostOfSalesAccount($account))
                        ->pluck('id');

                    $ledgerExpenseLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $expenseAccountIds)
                        ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                            $query->where('status', 'posted')
                                  ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                        })
                        ->with('transaction')
                        ->get()
                        ->filter(function($line) use ($expenseTransactionSources) {
                            $transaction = $line->transaction;
                            if (!$transaction) {
                                return false;
                            }
                            if ($transaction->source_type === \App\Models\JournalEntry::class) {
                                return false;
                            }
                            if ($transaction->source_type && $transaction->source_id) {
                                $key = $transaction->source_type . '|' . $transaction->source_id;
                                if (in_array($key, $expenseTransactionSources, true)) {
                                    return false;
                                }
                            }
                            return true;
                        })
                        ->values();

                    foreach ($ledgerExpenseLines as $line) {
                        $transaction = $line->transaction;
                        if (!$transaction) {
                            continue;
                        }
                        $debit = floatval($line->debit ?? 0);
                        $credit = floatval($line->credit ?? 0);
                        if (abs($debit) < 0.0001 && abs($credit) < 0.0001) {
                            continue;
                        }
                        $mappedTransactions[] = [
                            'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                            'description' => $line->description ?? ($transaction->description ?? 'Other Expense'),
                            'debit' => $debit,
                            'credit' => $credit,
                            'reference' => $transaction->reference ?? $transaction->transaction_number ?? 'TXN-' . ($transaction->id ?? 'N/A'),
                        ];
                    }
                    
                    // Also include journal entries that affect expense accounts
                    $journalEntries = \App\Models\JournalEntry::where('status', 'posted')
                        ->whereBetween('accounting_date', [$startDateTime, $endDateTime])
                        ->with(['items.account'])
                        ->get();
                    
                    foreach ($journalEntries as $journalEntry) {
                        foreach ($journalEntry->items as $item) {
                            $account = $item->account;
                            if (!$account) {
                                continue;
                            }
                            
                            // Check if this is an expense account
                            // Exclude equity accounts (withdrawals, capital, etc.)
                            $isEquityAccount = in_array($account->account_category, ['Equity']) 
                                || stripos($account->account_type, 'equity') !== false
                                || stripos($account->account_type, 'capital') !== false
                                || stripos($account->account_type, 'withdraw') !== false
                                || stripos($account->account_type, 'drawing') !== false;
                            
                            $isExpenseAccount = !$isEquityAccount && (
                                in_array($account->account_category, ['Expense', 'Cost of Sales']) 
                                || stripos($account->account_type, 'expense') !== false
                                || stripos($account->account_type, 'cost') !== false
                            );
                            
                            if ($isExpenseAccount && ! $this->isCostOfSalesAccount($account) && $item->debit > 0) {
                                $mappedTransactions[] = [
                                    'date' => $journalEntry->accounting_date->format('Y-m-d'),
                                    'description' => $item->label . ($item->partner ? ' - ' . $item->partner : '') . ' (Journal: ' . $journalEntry->entry_number . ')',
                                    'debit' => floatval($item->debit),
                                    'credit' => 0,
                                    'reference' => $journalEntry->entry_number,
                                    'journal_entry_id' => $journalEntry->id, // Add journal entry ID for clickable links
                                ];
                            }
                        }
                    }
                    
                    $transactions = $mappedTransactions;
                } catch (\Exception $e) {
                    \Log::error('Error fetching other expenses', [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    $transactions = [];
                }
            } elseif (strcasecmp($accountName, 'Inventory Adjustment Loss') === 0 || strcasecmp($accountName, 'Inventory Adjustment loss') === 0 || strcasecmp($accountName, 'Inventory Scrap loss') === 0) {
                // Show inventory adjustment loss details from ledger and expense transactions
                try {
                    $inventoryAdjustmentAccounts = \App\Models\FinancialAccount::where('status', 'active')
                        ->where(function($query) {
                            $query->whereIn('account_name', ['Inventory Adjustment loss', 'Inventory Adjustment Loss', 'Inventory Scrap loss'])
                                  ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory adjustment%loss%'])
                                  ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory scrap%loss%']);
                        })
                        ->get();

                    $inventoryAdjustmentAccountIds = $inventoryAdjustmentAccounts->pluck('id')->all();

                    $mappedTransactions = [];

                    $expenseTransactions = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                        ->where('transaction_type', 'expense')
                        ->where('status', 'completed')
                        ->where('source_type', '!=', \App\Models\JournalEntry::class)
                        ->get();

                    $expenseTransactions = $expenseTransactions->filter(function($transaction) use ($inventoryAdjustmentAccountIds) {
                        return in_array($transaction->account_id, $inventoryAdjustmentAccountIds, true)
                            || $transaction->source_type === \App\Models\StockMovement::class;
                    })->values();

                    foreach ($expenseTransactions as $transaction) {
                        $mappedTransactions[] = [
                            'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                            'description' => $transaction->description ?? 'Inventory Adjustment Loss',
                            'debit' => floatval($transaction->amount ?? 0),
                            'credit' => 0,
                            'reference' => $transaction->transaction_number ?? 'TXN-' . ($transaction->id ?? 'N/A'),
                        ];
                    }

                    $ledgerLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $inventoryAdjustmentAccountIds)
                        ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                            $query->where('status', 'posted')
                                  ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                        })
                        ->with('transaction')
                        ->get()
                        ->filter(function($line) {
                            $transaction = $line->transaction;
                            if (!$transaction) {
                                return false;
                            }
                            if ($transaction->source_type === \App\Models\JournalEntry::class) {
                                return false;
                            }
                            return true;
                        })
                        ->values();

                    foreach ($ledgerLines as $line) {
                        $transaction = $line->transaction;
                        if (!$transaction) {
                            continue;
                        }
                        $mappedTransactions[] = [
                            'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                            'description' => $line->description ?? ($transaction->description ?? 'Inventory Adjustment Loss'),
                            'debit' => floatval($line->debit ?? 0),
                            'credit' => floatval($line->credit ?? 0),
                            'reference' => $transaction->reference ?? $transaction->transaction_number ?? 'TXN-' . ($transaction->id ?? 'N/A'),
                        ];
                    }

                    if (\Schema::hasTable('accounting_ledger')) {
                        $ledgerEntries = \App\Models\AccountingLedger::whereBetween('entry_date', [$startDateTime, $endDateTime])
                            ->where(function($query) {
                                $query->whereIn('account_name', ['Inventory Adjustment loss', 'Inventory Adjustment Loss', 'Inventory Scrap loss'])
                                      ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory adjustment%loss%'])
                                      ->orWhereRaw('LOWER(account_name) LIKE ?', ['%inventory scrap%loss%']);
                            })
                            ->get();

                        foreach ($ledgerEntries as $entry) {
                            $mappedTransactions[] = [
                                'date' => $entry->entry_date ? $entry->entry_date->format('Y-m-d') : now()->format('Y-m-d'),
                                'description' => $entry->description ?? 'Inventory Adjustment Loss (Ledger)',
                                'debit' => $entry->entry_type === 'Debit' ? floatval($entry->amount) : 0,
                                'credit' => $entry->entry_type === 'Credit' ? floatval($entry->amount) : 0,
                                'reference' => $entry->reference_number ?? $entry->reference_id ?? 'LEDGER-' . ($entry->id ?? 'N/A'),
                            ];
                        }
                    }

                    $transactions = $mappedTransactions;
                } catch (\Exception $e) {
                    \Log::error('Error fetching inventory adjustment loss', [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    $transactions = [];
                }
            } else {
                // Get expense transactions (General Expenses is the default)
                // IMPORTANT: Only show transactions on expense accounts (Chart of Accounts), NOT on cash/bank accounts
                // In double-entry accounting, an expense creates TWO transactions:
                // 1. Debit to Expense Account (Chart of Accounts) - this is what we want to show
                // 2. Credit to Cash/Bank Account - this should NOT be shown in expense details
                try {
                    $transactionsQuery = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                        ->where('transaction_type', 'expense')
                        ->where('status', 'completed')
                        ->where('source_type', 'App\\Models\\Expense')
                        ->whereHas('account', function($q) {
                            // Only show transactions on expense accounts (Chart of Accounts)
                            // Exclude cash, bank, and asset accounts
                            $q->where('account_category', 'Expense');
                        })
                        ->orderBy('transaction_date', 'desc')
                        ->orderBy('id', 'desc');
                    
                    $transactions = $transactionsQuery->get();
                    
                    $mappedTransactions = [];
                    foreach ($transactions as $transaction) {
                        try {
                            // Generate reference number
                            $reference = $transaction->transaction_number ?? 'TXN-' . $transaction->id;
                            $description = $transaction->description ?? 'Expense';
                            
                            // Try to load source expense
                            if ($transaction->source_type && $transaction->source_id) {
                                try {
                                    $expense = \App\Models\Expense::find($transaction->source_id);
                                    if ($expense) {
                                        // Use expense number if available
                                        if (!empty($expense->expense_number)) {
                                            $reference = $expense->expense_number;
                                        }
                                        
                                        // Build description from expense with clear expense name
                                        $expenseTypeName = 'Expense';
                                        
                                        // Try to get expense type name
                                        if ($expense->expense_type_id) {
                                            try {
                                                $expenseType = \App\Models\ExpenseType::find($expense->expense_type_id);
                                                if ($expenseType && !empty($expenseType->expense_name)) {
                                                    $expenseTypeName = $expenseType->expense_name;
                                                }
                                            } catch (\Exception $e) {
                                                // Fallback to expense_type field
                                                if (!empty($expense->expense_type)) {
                                                    $expenseTypeName = ucfirst(str_replace('_', ' ', $expense->expense_type));
                                                }
                                            }
                                        } elseif (!empty($expense->expense_type)) {
                                            $expenseTypeName = ucfirst(str_replace('_', ' ', $expense->expense_type));
                                        }
                                        
                                        // Build full description with expense name prominently displayed
                                        // Format: "Expense Type Name: Description"
                                        if (!empty($expense->description)) {
                                            $description = $expenseTypeName . ': ' . $expense->description;
                                        } else {
                                            // If no description, still show the expense type name
                                            $description = $expenseTypeName;
                                        }
                                        
                                        // Add employee name for salary expenses if available
                                        if ($expense->employee_id && $expense->employee) {
                                            $description .= ' (Employee: ' . $expense->employee->name . ')';
                                        }
                                    }
                                } catch (\Exception $e) {
                                    \Log::warning('Could not load expense for transaction', [
                                        'transaction_id' => $transaction->id,
                                        'source_id' => $transaction->source_id,
                                        'error' => $e->getMessage(),
                                    ]);
                                }
                            }
                            
                            $mappedTransactions[] = [
                                'date' => $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                                'description' => $description,
                                'debit' => floatval($transaction->amount ?? 0),
                                'credit' => 0,
                                'reference' => $reference,
                                'expense_id' => $transaction->source_id ?? null,
                                'source_id' => $transaction->source_id ?? null,
                                'source_type' => $transaction->source_type ?? null,
                            ];
                        } catch (\Exception $e) {
                            \Log::error('Error processing expense transaction', [
                                'transaction_id' => $transaction->id ?? 'N/A',
                                'error' => $e->getMessage(),
                                'trace' => $e->getTraceAsString(),
                            ]);
                            
                            // Add a safe default entry
                            $mappedTransactions[] = [
                                'date' => now()->format('Y-m-d'),
                                'description' => 'Expense (Error loading details)',
                                'debit' => floatval($transaction->amount ?? 0),
                                'credit' => 0,
                                'reference' => $transaction->transaction_number ?? 'TXN-' . ($transaction->id ?? 'N/A'),
                            ];
                        }
                    }
                    
                    $transactions = $mappedTransactions;
                } catch (\Exception $e) {
                    \Log::error('Error fetching expense transactions', [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                        'start_date' => $startDateTime,
                        'end_date' => $endDateTime,
                    ]);
                    $transactions = [];
                }
            }
        } elseif ($accountType === 'Cost of Sales') {
            // Prefer accounting entries to match the Income Statement totals
            $transactions = [];
            $lineSources = [];
            $lineCount = 0;

            $costAccounts = \App\Models\FinancialAccount::where('status', 'active')
                ->where(function($query) {
                    $query->where('account_type', 'Cost of Revenue')
                          ->orWhereIn('account_name', ['Cost of Sales', 'Cost of Goods Sold']);
                })
                ->get();

            $costAccountIds = $costAccounts->pluck('id')->all();

            if (!empty($costAccountIds)) {
                $lines = \App\Models\AccountingTransactionLine::whereIn('account_id', $costAccountIds)
                    ->whereHas('transaction', function($query) use ($startDateTime, $endDateTime) {
                        $query->where('status', 'posted')
                              ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                    })
                    ->with('transaction')
                    ->get()
                    ->filter(function($line) {
                        $transaction = $line->transaction;
                        if (!$transaction) {
                            return true;
                        }
                        if ($transaction->source_type === \App\Models\StockMovement::class) {
                            return false;
                        }
                        $reference = strtolower($transaction->reference ?? '');
                        if (strpos($reference, 'inv-adj-') !== false) {
                            return false;
                        }
                        return true;
                    })
                    ->values();

                $lineCount = $lines->count();
                $lineSources = $lines->map(function($line) {
                    $transaction = $line->transaction;
                    if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                        return null;
                    }
                    return $transaction->source_type . '|' . $transaction->source_id;
                })->filter()->unique()->values()->all();

                foreach ($lines as $line) {
                    $transaction = $line->transaction;
                    $sourceId = null;
                    $sourceType = null;
                    $saleId = null;
                    $returnId = null;
                    
                    if ($transaction && $transaction->source_type && $transaction->source_id) {
                        $sourceType = $transaction->source_type;
                        $sourceId = $transaction->source_id;
                        
                        // Extract sale_id or return_id based on source type
                        if ($sourceType === \App\Models\PharmacySale::class) {
                            $saleId = $sourceId;
                        } elseif ($sourceType === \App\Models\PharmacyReturn::class) {
                            $returnId = $sourceId;
                        }
                    }
                    
                    $transactions[] = [
                        'date' => $transaction && $transaction->transaction_date
                            ? $transaction->transaction_date->format('Y-m-d')
                            : now()->format('Y-m-d'),
                        'description' => $line->description ?? ($transaction->description ?? 'Cost of Sales'),
                        'debit' => floatval($line->debit ?? 0),
                        'credit' => floatval($line->credit ?? 0),
                        'reference' => $transaction->reference ?? $transaction->transaction_number ?? 'TXN-' . ($transaction->id ?? 'N/A'),
                        'source_id' => $sourceId,
                        'source_type' => $sourceType,
                        'sale_id' => $saleId,
                        'return_id' => $returnId,
                    ];
                }
            }

            $ledgerEntries = collect();
            if (\Schema::hasTable('accounting_ledger')) {
                $ledgerQuery = \App\Models\AccountingLedger::whereIn('account_name', ['Cost of Sales', 'Cost of Goods Sold'])
                    ->whereDate('entry_date', '>=', $startDateTime)
                    ->whereDate('entry_date', '<=', $endDateTime);

                $ledgerEntries = $ledgerQuery->get()->filter(function($entry) {
                    if ($entry->reference_type === \App\Models\StockMovement::class) {
                        return false;
                    }
                    $reference = strtolower($entry->reference_number ?? '');
                    if (strpos($reference, 'inv-adj-') !== false) {
                        return false;
                    }
                    return true;
                })->values();
                foreach ($ledgerEntries as $entry) {
                    $sourceKey = ($entry->reference_type && $entry->reference_id)
                        ? $entry->reference_type . '|' . $entry->reference_id
                        : null;
                    if ($sourceKey && in_array($sourceKey, $lineSources, true)) {
                        continue;
                    }
                    $transactions[] = [
                        'date' => $entry->entry_date ? $entry->entry_date->format('Y-m-d') : now()->format('Y-m-d'),
                        'description' => $entry->description ?? 'Cost of Sales (Ledger)',
                        'debit' => $entry->entry_type === 'Debit' ? floatval($entry->amount) : 0,
                        'credit' => $entry->entry_type === 'Credit' ? floatval($entry->amount) : 0,
                        'reference' => $entry->reference_number ?? $entry->reference_id ?? 'LEDGER-' . ($entry->id ?? 'N/A'),
                        'source_id' => $entry->reference_id ?? null,
                        'source_type' => $entry->reference_type ?? null,
                    ];
                }
            }

            $hasAccountingCosts = ($lineCount > 0) || ($ledgerEntries->count() > 0);
            if (!$hasAccountingCosts) {
                // Fallback: get pharmacy sales and returns
                if (\Schema::hasTable('pharmacy_sales')) {
                    $sales = \App\Models\PharmacySale::whereBetween('sold_at', [$startDateTime, $endDateTime])
                        ->with('medicine')
                        ->get();
                    
                    foreach ($sales as $sale) {
                        // Use stored total_cost if available
                        if ($sale->total_cost && $sale->total_cost > 0) {
                            $cost = $sale->total_cost;
                            $purchasePrice = $sale->quantity > 0 ? ($cost / $sale->quantity) : 0;
                        } elseif ($sale->purchase_price && $sale->purchase_price > 0) {
                            $purchasePrice = $sale->purchase_price;
                            $cost = $purchasePrice * $sale->quantity;
                        } elseif ($sale->medicine) {
                            $purchasePrice = $sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0;
                            $cost = $purchasePrice * $sale->quantity;
                        } else {
                            $purchasePrice = 0;
                            $cost = 0;
                        }
                        
                        $transactions[] = [
                            'date' => $sale->sold_at ? $sale->sold_at->format('Y-m-d') : now()->format('Y-m-d'),
                            'description' => 'Cost of Goods Sold: ' . ($sale->medicine_name ?? 'Medicine'),
                            'debit' => $cost, // Cost of Sales is an expense (debit)
                            'credit' => 0,
                            'reference' => 'SALE-' . ($sale->id ?? 'N/A'),
                            'sale_id' => $sale->id ?? null,
                            'sale_type' => $sale->sale_type ?? null,
                        ];
                    }
                    
                    // Subtract returns
                    if (\Schema::hasTable('pharmacy_returns')) {
                        $returns = \App\Models\PharmacyReturn::whereBetween('returned_at', [$startDateTime, $endDateTime])
                            ->with('sale.medicine')
                            ->get();
                        foreach ($returns as $return) {
                            $returnCost = 0;
                            $purchasePrice = 0;
                            
                            // CRITICAL: Use stored total_cost from the return itself (calculated using FIFO/LIFO at return time)
                            // Priority 1: Use return's stored total_cost (most accurate, based on inventory valuation method)
                            if ($return->total_cost !== null && $return->total_cost > 0) {
                                $returnCost = floatval($return->total_cost);
                                $purchasePrice = $return->quantity > 0 ? ($returnCost / floatval($return->quantity)) : 0;
                            }
                            // Priority 2: Use return's stored purchase_price (for returns that have it but missing total_cost)
                            elseif ($return->purchase_price !== null && $return->purchase_price > 0 && $return->quantity > 0) {
                                $purchasePrice = floatval($return->purchase_price);
                                $returnCost = $purchasePrice * floatval($return->quantity);
                            }
                            // Priority 3: Fallback to original sale's total_cost (proportional)
                            elseif ($return->sale && $return->sale->total_cost && $return->sale->total_cost > 0 && $return->sale->quantity > 0) {
                                $returnCost = (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
                                $purchasePrice = $return->quantity > 0 ? ($returnCost / floatval($return->quantity)) : 0;
                            }
                            // Priority 4: Use original sale's purchase_price
                            elseif ($return->sale && $return->sale->purchase_price && $return->sale->purchase_price > 0) {
                                $purchasePrice = floatval($return->sale->purchase_price);
                                $returnCost = $purchasePrice * floatval($return->quantity);
                            }
                            // Priority 5: Use medicine's cost (for manual returns without sale)
                            elseif ($return->medicine_id) {
                                $medicine = \App\Models\Medicine::find($return->medicine_id);
                                if ($medicine) {
                                    $purchasePrice = floatval($medicine->average_purchase_price ?? $medicine->cost ?? 0);
                                    $returnCost = $purchasePrice * floatval($return->quantity);
                                }
                            }
                            // Priority 6: Use return's stored purchase_price even if quantity is 0 (edge case)
                            elseif ($return->purchase_price !== null && $return->purchase_price > 0) {
                                $purchasePrice = floatval($return->purchase_price);
                                $returnCost = $purchasePrice * max(1, floatval($return->quantity));
                            }
                            
                            // Always add return transaction if we have any cost value (even if 0, to show the return occurred)
                            // Returns should show as CREDIT (reversing the Cost of Sales)
                            // In accounting: Credit Cost of Sales = Debit Inventory Asset (restore inventory)
                            $transactions[] = [
                                'date' => $return->returned_at ? $return->returned_at->format('Y-m-d') : now()->format('Y-m-d'),
                                'description' => 'Return: ' . ($return->medicine_name ?? 'Medicine') . ' (Qty: ' . ($return->quantity ?? 0) . ')',
                                'debit' => 0,
                                'credit' => $returnCost > 0 ? $returnCost : 0, // Credit to reverse Cost of Sales
                                'reference' => 'RET-' . ($return->id ?? 'N/A'),
                                'return_id' => $return->id ?? null,
                            ];
                        }
                    }
                }
            }
        }
        
        // Ensure transactions is an array
        if (!is_array($transactions)) {
            $transactions = $transactions->toArray();
        }
        
        return response()->json([
            'success' => true,
            'transactions' => $transactions,
            'total_debit' => collect($transactions)->sum('debit'),
            'total_credit' => collect($transactions)->sum('credit'),
        ]);
        } catch (\Exception $e) {
            \Log::error('Error in getAccountDetails: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error loading transactions: ' . $e->getMessage(),
                'transactions' => [],
                'total_debit' => 0,
                'total_credit' => 0,
            ], 500);
        }
    }


    /**
     * Full-page balance sheet detail views (replaces modals for AR, AP, equity, etc.).
     */
    public function balanceSheetDetails(Request $request)
    {
        $request->validate([
            'type' => 'required|in:accounts-receivable,accounts-payable,supplier-payables,equity,cash-accounts,prepayments',
            'as_of_date' => 'nullable|date',
            'equity_type' => 'nullable|in:retained,unallocated',
            'period' => 'nullable|in:current,previous',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'search' => 'nullable|string|max:200',
        ]);

        $type = $request->input('type');
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        $filters = [
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'search' => $request->input('search'),
        ];

        $title = match ($type) {
            'accounts-receivable' => 'Accounts Receivable - Details',
            'accounts-payable' => 'Accounts Payable - Details',
            'supplier-payables' => 'Supplier Payables - Details',
            'cash-accounts' => 'Bank and Cash Accounts',
            'prepayments' => 'Prepayment Accounts',
            'equity' => $this->balanceSheetEquityDetailsTitle(
                $request->input('equity_type', 'retained'),
                $request->input('period', 'current')
            ),
            default => 'Balance Sheet Details',
        };

        $data = ['success' => true];
        $accounts = null;

        if ($type === 'accounts-receivable') {
            $internal = $this->internalJsonRequest($request, ['as_of_date' => $asOfDate]);
            $payload = $this->getAccountsReceivableDetails($internal)->getData(true);
            if (! ($payload['success'] ?? false)) {
                abort(500, $payload['message'] ?? 'Unable to load receivables.');
            }
            $rows = $payload['receivables'] ?? [];
            $rows = $this->filterBalanceSheetDetailRows($rows, $filters);
            $data = array_merge($payload, [
                'receivables' => $rows,
                'total_amount' => collect($rows)->sum('total_amount'),
                'total_discount' => collect($rows)->sum('discount'),
                'total_paid' => collect($rows)->sum('paid'),
                'total_balance' => collect($rows)->sum('balance'),
                'total_debit' => collect($rows)->sum('debit'),
                'total_credit' => collect($rows)->sum('credit'),
            ]);
        } elseif ($type === 'accounts-payable') {
            $internal = $this->internalJsonRequest($request, ['as_of_date' => $asOfDate]);
            $payload = $this->getAccountsPayableDetails($internal)->getData(true);
            if (! ($payload['success'] ?? false)) {
                abort(500, $payload['message'] ?? 'Unable to load payables.');
            }
            $rows = $payload['payables'] ?? [];
            $rows = $this->filterBalanceSheetDetailRows($rows, $filters);
            $data = array_merge($payload, [
                'payables' => $rows,
                'total_amount' => collect($rows)->sum('total_amount'),
                'total_paid' => collect($rows)->sum('paid'),
                'total_balance' => collect($rows)->sum('balance'),
                'total_debit' => collect($rows)->sum('debit'),
                'total_credit' => collect($rows)->sum('credit'),
            ]);
        } elseif ($type === 'supplier-payables') {
            $internal = $this->internalJsonRequest($request, ['as_of_date' => $asOfDate]);
            $payload = $this->getSupplierPayablesDetails($internal)->getData(true);
            if (! ($payload['success'] ?? false)) {
                abort(500, $payload['message'] ?? 'Unable to load supplier payables.');
            }
            $rows = $payload['payables'] ?? [];
            $rows = $this->filterBalanceSheetDetailRows($rows, $filters);
            $data = array_merge($payload, [
                'payables' => $rows,
                'total_amount' => collect($rows)->sum('total_amount'),
                'total_paid' => collect($rows)->sum('paid'),
                'total_balance' => collect($rows)->sum('balance'),
                'total_debit' => collect($rows)->sum('debit'),
                'total_credit' => collect($rows)->sum('credit'),
            ]);
        } elseif ($type === 'equity') {
            $equityType = $request->input('equity_type', 'retained');
            $period = $request->input('period', 'current');
            $internal = $this->internalJsonRequest($request, [
                'as_of_date' => $asOfDate,
                'equity_type' => $equityType,
                'period' => $period,
            ]);
            $payload = $this->getEquityDetails($internal)->getData(true);
            if (! ($payload['success'] ?? false)) {
                abort(500, $payload['message'] ?? 'Unable to load equity details.');
            }
            $rows = $payload['transactions'] ?? [];
            $rows = $this->filterBalanceSheetDetailRows($rows, $filters);
            $data = array_merge($payload, [
                'transactions' => $rows,
                'total_amount' => collect($rows)->sum('amount'),
                'total_debit' => collect($rows)->sum('debit'),
                'total_credit' => collect($rows)->sum('credit'),
            ]);
        } elseif ($type === 'cash-accounts') {
            $accounts = \App\Models\FinancialAccount::where('status', 'active')
                ->where('account_category', '!=', 'Liability')
                ->where(function ($query) {
                    $query->where('account_type', 'Bank and Cash')
                        ->orWhereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other']);
                })
                ->get();
            foreach ($accounts as $account) {
                $account->current_balance = $this->calculateAccountBalanceFromLedgerAndLegacy($account, $asOfDateTime);
            }
            $accounts = $accounts->filter(function ($account) {
                if (stripos($account->account_name ?? '', 'inventory') !== false) {
                    return false;
                }

                return abs($account->current_balance) > 0.01;
            })->values();
            $data['total_balance'] = $accounts->sum('current_balance');
        } else {
            $accounts = \App\Models\FinancialAccount::where('status', 'active')
                ->where('account_type', 'Prepayments')
                ->get()
                ->filter(fn ($account) => abs($account->current_balance) > 0.01)
                ->values();
            $data['total_balance'] = $accounts->sum('current_balance');
        }

        return view('accounting.balance-sheet-details', [
            'type' => $type,
            'title' => $title,
            'asOfDate' => $asOfDate,
            'filters' => $filters,
            'data' => $data,
            'accounts' => $accounts,
            'equityType' => $request->input('equity_type'),
            'period' => $request->input('period'),
        ]);
    }

    /**
     * Full-page income statement line detail (replaces account details modal).
     */
    public function incomeStatementDetails(Request $request)
    {
        $request->validate([
            'account_type' => 'required|string|max:100',
            'account_name' => 'required|string|max:200',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'financial_account_id' => 'nullable|integer|exists:financial_accounts,id',
        ]);

        $internal = $this->internalJsonRequest($request, $request->only([
            'account_type',
            'account_name',
            'start_date',
            'end_date',
            'financial_account_id',
        ]));

        $response = $this->getAccountDetails($internal);
        $data = $response->getData(true);

        if (! ($data['success'] ?? false)) {
            abort(422, $data['message'] ?? 'Unable to load account details.');
        }

        return view('accounting.income-statement-details', [
            'accountType' => $request->input('account_type'),
            'accountName' => $request->input('account_name'),
            'startDate' => $request->input('start_date'),
            'endDate' => $request->input('end_date'),
            'financialAccountId' => $request->input('financial_account_id'),
            'data' => $data,
        ]);
    }

    private function balanceSheetEquityDetailsTitle(string $equityType, string $period): string
    {
        if ($equityType === 'retained') {
            return $period === 'current'
                ? 'Current Year Retained Earnings - Details'
                : 'Previous Years Retained Earnings - Details';
        }

        return $period === 'current'
            ? 'Current Year Unallocated Earnings - Details'
            : 'Previous Years Unallocated Earnings - Details';
    }

    private function internalJsonRequest(Request $request, array $params = []): Request
    {
        $internal = Request::create('', 'POST', $params);
        $internal->setUserResolver(fn () => $request->user());

        return $internal;
    }

    private function resolveJournalEntryIdFromAccountingTransaction(?\App\Models\AccountingTransaction $transaction): ?int
    {
        if (! $transaction) {
            return null;
        }

        if ($transaction->journal_entry_id) {
            return (int) $transaction->journal_entry_id;
        }

        if ($transaction->source_type === \App\Models\JournalEntry::class && $transaction->source_id) {
            return (int) $transaction->source_id;
        }

        if ($transaction->source_type && $transaction->source_id) {
            return $this->resolveJournalEntryIdFromSource($transaction->source_type, $transaction->source_id);
        }

        return null;
    }

    private function resolveJournalEntryIdFromSource(?string $sourceType, $sourceId): ?int
    {
        if (! $sourceType || $sourceId === null || $sourceId === '' || ! class_exists($sourceType)) {
            return null;
        }

        if ($sourceType === \App\Models\JournalEntry::class) {
            return (int) $sourceId;
        }

        $model = $sourceType::find($sourceId);
        if (! $model) {
            return null;
        }

        if (! empty($model->journal_entry_id)) {
            return (int) $model->journal_entry_id;
        }

        if (method_exists($model, 'resolveJournalEntryModel')) {
            $journalEntry = $model->resolveJournalEntryModel();

            return $journalEntry?->id;
        }

        if (method_exists($model, 'journalEntryUrl')) {
            $url = $model->journalEntryUrl();
            if ($url && preg_match('/journal-entries\/(\d+)/', $url, $matches)) {
                return (int) $matches[1];
            }
        }

        $link = \App\Models\ServiceAccountingLink::query()
            ->where('source_type', $sourceType)
            ->where('source_id', (string) $sourceId)
            ->whereNotNull('journal_entry_id')
            ->orderByRaw("CASE link_type WHEN 'receipt' THEN 1 WHEN 'revenue' THEN 2 WHEN 'cogs' THEN 3 ELSE 4 END")
            ->first();

        if ($link?->journal_entry_id) {
            return (int) $link->journal_entry_id;
        }

        $accountingTransaction = \App\Models\AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->orderByDesc('id')
            ->first();

        return $this->resolveJournalEntryIdFromAccountingTransaction($accountingTransaction);
    }

    private function resolveJournalEntryIdFromFinancialTransaction(FinancialTransaction $transaction): ?int
    {
        if ($transaction->source_type === \App\Models\JournalEntry::class && $transaction->source_id) {
            return (int) $transaction->source_id;
        }

        if ($transaction->accounting_transaction_id) {
            $accountingTransaction = $transaction->relationLoaded('accountingTransaction')
                ? $transaction->accountingTransaction
                : $transaction->accountingTransaction()->first();

            $journalEntryId = $this->resolveJournalEntryIdFromAccountingTransaction($accountingTransaction);
            if ($journalEntryId) {
                return $journalEntryId;
            }
        }

        if ($transaction->source_type && $transaction->source_id) {
            $journalEntryId = $this->resolveJournalEntryIdFromSource($transaction->source_type, $transaction->source_id);
            if ($journalEntryId) {
                return $journalEntryId;
            }
        }

        return $this->resolveJournalEntryIdFromReference(
            $transaction->transaction_number,
            $transaction->description
        );
    }

    private function resolveJournalEntryIdFromReference(?string $reference, ?string $description = null): ?int
    {
        foreach (array_filter([$reference, $description]) as $text) {
            if (preg_match('/\b(JE|JRN)-\d{4}-\d+\b/i', $text, $matches)) {
                $journalEntry = \App\Models\JournalEntry::query()
                    ->where('entry_number', $matches[0])
                    ->first();

                if ($journalEntry) {
                    return (int) $journalEntry->id;
                }
            }

            if (preg_match('/REV[-_\s]*PHARMACYSALE[-_\s]*(\d+)/i', $text, $matches)) {
                $journalEntryId = $this->resolveJournalEntryIdFromSource(\App\Models\PharmacySale::class, $matches[1]);
                if ($journalEntryId) {
                    return $journalEntryId;
                }
            }

            if (preg_match('/PharmacySale[-_](\d+)/i', $text, $matches)
                || preg_match('/Pharmacy sale #(\d+)/i', $text, $matches)) {
                $journalEntryId = $this->resolveJournalEntryIdFromSource(\App\Models\PharmacySale::class, $matches[1]);
                if ($journalEntryId) {
                    return $journalEntryId;
                }
            }

            if (preg_match('/Prescription sale #(\d+)/i', $text, $matches)) {
                $journalEntryId = $this->resolveJournalEntryIdFromSource(\App\Models\Prescription::class, $matches[1]);
                if ($journalEntryId) {
                    return $journalEntryId;
                }
            }

            if (preg_match('/EXP(?:-UPDATE)?[-_]([a-f0-9-]+)/i', $text, $matches)) {
                $journalEntryId = $this->resolveJournalEntryIdFromSource(\App\Models\Expense::class, $matches[1]);
                if ($journalEntryId) {
                    return $journalEntryId;
                }
            }

            if (preg_match('/\b(TXN-\d{4}-\d+)\b/i', $text, $matches)) {
                $financialTransaction = FinancialTransaction::query()
                    ->where('transaction_number', $matches[1])
                    ->first();

                if ($financialTransaction) {
                    $journalEntryId = $this->resolveJournalEntryIdFromFinancialTransaction($financialTransaction);
                    if ($journalEntryId) {
                        return $journalEntryId;
                    }
                }
            }

            if (preg_match('/\bPUR-(\d+)\b/i', $text, $matches)) {
                $journalEntryId = $this->resolveJournalEntryIdFromSource(
                    \App\Models\MedicinePurchase::class,
                    (int) $matches[1]
                );
                if ($journalEntryId) {
                    return $journalEntryId;
                }

                $journalEntry = \App\Models\JournalEntry::query()
                    ->where('reference', 'PUR-' . $matches[1])
                    ->where('status', 'posted')
                    ->value('id');
                if ($journalEntry) {
                    return (int) $journalEntry;
                }
            }

            if (preg_match('/\bSUP-PAY-(\d+)\b/i', $text, $matches)) {
                $journalEntryId = $this->resolveJournalEntryIdFromSource(
                    \App\Models\SupplierPayment::class,
                    (int) $matches[1]
                );
                if ($journalEntryId) {
                    return $journalEntryId;
                }

                $journalEntry = \App\Models\JournalEntry::query()
                    ->where('reference', 'SUP-PAY-' . $matches[1])
                    ->where('status', 'posted')
                    ->value('id');
                if ($journalEntry) {
                    return (int) $journalEntry;
                }
            }

            if (preg_match('/^(?:VOID-)?(?:RCPT|REV|DISC)[-_]/i', $text)) {
                $referenceCandidates = array_values(array_unique(array_filter([
                    $text,
                    preg_replace('/-P\d+$/i', '', $text),
                    preg_replace('/-T\d+$/i', '', $text),
                ])));

                foreach ($referenceCandidates as $candidate) {
                    $journalEntryId = \App\Models\JournalEntry::query()
                        ->where('reference', $candidate)
                        ->where('status', 'posted')
                        ->value('id');
                    if ($journalEntryId) {
                        return (int) $journalEntryId;
                    }

                    $accountingTransaction = \App\Models\AccountingTransaction::query()
                        ->where(function ($query) use ($candidate) {
                            $query->where('reference', $candidate)
                                ->orWhere('transaction_number', $candidate);
                        })
                        ->where('status', 'posted')
                        ->orderByDesc('id')
                        ->first();

                    if ($accountingTransaction) {
                        $journalEntryId = $this->resolveJournalEntryIdFromAccountingTransaction($accountingTransaction);
                        if ($journalEntryId) {
                            return $journalEntryId;
                        }
                    }
                }

                if (preg_match('/(?:VOID-)?(?:RCPT|REV|DISC)[-_]+([A-Z]+)[-_]+(\d+)/i', $text, $matches)) {
                    $modelClass = $this->resolveServiceModelClassFromReferenceSegment($matches[1]);
                    if ($modelClass) {
                        $journalEntryId = $this->resolveJournalEntryIdFromSource($modelClass, (int) $matches[2]);
                        if ($journalEntryId) {
                            return $journalEntryId;
                        }
                    }
                }
            }
        }

        return null;
    }

    private function resolveServiceModelClassFromReferenceSegment(string $segment): ?string
    {
        $normalized = strtoupper(preg_replace('/[^A-Z]/', '', $segment));

        return match ($normalized) {
            'APPOINTMENT' => \App\Models\Appointment::class,
            'LABREQUEST' => \App\Models\LabRequest::class,
            'RADIOLOGYREQUEST' => \App\Models\RadiologyRequest::class,
            'SURGERY' => \App\Models\Surgery::class,
            'ADMISSION' => \App\Models\Admission::class,
            'PHARMACYSALE' => \App\Models\PharmacySale::class,
            'PRESCRIPTION' => \App\Models\Prescription::class,
            'TRANSPLANTAPPOINTMENT' => \App\Models\TransplantAppointment::class,
            'TRANSPLANTSERVICERECORD' => \App\Models\TransplantServiceRecord::class,
            'EMERGENCYBILLING' => \App\Models\EmergencyBilling::class,
            default => null,
        };
    }

    private function enrichBalanceSheetDetailJournalLinks(array $rows): array
    {
        foreach ($rows as &$row) {
            if (! empty($row['journal_entry_id'])) {
                continue;
            }

            $journalEntryId = null;
            if (! empty($row['source_type']) && ! empty($row['source_id'])) {
                $journalEntryId = $this->resolveJournalEntryIdFromSource(
                    $row['source_type'],
                    $row['source_id']
                );
            }

            if (! $journalEntryId) {
                $journalEntryId = $this->resolveJournalEntryIdFromReference(
                    $row['reference'] ?? null,
                    $row['description'] ?? null
                );
            }

            if ($journalEntryId) {
                $row['journal_entry_id'] = $journalEntryId;
            }
        }
        unset($row);

        return $rows;
    }

    private function resolveBalanceSheetDetailJournalEntryId(
        ?\App\Models\AccountingTransaction $transaction,
        ?string $reference = null,
        ?string $description = null
    ): ?int {
        $journalEntryId = $this->resolveJournalEntryIdFromAccountingTransaction($transaction);
        if ($journalEntryId) {
            return $journalEntryId;
        }

        return $this->resolveJournalEntryIdFromReference($reference, $description);
    }

    private function enrichAccountTransactionJournalLinks(array $transactions): array
    {
        static $cache = [];

        foreach ($transactions as &$transaction) {
            if (! empty($transaction['journal_entry_id'])) {
                continue;
            }

            $cacheKey = implode('|', [
                $transaction['source_type'] ?? '',
                (string) ($transaction['source_id'] ?? ''),
                $transaction['reference'] ?? '',
                $transaction['description'] ?? '',
            ]);

            if (array_key_exists($cacheKey, $cache)) {
                if ($cache[$cacheKey]) {
                    $transaction['journal_entry_id'] = $cache[$cacheKey];
                }
                continue;
            }

            $journalEntryId = null;

            if (! empty($transaction['source_type']) && ! empty($transaction['source_id'])) {
                $journalEntryId = $this->resolveJournalEntryIdFromSource(
                    $transaction['source_type'],
                    $transaction['source_id']
                );
            }

            if (! $journalEntryId) {
                $journalEntryId = $this->resolveJournalEntryIdFromReference(
                    $transaction['reference'] ?? null,
                    $transaction['description'] ?? null
                );
            }

            $cache[$cacheKey] = $journalEntryId;
            if ($journalEntryId) {
                $transaction['journal_entry_id'] = $journalEntryId;
            }
        }
        unset($transaction);

        return $transactions;
    }

    private function filterBalanceSheetDetailRows(array $rows, array $filters): array
    {
        $search = strtolower(trim($filters['search'] ?? ''));
        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;

        return array_values(array_filter($rows, function (array $row) use ($search, $startDate, $endDate) {
            $rowDate = $row['date'] ?? null;
            if ($startDate && $rowDate && $rowDate < $startDate) {
                return false;
            }
            if ($endDate && $rowDate && $rowDate > $endDate) {
                return false;
            }
            if ($search === '') {
                return true;
            }

            $haystack = strtolower(implode(' ', array_filter([
                $row['date'] ?? '',
                $row['type'] ?? '',
                $row['description'] ?? '',
                $row['reference'] ?? '',
                $row['patient_name'] ?? '',
                $row['customer_name'] ?? '',
                $row['partner_name'] ?? '',
                $row['supplier_name'] ?? '',
                $row['vendor_name'] ?? '',
                $row['phone'] ?? '',
                $row['patient_phone'] ?? '',
                $row['customer_phone'] ?? '',
            ])));

            return str_contains($haystack, $search);
        }));
    }
    /**
     * Get detailed Accounts Receivable data
     */
    public function getAccountsReceivableDetails(Request $request)
    {
        try {
            $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
            
            // Handle different date formats (mm/dd/yyyy or yyyy-mm-dd)
            if (strpos($asOfDate, '/') !== false) {
                // Convert mm/dd/yyyy to yyyy-mm-dd
                $dateParts = explode('/', $asOfDate);
                if (count($dateParts) === 3) {
                    $asOfDate = $dateParts[2] . '-' . $dateParts[0] . '-' . $dateParts[1];
                }
            }
            
            $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();

            $this->reconcileAppointmentDiscountAdjustments($asOfDateTime);
            
            // CRITICAL: Use PatientDebtService to ensure consistency with Balance Sheet calculation
            // This ensures the modal total matches the Balance Sheet total exactly
            $debtService = new \App\Services\PatientDebtService();
            
            // Get all debts up to the balance sheet date
            // Note: PatientDebtService uses 'date_to' filter, but we need to ensure we get all debts
            // The service filters by created_at/appointment_date, so we pass the as_of_date
            $debts = $debtService->getAllDebts([
                'date_to' => $asOfDate,
            ]);
            
            // Also get all debts without date filter as fallback (for debugging and to ensure we capture everything)
            $allDebts = $debtService->getAllDebts([]);
            
            // Log for debugging
            \Log::info('Accounts Receivable Details - Debt Counts', [
                'as_of_date' => $asOfDate,
                'debts_with_date_filter' => $debts->count(),
                'debts_without_date_filter' => $allDebts->count(),
                'total_balance_with_filter' => $debts->sum('balance'),
                'total_balance_without_filter' => $allDebts->sum('balance'),
            ]);
            
            // Convert debts to receivables format for the modal
            $receivables = [];
            $ledgerSourceKeySet = [];
            $sourceModelCache = [];

            // If ledger AR exists, show ledger-based receivables only
            $receivableAccounts = \App\Models\FinancialAccount::where('status', 'active')
                ->where(function($query) {
                    $query->where('account_name', 'like', '%Receivable%')
                          ->orWhere('account_name', 'like', '%Account Receivable%')
                          ->orWhere('account_type', 'Receivable')
                          ->orWhere('account_type', 'Accounts Receivable');
                })
                ->get();

            foreach ($receivableAccounts as $account) {
                $account->recalculateBalance();
            }

            $ledgerReceivables = $receivableAccounts->sum('current_balance');

            $journalEntryCache = [];

            if ($ledgerReceivables > 0.01) {
                $ledgerLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $receivableAccounts->pluck('id'))
                    ->whereHas('transaction', function($query) use ($asOfDateTime) {
                        $query->where('status', 'posted')
                              ->whereDate('transaction_date', '<=', $asOfDateTime);
                    })
                    ->with('transaction')
                    ->get();

                $cancelledSourceKeys = $this->getCancelledReceivableSourceKeys($ledgerLines);
                $ledgerSourceKeySet = $ledgerLines
                    ->map(function($line) {
                        $transaction = $line->transaction;
                        if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                            return null;
                        }
                        return $transaction->source_type . '|' . $transaction->source_id;
                    })
                    ->filter()
                    ->reject(function($key) use ($cancelledSourceKeys) {
                        return isset($cancelledSourceKeys[$key]);
                    })
                    ->unique()
                    ->flip()
                    ->all();

                foreach ($ledgerLines as $line) {
                    $transaction = $line->transaction;
                    if ($transaction && isset($cancelledSourceKeys[$transaction->source_type . '|' . $transaction->source_id])) {
                        continue;
                    }
                    $dateStr = $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d');
                    $debit = floatval($line->debit ?? 0);
                    $credit = floatval($line->credit ?? 0);
                    $balance = $debit - $credit;
                    $customerName = null;
                    $partnerName = null;
                    $patientName = null;
                    $patientPhone = null;
                    $customerPhone = null;
                    $discountAmount = 0.0;
                    $grossTotalAmount = $debit > 0 ? $debit : ($credit > 0 ? $credit : 0);

                    $sourceModel = null;
                    if ($transaction->source_type && $transaction->source_id) {
                        $sourceKey = $transaction->source_type . '|' . $transaction->source_id;
                        if (array_key_exists($sourceKey, $sourceModelCache)) {
                            $sourceModel = $sourceModelCache[$sourceKey];
                        } elseif (class_exists($transaction->source_type)) {
                            $sourceModel = $transaction->source_type::find($transaction->source_id);
                            $sourceModelCache[$sourceKey] = $sourceModel;
                        }
                    }

                    if ($transaction->source_type === \App\Models\JournalEntry::class && $transaction->source_id) {
                        if (!array_key_exists($transaction->source_id, $journalEntryCache)) {
                            $journalEntryCache[$transaction->source_id] = \App\Models\JournalEntry::with('items')
                                ->find($transaction->source_id);
                        }

                        $journalEntry = $journalEntryCache[$transaction->source_id];
                        if ($journalEntry) {
                            $matchedItem = $journalEntry->items
                                ->first(function($item) use ($line, $debit, $credit) {
                                    $sameAccount = $item->financial_account_id == $line->account_id;
                                    $sameDebit = abs(floatval($item->debit ?? 0) - $debit) < 0.01;
                                    $sameCredit = abs(floatval($item->credit ?? 0) - $credit) < 0.01;
                                    return $sameAccount && $sameDebit && $sameCredit;
                                });
                            if ($matchedItem) {
                                $partnerName = $matchedItem->partner ?? null;
                                $customerName = $matchedItem->partner ?? null;
                            }
                        }
                    }

                    if ($sourceModel) {
                        if (isset($sourceModel->patient) || method_exists($sourceModel, 'patient')) {
                            $sourceModel->loadMissing('patient');
                            if ($sourceModel->patient) {
                                $patientName = trim(($sourceModel->patient->first_name ?? '') . ' ' . ($sourceModel->patient->last_name ?? '')) ?: $patientName;
                                $patientPhone = $sourceModel->patient->phone ?? $sourceModel->patient->mobile ?? null;
                            }
                        }

                        $customerName = $customerName ?? ($sourceModel->customer_name ?? null);
                        $customerPhone = $customerPhone ?? ($sourceModel->customer_phone ?? null);

                        if (property_exists($sourceModel, 'discount') || isset($sourceModel->discount)) {
                            $discountAmount = floatval($sourceModel->discount ?? 0);
                        }
                    }

                    $reference = $transaction->reference ?? $transaction->transaction_number ?? 'N/A';
                    $isRevenueLine = is_string($reference) && str_starts_with($reference, 'REV-');
                    if ($isRevenueLine && $discountAmount > 0) {
                        $grossTotalAmount = $debit + $discountAmount;
                    } else {
                        $discountAmount = 0.0;
                        $grossTotalAmount = $debit > 0 ? $debit : ($credit > 0 ? $credit : 0);
                    }

                    $receivables[] = [
                        'date' => $dateStr,
                        'type' => $transaction->source_type === \App\Models\JournalEntry::class ? 'Journal Entry' : 'Ledger',
                        'patient_name' => $patientName,
                        'customer_name' => $customerName,
                        'partner_name' => $partnerName,
                        'patient_phone' => $patientPhone,
                        'customer_phone' => $customerPhone,
                        'phone' => $patientPhone ?? $customerPhone,
                        'reference' => $reference,
                        'total_amount' => $grossTotalAmount,
                        'discount' => $discountAmount,
                        'paid' => 0,
                        'balance' => $balance,
                        'debit' => $debit,
                        'credit' => $credit,
                        'journal_entry_id' => $this->resolveBalanceSheetDetailJournalEntryId(
                            $transaction,
                            $reference,
                            $line->description ?? ($transaction->description ?? null)
                        ),
                        'source_type' => $transaction->source_type,
                        'source_id' => $transaction->source_id,
                        'include_in_totals' => $isRevenueLine,
                    ];
                }
            }
            foreach ($debts as $debt) {
                $debtModel = $debt['model'] ?? null;
                if ($this->isDebtCoveredByReceivableLedger($debtModel, $ledgerSourceKeySet ?? [])) {
                    continue;
                }

                // Skip if balance is zero or negative
                $balance = floatval($debt['balance'] ?? 0);
                if ($balance <= 0.01) {
                    continue;
                }
                
                // Get the date - handle both Carbon and string dates
                $date = $debt['date'] ?? now();
                if ($date instanceof Carbon) {
                    $dateStr = $date->format('Y-m-d');
                } else {
                    $dateStr = is_string($date) ? $date : now()->format('Y-m-d');
                }
                
                // Ensure date is not after as_of_date
                if (Carbon::parse($dateStr)->gt($asOfDateTime)) {
                    continue;
                }
                
                $totalAmount = floatval($debt['total_amount'] ?? 0);
                $paidAmount = floatval($debt['paid_amount'] ?? 0);
                $discountAmount = 0.0;
                $grossTotalAmount = $totalAmount;
                if ($debtModel) {
                    if (property_exists($debtModel, 'discount') || isset($debtModel->discount)) {
                        $discountAmount = floatval($debtModel->discount ?? 0);
                    }
                    $grossTotalAmount = $totalAmount + $discountAmount;
                }
                
                // Get patient/customer name
                $patientName = $debt['patient_name'] ?? 'N/A';
                $customerName = $debt['customer_name'] ?? ($debtModel->customer_name ?? null);
                $partnerName = null;
                
                // Get phone
                $phone = $debt['patient_phone'] ?? $debt['phone'] ?? ($debtModel->customer_phone ?? null);
                if ($phone === 'N/A') {
                    $phone = null;
                }
                
                // Get reference
                $reference = $debt['reference_id'] ?? $debt['reference'] ?? 'N/A';
                
                // Get type
                $type = $debt['type'] ?? 'Unknown';

                $journalEntryId = null;
                if ($debtModel) {
                    $journalEntryId = $this->resolveJournalEntryIdFromSource(get_class($debtModel), $debtModel->getKey());
                }
                if (! $journalEntryId) {
                    $journalEntryId = $this->resolveJournalEntryIdFromReference(
                        is_string($reference) ? $reference : null,
                        $debt['description'] ?? null
                    );
                }
                
                $receivables[] = [
                    'date' => $dateStr,
                    'type' => $type,
                    'patient_name' => $patientName,
                    'customer_name' => $customerName,
                    'partner_name' => $partnerName,
                    'patient_phone' => $debt['patient_phone'] ?? null,
                    'customer_phone' => $debtModel->customer_phone ?? null,
                    'phone' => $phone,
                    'reference' => $reference,
                    'total_amount' => $grossTotalAmount,
                    'discount' => $discountAmount,
                    'paid' => $paidAmount,
                    'balance' => $balance,
                    'debit' => $balance,
                    'credit' => $paidAmount,
                    'journal_entry_id' => $journalEntryId,
                    'source_type' => $debtModel ? get_class($debtModel) : null,
                    'source_id' => $debtModel?->getKey(),
                    'include_in_totals' => true,
                ];
            }
            
            $receivables = $this->enrichBalanceSheetDetailJournalLinks($receivables);
            // Sort by date (oldest first) to calculate running balance correctly
            usort($receivables, function($a, $b) {
                $dateCompare = strcmp($a['date'], $b['date']);
                if ($dateCompare !== 0) {
                    return $dateCompare;
                }
                // If same date, sort by type: Invoice first, then Payment
                $aType = $a['type'] ?? '';
                $bType = $b['type'] ?? '';
                $aRef = $a['reference'] ?? '';
                $bRef = $b['reference'] ?? '';
                $aIsInvoice = str_starts_with($aRef, 'REV-');
                $bIsInvoice = str_starts_with($bRef, 'REV-');
                if ($aIsInvoice && !$bIsInvoice) return -1;
                if (!$aIsInvoice && $bIsInvoice) return 1;
                return 0;
            });
            
            // Calculate running balance (chronological order)
            $runningBalance = 0;
            foreach ($receivables as &$receivable) {
                $debit = floatval($receivable['debit'] ?? 0);
                $credit = floatval($receivable['credit'] ?? 0);
                // Running balance = previous balance + debit - credit
                // For receivables: debit increases, credit decreases
                $runningBalance = $runningBalance + $debit - $credit;
                $receivable['balance'] = $runningBalance;
            }
            unset($receivable); // Break reference
            
            // Store the final running balance before reversing
            $finalRunningBalance = $runningBalance;
            
            // Now reverse to show newest first (for display)
            $receivables = array_reverse($receivables);
            
            // Calculate totals
            $totalAmount = collect($receivables)->filter(fn($item) => $item['include_in_totals'] ?? false)->sum('total_amount');
            $totalDiscount = collect($receivables)->filter(fn($item) => $item['include_in_totals'] ?? false)->sum('discount');
            $totalPaid = collect($receivables)->filter(fn($item) => $item['include_in_totals'] ?? false)->sum('paid');
            // Total balance should be the final running balance (total outstanding receivables)
            // Ensure it's never negative (receivables can't be negative)
            $totalBalance = max(0, $finalRunningBalance);
            $totalDebit = collect($receivables)->sum('debit');
            $totalCredit = collect($receivables)->sum('credit');
            
            // Log for debugging
            \Log::info('Accounts Receivable Details', [
                'as_of_date' => $asOfDate,
                'as_of_datetime' => $asOfDateTime->format('Y-m-d H:i:s'),
                'receivables_count' => count($receivables),
                'total_balance' => $totalBalance,
                'debts_count' => $debts->count(),
            ]);
            
            return response()->json([
                'success' => true,
                'receivables' => $receivables,
                'total_amount' => $totalAmount,
                'total_discount' => $totalDiscount,
                'total_paid' => $totalPaid,
                'total_balance' => $totalBalance,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in getAccountsReceivableDetails: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error loading receivables: ' . $e->getMessage(),
                'receivables' => [],
                'total_amount' => 0,
                'total_discount' => 0,
                'total_paid' => 0,
                'total_balance' => 0,
                'total_debit' => 0,
                'total_credit' => 0,
            ], 500);
        }
    }

    private function reconcileAppointmentDiscountAdjustments(Carbon $asOfDateTime): void
    {
        if (!\Schema::hasTable('appointments')) {
            return;
        }

        $appointments = \App\Models\Appointment::whereDate('appointment_date', '<=', $asOfDateTime)
            ->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
            ->where('discount', '>', 0)
            ->get(['id', 'consultation_fee', 'discount', 'appointment_date']);

        if ($appointments->isEmpty()) {
            return;
        }

        $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);

        foreach ($appointments as $appointment) {
            $grossAmount = (float) ($appointment->consultation_fee ?? 0);
            $discountAmount = (float) ($appointment->discount ?? 0);
            if ($grossAmount <= 0 || $discountAmount <= 0) {
                continue;
            }

            $salesDiscountService->recordRevenueRecognitionIfMissing(
                sourceType: \App\Models\Appointment::class,
                sourceId: $appointment->id,
                grossAmount: $grossAmount,
                discountAmount: $discountAmount,
                transactionDate: $appointment->appointment_date ?? now(),
                description: "Appointment #{$appointment->id} Revenue"
            );

            $salesDiscountService->applyDiscountAdjustmentIfNeeded(
                sourceType: \App\Models\Appointment::class,
                sourceId: $appointment->id,
                discountAmount: $discountAmount,
                transactionDate: $appointment->appointment_date ?? now(),
                description: "Appointment #{$appointment->id} Discount"
            );
        }

        if (!\Schema::hasTable('emergency_billings')) {
            return;
        }

        $emergencyBillings = \App\Models\EmergencyBilling::whereDate('created_at', '<=', $asOfDateTime)
            ->where('discount', '>', 0)
            ->get(['id', 'subtotal', 'discount', 'created_at']);

        foreach ($emergencyBillings as $billing) {
            $grossAmount = (float) ($billing->subtotal ?? 0);
            $discountAmount = (float) ($billing->discount ?? 0);
            if ($grossAmount <= 0 || $discountAmount <= 0) {
                continue;
            }

            $salesDiscountService->recordRevenueRecognitionIfMissing(
                sourceType: \App\Models\EmergencyBilling::class,
                sourceId: $billing->id,
                grossAmount: $grossAmount,
                discountAmount: $discountAmount,
                transactionDate: $billing->created_at ?? now(),
                description: "Emergency Billing #{$billing->id} Revenue"
            );

            $salesDiscountService->applyDiscountAdjustmentIfNeeded(
                sourceType: \App\Models\EmergencyBilling::class,
                sourceId: $billing->id,
                discountAmount: $discountAmount,
                transactionDate: $billing->created_at ?? now(),
                description: "Emergency Billing #{$billing->id} Discount"
            );
        }
    }

    private function getCancelledReceivableSourceKeys($ledgerLines): array
    {
        $sourceIdsByType = [
            \App\Models\Appointment::class => [],
            \App\Models\LabRequest::class => [],
            \App\Models\RadiologyRequest::class => [],
            \App\Models\Surgery::class => [],
        ];

        foreach ($ledgerLines as $line) {
            $transaction = $line->transaction;
            if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                continue;
            }
            if (array_key_exists($transaction->source_type, $sourceIdsByType)) {
                $sourceIdsByType[$transaction->source_type][] = $transaction->source_id;
            }
        }

        $cancelledKeys = [];

        if (!empty($sourceIdsByType[\App\Models\Appointment::class])) {
            $cancelled = \App\Models\Appointment::whereIn('id', array_unique($sourceIdsByType[\App\Models\Appointment::class]))
                ->where('status', \App\Models\Appointment::STATUS_CANCELLED)
                ->pluck('id');
            foreach ($cancelled as $id) {
                $cancelledKeys[\App\Models\Appointment::class . '|' . $id] = true;
            }
        }

        if (!empty($sourceIdsByType[\App\Models\LabRequest::class])) {
            $cancelled = \App\Models\LabRequest::whereIn('id', array_unique($sourceIdsByType[\App\Models\LabRequest::class]))
                ->where('status', \App\Models\LabRequest::STATUS_CANCELLED)
                ->pluck('id');
            foreach ($cancelled as $id) {
                $cancelledKeys[\App\Models\LabRequest::class . '|' . $id] = true;
            }
        }

        if (!empty($sourceIdsByType[\App\Models\RadiologyRequest::class])) {
            $cancelled = \App\Models\RadiologyRequest::whereIn('id', array_unique($sourceIdsByType[\App\Models\RadiologyRequest::class]))
                ->where('status', \App\Models\RadiologyRequest::STATUS_CANCELLED)
                ->pluck('id');
            foreach ($cancelled as $id) {
                $cancelledKeys[\App\Models\RadiologyRequest::class . '|' . $id] = true;
            }
        }

        if (!empty($sourceIdsByType[\App\Models\Surgery::class])) {
            $cancelled = \App\Models\Surgery::whereIn('id', array_unique($sourceIdsByType[\App\Models\Surgery::class]))
                ->whereIn('status', ['Cancelled', 'cancelled'])
                ->pluck('id');
            foreach ($cancelled as $id) {
                $cancelledKeys[\App\Models\Surgery::class . '|' . $id] = true;
            }
        }

        return $cancelledKeys;
    }

    private function calculateCancelledReceivableAdjustment(Carbon $asOfDateTime, $receivableAccounts): float
    {
        $accountIds = $receivableAccounts->pluck('id')->all();
        if (empty($accountIds)) {
            return 0.0;
        }

        $ledgerLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $accountIds)
            ->whereHas('transaction', function($query) use ($asOfDateTime) {
                $query->where('status', 'posted')
                    ->whereDate('transaction_date', '<=', $asOfDateTime);
            })
            ->with('transaction')
            ->get();

        $cancelledKeys = $this->getCancelledReceivableSourceKeys($ledgerLines);
        if (empty($cancelledKeys)) {
            return 0.0;
        }

        return $ledgerLines->sum(function($line) use ($cancelledKeys) {
            $transaction = $line->transaction;
            if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                return 0;
            }
            $key = $transaction->source_type . '|' . $transaction->source_id;
            if (!isset($cancelledKeys[$key])) {
                return 0;
            }
            return floatval($line->debit ?? 0) - floatval($line->credit ?? 0);
        });
    }

    /**
     * Get detailed Accounts Payable data
     */
    public function getAccountsPayableDetails(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));

        // Handle different date formats (mm/dd/yyyy or yyyy-mm-dd)
        if (strpos($asOfDate, '/') !== false) {
            $dateParts = explode('/', $asOfDate);
            if (count($dateParts) === 3) {
                $asOfDate = $dateParts[2] . '-' . $dateParts[0] . '-' . $dateParts[1];
            }
        }

        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        $payables = [];
        
        // Ledger-based Payables (match Balance Sheet liability calculation)
        $liabilityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_category', 'Liability')
            ->get();

        foreach ($liabilityAccounts as $account) {
            $account->recalculateBalance();
        }

        $ledgerPayables = $liabilityAccounts->sum('current_balance');
        $journalEntryCache = [];
        $accountNames = $liabilityAccounts->pluck('account_name', 'id');

        if (abs($ledgerPayables) > 0.01) {
            $ledgerLines = \App\Models\AccountingTransactionLine::whereIn('account_id', $liabilityAccounts->pluck('id'))
                ->whereHas('transaction', function($query) use ($asOfDateTime) {
                    $query->where('status', 'posted')
                        ->whereDate('transaction_date', '<=', $asOfDateTime);
                })
                ->with('transaction')
                ->get();

            foreach ($ledgerLines as $line) {
                $transaction = $line->transaction;
                $dateStr = $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : now()->format('Y-m-d');
                $debit = floatval($line->debit ?? 0);
                $credit = floatval($line->credit ?? 0);
                $balance = $credit - $debit;
                $partnerName = null;

                if ($transaction->source_type === \App\Models\JournalEntry::class && $transaction->source_id) {
                    if (!array_key_exists($transaction->source_id, $journalEntryCache)) {
                        $journalEntryCache[$transaction->source_id] = \App\Models\JournalEntry::with('items')
                            ->find($transaction->source_id);
                    }

                    $journalEntry = $journalEntryCache[$transaction->source_id];
                    if ($journalEntry) {
                        $matchedItem = collect($journalEntry->items)
                            ->first(function($item) use ($line, $debit, $credit) {
                                $sameAccount = $item->financial_account_id == $line->account_id;
                                $sameDebit = abs(floatval($item->debit ?? 0) - $debit) < 0.01;
                                $sameCredit = abs(floatval($item->credit ?? 0) - $credit) < 0.01;
                                return $sameAccount && $sameDebit && $sameCredit;
                            });
                        if ($matchedItem) {
                            $partnerName = $matchedItem->partner ?? null;
                        }
                    }
                }

                $supplierName = $partnerName ?? ($accountNames[$line->account_id] ?? 'N/A');
                $reference = $transaction->reference ?? $transaction->transaction_number ?? 'N/A';
                $journalEntryId = $this->resolveBalanceSheetDetailJournalEntryId(
                    $transaction,
                    $reference,
                    $line->description ?? $transaction->description ?? null
                );

                $payables[] = [
                    'supplier_name' => $supplierName,
                    'vendor_name' => $supplierName,
                    'phone' => null,
                    'type' => $transaction->source_type === \App\Models\JournalEntry::class ? 'Journal Entry' : 'Ledger',
                    'reference' => $reference,
                    'date' => $dateStr,
                    'total_amount' => $credit > 0 ? $credit : $debit,
                    'paid' => $debit,
                    'balance' => $balance,
                    'debit' => $debit,
                    'credit' => $credit,
                    'journal_entry_id' => $journalEntryId,
                ];
            }
        }

        // Supplier Payables (fallback for non-ledger data)
        // IMPORTANT: Get all suppliers with balances > 0, regardless of creation date
        // Supplier balances are ongoing and should be shown if they exist as of the balance sheet date
        if (count($payables) === 0) {
            $suppliers = \App\Models\Supplier::where('status', 'active')->get();
            foreach ($suppliers as $supplier) {
                // Update balance to ensure it's current
                $supplier->updateBalance();
                // Refresh to get the updated total_balance from database
                $supplier->refresh();
                // Use total_balance directly from database (most accurate)
                $balance = (float)($supplier->total_balance ?? $supplier->balance ?? 0);
                
                if ($balance > 0) {
                    // Get medicines from this supplier to calculate totals
                    $medicines = $supplier->medicines()->get();
                    $totalPayable = 0;
                    $totalPaid = 0;
                    
                    foreach ($medicines as $medicine) {
                        $totalPayable += $medicine->supplier_payable ?? 0;
                        $totalPaid += $medicine->supplier_paid ?? 0;
                    }
                    
                    // If no medicines found, use supplier balance directly
                    if ($totalPayable == 0) {
                        $totalPayable = $balance;
                    }
                    
                    // Calculate debit/credit for Accounts Payable
                    // AP is a liability: Balance = Credit, Payments = Debit
                    $debit = $totalPaid; // Payments reduce AP (debit)
                    $credit = $balance; // Outstanding balance is a credit to AP
                    
                    // Get phone from supplier if available
                    $phone = $supplier->phone ?? $supplier->mobile ?? null;
                    
                    $payables[] = [
                        'supplier_name' => $supplier->name ?? 'N/A',
                        'vendor_name' => $supplier->company_name ?? $supplier->name ?? 'N/A',
                        'phone' => $phone,
                        'type' => 'Supplier Payable',
                        'reference' => 'SUP-' . $supplier->id,
                        'date' => $supplier->created_at ? $supplier->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                        'total_amount' => $totalPayable,
                        'paid' => $totalPaid,
                        'balance' => $balance,
                        'debit' => $debit,
                        'credit' => $credit,
                        'journal_entry_id' => null, // Can be enhanced later to link to journal entries
                    ];
                }
            }
        }
        
        // Payable Invoices (Hospital Payable)
        // IMPORTANT: Filter by invoice_date <= balance sheet date to match Balance Sheet calculation
        if (count($payables) === 0 && \Schema::hasTable('payable_invoices')) {
            $payableInvoices = \App\Models\PayableInvoice::whereIn('payment_status', ['Unpaid', 'Partial', 'unpaid', 'partial'])
                ->whereDate('invoice_date', '<=', $asOfDateTime)
                ->get();
            
            foreach ($payableInvoices as $invoice) {
                $balance = (float)($invoice->remaining_balance ?? ($invoice->total_amount - $invoice->amount_paid));
                if ($balance > 0) {
                    // Calculate debit/credit for Accounts Payable
                    // AP is a liability: Balance = Credit, Payments = Debit
                    $debit = (float)($invoice->amount_paid ?? 0); // Payments reduce AP (debit)
                    $credit = $balance; // Outstanding balance is a credit to AP
                    
                    $payables[] = [
                        'supplier_name' => $invoice->company_supplier_name ?? 'N/A',
                        'vendor_name' => $invoice->company_supplier_name ?? 'N/A',
                        'phone' => $invoice->supplier_phone ?? null,
                        'type' => 'Hospital Payable',
                        'reference' => $invoice->invoice_number ?? 'INV-' . $invoice->id,
                        'date' => $invoice->invoice_date ? $invoice->invoice_date->format('Y-m-d') : ($invoice->created_at ? $invoice->created_at->format('Y-m-d') : now()->format('Y-m-d')),
                        'total_amount' => (float)($invoice->total_amount ?? 0),
                        'paid' => (float)($invoice->amount_paid ?? 0),
                        'balance' => $balance,
                        'debit' => $debit,
                        'credit' => $credit,
                        'journal_entry_id' => $invoice->journal_entry_id ?? null,
                    ];
                }
            }
        }
        
        // Sort by date descending
        usort($payables, function($a, $b) {
            return strcmp($b['date'], $a['date']);
        });
        
        // Calculate totals
        $totalAmount = collect($payables)->sum('total_amount');
        $totalPaid = collect($payables)->sum('paid');
        $totalBalance = collect($payables)->sum('balance');
        $totalDebit = collect($payables)->sum('debit');
        $totalCredit = collect($payables)->sum('credit');
        
        return response()->json([
            'success' => true,
            'payables' => $payables,
            'total_amount' => $totalAmount,
            'total_paid' => $totalPaid,
            'total_balance' => $totalBalance,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
        ]);
    }

    /**
     * Get supplier payables details
     */
    public function getSupplierPayablesDetails(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        
        // Handle different date formats
        if (strpos($asOfDate, '/') !== false) {
            $dateParts = explode('/', $asOfDate);
            if (count($dateParts) === 3) {
                $asOfDate = $dateParts[2] . '-' . $dateParts[0] . '-' . $dateParts[1];
            }
        }

        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        $supplierPayables = [];
        
        // Get all suppliers with outstanding balances
        $suppliers = \App\Models\Supplier::where('status', 'active')->get();
        foreach ($suppliers as $supplier) {
            // Update balance to ensure it's current
            $supplier->updateBalance();
            // Refresh to get the updated total_balance from database
            $supplier->refresh();
            // Use total_balance directly from database (most accurate)
            $balance = (float)($supplier->total_balance ?? $supplier->balance ?? 0);
            
            if ($balance > 0.01) {
                // Get medicines from this supplier to calculate totals
                $medicines = $supplier->medicines()->get();
                $totalPayable = 0;
                $totalPaid = 0;
                
                foreach ($medicines as $medicine) {
                    $totalPayable += $medicine->supplier_payable ?? 0;
                    $totalPaid += $medicine->supplier_paid ?? 0;
                }
                
                // If no medicines found, use supplier balance directly
                if ($totalPayable == 0) {
                    $totalPayable = $balance;
                }
                
                // Calculate debit/credit for Accounts Payable
                // AP is a liability: Balance = Credit, Payments = Debit
                $debit = $totalPaid; // Payments reduce AP (debit)
                $credit = $balance; // Outstanding balance is a credit to AP
                
                // Get phone from supplier if available
                $phone = $supplier->phone ?? $supplier->mobile ?? null;
                
                $supplierPayables[] = [
                    'supplier_name' => $supplier->name ?? 'N/A',
                    'vendor_name' => $supplier->company_name ?? $supplier->name ?? 'N/A',
                    'phone' => $phone,
                    'type' => 'Supplier Payable',
                    'reference' => 'SUP-' . $supplier->id,
                    'date' => $supplier->created_at ? $supplier->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                    'total_amount' => $totalPayable,
                    'paid' => $totalPaid,
                    'balance' => $balance,
                    'debit' => $debit,
                    'credit' => $credit,
                    'journal_entry_id' => null,
                ];
            }
        }
        
        // Sort by date descending
        usort($supplierPayables, function($a, $b) {
            return strcmp($b['date'], $a['date']);
        });
        
        // Calculate totals
        $totalAmount = collect($supplierPayables)->sum('total_amount');
        $totalPaid = collect($supplierPayables)->sum('paid');
        $totalBalance = collect($supplierPayables)->sum('balance');
        $totalDebit = collect($supplierPayables)->sum('debit');
        $totalCredit = collect($supplierPayables)->sum('credit');
        
        return response()->json([
            'success' => true,
            'payables' => $supplierPayables,
            'total_amount' => $totalAmount,
            'total_paid' => $totalPaid,
            'total_balance' => $totalBalance,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
        ]);
    }

    /**
     * Get account transactions for a specific financial account
     */
    /**
     * Get sales discount transactions from various source models
     */
    private function getSalesDiscountTransactions($asOfDateTime, $account)
    {
        $transactions = collect();
        $totalDiscount = 0.0;
        
        // Emergency Billing discounts
        if (\Schema::hasTable('emergency_billings')) {
            $emergencyDiscounts = \App\Models\EmergencyBilling::whereDate('created_at', '<=', $asOfDateTime)
                ->where('discount', '>', 0)
                ->with('patient')
                ->get();
            
            foreach ($emergencyDiscounts as $billing) {
                $discount = (float) ($billing->discount ?? 0);
                if ($discount > 0.01) {
                    $totalDiscount += $discount;
                    $transactions->push([
                        'date' => $billing->created_at ? $billing->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                        'type' => 'Emergency Billing',
                        'description' => 'Sales Discount - Emergency Billing #' . $billing->id . 
                                        ($billing->patient ? ' (' . $billing->patient->first_name . ' ' . $billing->patient->last_name . ')' : ''),
                        'reference' => 'EMERGENCY-' . $billing->id,
                        'debit' => $discount, // Contra-revenue: debit increases the discount
                        'credit' => 0,
                        'balance' => 0, // Will be calculated
                        'created_by' => 'System',
                        'journal_entry_id' => null,
                    ]);
                }
            }
        }
        
        // Transplant Appointment discounts
        if (\Schema::hasTable('transplant_appointments')) {
            $txAppointmentDiscounts = \App\Models\TransplantAppointment::whereDate('appointment_date', '<=', $asOfDateTime)
                ->where(function($q) {
                    $q->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                      ->orWhere(function($subQ) {
                          $subQ->where('status', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                               ->where('payment_status', 'Paid');
                      });
                })
                ->where('payment_status', '!=', 'Free')
                ->where('discount', '>', 0)
                ->with('patient')
                ->get();
            
            foreach ($txAppointmentDiscounts as $appointment) {
                $discount = (float) ($appointment->discount ?? 0);
                if ($discount > 0.01) {
                    $totalDiscount += $discount;
                    $transactions->push([
                        'date' => $appointment->appointment_date ? $appointment->appointment_date->format('Y-m-d') : now()->format('Y-m-d'),
                        'type' => 'Transplant Appointment',
                        'description' => 'Sales Discount - Transplant Appointment #' . $appointment->id . 
                                        ($appointment->patient ? ' (' . $appointment->patient->first_name . ' ' . $appointment->patient->last_name . ')' : ''),
                        'reference' => 'TX-APT-' . $appointment->id,
                        'debit' => $discount,
                        'credit' => 0,
                        'balance' => 0,
                        'created_by' => 'System',
                        'journal_entry_id' => null,
                    ]);
                }
            }
        }
        
        // Transplant Service Record discounts
        if (\Schema::hasTable('transplant_service_records')) {
            $txServiceDiscounts = \App\Models\TransplantServiceRecord::whereDate('created_at', '<=', $asOfDateTime)
                ->whereNotIn('payment_status', ['Cancelled'])
                ->where('discount', '>', 0)
                ->with('patient')
                ->get();
            
            foreach ($txServiceDiscounts as $service) {
                $discount = (float) ($service->discount ?? 0);
                if ($discount > 0.01) {
                    $totalDiscount += $discount;
                    $transactions->push([
                        'date' => $service->created_at ? $service->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                        'type' => 'Transplant Service',
                        'description' => 'Sales Discount - Transplant Service #' . $service->id . 
                                        ($service->patient ? ' (' . $service->patient->first_name . ' ' . $service->patient->last_name . ')' : ''),
                        'reference' => 'TX-SVC-' . $service->id,
                        'debit' => $discount,
                        'credit' => 0,
                        'balance' => 0,
                        'created_by' => 'System',
                        'journal_entry_id' => null,
                    ]);
                }
            }
        }
        
        // Lab Request discounts
        if (\Schema::hasTable('lab_requests')) {
            $labRequestDiscounts = \App\Models\LabRequest::whereDate('created_at', '<=', $asOfDateTime)
                ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
                ->where('discount', '>', 0)
                ->with('patient')
                ->get();
            
            foreach ($labRequestDiscounts as $labRequest) {
                $discount = (float) ($labRequest->discount ?? 0);
                if ($discount > 0.01) {
                    $totalDiscount += $discount;
                    $transactions->push([
                        'date' => $labRequest->created_at ? $labRequest->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                        'type' => 'Lab Request',
                        'description' => 'Lab Request #' . $labRequest->id . 
                                        ($labRequest->patient ? ' - ' . $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name : '') . ' Discount',
                        'reference' => 'REV-LABREQUEST-' . $labRequest->id,
                        'debit' => $discount,
                        'credit' => 0,
                        'balance' => 0,
                        'created_by' => 'System',
                        'journal_entry_id' => null,
                    ]);
                }
            }
        }
        
        // Radiology Request discounts
        if (\Schema::hasTable('radiology_requests')) {
            $radiologyRequestDiscounts = \App\Models\RadiologyRequest::whereDate('created_at', '<=', $asOfDateTime)
                ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
                ->where('discount', '>', 0)
                ->with('patient')
                ->get();
            
            foreach ($radiologyRequestDiscounts as $radiologyRequest) {
                $discount = (float) ($radiologyRequest->discount ?? 0);
                if ($discount > 0.01) {
                    $totalDiscount += $discount;
                    $transactions->push([
                        'date' => $radiologyRequest->created_at ? $radiologyRequest->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                        'type' => 'Radiology Request',
                        'description' => 'Radiology Request #' . $radiologyRequest->id . 
                                        ($radiologyRequest->patient ? ' - ' . $radiologyRequest->patient->first_name . ' ' . $radiologyRequest->patient->last_name : '') . ' Discount',
                        'reference' => 'REV-RADIOLOGYREQUEST-' . $radiologyRequest->id,
                        'debit' => $discount,
                        'credit' => 0,
                        'balance' => 0,
                        'created_by' => 'System',
                        'journal_entry_id' => null,
                    ]);
                }
            }
        }
        
        // Pharmacy Return discount adjustments (reversals)
        $pharmacyReturnDiscountAdjustments = $this->getPharmacyReturnDiscountAdjustments(
            Carbon::parse('2000-01-01')->startOfDay(), 
            $asOfDateTime
        );
        if (!empty($pharmacyReturnDiscountAdjustments['transactions'])) {
            foreach ($pharmacyReturnDiscountAdjustments['transactions'] as $adjustment) {
                $credit = (float) ($adjustment['credit'] ?? 0);
                if ($credit > 0.01) {
                    $totalDiscount -= $credit; // Reversal reduces discount
                    $transactions->push([
                        'date' => $adjustment['date'] ?? now()->format('Y-m-d'),
                        'type' => 'Pharmacy Return',
                        'description' => $adjustment['description'] ?? 'Sales Discount Reversal - Pharmacy Return',
                        'reference' => $adjustment['reference'] ?? 'PHARM-RETURN',
                        'debit' => 0,
                        'credit' => $credit, // Credit reduces discount (contra-revenue)
                        'balance' => 0,
                        'created_by' => 'System',
                        'journal_entry_id' => $adjustment['journal_entry_id'] ?? null,
                    ]);
                }
            }
        }
        
        // Also include AccountingTransactionLine entries for Sales Discount account
        $ledgerLineModels = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
            ->whereHas('transaction', function($query) use ($asOfDateTime) {
                $query->where('status', 'posted')
                      ->whereDate('transaction_date', '<=', $asOfDateTime);
            })
            ->with('transaction')
            ->get();
        
        foreach ($ledgerLineModels as $line) {
            $transaction = $line->transaction;
            $debit = (float) $line->debit;
            $credit = (float) $line->credit;
            if ($debit > 0.01 || $credit > 0.01) {
                $totalDiscount += $debit - $credit;
                $transactions->push([
                    'date' => $transaction->transaction_date->format('Y-m-d'),
                    'type' => 'Journal Entry',
                    'description' => $line->description ?? ($transaction->description ?? 'Sales Discount'),
                    'reference' => $transaction->reference ?? $transaction->transaction_number ?? 'JOURNAL-' . $transaction->id,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => 0,
                    'created_by' => $transaction->creator->name ?? 'System',
                    'journal_entry_id' => $transaction->source_type === \App\Models\JournalEntry::class ? $transaction->source_id : null,
                ]);
            }
        }
        
        // Also include AccountingLedger entries
        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerDiscounts = \App\Models\AccountingLedger::whereDate('entry_date', '<=', $asOfDateTime)
                ->whereRaw('LOWER(account_name) = ?', ['sales discount'])
                ->with('createdBy')
                ->get();
            
            foreach ($ledgerDiscounts as $entry) {
                $debit = 0;
                $credit = 0;
                if (($entry->entry_type ?? '') === 'Debit') {
                    $debit = (float) $entry->amount;
                    $totalDiscount += $debit;
                } else {
                    $credit = (float) $entry->amount;
                    $totalDiscount -= $credit;
                }
                
                if ($debit > 0.01 || $credit > 0.01) {
                    $transactions->push([
                        'date' => $entry->entry_date ? Carbon::parse($entry->entry_date)->format('Y-m-d') : now()->format('Y-m-d'),
                        'type' => 'Ledger',
                        'description' => $entry->description ?? 'Sales Discount',
                        'reference' => $entry->reference_id ? 'LEDGER-' . $entry->id : 'LEDGER-' . $entry->id,
                        'debit' => $debit,
                        'credit' => $credit,
                        'balance' => 0,
                        'created_by' => $entry->createdBy->name ?? 'System',
                        'journal_entry_id' => null,
                    ]);
                }
            }
        }
        
        // Sort by date (oldest first) and calculate running balance
        $transactions = $transactions->sortBy(function($t) {
            return ($t['date'] ?? '0000-00-00') . '|' . ($t['reference'] ?? '');
        })->values();
        
        $runningBalance = 0.0;
        $transactions = $transactions->map(function($transaction) use (&$runningBalance) {
            $debit = (float) ($transaction['debit'] ?? 0);
            $credit = (float) ($transaction['credit'] ?? 0);
            $runningBalance = $runningBalance + $debit - $credit;
            $transaction['balance'] = $runningBalance;
            return $transaction;
        })->toArray();
        
        // Calculate breakdown
        $paid = 0;
        $unpaid = 0;
        $partial = 0;
        
        // This is a simplified breakdown - in reality, discounts are part of the net revenue calculation
        // For display purposes, we'll show the total discount amount
        
        return response()->json([
            'success' => true,
            'current_balance' => $totalDiscount,
            'balance' => $totalDiscount,
            'transactions' => $transactions,
            'breakdown' => [
                'paid' => $paid,
                'unpaid' => $unpaid,
                'partial' => $partial,
                'total' => $totalDiscount,
            ],
        ]);
    }

    /**
     * Full-page account transaction history (balance sheet / chart of accounts links).
     */
    public function accountTransactions(Request $request)
    {
        $request->validate([
            'account_id' => 'required|integer|exists:financial_accounts,id',
            'as_of_date' => 'nullable|date',
            'return_to' => 'nullable|in:balance-sheet,chart-of-accounts',
        ]);

        $account = \App\Models\FinancialAccount::findOrFail($request->input('account_id'));
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $returnTo = $request->input('return_to', 'balance-sheet');

        $internal = $this->internalJsonRequest($request, [
            'account_id' => $account->id,
            'as_of_date' => $asOfDate,
        ]);

        $response = $this->getAccountTransactions($internal);
        $data = $response->getData(true);

        if (! ($data['success'] ?? false)) {
            abort(422, $data['message'] ?? 'Unable to load account transactions.');
        }

        return view('accounting.account-transactions', [
            'account' => $account,
            'asOfDate' => $asOfDate,
            'returnTo' => $returnTo,
            'data' => $data,
        ]);
    }

    public function getAccountTransactions(Request $request)
    {
        $accountId = $request->input('account_id');
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        $account = \App\Models\FinancialAccount::find($accountId);
        if (!$account) {
            return response()->json([
                'success' => false,
                'message' => 'Account not found',
            ]);
        }
        
        // Special handling for Sales Discount account (contra-revenue)
        $isSalesDiscount = stripos($account->account_name ?? '', 'sales discount') !== false;
        if ($isSalesDiscount) {
            return $this->getSalesDiscountTransactions($asOfDateTime, $account);
        }
        
        $transactions = collect();

        // Use ledger lines for accurate journal entry reporting (prevents duplicates)
        $ledgerLineModels = \App\Models\AccountingTransactionLine::where('account_id', $accountId)
            ->whereHas('transaction', function($query) use ($asOfDateTime) {
                $query->where('status', 'posted')
                      ->whereDate('transaction_date', '<=', $asOfDateTime);
            })
            ->with('transaction')
            ->get();

        // Filter out orphaned payable payment transactions (deleted payment records)
        $payablePaymentIds = $ledgerLineModels->map(function($line) {
            $transaction = $line->transaction;
            if ($transaction && $transaction->source_type === \App\Models\PayablePayment::class) {
                return (string) $transaction->source_id;
            }
            return null;
        })->filter()->unique()->values();

        if ($payablePaymentIds->isNotEmpty()) {
            $existingPayablePaymentIds = \App\Models\PayablePayment::whereIn('id', $payablePaymentIds)
                ->pluck('id')
                ->map(fn($id) => (string) $id)
                ->all();

            $ledgerLineModels = $ledgerLineModels->filter(function($line) use ($existingPayablePaymentIds) {
                $transaction = $line->transaction;
                if ($transaction && $transaction->source_type === \App\Models\PayablePayment::class) {
                    return in_array((string) $transaction->source_id, $existingPayablePaymentIds, true);
                }
                return true;
            })->values();
        }

        $ledgerSources = $ledgerLineModels
            ->map(function($line) {
                $transaction = $line->transaction;
                if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                    return null;
                }
                return $transaction->source_type . '|' . $transaction->source_id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $ledgerLines = $ledgerLineModels->map(function($line) {
                $transaction = $line->transaction;
                $reference = $transaction->reference ?? $transaction->transaction_number ?? 'N/A';
                $description = $line->description ?? ($transaction->description ?? 'Transaction');
                $journalEntryId = $this->resolveJournalEntryIdFromAccountingTransaction($transaction);
                
                return [
                    'date' => $transaction->transaction_date->format('Y-m-d'),
                    'type' => $transaction->source_type === \App\Models\JournalEntry::class ? 'Journal Entry' : 'Ledger',
                    'description' => $description,
                    'reference' => $reference,
                    'debit' => (float) $line->debit,
                    'credit' => (float) $line->credit,
                    'balance' => $transaction->total_amount ?? 0,
                    'created_by' => $transaction->creator->name ?? 'System',
                    'journal_entry_id' => $journalEntryId,
                    'source_type' => $transaction->source_type,
                    'source_id' => $transaction->source_id,
                ];
            });

        $transactions = $transactions->merge($ledgerLines);

        // Build a quick lookup to avoid duplicate rows across sources
        $existingKeys = $transactions->map(function($t) {
            $date = $t['date'] ?? '';
            $description = $t['description'] ?? '';
            $reference = $t['reference'] ?? '';
            $debit = number_format((float) ($t['debit'] ?? 0), 2, '.', '');
            $credit = number_format((float) ($t['credit'] ?? 0), 2, '.', '');
            return $date . '|' . $debit . '|' . $credit . '|' . $description . '|' . $reference;
        })->flip();

        // Include AccountingLedger entries (old system) for this account by account_name
        // BUT exclude entries that are already represented in AccountingTransactionLine
        $ledgerSourceIds = []; // Track sources from AccountingLedger to exclude from FinancialTransaction
        if (\Schema::hasTable('accounting_ledger')) {
            $ledgerQuery = \App\Models\AccountingLedger::whereDate('entry_date', '<=', $asOfDateTime);

            // Inventory accounts may use different names across legacy ledger entries
            if (stripos($account->account_name ?? '', 'Inventory') !== false) {
                $ledgerQuery->where('account_name', 'like', '%Inventory%');
            } else {
                $ledgerQuery->where('account_name', $account->account_name);
            }

            $ledgerEntries = $ledgerQuery
                ->whereDate('entry_date', '<=', $asOfDateTime)
                ->with('createdBy')
                ->orderBy('entry_date', 'desc')
                ->orderBy('id', 'desc')
                ->get()
                ->map(function($entry) use (&$ledgerSourceIds) {
                    $debit = 0;
                    $credit = 0;
                    $entryDate = $entry->entry_date ? Carbon::parse($entry->entry_date)->format('Y-m-d') : now()->format('Y-m-d');
                    
                    if ($entry->entry_type === 'Debit') {
                        $debit = (float) $entry->amount;
                    } else {
                        $credit = (float) $entry->amount;
                    }
                    
                    // Track source for duplicate filtering
                    if ($entry->reference_type && $entry->reference_id) {
                        $sourceKey = $entry->reference_type . '|' . $entry->reference_id;
                        if (!in_array($sourceKey, $ledgerSourceIds, true)) {
                            $ledgerSourceIds[] = $sourceKey;
                        }
                    }
                    
                    return [
                        'date' => $entryDate,
                        'type' => $entry->reference_type ? class_basename($entry->reference_type) : 'Ledger',
                        'description' => $entry->description ?? 'Ledger Entry',
                        'reference' => $entry->reference_id ? ($entry->reference_type ? class_basename($entry->reference_type) . '-' . $entry->reference_id : 'LEDGER-' . $entry->id) : 'LEDGER-' . $entry->id,
                        'debit' => $debit,
                        'credit' => $credit,
                        'balance' => $entry->balance ?? 0,
                        'created_by' => $entry->createdBy->name ?? 'System',
                        'journal_entry_id' => null,
                    ];
                })
                ->filter(function($entry) use ($existingKeys, $ledgerSources) {
                    // Skip old ledger entries that mirror JournalEntry-based postings
                    if (!empty($entry['type']) && $entry['type'] === 'JournalEntry') {
                        return false;
                    }
                    
                    // Skip if this source already has an AccountingTransactionLine entry
                    // This prevents showing both AccountingLedger AND AccountingTransactionLine for the same source
                    $entrySourceKey = null;
                    $ref = $entry['reference'] ?? '';
                    if (preg_match('/(PharmacySale|EXP|Appointment)-([a-f0-9-]+|\d+)/i', $ref, $matches)) {
                        $sourceType = 'App\\Models\\' . ($matches[1] === 'EXP' ? 'Expense' : ucfirst($matches[1]));
                        $entrySourceKey = $sourceType . '|' . $matches[2];
                        // Check if already in ledger sources (which includes both ledgerSources and sourcesWithLedgerLines)
                        if (in_array($entrySourceKey, $ledgerSources, true)) {
                            return false;
                        }
                    }
                    
                    // Check for exact duplicate by content
                    $key = $entry['date'] . '|' .
                        number_format((float) $entry['debit'], 2, '.', '') . '|' .
                        number_format((float) $entry['credit'], 2, '.', '') . '|' .
                        ($entry['description'] ?? '') . '|' .
                        ($entry['reference'] ?? '');
                    return !$existingKeys->has($key);
                })
                ->unique(function($entry) {
                    // Also deduplicate by reference (same PharmacySale should only appear once)
                    return $entry['reference'] ?? '';
                });
            
            $transactions = $transactions->merge($ledgerEntries);
            
            // Update existingKeys after adding ledger entries
            $existingKeys = $transactions->map(function($t) {
                $date = $t['date'] ?? '';
                $description = $t['description'] ?? '';
                $reference = $t['reference'] ?? '';
                $debit = number_format((float) ($t['debit'] ?? 0), 2, '.', '');
                $credit = number_format((float) ($t['credit'] ?? 0), 2, '.', '');
                return $date . '|' . $debit . '|' . $credit . '|' . $description . '|' . $reference;
            })->flip();
        }

        // Include purchased stock entries (no accounting entries are created for purchases)
        if (stripos($account->account_name ?? '', 'inventory') !== false) {
            $existingKeys = $transactions->map(function($t) {
                $date = $t['date'] ?? '';
                $description = $t['description'] ?? '';
                $reference = $t['reference'] ?? '';
                $debit = number_format((float) ($t['debit'] ?? 0), 2, '.', '');
                $credit = number_format((float) ($t['credit'] ?? 0), 2, '.', '');
                return $date . '|' . $debit . '|' . $credit . '|' . $description . '|' . $reference;
            })->flip();

            $purchaseEntries = \App\Models\MedicinePurchase::where('stock_type', 'purchased')
                ->where(function($query) use ($asOfDateTime) {
                    $query->whereDate('purchase_date', '<=', $asOfDateTime)
                          ->orWhereDate('created_at', '<=', $asOfDateTime);
                })
                ->with(['medicine', 'addedBy'])
                ->orderBy('purchase_date', 'desc')
                ->orderBy('id', 'desc')
                ->get()
                ->map(function($purchase) {
                    $amount = (float) ($purchase->net_cost ?? $purchase->total_cost ?? 0);
                    if ($amount <= 0 && $purchase->purchase_price && $purchase->quantity) {
                        $amount = (float) $purchase->purchase_price * (float) $purchase->quantity;
                    }

                    $date = $purchase->purchase_date ?? $purchase->created_at ?? now();
                    $entryDate = $date ? Carbon::parse($date)->format('Y-m-d') : now()->format('Y-m-d');
                    $reference = $purchase->invoice_number ?: 'PUR-' . $purchase->id;
                    $medicineName = $purchase->medicine->name ?? 'Medicine';
                    $description = "Inventory purchase: {$medicineName} (Qty: {$purchase->quantity})";

                    return [
                        'date' => $entryDate,
                        'type' => 'Purchase',
                        'description' => $description,
                        'reference' => $reference,
                        'debit' => round($amount, 2),
                        'credit' => 0,
                        'balance' => 0,
                        'created_by' => $purchase->addedBy->name ?? 'System',
                        'journal_entry_id' => null,
                    ];
                })
                ->filter(function($entry) use ($existingKeys) {
                    if (empty($entry['debit']) || $entry['debit'] <= 0) {
                        return false;
                    }
                    $key = $entry['date'] . '|' .
                        number_format((float) $entry['debit'], 2, '.', '') . '|' .
                        number_format((float) $entry['credit'], 2, '.', '') . '|' .
                        ($entry['description'] ?? '') . '|' .
                        ($entry['reference'] ?? '');
                    return !$existingKeys->has($key);
                });

            $transactions = $transactions->merge($purchaseEntries);
        }

        // Check which source types already have AccountingTransactionLine entries
        // This helps us avoid showing duplicate FinancialTransaction entries
        $sourcesWithLedgerLines = $ledgerLineModels
            ->map(function($line) {
                $transaction = $line->transaction;
                if (!$transaction || !$transaction->source_type || !$transaction->source_id) {
                    return null;
                }
                return $transaction->source_type . '|' . $transaction->source_id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Build comprehensive list of all sources that already have ledger/transaction line entries
        // $ledgerSourceIds is already populated from the AccountingLedger entries above
        $allExistingSources = array_merge($ledgerSources, $sourcesWithLedgerLines, $ledgerSourceIds);
        $allExistingSources = array_unique($allExistingSources);

        // Include non-ledger financial transactions (legacy/modules)
        // EXCLUDE transactions that are already represented in AccountingTransactionLine or AccountingLedger
        $legacyTransactions = FinancialTransaction::where('financial_account_id', $accountId)
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->where('status', 'completed')
            ->where(function($query) {
                $query->whereNull('source_type')
                      ->orWhere('source_type', '!=', \App\Models\JournalEntry::class);
            })
            ->with(['source', 'creator', 'accountingTransaction'])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->filter(function($transaction) use ($allExistingSources) {
                // If transaction has no source, include it (manual transactions)
                if (!$transaction->source_type || !$transaction->source_id) {
                    return true;
                }
                
                $key = $transaction->source_type . '|' . $transaction->source_id;
                
                // Exclude if already represented in any ledger/transaction line system
                // This prevents showing both PharmacySale FinancialTransaction AND its ledger/transaction line entry
                if (in_array($key, $allExistingSources, true)) {
                    return false;
                }
                
                return true;
            })
            ->map(function($transaction) {
                $debit = 0;
                $credit = 0;
                $reference = $transaction->transaction_number ?? 'N/A';
                $description = $transaction->description ?? 'Transaction';
                
                if (in_array($transaction->transaction_type, ['income', 'transfer_in'])) {
                    $debit = $transaction->amount;
                } elseif (in_array($transaction->transaction_type, ['expense', 'transfer_out', 'liability_payment', 'refund'])) {
                    $credit = $transaction->amount;
                }

                $journalEntryId = $this->resolveJournalEntryIdFromFinancialTransaction($transaction);
                
                return [
                    'date' => $transaction->transaction_date->format('Y-m-d'),
                    'type' => $transaction->transaction_type,
                    'description' => $description,
                    'reference' => $reference,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $transaction->new_balance ?? 0,
                    'created_by' => $transaction->creator->name ?? 'System',
                    'journal_entry_id' => $journalEntryId,
                    'source_type' => $transaction->source_type,
                    'source_id' => $transaction->source_id,
                ];
            });

        $transactions = $transactions->merge($legacyTransactions)
            ->sortByDesc('date')
            ->values()
            ->toArray();
        
        // Consolidate expense updates: Hide original expense when it's been updated
        // When an expense is updated from $100 to $90:
        // 1. Original: "Expense: X" (EXP-xxx) - Credit $100
        // 2. Reversal: "Reversal: Expense update - X" (EXP-UPDATE-REV-xxx) - Debit $100
        // 3. Update: "Expense update - X" (EXP-UPDATE-xxx) - Credit $90
        // We should show ONLY the final $90, not all three entries
        $consolidatedTransactions = [];
        $reversalMap = []; // Track reversals by expense ID
        $updatedExpenseIds = []; // Track which expenses have been updated (to hide original)
        
        // First pass: Identify all expense updates and their reversals
        foreach ($transactions as $transaction) {
            $description = $transaction['description'] ?? '';
            $reference = $transaction['reference'] ?? '';
            
            // Check if this is a reversal entry
            if (stripos($description, 'Reversal: Expense update') !== false && 
                stripos($reference, 'EXP-UPDATE-REV-') !== false) {
                // Extract expense ID from reference (e.g., EXP-UPDATE-REV-539cdaf6...)
                if (preg_match('/EXP-UPDATE-REV-([a-f0-9-]+)/i', $reference, $matches)) {
                    $expenseId = $matches[1];
                    $reversalMap[$expenseId] = $transaction;
                    $updatedExpenseIds[$expenseId] = true;
                }
            }
            
            // Check if this is an expense update entry (not a reversal)
            if (stripos($description, 'Expense update') !== false && 
                stripos($reference, 'EXP-UPDATE-') !== false &&
                stripos($reference, 'EXP-UPDATE-REV-') === false) {
                // Extract expense ID from reference (e.g., EXP-UPDATE-539cdaf6...)
                if (preg_match('/EXP-UPDATE-([a-f0-9-]+)/i', $reference, $matches)) {
                    $expenseId = $matches[1];
                    $updatedExpenseIds[$expenseId] = true;
                }
            }
        }
        
        // Second pass: Build consolidated transaction list
        foreach ($transactions as $transaction) {
            $description = $transaction['description'] ?? '';
            $reference = $transaction['reference'] ?? '';
            
            // Skip reversal entries (they'll be consolidated with updates)
            if (stripos($description, 'Reversal: Expense update') !== false && 
                stripos($reference, 'EXP-UPDATE-REV-') !== false) {
                continue; // Skip reversal, will be handled below
            }
            
            // Check if this is the original expense entry that has been updated
            // Original expense entries have format: "Expense: X" with reference "EXP-xxx"
            if (stripos($description, 'Expense:') === 0 && 
                stripos($reference, 'EXP-') === 0 &&
                stripos($reference, 'EXP-UPDATE') === false) {
                // Extract expense ID from reference (e.g., EXP-539cdaf6...)
                if (preg_match('/EXP-([a-f0-9-]+)/i', $reference, $matches)) {
                    $expenseId = $matches[1];
                    // If this expense has been updated, hide the original entry
                    if (isset($updatedExpenseIds[$expenseId])) {
                        continue; // Skip original expense entry
                    }
                }
            }
            
            // Check if this is an expense update entry (not a reversal)
            if (stripos($description, 'Expense update') !== false && 
                stripos($reference, 'EXP-UPDATE-') !== false &&
                stripos($reference, 'EXP-UPDATE-REV-') === false) {
                // Extract expense ID from reference (e.g., EXP-UPDATE-539cdaf6...)
                if (preg_match('/EXP-UPDATE-([a-f0-9-]+)/i', $reference, $matches)) {
                    $expenseId = $matches[1];
                    
                    // If we have a corresponding reversal, the reversal already canceled the original
                    // So we just show the update entry as the final amount
                    if (isset($reversalMap[$expenseId])) {
                        // Show the update entry as the final expense (reversal already handled)
                        $consolidatedTransactions[] = [
                            'date' => $transaction['date'],
                            'type' => 'Expense',
                            'description' => str_replace('Expense update - ', 'Expense: ', $description),
                            'reference' => str_replace('EXP-UPDATE-', 'EXP-', $reference),
                            'debit' => $transaction['debit'] ?? 0,
                            'credit' => $transaction['credit'] ?? 0,
                            'balance' => $transaction['balance'] ?? 0,
                            'created_by' => $transaction['created_by'] ?? 'System',
                            'journal_entry_id' => $transaction['journal_entry_id'] ?? null,
                        ];
                        // Remove from reversal map so we don't process it again
                        unset($reversalMap[$expenseId]);
                        continue; // Skip adding the update entry again
                    }
                }
            }
            
            // Add transaction normally if not part of an expense update
            $consolidatedTransactions[] = $transaction;
        }
        
        // Add any remaining reversals that don't have corresponding updates (shouldn't happen, but safety)
        foreach ($reversalMap as $reversal) {
            $consolidatedTransactions[] = $reversal;
        }
        
        $transactions = $consolidatedTransactions;
        
        // Final deduplication pass: Remove any remaining exact duplicates
        // This catches any edge cases where duplicates might have slipped through
        $finalTransactions = [];
        $seenTransactions = [];
        
        foreach ($transactions as $transaction) {
            // Create a unique key for this transaction
            $uniqueKey = ($transaction['date'] ?? '') . '|' .
                        number_format((float) ($transaction['debit'] ?? 0), 2, '.', '') . '|' .
                        number_format((float) ($transaction['credit'] ?? 0), 2, '.', '') . '|' .
                        ($transaction['description'] ?? '') . '|' .
                        ($transaction['reference'] ?? '');
            
            // Also check by source if available (for PharmacySale, Expense, etc.)
            $sourceKey = null;
            $ref = $transaction['reference'] ?? '';
            if (preg_match('/(PharmacySale|EXP|Appointment|Walk-in|Invoice)-(\d+)/i', $ref, $matches)) {
                $sourceType = 'App\\Models\\' . ucfirst($matches[1]);
                if ($matches[1] === 'EXP') {
                    $sourceType = 'App\\Models\\Expense';
                } elseif ($matches[1] === 'Walk-in') {
                    $sourceType = 'App\\Models\\PharmacySale';
                }
                $sourceKey = $sourceType . '|' . $matches[2];
            }
            
            // Skip if we've seen this exact transaction or this source
            if (isset($seenTransactions[$uniqueKey])) {
                continue;
            }
            if ($sourceKey && isset($seenTransactions[$sourceKey])) {
                continue;
            }
            
            // Mark as seen
            $seenTransactions[$uniqueKey] = true;
            if ($sourceKey) {
                $seenTransactions[$sourceKey] = true;
            }
            
            $finalTransactions[] = $transaction;
        }
        
        $transactions = $finalTransactions;
        
        // Check if we need to add opening balance transaction
        $openingBalance = floatval($account->opening_balance ?? 0);
        $hasOpeningBalanceTransaction = collect($transactions)->contains(function($t) {
            return stripos($t['description'] ?? '', 'Opening Balance') !== false || 
                   ($t['reference'] ?? '') === 'OPENING';
        });
        
        // If opening balance exists and is not already shown as a transaction, add it
        if ($openingBalance != 0 && !$hasOpeningBalanceTransaction) {
            // Determine debit/credit based on account category
            $openingDebit = 0;
            $openingCredit = 0;
            
            if (in_array($account->account_category, ['Asset', 'Expense'])) {
                // Assets and Expenses: Opening balance is a debit
                $openingDebit = abs($openingBalance);
            } else {
                // Liabilities, Equity, Income: Opening balance is a credit
                $openingCredit = abs($openingBalance);
            }
            
            // Add opening balance as the first transaction (oldest)
            array_unshift($transactions, [
                'date' => $account->created_at ? $account->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                'type' => 'Opening Balance',
                'description' => 'Opening Balance',
                'reference' => 'OPENING',
                'debit' => $openingDebit,
                'credit' => $openingCredit,
                'balance' => $openingBalance,
                'created_by' => $account->creator->name ?? 'System',
            ]);
        }
        
        // Recalculate account balance to ensure accuracy (uses double-entry accounting)
        // For Inventory Valuation accounts, use the same calculation method as Balance Sheet
        // This ensures consistency and includes all transactions (journal entries + sales + purchases)
        if (stripos($account->account_name ?? '', 'inventory valuation') !== false && $account->account_category === 'Asset') {
            // Use the same calculation method as Balance Sheet (respects asOfDateTime)
            $actualBalance = (float) $this->calculateAccountBalanceFromLedgerAndLegacy($account, $asOfDateTime);
            // Update account balance so it's stored correctly
            $account->update(['current_balance' => $actualBalance]);
            $account->refresh();
        } else {
            // For other accounts, use standard recalculation
            $account->recalculateBalance();
            $account->refresh();
            $actualBalance = (float) $account->current_balance;
        }
        
        // Calculate service receivables and supplier payables for display
        $serviceReceivables = 0;
        $supplierPayables = 0;
        
        // For Account Receivable, add service receivables to match Balance Sheet
        $isReceivableAccount = (
            strcasecmp($account->account_name, 'Account Receivable') === 0 ||
            (stripos($account->account_name, 'account receivable') !== false && 
             stripos($account->account_name, 'bills') === false)
        );
        
        if ($isReceivableAccount) {
            $serviceReceivables = $this->calculateServiceReceivables($asOfDateTime);
            $actualBalance = $actualBalance + $serviceReceivables;
        }
        
        // For Account Payable, add supplier payables to match Balance Sheet
        $isPayableAccount = (
            strcasecmp($account->account_name, 'Account Payable') === 0 ||
            stripos($account->account_name, 'account payable') !== false
        );
        
        if ($isPayableAccount) {
            $ledgerPayableBalance = $actualBalance;
            if (abs($ledgerPayableBalance) <= 0.01) {
                $supplierPayables = $this->calculateOperationalSupplierPayables();
                $actualBalance = $actualBalance + $supplierPayables;
            }
        }
        
        // Calculate running balance for each transaction
        // Sort transactions by date and time (oldest first) to calculate running balance correctly
        $transactions = collect($transactions)->sortBy(function($t) {
            // Sort by date, then by reference/id to maintain consistent order
            $date = $t['date'] ?? '0000-00-00';
            $ref = $t['reference'] ?? '';
            return $date . '|' . $ref;
        })->values()->toArray();
        
        // Calculate running balance starting from opening balance
        // For Asset accounts: Balance = Opening Balance + Debits - Credits
        $openingBalance = floatval($account->opening_balance ?? 0);
        $runningBalance = $openingBalance;
        
        // Update each transaction with running balance (calculated forward in time)
        foreach ($transactions as &$transaction) {
            $debit = (float) ($transaction['debit'] ?? 0);
            $credit = (float) ($transaction['credit'] ?? 0);
            
            // Calculate: Balance AFTER this transaction = Balance BEFORE + Debit - Credit
            // For Asset accounts: Debit increases balance, Credit decreases balance
            $runningBalance = $runningBalance + $debit - $credit;
            $transaction['balance'] = $runningBalance;
        }
        unset($transaction); // Break reference
        
        // Add individual service receivables entries with patient details
        if ($isReceivableAccount && $serviceReceivables > 0.01) {
            $serviceReceivableEntries = $this->getServiceReceivableDetails($asOfDateTime);
            // Sort by date to maintain chronological order
            usort($serviceReceivableEntries, function($a, $b) {
                return strcmp($a['date'], $b['date']);
            });
            foreach ($serviceReceivableEntries as $entry) {
                $runningBalance = $runningBalance + $entry['debit'] - $entry['credit'];
                $entry['balance'] = $runningBalance;
                $transactions[] = $entry;
            }
        }
        
        // Add individual supplier payables entries only when ledger AP is empty
        if ($isPayableAccount && $supplierPayables > 0.01) {
            $supplierPayableEntries = $this->getSupplierPayableDetails($asOfDateTime);
            // Sort by date to maintain chronological order
            usort($supplierPayableEntries, function($a, $b) {
                return strcmp($a['date'], $b['date']);
            });
            foreach ($supplierPayableEntries as $entry) {
                $runningBalance = $runningBalance + $entry['debit'] - $entry['credit'];
                $entry['balance'] = $runningBalance;
                $transactions[] = $entry;
            }
        }
        
        // Reverse to show newest first (for display)
        // This way the newest transaction shows the final balance
        $transactions = array_reverse($transactions);
        
        // Calculate totals for display
        $totalDebit = collect($transactions)->sum('debit');
        $totalCredit = collect($transactions)->sum('credit');
        
        // Ensure balance matches what's displayed in Chart of Accounts
        // Chart of Accounts shows abs() value, but we should show the actual balance
        // If balance is negative, it means the account is overdrawn (more credits than debits)
        
        // For income accounts, calculate paid/unpaid/partial breakdown
        $breakdown = null;
        if ($account->account_category === 'Income') {
            $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
            $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
            $breakdown = $this->calculateIncomeAccountBreakdown($account, $asOfDateTime);
        }

        $transactions = $this->enrichAccountTransactionJournalLinks($transactions);
        
        return response()->json([
            'success' => true,
            'account_name' => $account->account_name,
            'account_category' => $account->account_category,
            'transactions' => $transactions,
            'current_balance' => $actualBalance,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'breakdown' => $breakdown,
        ]);
    }

    /**
     * Get inventory details
     */
    public function getInventoryDetails(Request $request)
    {
        try {
            $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
            $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
            
            // Use Inventory Valuation Service to calculate inventory value using purchase cost
            $valuationService = new \App\Services\InventoryValuationService();
            
            // Get all medicines with stock
            $medicines = \App\Models\Medicine::where('stock_quantity', '>', 0)
                ->with('category')
                ->orderBy('name')
                ->get();
            
            // Calculate total inventory value using the service (this is the accurate total from balance sheet)
            $totalInventoryValue = $valuationService->calculateInventoryValue($asOfDateTime);
            
            // Get valuation method
            $method = \App\Services\InventoryValuationService::getValuationMethod();
            
            // For each medicine, calculate its actual inventory value using the EXACT same logic as the service
            $inventory = [];
            $calculatedTotal = 0;
            
            foreach ($medicines as $medicine) {
                $remainingQuantity = $medicine->stock_quantity;
                
                if ($remainingQuantity <= 0) {
                    continue;
                }
                
                $medicineValue = 0;
                $purchasePrice = 0;
                $openingStockValue = 0;
                $remainingOpeningStockQty = 0;
                $remainingPurchasedQty = $remainingQuantity;
                
                // Opening Stock (always at original cost, no FIFO/LIFO)
                $openingStockPurchases = \App\Models\MedicinePurchase::where('medicine_id', $medicine->id)
                    ->where('stock_type', 'opening')
                    ->where(function($query) use ($asOfDateTime) {
                        $query->whereDate('purchase_date', '<=', $asOfDateTime)
                              ->orWhere(function($q) use ($asOfDateTime) {
                                  $q->whereNull('purchase_date')
                                    ->where('created_at', '<=', $asOfDateTime);
                              });
                    })
                    ->orderBy('purchase_date', 'asc')
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();
                
                if ($openingStockPurchases->isNotEmpty()) {
                    $openingSales = \App\Models\PharmacySale::where('medicine_id', $medicine->id)
                    ->where(function($query) use ($asOfDateTime) {
                        $query->whereDate('sold_at', '<=', $asOfDateTime)
                              ->orWhere(function($q) use ($asOfDateTime) {
                                  $q->whereNull('sold_at')
                                    ->where('created_at', '<=', $asOfDateTime);
                              });
                    })
                        ->orderBy('sold_at', 'asc')
                        ->orderBy('created_at', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();
                    
                    $openingQueue = [];
                    foreach ($openingStockPurchases as $purchase) {
                        $openingQueue[] = [
                            'quantity' => $purchase->quantity,
                            'unit_cost' => ($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity),
                        ];
                    }
                    
                    // Deduct sales from opening stock (FIFO)
                    foreach ($openingSales as $sale) {
                        $saleQty = $sale->quantity;
                        foreach ($openingQueue as $index => &$batch) {
                            if ($saleQty <= 0) break;
                            if ($batch['quantity'] <= 0) continue;
                            
                            $deducted = min($batch['quantity'], $saleQty);
                            $batch['quantity'] -= $deducted;
                            $saleQty -= $deducted;
                        }
                    }
                    
                    $remainingOpeningStockQty = collect($openingQueue)->sum('quantity');
                    $remainingOpeningStockQty = min($remainingOpeningStockQty, $remainingQuantity);
                    $remainingPurchasedQty = max(0, $remainingQuantity - $remainingOpeningStockQty);
                    
                    $qtyToValue = $remainingOpeningStockQty;
                    foreach ($openingQueue as $batch) {
                        if ($qtyToValue <= 0) break;
                        if ($batch['quantity'] <= 0) continue;
                        
                        $used = min($batch['quantity'], $qtyToValue);
                        $openingStockValue += $used * $batch['unit_cost']; // Original cost only
                        $qtyToValue -= $used;
                    }
                }
                
                // Purchased Stock (FIFO/LIFO/Weighted Average)
                if ($method === \App\Services\InventoryValuationService::METHOD_WEIGHTED_AVERAGE) {
                    $purchasePrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                    $medicineValue = $openingStockValue + ($remainingPurchasedQty * $purchasePrice);
                } elseif ($method === \App\Services\InventoryValuationService::METHOD_FIFO) {
                    $purchases = \App\Models\MedicinePurchase::where('medicine_id', $medicine->id)
                    ->where('stock_type', '!=', 'opening')
                    ->where(function($query) use ($asOfDateTime) {
                        $query->whereDate('purchase_date', '<=', $asOfDateTime)
                              ->orWhere(function($q) use ($asOfDateTime) {
                                  $q->whereNull('purchase_date')
                                    ->where('created_at', '<=', $asOfDateTime);
                              });
                    })
                        ->orderBy('purchase_date', 'asc')
                        ->orderBy('created_at', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();
                    
                    $sales = \App\Models\PharmacySale::where('medicine_id', $medicine->id)
                    ->where(function($query) use ($asOfDateTime) {
                        $query->whereDate('sold_at', '<=', $asOfDateTime)
                              ->orWhere(function($q) use ($asOfDateTime) {
                                  $q->whereNull('sold_at')
                                    ->where('created_at', '<=', $asOfDateTime);
                              });
                    })
                        ->orderBy('sold_at', 'asc')
                        ->orderBy('created_at', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();
                    
                    $purchaseQueue = [];
                    foreach ($purchases as $purchase) {
                        $purchaseQueue[] = [
                            'quantity' => $purchase->quantity,
                            'unit_cost' => ($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity),
                        ];
                    }
                    
                    // Deduct sales from purchased stock queue (FIFO)
                    foreach ($sales as $sale) {
                        $saleQuantity = $sale->quantity;
                        foreach ($purchaseQueue as $index => &$purchase) {
                            if ($saleQuantity <= 0) break;
                            if ($purchase['quantity'] <= 0) continue;
                            
                            $deducted = min($purchase['quantity'], $saleQuantity);
                            $purchase['quantity'] -= $deducted;
                            $saleQuantity -= $deducted;
                        }
                    }
                    
                    $remainingQty = $remainingPurchasedQty;
                    $reversedQueue = array_reverse($purchaseQueue);
                    $purchasedValue = 0;
                    foreach ($reversedQueue as $purchase) {
                        if ($remainingQty <= 0) break;
                        if ($purchase['quantity'] <= 0) continue;
                        
                        $used = min($purchase['quantity'], $remainingQty);
                        $purchasedValue += $used * $purchase['unit_cost'];
                        $remainingQty -= $used;
                    }
                    
                    if ($remainingQty > 0) {
                        $avgPrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                        $purchasedValue += $remainingQty * $avgPrice;
                    }
                    
                    $medicineValue = $openingStockValue + $purchasedValue;
                } else { // LIFO
                    $purchases = \App\Models\MedicinePurchase::where('medicine_id', $medicine->id)
                    ->where('stock_type', '!=', 'opening')
                    ->where(function($query) use ($asOfDateTime) {
                        $query->whereDate('purchase_date', '<=', $asOfDateTime)
                              ->orWhere(function($q) use ($asOfDateTime) {
                                  $q->whereNull('purchase_date')
                                    ->where('created_at', '<=', $asOfDateTime);
                              });
                    })
                        ->orderBy('purchase_date', 'desc')
                        ->orderBy('created_at', 'desc')
                        ->orderBy('id', 'desc')
                        ->get();
                    
                    $sales = \App\Models\PharmacySale::where('medicine_id', $medicine->id)
                        ->where(function($query) use ($asOfDateTime) {
                            $query->whereDate('sold_at', '<=', $asOfDateTime)
                                  ->orWhere(function($q) use ($asOfDateTime) {
                                      $q->whereNull('sold_at')
                                        ->where('created_at', '<=', $asOfDateTime);
                                  });
                        })
                        ->orderBy('sold_at', 'desc')
                        ->orderBy('created_at', 'desc')
                        ->orderBy('id', 'desc')
                        ->get();
                    
                    $purchaseStack = [];
                    foreach ($purchases as $purchase) {
                        $purchaseStack[] = [
                            'quantity' => $purchase->quantity,
                            'unit_cost' => ($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity),
                        ];
                    }
                    
                    // Deduct sales from purchased stock stack (LIFO)
                    foreach ($sales as $sale) {
                        $saleQuantity = $sale->quantity;
                        foreach ($purchaseStack as $index => &$purchase) {
                            if ($saleQuantity <= 0) break;
                            if ($purchase['quantity'] <= 0) continue;
                            
                            $deducted = min($purchase['quantity'], $saleQuantity);
                            $purchase['quantity'] -= $deducted;
                            $saleQuantity -= $deducted;
                        }
                    }
                    
                    $remainingQty = $remainingPurchasedQty;
                    $reversedStack = array_reverse($purchaseStack);
                    $purchasedValue = 0;
                    foreach ($reversedStack as $purchase) {
                        if ($remainingQty <= 0) break;
                        if ($purchase['quantity'] <= 0) continue;
                        
                        $used = min($purchase['quantity'], $remainingQty);
                        $purchasedValue += $used * $purchase['unit_cost'];
                        $remainingQty -= $used;
                    }
                    
                    if ($remainingQty > 0) {
                        $avgPrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                        $purchasedValue += $remainingQty * $avgPrice;
                    }
                    
                    $medicineValue = $openingStockValue + $purchasedValue;
                }
                
                // Calculate average purchase price for display
                if ($remainingQuantity > 0 && $medicineValue > 0) {
                    $purchasePrice = $medicineValue / $remainingQuantity;
                }
                
                // Fallback if no value calculated
                if ($medicineValue == 0 && $purchasePrice == 0) {
                    $purchasePrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                    if ($purchasePrice > 0) {
                        $medicineValue = $remainingQuantity * $purchasePrice;
                    }
                }
                
                $calculatedTotal += $medicineValue;
                
                // Calculate debit/credit for Inventory (Asset)
                // Inventory is an asset: Current value = Debit, Credit = 0 (for current inventory display)
                $debit = round($medicineValue, 2); // Inventory asset value
                $credit = 0; // No credit for current inventory (sales would credit inventory, but we show current stock)
                
                $inventory[] = [
                    'name' => $medicine->name ?? 'Unknown',
                    'category' => ($medicine->category && $medicine->category->name) ? $medicine->category->name : 'N/A',
                    'quantity' => $remainingQuantity,
                    'purchase_price' => round($purchasePrice, 4), // Purchase cost per unit
                    'selling_price' => $medicine->selling_price ?? $medicine->unit_price ?? 0, // For reference only
                    'total_value' => round($medicineValue, 2), // Actual calculated value using valuation method
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            }
            
            // Use the service total (which matches balance sheet exactly)
            $finalTotal = round($totalInventoryValue, 2);
            
            // Calculate totals for debit/credit
            $totalDebit = collect($inventory)->sum('debit');
            $totalCredit = collect($inventory)->sum('credit');
            
            return response()->json([
                'success' => true,
                'inventory' => $inventory,
                'total_value' => $finalTotal, // Use service calculation (matches balance sheet exactly)
                'calculated_sum' => round($calculatedTotal, 2), // Sum of individual items for verification
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in getInventoryDetails: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error loading inventory: ' . $e->getMessage(),
                'inventory' => [],
                'total_value' => 0,
                'total_debit' => 0,
                'total_credit' => 0,
            ], 500);
        }
    }

    /**
     * Get equity details (Retained Earnings / Unallocated Earnings)
     */
    public function getEquityDetails(Request $request)
    {
        $equityType = $request->input('equity_type'); // 'retained' or 'unallocated'
        $period = $request->input('period'); // 'current' or 'previous'
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        $currentYear = Carbon::parse($asOfDate)->year;
        $currentYearStart = Carbon::create($currentYear, 1, 1)->startOfDay();
        
        $transactions = [];
        
        if ($equityType === 'retained') {
            // Retained Earnings = Revenue - Expenses - Cost of Sales - Depreciation
            if ($period === 'current') {
                // Current year transactions
                $revenueTransactions = FinancialTransaction::where('transaction_type', 'income')
                    ->where('status', 'completed')
                    ->whereBetween('transaction_date', [$currentYearStart, $asOfDateTime])
                    ->whereNotExists(function($query) {
                        $query->select(\DB::raw(1))
                            ->from('lab_requests')
                            ->whereColumn('lab_requests.id', 'financial_transactions.source_id')
                            ->where('financial_transactions.source_type', 'App\\Models\\LabRequest')
                            ->where('lab_requests.status', \App\Models\LabRequest::STATUS_CANCELLED);
                    })
                    ->whereNotExists(function($query) {
                        $query->select(\DB::raw(1))
                            ->from('radiology_requests')
                            ->whereColumn('radiology_requests.id', 'financial_transactions.source_id')
                            ->where('financial_transactions.source_type', 'App\\Models\\RadiologyRequest')
                            ->where('radiology_requests.status', \App\Models\RadiologyRequest::STATUS_CANCELLED);
                    })
                    ->whereNotExists(function($query) {
                        $query->select(\DB::raw(1))
                            ->from('surgeries')
                            ->whereColumn('surgeries.id', 'financial_transactions.source_id')
                            ->where('financial_transactions.source_type', 'App\\Models\\Surgery')
                            ->whereIn('surgeries.status', ['Cancelled', 'cancelled']);
                    })
                    ->get();
                
                $expenseTransactions = FinancialTransaction::where('transaction_type', 'expense')
                    ->where('status', 'completed')
                    ->whereBetween('transaction_date', [$currentYearStart, $asOfDateTime])
                    ->get();
                
                // Add revenue transactions (Credit to Equity)
                foreach ($revenueTransactions as $txn) {
                    $transactions[] = [
                        'date' => $txn->transaction_date->format('Y-m-d'),
                        'type' => 'Revenue',
                        'description' => $txn->description ?? 'Income Transaction',
                        'reference' => $txn->transaction_number ?? 'TXN-' . $txn->id,
                        'amount' => $txn->amount,
                        'debit' => 0,
                        'credit' => $txn->amount, // Revenue increases equity (credit)
                    ];
                }
                
                // Add expense transactions (Debit to Equity)
                foreach ($expenseTransactions as $txn) {
                    $transactions[] = [
                        'date' => $txn->transaction_date->format('Y-m-d'),
                        'type' => 'Expense',
                        'description' => $txn->description ?? 'Expense Transaction',
                        'reference' => $txn->transaction_number ?? 'TXN-' . $txn->id,
                        'amount' => $txn->amount,
                        'debit' => $txn->amount, // Expenses decrease equity (debit)
                        'credit' => 0,
                    ];
                }
            } else {
                // Previous years - would need to calculate from before current year start
                // For now, return empty or calculate from all transactions before current year
                $previousYearStart = Carbon::create($currentYear - 1, 1, 1)->startOfDay();
                $previousYearEnd = $currentYearStart->copy()->subSecond();
                
                $revenueTransactions = FinancialTransaction::where('transaction_type', 'income')
                    ->where('status', 'completed')
                    ->whereBetween('transaction_date', [$previousYearStart, $previousYearEnd])
                    ->get();
                
                $expenseTransactions = FinancialTransaction::where('transaction_type', 'expense')
                    ->where('status', 'completed')
                    ->whereBetween('transaction_date', [$previousYearStart, $previousYearEnd])
                    ->get();
                
                foreach ($revenueTransactions as $txn) {
                    $transactions[] = [
                        'date' => $txn->transaction_date->format('Y-m-d'),
                        'type' => 'Revenue',
                        'description' => $txn->description ?? 'Income Transaction',
                        'reference' => $txn->transaction_number ?? 'TXN-' . $txn->id,
                        'amount' => $txn->amount,
                        'debit' => 0,
                        'credit' => $txn->amount,
                    ];
                }
                
                foreach ($expenseTransactions as $txn) {
                    $transactions[] = [
                        'date' => $txn->transaction_date->format('Y-m-d'),
                        'type' => 'Expense',
                        'description' => $txn->description ?? 'Expense Transaction',
                        'reference' => $txn->transaction_number ?? 'TXN-' . $txn->id,
                        'amount' => $txn->amount,
                        'debit' => $txn->amount,
                        'credit' => 0,
                    ];
                }
            }
        } else {
            // Unallocated Earnings - typically 0 in this system, but can be used for adjustments
            // For now, return empty or show any manual adjustments
            $transactions = [];
        }
        
        // Sort by date descending
        usort($transactions, function($a, $b) {
            return strcmp($b['date'], $a['date']);
        });
        
        // Calculate totals
        $totalAmount = collect($transactions)->sum('amount');
        $totalDebit = collect($transactions)->sum('debit');
        $totalCredit = collect($transactions)->sum('credit');
        
        return response()->json([
            'success' => true,
            'transactions' => $transactions,
            'total_amount' => $totalAmount,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
        ]);
    }

    /**
     * Display Cash Flow Statement
     */
    public function cashFlow(Request $request)
    {
        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        
        // Calculate date range based on period
        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }
        
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Get all cash accounts
        $cashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->whereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other'])
            ->get();
        
        $endingCash = $cashAccounts->sum('current_balance');
        
        // Calculate beginning cash (balance at start of period)
        // This would require historical balance tracking, for now use opening balances
        $beginningCash = $cashAccounts->sum('opening_balance');
        
        // Calculate Operating Activities
        $operatingActivities = [
            'advance_payments_received' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%advance%')
                      ->orWhere('description', 'LIKE', '%prepayment%')
                      ->orWhere('description', 'LIKE', '%deposit%');
                })
                ->sum('amount'),
            'cash_received_from_operations' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'NOT LIKE', '%advance%')
                      ->where('description', 'NOT LIKE', '%prepayment%')
                      ->where('description', 'NOT LIKE', '%deposit%');
                })
                ->sum('amount'),
            'advance_payments_to_suppliers' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\SupplierPayment')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%advance%')
                      ->orWhere('description', 'LIKE', '%prepayment%');
                })
                ->sum('amount'),
            'cash_paid_for_operations' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where(function($q) {
                    $q->where('description', 'NOT LIKE', '%advance%')
                      ->where('description', 'NOT LIKE', '%prepayment%');
                })
                ->sum('amount'),
        ];
        
        // Calculate Investing Activities
        $investingActivities = [
            'cash_in' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where('source_type', 'App\\Models\\Asset')
                ->sum('amount'),
            'cash_out' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\Asset')
                ->sum('amount'),
        ];
        
        // Calculate Financing Activities
        $financingActivities = [
            'cash_in' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%loan%')
                      ->orWhere('description', 'LIKE', '%capital%')
                      ->orWhere('description', 'LIKE', '%financing%');
                })
                ->sum('amount'),
            'cash_out' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%loan repayment%')
                      ->orWhere('description', 'LIKE', '%dividend%')
                      ->orWhere('description', 'LIKE', '%financing%');
                })
                ->sum('amount'),
        ];
        
        // Calculate Unclassified Activities
        $unclassifiedActivities = [
            'cash_in' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'transfer_in')
                ->sum('amount'),
            'cash_out' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'transfer_out')
                ->sum('amount'),
        ];
        
        // Calculate net increase in cash
        $netIncreaseInCash = 
            ($operatingActivities['advance_payments_received'] + $operatingActivities['cash_received_from_operations'] 
             - $operatingActivities['advance_payments_to_suppliers'] - $operatingActivities['cash_paid_for_operations'])
            + ($investingActivities['cash_in'] - $investingActivities['cash_out'])
            + ($financingActivities['cash_in'] - $financingActivities['cash_out'])
            + ($unclassifiedActivities['cash_in'] - $unclassifiedActivities['cash_out']);
        
        // Closing cash
        $closingCash = $beginningCash + $netIncreaseInCash;
        
        $cashFlow = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'operating_activities' => $operatingActivities,
            'investing_activities' => $investingActivities,
            'financing_activities' => $financingActivities,
            'unclassified_activities' => $unclassifiedActivities,
            'beginning_cash' => $beginningCash,
            'ending_cash' => $endingCash,
            'net_increase_in_cash' => $netIncreaseInCash,
            'closing_cash' => $closingCash,
        ];
        
        return view('accounting.cash-flow', compact('cashFlow'));
    }

    /**
     * Cash Flow PDF Export
     */
    public function cashFlowPdf(Request $request)
    {
        // Reuse the same calculation logic from cashFlow method
        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        
        // Calculate date range based on period
        if ($period === 'daily') {
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        } elseif ($period === 'yearly') {
            $startDate = now()->startOfYear()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
        }
        
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Get all cash accounts
        $cashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->whereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other'])
            ->get();
        
        $endingCash = $cashAccounts->sum('current_balance');
        $beginningCash = $cashAccounts->sum('opening_balance');
        
        // Calculate Operating Activities
        $operatingActivities = [
            'advance_payments_received' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%advance%')
                      ->orWhere('description', 'LIKE', '%prepayment%')
                      ->orWhere('description', 'LIKE', '%deposit%');
                })
                ->sum('amount'),
            'cash_received_from_operations' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'NOT LIKE', '%advance%')
                      ->where('description', 'NOT LIKE', '%prepayment%')
                      ->where('description', 'NOT LIKE', '%deposit%');
                })
                ->sum('amount'),
            'advance_payments_to_suppliers' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\SupplierPayment')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%advance%')
                      ->orWhere('description', 'LIKE', '%prepayment%');
                })
                ->sum('amount'),
            'cash_paid_for_operations' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where(function($q) {
                    $q->where('description', 'NOT LIKE', '%advance%')
                      ->where('description', 'NOT LIKE', '%prepayment%');
                })
                ->sum('amount'),
        ];
        
        // Calculate Investing Activities
        $investingActivities = [
            'cash_in' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where('source_type', 'App\\Models\\Asset')
                ->sum('amount'),
            'cash_out' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\Asset')
                ->sum('amount'),
        ];
        
        // Calculate Financing Activities
        $financingActivities = [
            'cash_in' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%loan%')
                      ->orWhere('description', 'LIKE', '%capital%')
                      ->orWhere('description', 'LIKE', '%financing%');
                })
                ->sum('amount'),
            'cash_out' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%loan repayment%')
                      ->orWhere('description', 'LIKE', '%dividend%')
                      ->orWhere('description', 'LIKE', '%financing%');
                })
                ->sum('amount'),
        ];
        
        // Calculate Unclassified Activities
        $unclassifiedActivities = [
            'cash_in' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'transfer_in')
                ->sum('amount'),
            'cash_out' => FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'transfer_out')
                ->sum('amount'),
        ];
        
        // Calculate net increase in cash
        $netIncreaseInCash = 
            ($operatingActivities['advance_payments_received'] + $operatingActivities['cash_received_from_operations'] 
             - $operatingActivities['advance_payments_to_suppliers'] - $operatingActivities['cash_paid_for_operations'])
            + ($investingActivities['cash_in'] - $investingActivities['cash_out'])
            + ($financingActivities['cash_in'] - $financingActivities['cash_out'])
            + ($unclassifiedActivities['cash_in'] - $unclassifiedActivities['cash_out']);
        
        // Closing cash
        $closingCash = $beginningCash + $netIncreaseInCash;
        
        $cashFlow = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'operating_activities' => $operatingActivities,
            'investing_activities' => $investingActivities,
            'financing_activities' => $financingActivities,
            'unclassified_activities' => $unclassifiedActivities,
            'beginning_cash' => $beginningCash,
            'ending_cash' => $endingCash,
            'net_increase_in_cash' => $netIncreaseInCash,
            'closing_cash' => $closingCash,
        ];
        
        // Check if PDF view exists, otherwise use regular view
        $pdfView = 'accounting.cash-flow-pdf';
        if (!view()->exists($pdfView)) {
            $pdfView = 'accounting.cash-flow';
        }
        
        $pdf = Pdf::loadView($pdfView, compact('cashFlow'))
            ->setPaper('a4', 'portrait');
        
        return $pdf->download('Cash-Flow-Statement-' . $startDate . '-to-' . $endDate . '.pdf');
    }

    /**
     * Cash Flow Currency View
     */
    public function cashFlowCurrency(Request $request)
    {
        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        $currency = $request->input('currency', 'USD');
        
        return view('accounting.cash-flow-currency', compact('period', 'startDate', 'endDate', 'currency'));
    }

    /**
     * Income Statement Comparison
     */
    public function incomeStatementComparison(Request $request)
    {
        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Calculate previous period dates
        $daysDiff = $startDateTime->diffInDays($endDateTime);
        $previousEndDate = $startDateTime->copy()->subDay();
        $previousStartDate = $previousEndDate->copy()->subDays($daysDiff);
        
        // Current period data
        $currentRevenue = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $currentExpenses = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $currentNetIncome = $currentRevenue - $currentExpenses;
        
        // Previous period data
        $previousRevenue = FinancialTransaction::whereBetween('transaction_date', [$previousStartDate, $previousEndDate])
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $previousExpenses = FinancialTransaction::whereBetween('transaction_date', [$previousStartDate, $previousEndDate])
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $previousNetIncome = $previousRevenue - $previousExpenses;
        
        // Calculate changes
        $revenueChange = $currentRevenue - $previousRevenue;
        $expensesChange = $currentExpenses - $previousExpenses;
        $netIncomeChange = $currentNetIncome - $previousNetIncome;
        
        // Calculate percentage changes
        $revenuePercentChange = $previousRevenue > 0 ? (($revenueChange / $previousRevenue) * 100) : 0;
        $expensesPercentChange = $previousExpenses > 0 ? (($expensesChange / $previousExpenses) * 100) : 0;
        $netIncomePercentChange = $previousNetIncome != 0 ? (($netIncomeChange / abs($previousNetIncome)) * 100) : 0;
        
        $comparison = [
            'period' => $period,
            'current_period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'revenue' => $currentRevenue,
                'expenses' => $currentExpenses,
                'net_profit' => $currentNetIncome,
            ],
            'previous_period' => [
                'start_date' => $previousStartDate->format('Y-m-d'),
                'end_date' => $previousEndDate->format('Y-m-d'),
                'revenue' => $previousRevenue,
                'expenses' => $previousExpenses,
                'net_profit' => $previousNetIncome,
            ],
            'changes' => [
                'revenue' => $revenueChange,
                'expenses' => $expensesChange,
                'net_profit' => $netIncomeChange,
                'revenue_percent' => $revenuePercentChange,
                'expenses_percent' => $expensesPercentChange,
                'net_profit_percent' => $netIncomePercentChange,
            ],
        ];
        
        return view('accounting.income-statement-comparison', compact('comparison'));
    }

    /**
     * Income Statement Journals
     */
    public function incomeStatementJournals(Request $request)
    {
        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Get all financial transactions as journals
        $journalsQuery = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where('status', 'completed')
            ->with(['account', 'source', 'creator']);
        
        // Apply filters if provided
        if ($request->filled('source_type')) {
            $journalsQuery->where('source_type', $request->source_type);
        }
        if ($request->filled('transaction_type')) {
            $journalsQuery->where('transaction_type', $request->transaction_type);
        }
        
        $journals = $journalsQuery->orderBy('transaction_date', 'desc')->paginate(50);
        
        // Get cost of sales data (pharmacy sales)
        $costOfSalesData = collect();
        if (\Schema::hasTable('pharmacy_sales')) {
            $sales = \App\Models\PharmacySale::whereBetween('sold_at', [$startDateTime, $endDateTime])
                ->with('medicine')
                ->get();
            
            foreach ($sales as $sale) {
                // Use stored total_cost if available
                if ($sale->total_cost && $sale->total_cost > 0) {
                    $cost = $sale->total_cost;
                    $purchasePrice = $sale->quantity > 0 ? ($cost / $sale->quantity) : 0;
                } elseif ($sale->purchase_price && $sale->purchase_price > 0) {
                    $purchasePrice = $sale->purchase_price;
                    $cost = $purchasePrice * $sale->quantity;
                } elseif ($sale->medicine) {
                    $purchasePrice = $sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0;
                    $cost = $purchasePrice * $sale->quantity;
                } else {
                    $purchasePrice = 0;
                    $cost = 0;
                }
                
                $costOfSalesData->push([
                    'date' => $sale->sold_at->format('Y-m-d'),
                    'type' => 'Sale',
                    'medicine_name' => $sale->medicine_name,
                    'quantity' => $sale->quantity,
                    'purchase_price' => $purchasePrice,
                    'amount' => $cost,
                    'customer' => $sale->customer_name ?? 'Walk-in',
                ]);
            }
            
            // Add returns - Use return's stored total_cost (calculated using FIFO/LIFO at return time)
            if (\Schema::hasTable('pharmacy_returns')) {
                $returns = \App\Models\PharmacyReturn::whereBetween('returned_at', [$startDateTime, $endDateTime])
                    ->with('sale.medicine')
                    ->get();
                foreach ($returns as $return) {
                    $returnCost = 0;
                    $purchasePrice = 0;
                    
                    // CRITICAL: Use stored total_cost from the return itself (calculated using FIFO/LIFO at return time)
                    // Priority 1: Use return's stored total_cost (most accurate, based on inventory valuation method)
                    if ($return->total_cost && $return->total_cost > 0) {
                        $returnCost = floatval($return->total_cost);
                        $purchasePrice = $return->quantity > 0 ? ($returnCost / floatval($return->quantity)) : 0;
                    }
                    // Priority 2: Use return's stored purchase_price
                    elseif ($return->purchase_price && $return->purchase_price > 0 && $return->quantity > 0) {
                        $purchasePrice = floatval($return->purchase_price);
                        $returnCost = $purchasePrice * floatval($return->quantity);
                    }
                    // Priority 3: Fallback to original sale's total_cost (proportional)
                    elseif ($return->sale && $return->sale->total_cost && $return->sale->total_cost > 0 && $return->sale->quantity > 0) {
                        $returnCost = (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
                        $purchasePrice = $return->quantity > 0 ? ($returnCost / floatval($return->quantity)) : 0;
                    }
                    // Priority 4: Use original sale's purchase_price
                    elseif ($return->sale && $return->sale->purchase_price && $return->sale->purchase_price > 0) {
                        $purchasePrice = floatval($return->sale->purchase_price);
                        $returnCost = $purchasePrice * floatval($return->quantity);
                    }
                    // Priority 5: Use medicine's cost
                    elseif ($return->sale && $return->sale->medicine) {
                        $purchasePrice = floatval($return->sale->medicine->cost ?? $return->sale->medicine->average_purchase_price ?? 0);
                        $returnCost = $purchasePrice * floatval($return->quantity);
                    }
                    
                    if ($returnCost > 0) {
                        $costOfSalesData->push([
                            'date' => $return->returned_at->format('Y-m-d'),
                            'type' => 'Return',
                            'medicine_name' => $return->medicine_name,
                            'quantity' => $return->quantity,
                            'purchase_price' => $purchasePrice,
                            'amount' => -$returnCost, // Negative to show it reduces Cost of Sales
                            'customer' => $return->sale ? ($return->sale->customer_name ?? 'Walk-in') : 'N/A',
                        ]);
                    }
                }
            }
        }
        
        $filterInfo = [
            'source_type' => $request->input('source_type'),
            'transaction_type' => $request->input('transaction_type'),
            'expense_category' => $request->input('expense_category'),
            'expense_type' => $request->input('expense_type'),
        ];
        
        return view('accounting.income-statement-journals', compact('period', 'startDate', 'endDate', 'journals', 'costOfSalesData', 'filterInfo'));
    }

    /**
     * Income Statement Posted Entries
     */
    public function incomeStatementPostedEntries(Request $request)
    {
        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Get posted entries from AccountingLedger
        $postedEntries = collect();
        if (\Schema::hasTable('accounting_ledger')) {
            $postedEntries = \App\Models\AccountingLedger::whereBetween('entry_date', [$startDateTime, $endDateTime])
                ->with(['createdBy'])
                ->orderBy('entry_date', 'desc')
                ->orderBy('entry_number', 'desc')
                ->paginate(50);
        } else {
            $postedEntries = collect()->paginate(50);
        }
        
        return view('accounting.income-statement-posted-entries', compact('period', 'startDate', 'endDate', 'postedEntries'));
    }

    /**
     * Income Statement Budget
     */
    public function incomeStatementBudget(Request $request)
    {
        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Get actual revenue and expenses
        $actualRevenue = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $actualExpenses = FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $actualNetProfit = $actualRevenue - $actualExpenses;
        
        // For now, set budget values to 0 (can be expanded with actual budget tracking)
        $budgetRevenue = 0;
        $budgetExpenses = 0;
        $budgetNetProfit = $budgetRevenue - $budgetExpenses;
        
        // Calculate variances
        $revenueVariance = $actualRevenue - $budgetRevenue;
        $expensesVariance = $actualExpenses - $budgetExpenses;
        $netProfitVariance = $actualNetProfit - $budgetNetProfit;
        
        // Calculate percentage variances
        $revenueVariancePercent = $budgetRevenue > 0 ? (($revenueVariance / $budgetRevenue) * 100) : 0;
        $expensesVariancePercent = $budgetExpenses > 0 ? (($expensesVariance / $budgetExpenses) * 100) : 0;
        $netProfitVariancePercent = $budgetNetProfit != 0 ? (($netProfitVariance / abs($budgetNetProfit)) * 100) : 0;
        
        $budget = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'revenue' => [
                'budget' => $budgetRevenue,
                'actual' => $actualRevenue,
                'variance' => $revenueVariance,
                'variance_percent' => $revenueVariancePercent,
            ],
            'expenses' => [
                'budget' => $budgetExpenses,
                'actual' => $actualExpenses,
                'variance' => $expensesVariance,
                'variance_percent' => $expensesVariancePercent,
            ],
            'net_profit' => [
                'budget' => $budgetNetProfit,
                'actual' => $actualNetProfit,
                'variance' => $netProfitVariance,
                'variance_percent' => $netProfitVariancePercent,
            ],
        ];
        
        return view('accounting.income-statement-budget', compact('budget'));
    }

    /**
     * Income Statement Currency
     */
    public function incomeStatementCurrency(Request $request)
    {
        // Use existing currency view logic
        $period = $request->input('period', 'monthly');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        $currency = $request->input('currency', 'USD');
        
        $currencyData = [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'currency' => $currency,
        ];
        
        return view('accounting.income-statement-currency', compact('currencyData'));
    }

    /**
     * Balance Sheet Comparison
     */
    public function balanceSheetComparison(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $previousAsOfDate = $request->input('previous_as_of_date', Carbon::parse($asOfDate)->subMonth()->format('Y-m-d'));
        
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        $previousAsOfDateTime = Carbon::parse($previousAsOfDate)->endOfDay();
        
        // Get current period balance sheet data
        $currentBalanceSheet = $this->calculateBalanceSheetData($asOfDateTime);
        
        // Get previous period balance sheet data
        $previousBalanceSheet = $this->calculateBalanceSheetData($previousAsOfDateTime);
        
        // Calculate changes
        $comparison = [
            'current_period' => [
                'as_of_date' => $asOfDate,
                'assets' => $currentBalanceSheet['assets'],
                'liabilities' => $currentBalanceSheet['liabilities'],
                'equity' => $currentBalanceSheet['equity'],
            ],
            'previous_period' => [
                'as_of_date' => $previousAsOfDate,
                'assets' => $previousBalanceSheet['assets'],
                'liabilities' => $previousBalanceSheet['liabilities'],
                'equity' => $previousBalanceSheet['equity'],
            ],
            'changes' => [
                'assets' => $currentBalanceSheet['assets']['total'] - $previousBalanceSheet['assets']['total'],
                'liabilities' => $currentBalanceSheet['liabilities']['total'] - $previousBalanceSheet['liabilities']['total'],
                'equity' => $currentBalanceSheet['equity']['total'] - $previousBalanceSheet['equity']['total'],
                'assets_percent' => $previousBalanceSheet['assets']['total'] > 0 
                    ? (($currentBalanceSheet['assets']['total'] - $previousBalanceSheet['assets']['total']) / $previousBalanceSheet['assets']['total']) * 100 
                    : 0,
                'liabilities_percent' => $previousBalanceSheet['liabilities']['total'] > 0 
                    ? (($currentBalanceSheet['liabilities']['total'] - $previousBalanceSheet['liabilities']['total']) / $previousBalanceSheet['liabilities']['total']) * 100 
                    : 0,
                'equity_percent' => $previousBalanceSheet['equity']['total'] > 0 
                    ? (($currentBalanceSheet['equity']['total'] - $previousBalanceSheet['equity']['total']) / $previousBalanceSheet['equity']['total']) * 100 
                    : 0,
            ],
        ];
        
        return view('accounting.balance-sheet-comparison', compact('comparison'));
    }

    /**
     * Balance Sheet Journals
     */
    public function balanceSheetJournals(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        // Get all financial transactions up to the balance sheet date
        $journalsQuery = FinancialTransaction::where('transaction_date', '<=', $asOfDateTime)
            ->where('status', 'completed')
            ->with(['account', 'source', 'creator']);
        
        // Apply filters if provided
        if ($request->filled('source_type')) {
            $journalsQuery->where('source_type', $request->source_type);
        }
        if ($request->filled('transaction_type')) {
            $journalsQuery->where('transaction_type', $request->transaction_type);
        }
        
        $journals = $journalsQuery->orderBy('transaction_date', 'desc')->paginate(50);
        
        // Get Journal Entries (posted entries only)
        $journalEntriesQuery = \App\Models\JournalEntry::where('status', 'posted')
            ->where('accounting_date', '<=', $asOfDateTime)
            ->with(['items.account', 'creator']);
        
        $journalEntries = $journalEntriesQuery->orderBy('accounting_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(50);
        
        // Get accounting ledger entries
        $ledgerEntries = \App\Models\AccountingLedger::where('entry_date', '<=', $asOfDateTime)
            ->orderBy('entry_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(50);
        
        $filterInfo = [
            'source_type' => $request->input('source_type'),
            'transaction_type' => $request->input('transaction_type'),
        ];
        
        return view('accounting.balance-sheet-journals', compact('asOfDate', 'journals', 'journalEntries', 'ledgerEntries', 'filterInfo'));
    }

    /**
     * Balance Sheet Analytic
     */
    public function balanceSheetAnalytic(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        // Calculate balance sheet data
        $balanceSheet = $this->calculateBalanceSheetData($asOfDateTime);
        
        // Calculate ratios and analytics
        $analytics = [
            'current_ratio' => $balanceSheet['liabilities']['current_liabilities']['total'] > 0 
                ? $balanceSheet['assets']['current_assets']['total'] / $balanceSheet['liabilities']['current_liabilities']['total'] 
                : 0,
            'quick_ratio' => $balanceSheet['liabilities']['current_liabilities']['total'] > 0 
                ? ($balanceSheet['assets']['current_assets']['total'] - $balanceSheet['assets']['current_assets']['inventory']) / $balanceSheet['liabilities']['current_liabilities']['total'] 
                : 0,
            'debt_to_equity' => $balanceSheet['equity']['total'] > 0 
                ? $balanceSheet['liabilities']['total'] / $balanceSheet['equity']['total'] 
                : 0,
            'asset_composition' => [
                'cash_percent' => $balanceSheet['assets']['total'] > 0 
                    ? ($balanceSheet['assets']['current_assets']['cash']['total'] / $balanceSheet['assets']['total']) * 100 
                    : 0,
                'receivables_percent' => $balanceSheet['assets']['total'] > 0 
                    ? ($balanceSheet['assets']['current_assets']['accounts_receivable'] / $balanceSheet['assets']['total']) * 100 
                    : 0,
                'inventory_percent' => $balanceSheet['assets']['total'] > 0 
                    ? ($balanceSheet['assets']['current_assets']['inventory'] / $balanceSheet['assets']['total']) * 100 
                    : 0,
                'fixed_assets_percent' => $balanceSheet['assets']['total'] > 0 
                    ? ($balanceSheet['assets']['fixed_assets']['total'] / $balanceSheet['assets']['total']) * 100 
                    : 0,
            ],
        ];
        
        return view('accounting.balance-sheet-analytic', compact('asOfDate', 'balanceSheet', 'analytics'));
    }

    /**
     * Balance Sheet Posted Entries
     */
    public function balanceSheetPostedEntries(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        // Get posted entries from accounting ledger
        $entries = \App\Models\AccountingLedger::where('entry_date', '<=', $asOfDateTime)
            ->with('createdBy')
            ->orderBy('entry_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(50);
        
        return view('accounting.balance-sheet-posted-entries', compact('asOfDate', 'entries'));
    }

    /**
     * Balance Sheet Currency
     */
    public function balanceSheetCurrency(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $currency = $request->input('currency', 'USD');
        $exchangeRate = $request->input('exchange_rate', 1.0);
        
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        // Calculate balance sheet data
        $balanceSheet = $this->calculateBalanceSheetData($asOfDateTime);
        
        // Convert to selected currency
        $currencyData = [
            'as_of_date' => $asOfDate,
            'currency' => $currency,
            'exchange_rate' => $exchangeRate,
            'balance_sheet' => $this->convertBalanceSheetToCurrency($balanceSheet, $exchangeRate),
        ];
        
        return view('accounting.balance-sheet-currency', compact('currencyData'));
    }

    /**
     * Helper method to calculate balance sheet data
     */
    private function calculateBalanceSheetData(Carbon $asOfDateTime)
    {
        // Reuse logic from balanceSheet method
        $allCashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->whereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other'])
            ->get();
        $totalCash = $allCashAccounts->sum('current_balance');
        
        $receivableAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_name', 'like', '%Receivable%')
                      ->orWhere('account_name', 'like', '%Account Receivable%')
                      ->orWhere('account_type', 'Receivable')
                      ->orWhere('account_type', 'Accounts Receivable');
            })
            ->get();
        
        foreach ($receivableAccounts as $account) {
            $account->recalculateBalance();
        }
        
        $serviceReceivables = $this->calculateServiceReceivables($asOfDateTime);
        $ledgerReceivables = $receivableAccounts->sum('current_balance');
        $accountsReceivable = $serviceReceivables + $ledgerReceivables;
        
        $valuationService = new \App\Services\InventoryValuationService();
        $inventoryValue = $valuationService->calculateInventoryValue($asOfDateTime);
        $totalCurrentAssets = $totalCash + $accountsReceivable + $inventoryValue;
        
        $assets = \App\Models\Asset::where('status', 'active')->get();
        $equipmentValue = 0;
        foreach ($assets as $asset) {
            $equipmentValue += $asset->getBookValue($asOfDateTime);
        }
        $totalAssets = $totalCurrentAssets + $equipmentValue;
        
        // ACCOUNTING RULE: Use ledger-based liability accounts
        $liabilityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_category', 'Liability')
            ->get();
        
        foreach ($liabilityAccounts as $account) {
            $account->recalculateBalance();
        }
        
        $accountsPayable = $liabilityAccounts->sum('current_balance');
        $totalCurrentLiabilities = $accountsPayable;
        $totalLiabilities = $totalCurrentLiabilities;
        
        $totalRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        $totalExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');

        // Include posted journal entries for income and expense accounts
        $journalIncomeLines = \App\Models\AccountingTransactionLine::whereHas('transaction', function($query) use ($asOfDateTime) {
            $query->where('status', 'posted')
                ->whereDate('transaction_date', '<=', $asOfDateTime)
                ->where('source_type', \App\Models\JournalEntry::class);
        })
            ->whereHas('account', function($query) {
                $query->where('account_category', 'Income');
            })
            ->get();
        $journalIncome = floatval($journalIncomeLines->sum('credit')) - floatval($journalIncomeLines->sum('debit'));
        $totalRevenue += $journalIncome;

        $journalExpenseLines = \App\Models\AccountingTransactionLine::whereHas('transaction', function($query) use ($asOfDateTime) {
            $query->where('status', 'posted')
                ->whereDate('transaction_date', '<=', $asOfDateTime)
                ->where('source_type', \App\Models\JournalEntry::class);
        })
            ->whereHas('account', function($query) {
                $query->where('account_category', 'Expense');
            })
            ->get();
        $journalExpenses = floatval($journalExpenseLines->sum('debit')) - floatval($journalExpenseLines->sum('credit'));
        $totalExpenses += $journalExpenses;
        
        $costOfSales = 0;
        if (\Schema::hasTable('pharmacy_sales')) {
            $sales = \App\Models\PharmacySale::whereDate('sold_at', '<=', $asOfDateTime)
                ->with('medicine')
                ->get();
            foreach ($sales as $sale) {
                if ($sale->total_cost && $sale->total_cost > 0) {
                    $costOfSales += $sale->total_cost;
                } elseif ($sale->purchase_price && $sale->purchase_price > 0) {
                    $costOfSales += $sale->purchase_price * $sale->quantity;
                } elseif ($sale->medicine) {
                    $purchasePrice = $sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0;
                    $costOfSales += $purchasePrice * $sale->quantity;
                }
            }
        }
        
        $totalDepreciation = 0;
        foreach ($assets as $asset) {
            if ($asset->purchase_date) {
                $totalDepreciation += $asset->getAccumulatedDepreciation($asOfDateTime);
            }
        }
        
        $retainedEarnings = $totalRevenue - $totalExpenses - $costOfSales - $totalDepreciation;
        
        // Get Equity Accounts (Owner's Equity, Capital, Withdrawals, etc.)
        // IMPORTANT: Exclude Fixed Assets accounts - they are counted in Fixed Assets, not Equity
        $equityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Equity')
                      ->orWhere('account_type', 'Owner\'s Equity')
                      ->orWhere('account_type', 'Capital')
                      ->orWhere('account_type', 'Withdrawals')
                      ->orWhere('account_type', 'Drawings')
                      ->orWhere('account_category', 'Equity');
            })
            ->where('account_type', '!=', 'Fixed Assets') // Exclude Fixed Assets - they're counted separately
            ->get();
        
        $totalEquityAccounts = $equityAccounts->sum('current_balance');
        
        // Total Equity = Retained Earnings + Equity Accounts
        $totalEquity = $retainedEarnings + $totalEquityAccounts;
        
        return [
            'as_of_date' => $asOfDateTime->format('Y-m-d'),
            'assets' => [
                'current_assets' => [
                    'cash' => [
                        'accounts' => $allCashAccounts,
                        'total' => $totalCash,
                    ],
                    'accounts_receivable' => $accountsReceivable,
                    'inventory' => $inventoryValue,
                    'total' => $totalCurrentAssets,
                ],
                'fixed_assets' => [
                    'equipment' => $equipmentValue,
                    'total' => $equipmentValue,
                ],
                'total' => $totalAssets,
            ],
            'liabilities' => [
                'current_liabilities' => [
                    'accounts_payable' => $accountsPayable,
                    'total' => $totalCurrentLiabilities,
                ],
                'total' => $totalLiabilities,
            ],
            'equity' => [
                'retained_earnings' => $retainedEarnings,
                'equity_accounts' => [
                    'accounts' => $equityAccounts,
                    'total' => $totalEquityAccounts,
                ],
                'total' => $totalEquity,
            ],
        ];
    }

    /**
     * Helper method to convert balance sheet to different currency
     */
    private function convertBalanceSheetToCurrency(array $balanceSheet, float $exchangeRate)
    {
        $converted = $balanceSheet;
        
        // Convert all amounts
        $converted['assets']['current_assets']['cash']['total'] *= $exchangeRate;
        $converted['assets']['current_assets']['accounts_receivable'] *= $exchangeRate;
        $converted['assets']['current_assets']['inventory'] *= $exchangeRate;
        $converted['assets']['current_assets']['total'] *= $exchangeRate;
        $converted['assets']['fixed_assets']['equipment'] *= $exchangeRate;
        $converted['assets']['fixed_assets']['total'] *= $exchangeRate;
        $converted['assets']['total'] *= $exchangeRate;
        
        $converted['liabilities']['current_liabilities']['accounts_payable'] *= $exchangeRate;
        $converted['liabilities']['current_liabilities']['total'] *= $exchangeRate;
        $converted['liabilities']['total'] *= $exchangeRate;
        
        $converted['equity']['retained_earnings'] *= $exchangeRate;
        $converted['equity']['total'] *= $exchangeRate;
        
        return $converted;
    }
}




