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
        
        // For income accounts, calculate from service records (same as income statement)
        // This ensures chart of accounts matches income statement
        $startOfPeriod = Carbon::parse($asOfDate)->startOfYear()->startOfDay();
        
        // Calculate revenue from service records (accrual basis) - same logic as income statement
        $appointmentRevenue = 0;
        $appointments = \App\Models\Appointment::whereBetween('appointment_date', [$startOfPeriod, $asOfDateTime])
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
            if ($fee <= 0 && $appointment->relationLoaded('doctor')) {
                $fee = floatval($appointment->doctor->consultation_fee ?? 0);
            }
            if ($fee > 0) $appointmentRevenue += $fee;
        }
        
        $labRevenue = 0;
        $labRequests = \App\Models\LabRequest::whereBetween('created_at', [$startOfPeriod, $asOfDateTime])
            ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->get();
        foreach ($labRequests as $labRequest) {
            $labRevenue += floatval($labRequest->total_amount ?? 0) - floatval($labRequest->discount ?? 0);
        }
        
        $radiologyRevenue = 0;
        $radiologyRequests = \App\Models\RadiologyRequest::whereBetween('created_at', [$startOfPeriod, $asOfDateTime])
            ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->get();
        foreach ($radiologyRequests as $radiologyRequest) {
            $radiologyRevenue += floatval($radiologyRequest->total_amount ?? 0) - floatval($radiologyRequest->discount ?? 0);
        }
        
        $surgeryRevenue = 0;
        $surgeries = \App\Models\Surgery::whereBetween('surgery_date', [$startOfPeriod, $asOfDateTime])
            ->whereNotIn('status', ['Cancelled', 'cancelled'])
            ->get();
        foreach ($surgeries as $surgery) {
            $surgeryRevenue += floatval($surgery->surgery_cost ?? $surgery->price ?? 0) - floatval($surgery->discount ?? 0);
        }
        
        $admissionRevenue = 0;
        $admissions = \App\Models\Admission::whereBetween('admission_date', [$startOfPeriod, $asOfDateTime])->get();
        $billingService = app(\App\Services\AdmissionBillingService::class);
        foreach ($admissions as $admission) {
            $billing = $billingService->calculateBill($admission);
            $admissionRevenue += floatval($billing['total_amount'] ?? 0);
        }
        
        $pharmacyRevenue = 0;
        $pharmacySales = \App\Models\PharmacySale::where(function($query) use ($startOfPeriod, $asOfDateTime) {
            $query->whereBetween('sold_at', [$startOfPeriod, $asOfDateTime])
                  ->orWhereBetween('created_at', [$startOfPeriod, $asOfDateTime]);
        })->get();
        $pharmacyRevenue = $pharmacySales->sum('total_amount');
        if (\Schema::hasTable('pharmacy_returns')) {
            $pharmacyReturns = \App\Models\PharmacyReturn::where(function($query) use ($startOfPeriod, $asOfDateTime) {
                $query->whereBetween('returned_at', [$startOfPeriod, $asOfDateTime])
                      ->orWhereBetween('created_at', [$startOfPeriod, $asOfDateTime]);
            })->get();
            $pharmacyRevenue -= $pharmacyReturns->sum('total_amount');
        }
        
        $emergencyRevenue = 0;
        if (\Schema::hasTable('emergency_billings')) {
            $emergencyBillings = \App\Models\EmergencyBilling::whereBetween('created_at', [$startOfPeriod, $asOfDateTime])->get();
            foreach ($emergencyBillings as $billing) {
                $emergencyRevenue += floatval($billing->total_amount ?? 0);
            }
        }

        // Get all active financial accounts grouped by account type
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_type')
            ->orderBy('account_name')
            ->get()
            ->map(function($account) use ($asOfDateTime, $appointmentRevenue, $labRevenue, $radiologyRevenue, $surgeryRevenue, $admissionRevenue, $pharmacyRevenue, $emergencyRevenue) {
                // For income accounts, calculate balance from service records (same as income statement)
                if ($account->account_category === 'Income') {
                    $accountName = strtolower(trim($account->account_name));
                    $calculatedBalance = 0;
                    
                    if (stripos($accountName, 'surgery') !== false) {
                        $calculatedBalance = $surgeryRevenue;
                    } elseif (stripos($accountName, 'appointment') !== false) {
                        $calculatedBalance = $appointmentRevenue;
                    } elseif (stripos($accountName, 'laboratory') !== false || stripos($accountName, 'lab') !== false) {
                        $calculatedBalance = $labRevenue;
                    } elseif (stripos($accountName, 'radiology') !== false) {
                        $calculatedBalance = $radiologyRevenue;
                    } elseif (stripos($accountName, 'admission') !== false) {
                        $calculatedBalance = $admissionRevenue;
                    } elseif (stripos($accountName, 'pharmacy') !== false) {
                        $calculatedBalance = $pharmacyRevenue;
                    } elseif (stripos($accountName, 'emergency') !== false) {
                        $calculatedBalance = $emergencyRevenue;
                    } elseif (stripos($accountName, 'other service') !== false) {
                        // Other Service Income - always $0.00
                        // All service revenue is now mapped to specific accounts:
                        // - Surgeries -> surgery income ($1,400)
                        // - Appointments -> appointment income ($60)
                        // - Lab -> Laboratory Income ($64)
                        // - Radiology -> Radiology Income ($70)
                        // - Admissions -> admission income ($50)
                        // - Pharmacy -> Pharmacy Sales Income ($0.40)
                        // - Emergency -> emergency Income ($2)
                        // This account should show $0.00 as all services have their own dedicated accounts
                        $calculatedBalance = 0;
                    } else {
                        // For other income accounts, calculate from transactions
                        $periodTransactions = $account->transactions()
                            ->where('transaction_date', '<=', $asOfDateTime)
                            ->where('status', 'completed')
                            ->get();
                        
                        $periodIncome = $periodTransactions
                            ->whereIn('transaction_type', ['income', 'transfer_in'])
                            ->sum('amount');
                        
                        $periodExpense = $periodTransactions
                            ->whereIn('transaction_type', ['expense', 'transfer_out', 'refund'])
                            ->sum('amount');
                        
                        // Journal entries
                        $journalEntries = \App\Models\JournalEntryItem::where('financial_account_id', $account->id)
                            ->whereHas('journalEntry', function($q) use ($asOfDateTime) {
                                $q->where('status', 'posted')
                                  ->where('accounting_date', '<=', $asOfDateTime);
                            })
                            ->get();
                        
                        $journalCredit = $journalEntries->sum('credit');
                        $journalDebit = $journalEntries->sum('debit');
                        
                        // AccountingTransactionLine entries
                        $transactionLines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
                            ->whereHas('transaction', function($q) use ($asOfDateTime) {
                                $q->where('status', 'posted')
                                  ->where('transaction_date', '<=', $asOfDateTime);
                            })
                            ->get();
                        
                        $lineCredit = $transactionLines->sum('credit');
                        $lineDebit = $transactionLines->sum('debit');
                        
                        $calculatedBalance = ($periodIncome - $periodExpense) + ($journalCredit - $journalDebit) + ($lineCredit - $lineDebit);
                    }
                    
                    // Override current_balance with calculated balance for display
                    $account->calculated_balance = $calculatedBalance;
                } else {
                    // For non-income accounts, use stored balance
                    $account->calculated_balance = $account->current_balance;
                }
                
                return $account;
            })
            ->groupBy('account_type');

        // Calculate totals for each account type using calculated balances
        $accountTypeTotals = [];
        foreach ($accounts as $type => $typeAccounts) {
            $accountTypeTotals[$type] = $typeAccounts->sum('calculated_balance');
        }

        // Get account transactions for the selected date
        $transactions = FinancialTransaction::where('transaction_date', '<=', $asOfDateTime)
            ->with(['account', 'creator'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        return view('accounting.chart-of-accounts', compact(
            'accounts',
            'accountTypeTotals',
            'transactions',
            'asOfDate'
        ));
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
        // Only show accounts with non-zero balance OR accounts that have transactions
        $allCashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Bank and Cash')
                      ->orWhereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other', 'Current Assets']);
            })
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->withCount('transactions')
            ->get();
        
        $totalCash = $allCashAccounts->sum('current_balance');
        
        // Accounts Receivable - Use PatientDebtService to ensure it matches Patient Debts page exactly
        // This ensures consistency between Balance Sheet and Patient Debts Management
        $debtService = new \App\Services\PatientDebtService();
        $accountsReceivable = $debtService->getTotalOutstandingBalance([
            'date_to' => $asOfDate, // Filter by date up to balance sheet date
        ]);
        
        // Pharmacy inventory value - MUST use purchase cost (historical cost), NOT selling price
        // Use Inventory Valuation Service to calculate using selected method (FIFO/LIFO/Weighted Average)
        $valuationService = new \App\Services\InventoryValuationService();
        $inventoryValue = (float) $valuationService->calculateInventoryValue($asOfDateTime);
        
        // Ensure inventory value is properly cast to float
        $inventoryValue = round($inventoryValue, 2);
        
        // Total Current Assets
        $totalCurrentAssets = $totalCash + $accountsReceivable + $inventoryValue;
        
        // Fixed Assets - Calculate from Asset model with depreciation
        $assets = \App\Models\Asset::where('status', 'active')->get();
        $equipmentValue = 0;
        $totalDepreciation = 0;
        foreach ($assets as $asset) {
            $bookValue = $asset->getBookValue($asOfDateTime);
            $equipmentValue += $bookValue;
            $totalDepreciation += $asset->getAccumulatedDepreciation($asOfDateTime);
        }
        
        // Total Assets
        $totalAssets = $totalCurrentAssets + $equipmentValue;
        
        // ===== LIABILITIES =====
        
        // Current Liabilities - Accounts Payable
        $accountsPayable = 0;
        
        // Supplier Payables (from Supplier model)
        $suppliers = \App\Models\Supplier::where('status', 'active')->get();
        foreach ($suppliers as $supplier) {
            $supplier->updateBalance(); // Ensure balance is up to date
            $balance = (float)($supplier->balance ?? 0);
            if ($balance > 0) {
                $accountsPayable += $balance;
            }
        }
        
        // Payable Invoices (Hospital Payable)
        if (\Schema::hasTable('payable_invoices')) {
            $payableInvoices = \App\Models\PayableInvoice::whereIn('payment_status', ['Unpaid', 'Partial'])
                ->whereDate('invoice_date', '<=', $asOfDateTime)
                ->get();
            foreach ($payableInvoices as $invoice) {
                $balance = (float)($invoice->remaining_balance ?? ($invoice->total_amount - $invoice->amount_paid));
                if ($balance > 0) {
                    $accountsPayable += $balance;
                }
            }
        }
        
        $totalCurrentLiabilities = $accountsPayable;
        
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
        $expenseTransactions = \App\Models\FinancialTransaction::whereDate('transaction_date', '<=', $asOfDateTime)
            ->where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->where('source_type', '!=', \App\Models\JournalEntry::class) // Exclude journal entries - count them separately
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
                
                if ($isExpenseAccount) {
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
        
        // Also include cost of sales (pharmacy sales cost)
        $costOfSales = 0;
        if (\Schema::hasTable('pharmacy_sales')) {
            $sales = \App\Models\PharmacySale::whereDate('sold_at', '<=', $asOfDateTime)
                ->with('medicine')
                ->get();
            foreach ($sales as $sale) {
                // Use stored total_cost if available (calculated using valuation method)
                if ($sale->total_cost && $sale->total_cost > 0) {
                    $costOfSales += $sale->total_cost;
                } elseif ($sale->purchase_price && $sale->purchase_price > 0) {
                    $costOfSales += $sale->purchase_price * $sale->quantity;
                } elseif ($sale->medicine) {
                    $purchasePrice = $sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0;
                    $costOfSales += $purchasePrice * $sale->quantity;
                }
            }
            
            // Subtract returns - Use return's stored total_cost (calculated using FIFO/LIFO at return time)
            if (\Schema::hasTable('pharmacy_returns')) {
                $returns = \App\Models\PharmacyReturn::whereDate('returned_at', '<=', $asOfDateTime)
                    ->with('sale.medicine')
                    ->get();
                foreach ($returns as $return) {
                    $returnCost = 0;
                    
                    // CRITICAL: Use stored total_cost from the return itself (calculated using FIFO/LIFO at return time)
                    // Priority 1: Use return's stored total_cost (most accurate, based on inventory valuation method)
                    if ($return->total_cost && $return->total_cost > 0) {
                        $returnCost = floatval($return->total_cost);
                    }
                    // Priority 2: Use return's stored purchase_price
                    elseif ($return->purchase_price && $return->purchase_price > 0 && $return->quantity > 0) {
                        $returnCost = floatval($return->purchase_price) * floatval($return->quantity);
                    }
                    // Priority 3: Fallback to original sale's total_cost (proportional)
                    elseif ($return->sale && $return->sale->total_cost && $return->sale->total_cost > 0 && $return->sale->quantity > 0) {
                        $returnCost = (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
                    }
                    // Priority 4: Use original sale's purchase_price
                    elseif ($return->sale && $return->sale->purchase_price && $return->sale->purchase_price > 0) {
                        $returnCost = floatval($return->sale->purchase_price) * floatval($return->quantity);
                    }
                    // Priority 5: Use medicine's cost
                    elseif ($return->sale && $return->sale->medicine) {
                        $purchasePrice = floatval($return->sale->medicine->cost ?? $return->sale->medicine->average_purchase_price ?? 0);
                        $returnCost = $purchasePrice * floatval($return->quantity);
                    }
                    
                    if ($returnCost > 0) {
                        $costOfSales -= $returnCost;
                    }
                }
            }
        }
        
        $retainedEarnings = $totalRevenue - $totalExpenses - $costOfSales - $totalDepreciation;
        
        // Get Equity Accounts (Owner's Equity, Capital, Withdrawals, etc.)
        // Only show accounts with non-zero balance OR accounts that have transactions
        $equityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Equity')
                      ->orWhere('account_type', 'Owner\'s Equity')
                      ->orWhere('account_type', 'Capital')
                      ->orWhere('account_type', 'Withdrawals')
                      ->orWhere('account_type', 'Drawings')
                      ->orWhere('account_category', 'Equity');
            })
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->withCount('transactions')
            ->get();
        
        $totalEquityAccounts = $equityAccounts->sum('current_balance');
        
        // Total Equity = Retained Earnings + Equity Accounts
        $totalEquity = $retainedEarnings + $totalEquityAccounts;
        
        // ===== CHART OF ACCOUNTS INTEGRATION =====
        // Get all Asset Accounts from Chart of Accounts (excluding cash which is already shown)
        $assetAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_category', 'Asset')
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->whereNotIn('account_type', ['Bank and Cash', 'Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other'])
            ->withCount('transactions')
            ->get()
            ->map(function($account) {
                return [
                    'id' => $account->id,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'account_code' => $account->account_number,
                    'balance' => $account->current_balance,
                ];
            })
            ->filter(function($account) {
                return $account['balance'] != 0;
            })
            ->groupBy('account_type')
            ->map(function($accounts, $type) {
                return [
                    'type' => $type,
                    'accounts' => $accounts->values(),
                    'total' => $accounts->sum('balance'),
                ];
            });
        
        // Get all Liability Accounts from Chart of Accounts
        $liabilityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_category', 'Liability')
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->withCount('transactions')
            ->get()
            ->map(function($account) {
                return [
                    'id' => $account->id,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'account_code' => $account->account_number,
                    'balance' => $account->current_balance,
                ];
            })
            ->filter(function($account) {
                return $account['balance'] != 0;
            })
            ->groupBy('account_type')
            ->map(function($accounts, $type) {
                return [
                    'type' => $type,
                    'accounts' => $accounts->values(),
                    'total' => $accounts->sum('balance'),
                ];
            });
        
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
            
            return $fee > 0 ? $fee : 0;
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
            ->sum('total_amount');
        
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
                    return floatval($billing->total_amount ?? 0);
                });
        }
        
        $currentYearRevenue = $currentYearAppointmentRevenue + $currentYearLabRevenue + $currentYearRadiologyRevenue +
                              $currentYearSurgeryRevenue + $currentYearAdmissionRevenue + $currentYearPharmacyRevenue + $currentYearEmergencyRevenue;
        
        // Calculate current year expenses the same way as total expenses
        $currentYearExpenseTransactions = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$currentYearStart, $asOfDateTime])
            ->where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->where('source_type', '!=', \App\Models\JournalEntry::class) // Exclude journal entries - count them separately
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
                
                if ($isExpenseAccount) {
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
        
        // Current year expenses = regular expense transactions + journal entry expenses
        $currentYearExpenses = $currentYearExpenseTransactions->sum('amount') + $currentYearJournalExpenseAmount;
        
        // Current year cost of sales
        $currentYearCostOfSales = 0;
        if (\Schema::hasTable('pharmacy_sales')) {
            $currentYearSales = \App\Models\PharmacySale::whereBetween('sold_at', [$currentYearStart, $asOfDateTime])
                ->get();
            foreach ($currentYearSales as $sale) {
                if ($sale->total_cost && $sale->total_cost > 0) {
                    $currentYearCostOfSales += $sale->total_cost;
                }
            }
            
            // Subtract current year returns cost
            if (\Schema::hasTable('pharmacy_returns')) {
                $currentYearReturns = \App\Models\PharmacyReturn::whereBetween('returned_at', [$currentYearStart, $asOfDateTime])
                    ->with('sale.medicine')
                    ->get();
                foreach ($currentYearReturns as $return) {
                    $returnCost = 0;
                    
                    // Use same priority logic as total returns calculation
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
                        $currentYearCostOfSales -= $returnCost;
                    }
                }
            }
        }
        
        // Previous years totals
        $previousYearsRevenue = $totalRevenue - $currentYearRevenue;
        $previousYearsExpenses = $totalExpenses - $currentYearExpenses;
        $previousYearsCostOfSales = $costOfSales - $currentYearCostOfSales;
        
        // Current year retained earnings
        $currentYearRetainedEarnings = $currentYearRevenue - $currentYearExpenses - $currentYearCostOfSales;
        
        // Previous years retained earnings
        $previousYearsRetainedEarnings = $retainedEarnings - $currentYearRetainedEarnings;
        
        // Check for unposted journal entries
        $hasUnpostedEntries = false;
        if (\Schema::hasTable('accounting_ledger')) {
            $transactionsCount = \App\Models\FinancialTransaction::whereDate('transaction_date', '<=', $asOfDateTime)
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
                    'outstanding_payments' => 0, // Can be calculated from specific accounts if needed
                    'prepayments' => 0, // Can be calculated from prepayment accounts if needed
                    'total' => $totalCurrentAssets,
                ],
                'fixed_assets' => [
                    'equipment' => $equipmentValue,
                    'assets' => $assets,
                    'total' => $equipmentValue,
                ],
                'non_current_assets' => 0, // Can be added if needed
                'chart_of_accounts_assets' => $assetAccounts, // Chart of Accounts asset accounts
                'total' => $totalAssets,
            ],
            'liabilities' => [
                'current_liabilities' => [
                    'accounts_payable' => $accountsPayable,
                    'other' => 0, // Other current liabilities
                    'total' => $totalCurrentLiabilities,
                ],
                'non_current_liabilities' => 0, // Can be added if needed
                'chart_of_accounts_liabilities' => $liabilityAccounts, // Chart of Accounts liability accounts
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

    /**
     * Export balance sheet as PDF
     */
    public function balanceSheetPdf(Request $request)
    {
        // Reuse the same calculation logic from balanceSheet method
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();

        // ===== ASSETS =====
        // Only show accounts with non-zero balance OR accounts that have transactions
        $allCashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->whereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other'])
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->withCount('transactions')
            ->get();
        $totalCash = $allCashAccounts->sum('current_balance');
        
        // Accounts Receivable - Use PatientDebtService to ensure it matches Patient Debts page exactly
        // This ensures consistency between Balance Sheet PDF and Patient Debts Management
        $debtService = new \App\Services\PatientDebtService();
        $accountsReceivable = $debtService->getTotalOutstandingBalance([
            'date_to' => $asOfDate, // Filter by date up to balance sheet date
        ]);
        
        // Pharmacy inventory value - MUST use purchase cost (historical cost), NOT selling price
        // Use Inventory Valuation Service to calculate using selected method (FIFO/LIFO/Weighted Average)
        $valuationService = new \App\Services\InventoryValuationService();
        $inventoryValue = $valuationService->calculateInventoryValue($asOfDateTime);
        $totalCurrentAssets = $totalCash + $accountsReceivable + $inventoryValue;
        
        $assets = \App\Models\Asset::where('status', 'active')->get();
        $equipmentValue = 0;
        $totalDepreciation = 0;
        foreach ($assets as $asset) {
            $equipmentValue += $asset->getBookValue($asOfDateTime);
            $totalDepreciation += $asset->getAccumulatedDepreciation($asOfDateTime);
        }
        $totalAssets = $totalCurrentAssets + $equipmentValue;
        
        // ===== LIABILITIES =====
        $accountsPayable = 0;
        $suppliers = \App\Models\Supplier::where('status', 'active')->get();
        foreach ($suppliers as $supplier) {
            $supplier->updateBalance();
            $balance = (float)($supplier->balance ?? 0);
            if ($balance > 0) {
                $accountsPayable += $balance;
            }
        }
        if (\Schema::hasTable('payable_invoices')) {
            $payableInvoices = \App\Models\PayableInvoice::whereIn('payment_status', ['Unpaid', 'Partial'])
                ->whereDate('invoice_date', '<=', $asOfDateTime)
                ->get();
            foreach ($payableInvoices as $invoice) {
                $balance = (float)($invoice->remaining_balance ?? ($invoice->total_amount - $invoice->amount_paid));
                if ($balance > 0) {
                    $accountsPayable += $balance;
                }
            }
        }
        $totalCurrentLiabilities = $accountsPayable;
        $totalLiabilities = $totalCurrentLiabilities;
        
        // ===== EQUITY =====
        // CRITICAL: Exclude transactions from cancelled services
        $totalRevenue = \App\Models\FinancialTransaction::where('transaction_type', 'income')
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
        $totalExpenses = \App\Models\FinancialTransaction::where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        
        $costOfSales = 0;
        if (\Schema::hasTable('pharmacy_sales')) {
            $sales = \App\Models\PharmacySale::whereDate('sold_at', '<=', $asOfDateTime)
                ->with('medicine')
                ->get();
            foreach ($sales as $sale) {
                // Use stored total_cost if available (calculated using valuation method)
                if ($sale->total_cost && $sale->total_cost > 0) {
                    $costOfSales += $sale->total_cost;
                } elseif ($sale->purchase_price && $sale->purchase_price > 0) {
                    $costOfSales += $sale->purchase_price * $sale->quantity;
                } elseif ($sale->medicine) {
                    $purchasePrice = $sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0;
                    $costOfSales += $purchasePrice * $sale->quantity;
                }
            }
            // Subtract returns - Use return's stored total_cost (calculated using FIFO/LIFO at return time)
            if (\Schema::hasTable('pharmacy_returns')) {
                $returns = \App\Models\PharmacyReturn::whereDate('returned_at', '<=', $asOfDateTime)
                    ->with('sale.medicine')
                    ->get();
                foreach ($returns as $return) {
                    $returnCost = 0;
                    
                    // CRITICAL: Use stored total_cost from the return itself (calculated using FIFO/LIFO at return time)
                    // Priority 1: Use return's stored total_cost (most accurate, based on inventory valuation method)
                    if ($return->total_cost && $return->total_cost > 0) {
                        $returnCost = floatval($return->total_cost);
                    }
                    // Priority 2: Use return's stored purchase_price
                    elseif ($return->purchase_price && $return->purchase_price > 0 && $return->quantity > 0) {
                        $returnCost = floatval($return->purchase_price) * floatval($return->quantity);
                    }
                    // Priority 3: Fallback to original sale's total_cost (proportional)
                    elseif ($return->sale && $return->sale->total_cost && $return->sale->total_cost > 0 && $return->sale->quantity > 0) {
                        $returnCost = (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
                    }
                    // Priority 4: Use original sale's purchase_price
                    elseif ($return->sale && $return->sale->purchase_price && $return->sale->purchase_price > 0) {
                        $returnCost = floatval($return->sale->purchase_price) * floatval($return->quantity);
                    }
                    // Priority 5: Use medicine's cost
                    elseif ($return->sale && $return->sale->medicine) {
                        $purchasePrice = floatval($return->sale->medicine->cost ?? $return->sale->medicine->average_purchase_price ?? 0);
                        $returnCost = $purchasePrice * floatval($return->quantity);
                    }
                    
                    if ($returnCost > 0) {
                        $costOfSales -= $returnCost;
                    }
                }
            }
        }
        
        $retainedEarnings = $totalRevenue - $totalExpenses - $costOfSales - $totalDepreciation;
        
        // Get Equity Accounts (Owner's Equity, Capital, Withdrawals, etc.)
        // Only show accounts with non-zero balance OR accounts that have transactions
        $equityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Equity')
                      ->orWhere('account_type', 'Owner\'s Equity')
                      ->orWhere('account_type', 'Capital')
                      ->orWhere('account_type', 'Withdrawals')
                      ->orWhere('account_type', 'Drawings')
                      ->orWhere('account_category', 'Equity');
            })
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->withCount('transactions')
            ->get();
        
        $totalEquityAccounts = $equityAccounts->sum('current_balance');
        
        // Total Equity = Retained Earnings + Equity Accounts
        $totalEquity = $retainedEarnings + $totalEquityAccounts;
        
        $balanceCheck = $totalAssets - ($totalLiabilities + $totalEquity);
        
        $balanceSheet = [
            'as_of_date' => $asOfDate,
            'assets' => [
                'current_assets' => [
                    'cash' => ['accounts' => $allCashAccounts, 'total' => $totalCash],
                    'accounts_receivable' => $accountsReceivable,
                    'inventory' => $inventoryValue,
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
            ->setPaper('a4', 'portrait');
        
        return $pdf->download('Balance-Sheet-' . $asOfDate . '.pdf');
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
        return view('accounting.reports.show', compact('accountingReport'));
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
        $pdf = Pdf::loadView('accounting.reports.pdf', compact('accountingReport'))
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
        
        // ===== REVENUE (ACCRUAL BASIS) =====
        // ACCRUAL BASIS RULE: Revenue is recognized when service is PROVIDED, not when payment is received
        // This means we calculate revenue from ALL services in the period, regardless of payment status
        // Accounts Receivable = Earned Revenue - Cash Collected
        
        // 1. APPOINTMENTS REVENUE (Accrual Basis)
        // Revenue from all appointments in the period, excluding cancelled unpaid ones
        $appointments = \App\Models\Appointment::whereBetween('appointment_date', [$startDateTime, $endDateTime])
            ->where(function($q) {
                // Exclude cancelled unpaid appointments
                $q->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
                  ->orWhere(function($subQ) {
                      // Only include cancelled if payment_status is NOT unpaid/partial
                      $subQ->where('status', \App\Models\Appointment::STATUS_CANCELLED)
                           ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                  });
            })
            ->get();
        
        $appointmentRevenue = 0;
        foreach ($appointments as $appointment) {
            if ($appointment->is_free) {
                continue; // Skip free appointments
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
            
            if ($fee > 0) {
                $appointmentRevenue += $fee;
            }
        }
        
        // 2. LAB REQUESTS REVENUE (Accrual Basis)
        $labRequests = \App\Models\LabRequest::whereBetween('created_at', [$startDateTime, $endDateTime])
            ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->get();
        
        $labRevenue = 0;
        foreach ($labRequests as $labRequest) {
            $totalAmount = floatval($labRequest->total_amount ?? 0);
            $discount = floatval($labRequest->discount ?? 0);
            $labRevenue += ($totalAmount - $discount);
        }
        
        // 3. RADIOLOGY REQUESTS REVENUE (Accrual Basis)
        $radiologyRequests = \App\Models\RadiologyRequest::whereBetween('created_at', [$startDateTime, $endDateTime])
            ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->get();
        
        $radiologyRevenue = 0;
        foreach ($radiologyRequests as $radiologyRequest) {
            $totalAmount = floatval($radiologyRequest->total_amount ?? 0);
            $discount = floatval($radiologyRequest->discount ?? 0);
            $radiologyRevenue += ($totalAmount - $discount);
        }
        
        // 4. SURGERIES REVENUE (Accrual Basis)
        $surgeries = \App\Models\Surgery::whereBetween('surgery_date', [$startDateTime, $endDateTime])
            ->whereNotIn('status', ['Cancelled', 'cancelled'])
            ->get();
        
        $surgeryRevenue = 0;
        foreach ($surgeries as $surgery) {
            $surgeryCost = floatval($surgery->surgery_cost ?? $surgery->price ?? 0);
            $discount = floatval($surgery->discount ?? 0);
            $surgeryRevenue += ($surgeryCost - $discount);
        }
        
        // 5. ADMISSIONS REVENUE (Accrual Basis)
        $admissions = \App\Models\Admission::whereBetween('admission_date', [$startDateTime, $endDateTime])
            ->get();
        
        $admissionRevenue = 0;
        $billingService = app(\App\Services\AdmissionBillingService::class);
        foreach ($admissions as $admission) {
            $billing = $billingService->calculateBill($admission);
            $admissionRevenue += floatval($billing['total_amount'] ?? 0);
        }
        
        // 6. PHARMACY SALES REVENUE
        // Calculate directly from PharmacySale records (source of truth)
        // Then add account transactions if available for completeness
        $pharmacySales = \App\Models\PharmacySale::where(function($query) use ($startDateTime, $endDateTime) {
            $query->whereBetween('sold_at', [$startDateTime, $endDateTime])
                  ->orWhereBetween('created_at', [$startDateTime, $endDateTime]);
        })->get();
        
        $pharmacyRevenue = $pharmacySales->sum('total_amount');
        
        // Subtract pharmacy returns from revenue
        if (\Schema::hasTable('pharmacy_returns')) {
            $pharmacyReturns = \App\Models\PharmacyReturn::where(function($query) use ($startDateTime, $endDateTime) {
                $query->whereBetween('returned_at', [$startDateTime, $endDateTime])
                      ->orWhereBetween('created_at', [$startDateTime, $endDateTime]);
            })->get();
            $pharmacyRevenue -= $pharmacyReturns->sum('total_amount');
        }
        
        // Also check Chart of Accounts "Pharmacy Sales Income" account for additional transactions
        // This ensures we capture any manual journal entries or adjustments
        $pharmacySalesIncomeAccount = \App\Models\FinancialAccount::where('account_category', 'Income')
            ->where('account_name', 'Pharmacy Sales Income')
            ->where('status', 'active')
            ->first();
        
        if ($pharmacySalesIncomeAccount) {
            // Get income transactions (sales) in the period
            $pharmacyIncomeTransactions = $pharmacySalesIncomeAccount->transactions()
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where('status', 'completed')
                ->get();
            
            // Get refund transactions (returns) in the period
            $pharmacyRefundTransactions = $pharmacySalesIncomeAccount->transactions()
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'refund')
                ->where('status', 'completed')
                ->get();
            
            $pharmacyAccountRevenue = $pharmacyIncomeTransactions->sum('amount') - $pharmacyRefundTransactions->sum('amount');
            
            // Include journal entries affecting this account
            $pharmacyJournalEntries = \App\Models\JournalEntryItem::where('financial_account_id', $pharmacySalesIncomeAccount->id)
                ->whereHas('journalEntry', function($q) use ($startDateTime, $endDateTime) {
                    $q->where('status', 'posted')
                      ->whereBetween('accounting_date', [$startDateTime, $endDateTime]);
                })
                ->get();
            
            $pharmacyJournalCredit = $pharmacyJournalEntries->sum('credit'); // Credit increases income
            $pharmacyJournalDebit = $pharmacyJournalEntries->sum('debit'); // Debit decreases income
            $pharmacyAccountRevenue += $pharmacyJournalCredit - $pharmacyJournalDebit;
            
            // Include AccountingTransactionLine entries (double-entry accounting)
            $pharmacyTransactionLines = \App\Models\AccountingTransactionLine::where('account_id', $pharmacySalesIncomeAccount->id)
                ->whereHas('transaction', function($q) use ($startDateTime, $endDateTime) {
                    $q->where('status', 'posted')
                      ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                })
                ->get();
            
            // For Income accounts: Credit increases, Debit decreases
            $pharmacyLineCredit = $pharmacyTransactionLines->sum('credit');
            $pharmacyLineDebit = $pharmacyTransactionLines->sum('debit');
            $pharmacyAccountRevenue += $pharmacyLineCredit - $pharmacyLineDebit;
            
            // Use the larger value (direct sales calculation or account-based)
            // This ensures we show real data even if account transactions aren't recorded
            if (abs($pharmacyAccountRevenue) > abs($pharmacyRevenue)) {
                $pharmacyRevenue = $pharmacyAccountRevenue;
            }
        }
        
        // NOTE: Do NOT add pharmacy_invoices here - invoice sales are already in pharmacy_sales table
        // with sale_type='invoice' and linked via invoice_id. Adding both would double-count revenue.
        
        // 7. EMERGENCY BILLINGS REVENUE (Accrual Basis)
        // Use created_at for accrual basis (when service was provided), not payment_date (when payment was received)
        $emergencyRevenue = 0;
        if (\Schema::hasTable('emergency_billings')) {
            $emergencyBillings = \App\Models\EmergencyBilling::whereBetween('created_at', [$startDateTime, $endDateTime])
                ->get();
            foreach ($emergencyBillings as $billing) {
                $emergencyRevenue += floatval($billing->total_amount ?? 0);
            }
        }
        
        // TOTAL EARNED REVENUE (Accrual Basis)
        $totalRevenue = $appointmentRevenue + $labRevenue + $radiologyRevenue + $surgeryRevenue + 
                       $admissionRevenue + $pharmacyRevenue + $emergencyRevenue;
        
        // CASH COLLECTED (Cash Basis - for comparison)
        // This is what was actually received in cash during the period
        $cashCollected = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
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
        // Calculate cost of goods sold for sales in this period
        // Use EXACT same calculation logic as getAccountDetails() to ensure perfect consistency
        $costOfSales = 0;
        $returnCosts = 0;
        
        if (\Schema::hasTable('pharmacy_sales')) {
            // Get all sales in the period - use same query as getAccountDetails()
            $sales = \App\Models\PharmacySale::whereBetween('sold_at', [$startDateTime, $endDateTime])
                ->with('medicine')
                ->get();
            
            // Calculate cost for each sale - EXACT same logic as getAccountDetails()
            foreach ($sales as $sale) {
                $cost = 0;
                
                // Priority 1: Use stored total_cost if available (exact match to modal logic)
                if ($sale->total_cost && $sale->total_cost > 0) {
                    $cost = floatval($sale->total_cost);
                }
                // Priority 2: Use stored purchase_price
                elseif ($sale->purchase_price && $sale->purchase_price > 0 && $sale->quantity > 0) {
                    $cost = floatval($sale->purchase_price) * floatval($sale->quantity);
                }
                // Priority 3: Use medicine's cost or average purchase price
                elseif ($sale->medicine_id && $sale->medicine) {
                    $purchasePrice = floatval($sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0);
                    if ($purchasePrice > 0 && $sale->quantity > 0) {
                        $cost = $purchasePrice * floatval($sale->quantity);
                    }
                }
                
                $costOfSales += $cost;
            }
            
            // Calculate return costs (returns reduce cost of sales) - EXACT same logic as getAccountDetails()
            if (\Schema::hasTable('pharmacy_returns')) {
                $returns = \App\Models\PharmacyReturn::whereBetween('returned_at', [$startDateTime, $endDateTime])
                    ->with('sale.medicine')
                    ->get();
                
                foreach ($returns as $return) {
                    $returnCost = 0;
                    
                    // CRITICAL: Use stored total_cost from the return itself (calculated using FIFO/LIFO at return time)
                    // The return's total_cost was calculated based on the inventory valuation method when the return was processed
                    // Priority 1: Use return's stored total_cost (most accurate, based on inventory valuation method)
                    if ($return->total_cost && $return->total_cost > 0) {
                        $returnCost = floatval($return->total_cost);
                    }
                    // Priority 2: Use return's stored purchase_price
                    elseif ($return->purchase_price && $return->purchase_price > 0 && $return->quantity > 0) {
                        $returnCost = floatval($return->purchase_price) * floatval($return->quantity);
                    }
                    // Priority 3: Fallback to original sale's total_cost (proportional)
                    elseif ($return->sale && $return->sale->total_cost && $return->sale->total_cost > 0 && $return->sale->quantity > 0) {
                        $returnCost = (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
                    }
                    // Priority 4: Use original sale's purchase_price
                    elseif ($return->sale && $return->sale->purchase_price && $return->sale->purchase_price > 0) {
                        $returnCost = floatval($return->sale->purchase_price) * floatval($return->quantity);
                    }
                    // Priority 5: Use medicine's cost
                    elseif ($return->sale && $return->sale->medicine) {
                        $purchasePrice = floatval($return->sale->medicine->cost ?? $return->sale->medicine->average_purchase_price ?? 0);
                        if ($purchasePrice > 0) {
                            $returnCost = $purchasePrice * floatval($return->quantity);
                        }
                    }
                    
                    if ($returnCost > 0) {
                        $returnCosts += $returnCost;
                    }
                }
            }
        }
        
        // NET Cost of Sales = Total COGS from sales minus returns
        // This properly reflects the actual cost of goods sold after accounting for returns
        // The modal breakdown shows both sales (debits) and returns (credits) for transparency
        $costOfSales = $costOfSales - $returnCosts;
        
        $grossProfit = $totalRevenue - $costOfSales;
        
        // ===== OPERATING EXPENSES =====
        
        // Expenses from FinancialTransaction
        // NOTE: Only include 'expense' transactions, NOT 'transfer_out'
        // Transfers between accounts are NOT expenses - they don't reduce net income
        // EXCLUDE journal entry transactions - we'll count those separately by checking actual account types
        $expenseTransactions = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->where('source_type', '!=', \App\Models\JournalEntry::class) // Exclude journal entries - count them separately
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
                
                if ($isExpenseAccount) {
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
        
        // Combine regular expense transactions with journal entry expenses
        $totalExpenses = $expenseTransactions->sum('amount') + $journalExpenseAmount;
        
        // Expense breakdown by source
        $expenseBreakdown = [
            'expenses' => $expenseTransactions->where('source_type', 'App\\Models\\Expense')->sum('amount'),
            'journal_entries' => $journalExpenseAmount,
            'salaries' => 0,
            'supplier_payments' => 0,
            'other' => 0,
        ];
        
        // Salary payments
        if (\Schema::hasTable('finances')) {
            $expenseBreakdown['salaries'] = \App\Models\Finance::where('transaction_type', 'salary_payment')
                ->where('status', 'completed')
                ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }
        
        // Supplier payments
        if (\Schema::hasTable('supplier_payments')) {
            $expenseBreakdown['supplier_payments'] = \App\Models\SupplierPayment::whereBetween('payment_date', [$startDateTime, $endDateTime])
                ->sum('amount');
        }
        
        // Other expenses = All expense transactions (excluding General Expenses, Salaries, Supplier Payments) + Journal Entry expenses
        // Journal entries affecting expense accounts should be included in "Other Expenses"
        $otherExpenseTransactions = $expenseTransactions->sum('amount') - $expenseBreakdown['expenses'] - $expenseBreakdown['salaries'] - $expenseBreakdown['supplier_payments'];
        $expenseBreakdown['other'] = $otherExpenseTransactions + $journalExpenseAmount;
        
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
        
        // ===== NET INCOME =====
        $netIncome = $grossProfit - $totalOperatingExpenses;
        
        // ===== CHART OF ACCOUNTS INTEGRATION =====
        // Get Income Accounts from Chart of Accounts
        // Calculate balances to match income statement (from actual service records, not just transactions)
        $incomeAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_category', 'Income')
            ->get()
            ->map(function($account) use ($startDateTime, $endDateTime, $appointmentRevenue, $labRevenue, $radiologyRevenue, $surgeryRevenue, $admissionRevenue, $pharmacyRevenue, $emergencyRevenue) {
                $accountName = strtolower(trim($account->account_name));
                $accountBalance = 0;
                
                // Map account names to income statement revenue (matching exact calculation logic)
                // This ensures chart of accounts matches income statement exactly
                // Use exact matching first, then fallback to partial matching
                
                // Map account names to income statement revenue (matching exact calculation logic)
                // Priority: Check for key words in order of specificity
                // $accountName is already normalized to lowercase and trimmed
                
                // Surgery income - check first (most specific)
                if (stripos($accountName, 'surgery') !== false) {
                    $accountBalance = $surgeryRevenue;
                } elseif (stripos($accountName, 'appointment') !== false) {
                    // Appointment income
                    $accountBalance = $appointmentRevenue;
                } elseif (stripos($accountName, 'laboratory') !== false || stripos($accountName, 'lab') !== false) {
                    // Laboratory Income
                    $accountBalance = $labRevenue;
                } elseif (stripos($accountName, 'radiology') !== false) {
                    // Radiology Income
                    $accountBalance = $radiologyRevenue;
                } elseif (stripos($accountName, 'admission') !== false) {
                    // Admission income
                    $accountBalance = $admissionRevenue;
                } elseif (stripos($accountName, 'pharmacy') !== false) {
                    // Pharmacy Sales Income
                    $accountBalance = $pharmacyRevenue;
                } elseif (stripos($accountName, 'emergency') !== false) {
                    // Emergency Income
                    $accountBalance = $emergencyRevenue;
                } elseif (stripos($accountName, 'other service') !== false) {
                    // Other Service Income - calculate from transactions
                    // Note: If surgeries are mapped to "Other Service Income" in transactions,
                    // but "surgery income" account exists separately, surgeries should go to "surgery income"
                    // So "Other Service Income" only gets non-surgery transactions
                    $periodTransactions = $account->transactions()
                        ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                        ->where('status', 'completed')
                        ->get();
                    
                    $periodIncome = $periodTransactions
                        ->whereIn('transaction_type', ['income', 'transfer_in'])
                        ->sum('amount');
                    
                    $periodExpense = $periodTransactions
                        ->whereIn('transaction_type', ['expense', 'transfer_out', 'refund'])
                        ->sum('amount');
                    
                    // Journal entries
                    $journalEntries = \App\Models\JournalEntryItem::where('financial_account_id', $account->id)
                        ->whereHas('journalEntry', function($q) use ($startDateTime, $endDateTime) {
                            $q->where('status', 'posted')
                              ->whereBetween('accounting_date', [$startDateTime, $endDateTime]);
                        })
                        ->get();
                    
                    $journalCredit = $journalEntries->sum('credit');
                    $journalDebit = $journalEntries->sum('debit');
                    
                    // AccountingTransactionLine entries
                    $transactionLines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
                        ->whereHas('transaction', function($q) use ($startDateTime, $endDateTime) {
                            $q->where('status', 'posted')
                              ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                        })
                        ->get();
                    
                    $lineCredit = $transactionLines->sum('credit');
                    $lineDebit = $transactionLines->sum('debit');
                    
                    $accountBalance = ($periodIncome - $periodExpense) + ($journalCredit - $journalDebit) + ($lineCredit - $lineDebit);
                    
                    // Check if surgeries are actually mapped to this account in transactions
                    $surgeryTransactionsOnThisAccount = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                        ->where('source_type', 'App\\Models\\Surgery')
                        ->where('status', 'completed')
                        ->whereHas('account', function($q) use ($account) {
                            $q->where('id', $account->id);
                        })
                        ->sum('amount');
                    
                    // If surgeries are mapped here but "surgery income" account exists, 
                    // we should still show the transaction amount (not the full surgery revenue)
                    // because that's what was actually recorded to this account
                } else {
                    // For other income accounts, calculate from transactions
                    $periodTransactions = $account->transactions()
                        ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                        ->where('status', 'completed')
                        ->get();
                    
                    $periodIncome = $periodTransactions
                        ->whereIn('transaction_type', ['income', 'transfer_in'])
                        ->sum('amount');
                    
                    $periodExpense = $periodTransactions
                        ->whereIn('transaction_type', ['expense', 'transfer_out', 'refund'])
                        ->sum('amount');
                    
                    // Journal entries
                    $journalEntries = \App\Models\JournalEntryItem::where('financial_account_id', $account->id)
                        ->whereHas('journalEntry', function($q) use ($startDateTime, $endDateTime) {
                            $q->where('status', 'posted')
                              ->whereBetween('accounting_date', [$startDateTime, $endDateTime]);
                        })
                        ->get();
                    
                    $journalCredit = $journalEntries->sum('credit');
                    $journalDebit = $journalEntries->sum('debit');
                    
                    // AccountingTransactionLine entries
                    $transactionLines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)
                        ->whereHas('transaction', function($q) use ($startDateTime, $endDateTime) {
                            $q->where('status', 'posted')
                              ->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                        })
                        ->get();
                    
                    $lineCredit = $transactionLines->sum('credit');
                    $lineDebit = $transactionLines->sum('debit');
                    
                    $accountBalance = ($periodIncome - $periodExpense) + ($journalCredit - $journalDebit) + ($lineCredit - $lineDebit);
                }
                
                return [
                    'id' => $account->id,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'account_code' => $account->account_number ?? 'N/A',
                    'balance' => $accountBalance,
                    'current_balance' => $account->current_balance,
                ];
            })
            ->filter(function($account) {
                // Show ALL income accounts that have revenue in income statement OR have transactions
                // This ensures accounts like "surgery income" show even if they have 0 transactions
                // but have revenue in the income statement (accrual basis)
                return abs($account['balance']) > 0.01;
            })
            ->sortBy('account_name')
            ->values();
        
        // Get Expense Accounts from Chart of Accounts
        $expenseAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_category', 'Expense')
            ->where(function($query) use ($startDateTime, $endDateTime) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions', function($q) use ($startDateTime, $endDateTime) {
                          $q->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
                      });
            })
            ->withCount(['transactions' => function($q) use ($startDateTime, $endDateTime) {
                $q->whereBetween('transaction_date', [$startDateTime, $endDateTime]);
            }])
            ->get()
            ->map(function($account) use ($startDateTime, $endDateTime) {
                // Calculate account balance change in period from transactions
                $periodTransactions = $account->transactions()
                    ->whereBetween('transaction_date', [$startDateTime, $endDateTime])
                    ->where('transaction_type', 'expense')
                    ->where('status', 'completed')
                    ->get();
                
                $periodExpense = $periodTransactions->sum('amount');
                
                // Also include journal entries affecting this account
                $journalEntries = \App\Models\JournalEntryItem::where('financial_account_id', $account->id)
                    ->whereHas('journalEntry', function($q) use ($startDateTime, $endDateTime) {
                        $q->where('status', 'posted')
                          ->whereBetween('accounting_date', [$startDateTime, $endDateTime]);
                    })
                    ->get();
                
                $journalDebit = $journalEntries->sum('debit'); // Debit increases expense
                $journalCredit = $journalEntries->sum('credit'); // Credit decreases expense
                
                $accountBalance = $periodExpense + $journalDebit - $journalCredit;
                
                return [
                    'id' => $account->id,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'account_code' => $account->account_number,
                    'balance' => $accountBalance,
                    'current_balance' => $account->current_balance,
                ];
            })
            ->filter(function($account) {
                return $account['balance'] != 0;
            })
            ->sortBy('account_name')
            ->values();
        
        // Check for unposted journal entries
        $hasUnpostedEntries = false;
        if (\Schema::hasTable('accounting_ledger')) {
            // Check if there are any FinancialTransactions that haven't been posted to ledger
            // Compare transactions in the period with ledger entries
            $transactionsInPeriod = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('status', 'completed')
                ->count();
            
            $ledgerEntriesInPeriod = \App\Models\AccountingLedger::whereBetween('entry_date', [$startDateTime, $endDateTime])
                ->count();
            
            // Also check for entries before the period that might affect the period
            $transactionsBeforePeriod = \App\Models\FinancialTransaction::where('transaction_date', '<', $startDateTime)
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
                'total' => $totalRevenue,
                'breakdown' => [
                    'surgeries' => $surgeryRevenue,
                    'lab' => $labRevenue,
                    'radiology' => $radiologyRevenue,
                    'appointments' => $appointmentRevenue,
                    'admissions' => $admissionRevenue,
                    'pharmacy' => $pharmacyRevenue,
                    'emergency' => $emergencyRevenue,
                ],
                'accounts_receivable_items' => $accountsReceivableItems,
                'accounts_receivable_total' => $accountsReceivable,
                'income_accounts' => $incomeAccounts, // Chart of Accounts income accounts
            ],
            'cost_of_sales' => $costOfSales,
            'gross_profit' => $grossProfit,
            'operating_expenses' => [
                'total' => $totalOperatingExpenses,
                'breakdown' => $expenseBreakdown,
                'depreciation' => $depreciation,
                'expense_accounts' => $expenseAccounts, // Chart of Accounts expense accounts
            ],
            'net_income' => $netIncome,
            'has_unposted_entries' => $hasUnpostedEntries,
        ];
        
        return view('accounting.income-statement', compact('incomeStatement'));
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
        if ($accountType === 'Revenue') {
            // For Revenue, we need to show ALL services (Paid + Unpaid) with breakdown
            // This follows ACCRUAL BASIS: Revenue = Total Services (regardless of payment status)
            
            $breakdown = [
                'total_revenue' => 0,
                'total_paid' => 0,
                'total_unpaid' => 0,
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
                    
                    $paidAmount = floatval($appointment->amount_paid ?? 0);
                    $unpaidAmount = max(0, $totalAmount - $paidAmount);
                    
                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_unpaid'] += $unpaidAmount;
                    
                    $breakdown['details'][] = [
                        'patient_name' => $appointment->patient ? ($appointment->patient->first_name . ' ' . $appointment->patient->last_name) : 'N/A',
                        'service_code' => $appointment->global_appointment_code ?? 'APT-' . $appointment->id,
                        'total' => $totalAmount,
                        'paid' => $paidAmount,
                        'balance' => $unpaidAmount,
                        'date' => $appointment->appointment_date ? $appointment->appointment_date->format('Y-m-d') : now()->format('Y-m-d'),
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
                    $unpaidAmount = max(0, $amountAfterDiscount - $paidAmount);
                    
                    $breakdown['total_revenue'] += $amountAfterDiscount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_unpaid'] += $unpaidAmount;
                    
                    $breakdown['details'][] = [
                        'patient_name' => $labRequest->patient ? ($labRequest->patient->first_name . ' ' . $labRequest->patient->last_name) : 'N/A',
                        'service_code' => 'LAB-' . $labRequest->id,
                        'total' => $amountAfterDiscount,
                        'paid' => $paidAmount,
                        'balance' => $unpaidAmount,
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
                    $unpaidAmount = max(0, $amountAfterDiscount - $paidAmount);
                    
                    $breakdown['total_revenue'] += $amountAfterDiscount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_unpaid'] += $unpaidAmount;
                    
                    $breakdown['details'][] = [
                        'patient_name' => $radiologyRequest->patient ? ($radiologyRequest->patient->first_name . ' ' . $radiologyRequest->patient->last_name) : 'N/A',
                        'service_code' => $radiologyRequest->request_number ?? 'RAD-' . $radiologyRequest->id,
                        'total' => $amountAfterDiscount,
                        'paid' => $paidAmount,
                        'balance' => $unpaidAmount,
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
                    $totalAmount = max(0, $surgeryCost - $discount);
                    $paidAmount = floatval($surgery->amount_paid ?? 0);
                    $unpaidAmount = max(0, $totalAmount - $paidAmount);
                    
                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_unpaid'] += $unpaidAmount;
                    
                    $breakdown['details'][] = [
                        'patient_name' => $surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'N/A',
                        'service_code' => $surgery->global_appointment_code ?? 'SUR-' . $surgery->id,
                        'total' => $totalAmount,
                        'paid' => $paidAmount,
                        'balance' => $unpaidAmount,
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
                    $paidAmount = floatval($billing['amount_paid'] ?? 0);
                    $unpaidAmount = max(0, $totalAmount - $paidAmount);
                    
                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_unpaid'] += $unpaidAmount;
                    
                    $breakdown['details'][] = [
                        'patient_name' => $admission->patient ? ($admission->patient->first_name . ' ' . $admission->patient->last_name) : 'N/A',
                        'service_code' => $admission->admission_number ?? 'ADM-' . $admission->id,
                        'total' => $totalAmount,
                        'paid' => $paidAmount,
                        'balance' => $unpaidAmount,
                        'date' => $admission->admission_date ? $admission->admission_date->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                }
            } elseif ($accountName === 'Emergency Services') {
                if (\Schema::hasTable('emergency_billings')) {
                    $emergencyBillings = \App\Models\EmergencyBilling::whereBetween('created_at', [$startDateTime, $endDateTime])
                        ->with('patient')
                        ->get();
                    
                    foreach ($emergencyBillings as $billing) {
                        $totalAmount = floatval($billing->total_amount ?? 0);
                        $paidAmount = floatval($billing->amount_paid ?? 0);
                        $unpaidAmount = max(0, $totalAmount - $paidAmount);
                        
                        $breakdown['total_revenue'] += $totalAmount;
                        $breakdown['total_paid'] += $paidAmount;
                        $breakdown['total_unpaid'] += $unpaidAmount;
                        
                        $breakdown['details'][] = [
                            'patient_name' => $billing->patient ? ($billing->patient->first_name . ' ' . $billing->patient->last_name) : 'N/A',
                            'service_code' => 'EMR-' . $billing->id,
                            'total' => $totalAmount,
                            'paid' => $paidAmount,
                            'balance' => $unpaidAmount,
                            'date' => $billing->created_at ? $billing->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                        ];
                    }
                }
            } elseif ($accountName === 'Pharmacy Sales') {
                $pharmacySales = \App\Models\PharmacySale::whereBetween('sold_at', [$startDateTime, $endDateTime])
                    ->with('patient')
                    ->get();
                
                foreach ($pharmacySales as $sale) {
                    $totalAmount = floatval($sale->total_amount ?? 0);
                    // For pharmacy sales, payment is typically immediate, but check if there's a payment_status
                    $paidAmount = $totalAmount; // Assume paid unless there's a payment_status field
                    if (isset($sale->payment_status) && in_array($sale->payment_status, ['Unpaid', 'Partial'])) {
                        $paidAmount = floatval($sale->amount_paid ?? 0);
                    }
                    $unpaidAmount = max(0, $totalAmount - $paidAmount);
                    
                    $breakdown['total_revenue'] += $totalAmount;
                    $breakdown['total_paid'] += $paidAmount;
                    $breakdown['total_unpaid'] += $unpaidAmount;
                    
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
                        'total' => $totalAmount,
                        'paid' => $paidAmount,
                        'balance' => $unpaidAmount,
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
                            'total' => -$returnAmount, // Negative to show it's a return
                            'paid' => -$returnAmount,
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
                        $paidAmount = floatval($invoice->amount_paid ?? 0);
                        $unpaidAmount = max(0, $totalAmount - $paidAmount);
                        
                        $breakdown['total_revenue'] += $totalAmount;
                        $breakdown['total_paid'] += $paidAmount;
                        $breakdown['total_unpaid'] += $unpaidAmount;
                        
                        $customerName = 'Walk-in';
                        if ($invoice->customer) {
                            $customerName = $invoice->customer->name ?? 'Walk-in';
                        }
                        
                        $breakdown['details'][] = [
                            'patient_name' => $customerName,
                            'service_code' => $invoice->invoice_number ?? 'PHARM-' . $invoice->id,
                            'total' => $totalAmount,
                            'paid' => $paidAmount,
                            'balance' => $unpaidAmount,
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
                    $allExpenseTransactions = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                        ->where('transaction_type', 'expense')
                        ->where('status', 'completed')
                        ->where('source_type', '!=', \App\Models\JournalEntry::class) // Exclude journal entries - count them separately
                        ->get();
                    
                    // Exclude General Expenses (source_type = 'App\Models\Expense')
                    $otherExpenses = $allExpenseTransactions->where('source_type', '!=', 'App\\Models\\Expense');
                    
                    // Also exclude Salaries and Supplier Payments by checking description or source
                    $otherExpenses = $otherExpenses->filter(function($transaction) {
                        // You can add more specific filters here if needed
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
                            
                            if ($isExpenseAccount && $item->debit > 0) {
                                $mappedTransactions[] = [
                                    'date' => $journalEntry->accounting_date->format('Y-m-d'),
                                    'description' => $item->label . ($item->partner ? ' - ' . $item->partner : '') . ' (Journal: ' . $journalEntry->entry_number . ')',
                                    'debit' => floatval($item->debit),
                                    'credit' => 0,
                                    'reference' => $journalEntry->entry_number,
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
            } else {
                // Get expense transactions (General Expenses is the default)
                try {
                    $transactionsQuery = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                        ->where('transaction_type', 'expense')
                        ->where('status', 'completed')
                        ->where('source_type', 'App\\Models\\Expense')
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
                                        
                                        // Build description from expense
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
                                        
                                        // Build full description
                                        if (!empty($expense->description)) {
                                            $description = $expenseTypeName . ': ' . $expense->description;
                                        } else {
                                            $description = $expenseTypeName;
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
            // Get pharmacy sales and returns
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
                        ];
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
     * Get detailed Accounts Receivable data
     */
    public function getAccountsReceivableDetails(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        // CRITICAL: Use PatientDebtService to ensure consistency with Balance Sheet calculation
        // This ensures the modal total matches the Balance Sheet total exactly
        $debtService = new \App\Services\PatientDebtService();
        $allDebts = $debtService->getAllDebts([
            'date_to' => $asOfDate, // Filter by date up to balance sheet date
        ]);
        
        $receivables = [];
        
        // Convert debts collection to receivables array format
        foreach ($allDebts as $debt) {
            // Get patient phone from the model if available
            $phone = null;
            if (isset($debt['model'])) {
                $model = $debt['model'];
                if (method_exists($model, 'patient') && $model->patient) {
                    $phone = $model->patient->phone ?? $model->patient->mobile ?? null;
                } elseif (method_exists($model, 'getPatientAttribute') && $model->patient) {
                    $phone = $model->patient->phone ?? $model->patient->mobile ?? null;
                }
            }
            
            // Format reference based on type
            $reference = $debt['reference_id'] ?? 'N/A';
            if (strpos($reference, 'LAB-') === 0) {
                $reference = $reference; // Already formatted
            } elseif (strpos($reference, 'RAD-') === 0) {
                $reference = $reference; // Already formatted
            } elseif (strpos($reference, 'SURG-') === 0) {
                $reference = str_replace('SURG-', 'SUR-', $reference); // Convert SURG- to SUR-
            } elseif (strpos($reference, 'ADM-') === 0) {
                $reference = $reference; // Already formatted
            } elseif (strpos($reference, 'APT-') === 0) {
                $reference = $reference; // Already formatted
            } elseif (strpos($reference, 'EMG-') === 0) {
                $reference = $reference; // Already formatted
            } elseif (strpos($reference, 'PHARM-') === 0) {
                $reference = $reference; // Already formatted
            }
            
            // Calculate debit/credit for Accounts Receivable
            // AR is an asset: Balance = Debit, Payments = Credit
            $balance = $debt['balance'] ?? 0;
            $paid = $debt['paid_amount'] ?? 0;
            $totalAmount = $debt['total_amount'] ?? 0;
            
            // Original invoice: Debit AR (total_amount), Credit Revenue (total_amount)
            // Payments: Debit Cash (paid), Credit AR (paid)
            // Current balance: Debit AR (balance), Credit Revenue (total_amount - paid)
            $debit = $balance; // Outstanding balance is a debit to AR
            $credit = $paid; // Payments reduce AR (credit)
            
            $receivables[] = [
                'date' => $debt['date'] ? (is_string($debt['date']) ? $debt['date'] : $debt['date']->format('Y-m-d')) : now()->format('Y-m-d'),
                'type' => $debt['type'] ?? 'Unknown',
                'patient_name' => $debt['patient_name'] ?? 'N/A',
                'customer_name' => $debt['customer_name'] ?? null,
                'phone' => $phone,
                'reference' => $reference,
                'total_amount' => $totalAmount,
                'paid' => $paid,
                'balance' => $balance,
                'debit' => $debit,
                'credit' => $credit,
            ];
        }
        
        // Sort by date (newest first)
        usort($receivables, function($a, $b) {
            return strcmp($b['date'], $a['date']);
        });
        
        // Calculate totals
        $totalAmount = collect($receivables)->sum('total_amount');
        $totalPaid = collect($receivables)->sum('paid');
        $totalBalance = collect($receivables)->sum('balance');
        $totalDebit = collect($receivables)->sum('debit');
        $totalCredit = collect($receivables)->sum('credit');
        
        return response()->json([
            'success' => true,
            'receivables' => $receivables,
            'total_amount' => $totalAmount,
            'total_paid' => $totalPaid,
            'total_balance' => $totalBalance,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
        ]);
    }

    /**
     * Get detailed Accounts Payable data
     */
    public function getAccountsPayableDetails(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->format('Y-m-d'));
        $asOfDateTime = Carbon::parse($asOfDate)->endOfDay();
        
        $payables = [];
        
        // Supplier Payables
        $suppliers = \App\Models\Supplier::where('status', 'active')->get();
        foreach ($suppliers as $supplier) {
            $supplier->updateBalance();
            $balance = (float)($supplier->balance ?? 0);
            
            if ($balance > 0) {
                // Get medicines from this supplier to calculate totals
                $medicines = $supplier->medicines()->get();
                $totalPayable = 0;
                $totalPaid = 0;
                
                foreach ($medicines as $medicine) {
                    $totalPayable += $medicine->supplier_payable;
                    $totalPaid += $medicine->supplier_paid;
                }
                
                // Calculate debit/credit for Accounts Payable
                // AP is a liability: Balance = Credit, Payments = Debit
                $debit = $totalPaid; // Payments reduce AP (debit)
                $credit = $balance; // Outstanding balance is a credit to AP
                
                $payables[] = [
                    'supplier_name' => $supplier->name,
                    'vendor_name' => $supplier->company_name,
                    'type' => 'Supplier Payable',
                    'reference' => 'SUP-' . $supplier->id,
                    'date' => $supplier->created_at->format('Y-m-d'),
                    'total_amount' => $totalPayable,
                    'paid' => $totalPaid,
                    'balance' => $balance,
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            }
        }
        
        // Payable Invoices (Hospital Payable)
        if (\Schema::hasTable('payable_invoices')) {
            $payableInvoices = \App\Models\PayableInvoice::whereIn('payment_status', ['Unpaid', 'Partial'])
                ->whereDate('invoice_date', '<=', $asOfDateTime)
                ->get();
            
            foreach ($payableInvoices as $invoice) {
                $balance = (float)($invoice->remaining_balance ?? ($invoice->total_amount - $invoice->amount_paid));
                if ($balance > 0) {
                    // Calculate debit/credit for Accounts Payable
                    // AP is a liability: Balance = Credit, Payments = Debit
                    $debit = $invoice->amount_paid; // Payments reduce AP (debit)
                    $credit = $balance; // Outstanding balance is a credit to AP
                    
                    $payables[] = [
                        'supplier_name' => $invoice->company_supplier_name,
                        'vendor_name' => $invoice->company_supplier_name,
                        'type' => 'Hospital Payable',
                        'reference' => $invoice->invoice_number,
                        'date' => $invoice->invoice_date->format('Y-m-d'),
                        'total_amount' => $invoice->total_amount,
                        'paid' => $invoice->amount_paid,
                        'balance' => $balance,
                        'debit' => $debit,
                        'credit' => $credit,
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
     * Get account transactions for a specific financial account
     */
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
        
        $transactions = \App\Models\FinancialTransaction::where('financial_account_id', $accountId)
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->with(['source', 'creator'])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function($transaction) use ($account) {
                $debit = 0;
                $credit = 0;
                $reference = $transaction->transaction_number ?? 'N/A';
                $description = $transaction->description ?? 'Transaction';
                
                // Check if this transaction is from a Journal Entry
                if ($transaction->source_type === \App\Models\JournalEntry::class && $transaction->source_id) {
                    // Get the journal entry and find the corresponding item
                    $journalEntry = \App\Models\JournalEntry::with('items')->find($transaction->source_id);
                    if ($journalEntry) {
                        // Find the journal entry item for this account
                        $journalItem = $journalEntry->items->firstWhere('financial_account_id', $account->id);
                        if ($journalItem) {
                            // Use the actual debit/credit from the journal entry item
                            $debit = $journalItem->debit;
                            $credit = $journalItem->credit;
                            $reference = $journalEntry->entry_number;
                            $description = $journalItem->label . ($journalItem->partner ? ' - ' . $journalItem->partner : '') . ' (Journal Entry)';
                        }
                    }
                } else {
                    // For non-journal entries, use transaction_type to determine debit/credit
                    // PROPER ACCOUNTING RULES for Asset Accounts (Cash/Bank):
                    // - When money comes IN (income, transfer_in): DEBIT the asset (increases asset)
                    // - When money goes OUT (expense, transfer_out, liability_payment, refund): CREDIT the asset (decreases asset)
                    
                    if (in_array($transaction->transaction_type, ['income', 'transfer_in'])) {
                        // Money coming IN: Debit the asset account
                        $debit = $transaction->amount;
                    } elseif (in_array($transaction->transaction_type, ['expense', 'transfer_out', 'liability_payment', 'refund'])) {
                        // Money going OUT: Credit the asset account
                        // CRITICAL: Refunds are money going out (like expenses), so they CREDIT the cash account
                        $credit = $transaction->amount;
                    }
                }
                
                return [
                    'date' => $transaction->transaction_date->format('Y-m-d'),
                    'type' => $transaction->source_type === \App\Models\JournalEntry::class ? 'Journal Entry' : $transaction->transaction_type,
                    'description' => $description,
                    'reference' => $reference,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $transaction->new_balance ?? 0,
                    'created_by' => $transaction->creator->name ?? 'System',
                ];
            })
            ->toArray();
        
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
        
        // Calculate totals for display
        $totalDebit = collect($transactions)->sum('debit');
        $totalCredit = collect($transactions)->sum('credit');
        
        // Use the account's current_balance (which should include opening balance + transactions)
        $displayBalance = $account->current_balance;
        
        return response()->json([
            'success' => true,
            'account_name' => $account->account_name,
            'transactions' => $transactions,
            'current_balance' => $displayBalance,
        ]);
    }

    /**
     * Get inventory details
     */
    public function getInventoryDetails(Request $request)
    {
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
            
            // Use the EXACT same calculation logic as InventoryValuationService::calculateFIFO/calculateLIFO
            if ($method === \App\Services\InventoryValuationService::METHOD_WEIGHTED_AVERAGE) {
                // Weighted Average: Use average_purchase_price or cost
                $purchasePrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                $medicineValue = $remainingQuantity * $purchasePrice;
            } elseif ($method === \App\Services\InventoryValuationService::METHOD_FIFO) {
                // FIFO: Use EXACT same logic as service
                $purchases = \App\Models\MedicinePurchase::where('medicine_id', $medicine->id)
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
                
                // Build purchase queue (same as service)
                $purchaseQueue = [];
                foreach ($purchases as $purchase) {
                    $purchaseQueue[] = [
                        'quantity' => $purchase->quantity,
                        'unit_cost' => ($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity),
                        'date' => $purchase->purchase_date ?? $purchase->created_at,
                    ];
                }
                
                // Deduct sales from purchase queue (FIFO)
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
                
                // Calculate value of remaining stock (most recent purchases first for FIFO)
                // Reverse the queue to value remaining stock at most recent prices (EXACT same as service)
                $remainingQty = $remainingQuantity;
                $reversedQueue = array_reverse($purchaseQueue);
                foreach ($reversedQueue as $purchase) {
                    if ($remainingQty <= 0) break;
                    if ($purchase['quantity'] <= 0) continue;
                    
                    $used = min($purchase['quantity'], $remainingQty);
                    $medicineValue += $used * $purchase['unit_cost'];
                    $remainingQty -= $used;
                }
                
                // If still have remaining quantity, use average purchase price as fallback
                if ($remainingQty > 0) {
                    $avgPrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                    $medicineValue += $remainingQty * $avgPrice;
                }
                
                // Calculate average purchase price for display
                if ($remainingQuantity > 0 && $medicineValue > 0) {
                    $purchasePrice = $medicineValue / $remainingQuantity;
                }
            } else { // LIFO
                // LIFO: Use EXACT same logic as service
                $purchases = \App\Models\MedicinePurchase::where('medicine_id', $medicine->id)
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
                
                // Build purchase stack (same as service)
                $purchaseStack = [];
                foreach ($purchases as $purchase) {
                    $purchaseStack[] = [
                        'quantity' => $purchase->quantity,
                        'unit_cost' => ($purchase->net_cost ?? $purchase->total_cost ?? 0) / max(1, $purchase->quantity),
                        'date' => $purchase->purchase_date ?? $purchase->created_at,
                    ];
                }
                
                // Deduct sales from purchase stack (LIFO)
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
                
                // Calculate value of remaining stock (oldest purchases for LIFO)
                // Reverse the stack to value remaining stock at oldest prices (EXACT same as service)
                $remainingQty = $remainingQuantity;
                $reversedStack = array_reverse($purchaseStack);
                foreach ($reversedStack as $purchase) {
                    if ($remainingQty <= 0) break;
                    if ($purchase['quantity'] <= 0) continue;
                    
                    $used = min($purchase['quantity'], $remainingQty);
                    $medicineValue += $used * $purchase['unit_cost'];
                    $remainingQty -= $used;
                }
                
                // If still have remaining quantity, use average purchase price as fallback
                if ($remainingQty > 0) {
                    $avgPrice = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
                    $medicineValue += $remainingQty * $avgPrice;
                }
                
                // Calculate average purchase price for display
                if ($remainingQuantity > 0 && $medicineValue > 0) {
                    $purchasePrice = $medicineValue / $remainingQuantity;
                }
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
                'name' => $medicine->name,
                'category' => $medicine->category->name ?? 'N/A',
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
                $revenueTransactions = \App\Models\FinancialTransaction::where('transaction_type', 'income')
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
                
                $expenseTransactions = \App\Models\FinancialTransaction::where('transaction_type', 'expense')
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
                
                $revenueTransactions = \App\Models\FinancialTransaction::where('transaction_type', 'income')
                    ->where('status', 'completed')
                    ->whereBetween('transaction_date', [$previousYearStart, $previousYearEnd])
                    ->get();
                
                $expenseTransactions = \App\Models\FinancialTransaction::where('transaction_type', 'expense')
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
        
        // Get all cash accounts from Chart of Accounts
        // Only show accounts with non-zero balance OR accounts that have transactions
        $cashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Bank and Cash')
                      ->orWhereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other']);
            })
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->withCount('transactions')
            ->get();
        
        $endingCash = $cashAccounts->sum('current_balance');
        
        // Calculate beginning cash (balance at start of period)
        // This would require historical balance tracking, for now use opening balances
        $beginningCash = $cashAccounts->sum('opening_balance');
        
        // Calculate Operating Activities
        $operatingActivities = [
            'advance_payments_received' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%advance%')
                      ->orWhere('description', 'LIKE', '%prepayment%')
                      ->orWhere('description', 'LIKE', '%deposit%');
                })
                ->sum('amount'),
            'cash_received_from_operations' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'NOT LIKE', '%advance%')
                      ->where('description', 'NOT LIKE', '%prepayment%')
                      ->where('description', 'NOT LIKE', '%deposit%');
                })
                ->sum('amount'),
            'advance_payments_to_suppliers' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\SupplierPayment')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%advance%')
                      ->orWhere('description', 'LIKE', '%prepayment%');
                })
                ->sum('amount'),
            'cash_paid_for_operations' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where(function($q) {
                    $q->where('description', 'NOT LIKE', '%advance%')
                      ->where('description', 'NOT LIKE', '%prepayment%');
                })
                ->sum('amount'),
        ];
        
        // Calculate Investing Activities
        $investingActivities = [
            'cash_in' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where('source_type', 'App\\Models\\Asset')
                ->sum('amount'),
            'cash_out' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\Asset')
                ->sum('amount'),
        ];
        
        // Calculate Financing Activities
        $financingActivities = [
            'cash_in' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%loan%')
                      ->orWhere('description', 'LIKE', '%capital%')
                      ->orWhere('description', 'LIKE', '%financing%');
                })
                ->sum('amount'),
            'cash_out' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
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
            'cash_in' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'transfer_in')
                ->sum('amount'),
            'cash_out' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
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
            'cash_accounts' => $cashAccounts, // Chart of Accounts cash accounts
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
        
        // Get all cash accounts from Chart of Accounts
        // Only show accounts with non-zero balance OR accounts that have transactions
        $cashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Bank and Cash')
                      ->orWhereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other']);
            })
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->withCount('transactions')
            ->get();
        
        $endingCash = $cashAccounts->sum('current_balance');
        $beginningCash = $cashAccounts->sum('opening_balance');
        
        // Calculate Operating Activities
        $operatingActivities = [
            'advance_payments_received' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%advance%')
                      ->orWhere('description', 'LIKE', '%prepayment%')
                      ->orWhere('description', 'LIKE', '%deposit%');
                })
                ->sum('amount'),
            'cash_received_from_operations' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'NOT LIKE', '%advance%')
                      ->where('description', 'NOT LIKE', '%prepayment%')
                      ->where('description', 'NOT LIKE', '%deposit%');
                })
                ->sum('amount'),
            'advance_payments_to_suppliers' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\SupplierPayment')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%advance%')
                      ->orWhere('description', 'LIKE', '%prepayment%');
                })
                ->sum('amount'),
            'cash_paid_for_operations' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where(function($q) {
                    $q->where('description', 'NOT LIKE', '%advance%')
                      ->where('description', 'NOT LIKE', '%prepayment%');
                })
                ->sum('amount'),
        ];
        
        // Calculate Investing Activities
        $investingActivities = [
            'cash_in' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where('source_type', 'App\\Models\\Asset')
                ->sum('amount'),
            'cash_out' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'expense')
                ->where('source_type', 'App\\Models\\Asset')
                ->sum('amount'),
        ];
        
        // Calculate Financing Activities
        $financingActivities = [
            'cash_in' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'income')
                ->where(function($q) {
                    $q->where('description', 'LIKE', '%loan%')
                      ->orWhere('description', 'LIKE', '%capital%')
                      ->orWhere('description', 'LIKE', '%financing%');
                })
                ->sum('amount'),
            'cash_out' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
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
            'cash_in' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
                ->where('transaction_type', 'transfer_in')
                ->sum('amount'),
            'cash_out' => \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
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
            'cash_accounts' => $cashAccounts, // Chart of Accounts cash accounts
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
        $currentRevenue = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $currentExpenses = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $currentNetIncome = $currentRevenue - $currentExpenses;
        
        // Previous period data
        $previousRevenue = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$previousStartDate, $previousEndDate])
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $previousExpenses = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$previousStartDate, $previousEndDate])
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
        $journalsQuery = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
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
        $actualRevenue = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->sum('amount');
        
        $actualExpenses = \App\Models\FinancialTransaction::whereBetween('transaction_date', [$startDateTime, $endDateTime])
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
        $journalsQuery = \App\Models\FinancialTransaction::where('transaction_date', '<=', $asOfDateTime)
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
        // Only show accounts with non-zero balance OR accounts that have transactions
        $allCashAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->whereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other'])
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->withCount('transactions')
            ->get();
        $totalCash = $allCashAccounts->sum('current_balance');
        
        $debtService = new \App\Services\PatientDebtService();
        $accountsReceivable = $debtService->getTotalOutstandingBalance([
            'date_to' => $asOfDateTime->format('Y-m-d'),
        ]);
        
        $valuationService = new \App\Services\InventoryValuationService();
        $inventoryValue = $valuationService->calculateInventoryValue($asOfDateTime);
        $totalCurrentAssets = $totalCash + $accountsReceivable + $inventoryValue;
        
        $assets = \App\Models\Asset::where('status', 'active')->get();
        $equipmentValue = 0;
        foreach ($assets as $asset) {
            $equipmentValue += $asset->getBookValue($asOfDateTime);
        }
        $totalAssets = $totalCurrentAssets + $equipmentValue;
        
        $accountsPayable = 0;
        $suppliers = \App\Models\Supplier::where('status', 'active')->get();
        foreach ($suppliers as $supplier) {
            $supplier->updateBalance();
            $balance = (float)($supplier->balance ?? 0);
            if ($balance > 0) {
                $accountsPayable += $balance;
            }
        }
        if (\Schema::hasTable('payable_invoices')) {
            $payableInvoices = \App\Models\PayableInvoice::whereIn('payment_status', ['Unpaid', 'Partial'])
                ->whereDate('invoice_date', '<=', $asOfDateTime)
                ->get();
            foreach ($payableInvoices as $invoice) {
                $balance = (float)($invoice->remaining_balance ?? ($invoice->total_amount - $invoice->amount_paid));
                if ($balance > 0) {
                    $accountsPayable += $balance;
                }
            }
        }
        $totalCurrentLiabilities = $accountsPayable;
        $totalLiabilities = $totalCurrentLiabilities;
        
        $totalRevenue = \App\Models\FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        $totalExpenses = \App\Models\FinancialTransaction::where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        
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
        // Only show accounts with non-zero balance OR accounts that have transactions
        $equityAccounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where(function($query) {
                $query->where('account_type', 'Equity')
                      ->orWhere('account_type', 'Owner\'s Equity')
                      ->orWhere('account_type', 'Capital')
                      ->orWhere('account_type', 'Withdrawals')
                      ->orWhere('account_type', 'Drawings')
                      ->orWhere('account_category', 'Equity');
            })
            ->where(function($query) {
                $query->where('current_balance', '!=', 0)
                      ->orWhereHas('transactions');
            })
            ->withCount('transactions')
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




