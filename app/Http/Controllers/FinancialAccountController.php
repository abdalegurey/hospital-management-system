<?php

namespace App\Http\Controllers;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Services\FinancialTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinancialAccountController extends Controller
{
    protected $transactionService;

    public function __construct(FinancialTransactionService $transactionService)
    {
        $this->middleware('auth');
        $this->transactionService = $transactionService;
    }

    /**
     * Display a listing of accounts
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', FinancialAccount::class);

        $query = FinancialAccount::with(['creator', 'updater'])
            ->withCount('transactions');

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                $q->where('account_name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('account_number', 'like', '%' . $searchTerm . '%')
                  ->orWhere('account_type', 'like', '%' . $searchTerm . '%')
                  ->orWhere('account_category', 'like', '%' . $searchTerm . '%')
                  ->orWhere('description', 'like', '%' . $searchTerm . '%');
            });
        }

        // Filter by status if provided
        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        // Filter by account category if provided
        if ($request->has('category') && !empty($request->category)) {
            $query->where('account_category', $request->category);
        }

        $accounts = $query->orderBy('account_name')->get();
        
        // For income accounts, calculate balances from service records (same as chart of accounts)
        // This ensures balances show real data from actual services
        $asOfDateTime = now()->endOfDay();
        $startOfPeriod = now()->startOfYear()->startOfDay();
        
        // Calculate revenue from service records (accrual basis)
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
        
        // Calculate balances for income accounts from service records
        $accounts = $accounts->map(function($account) use ($appointmentRevenue, $labRevenue, $radiologyRevenue, $surgeryRevenue, $admissionRevenue, $pharmacyRevenue, $emergencyRevenue, $asOfDateTime) {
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
                    $calculatedBalance = 0; // Always $0.00
                } else {
                    // For other income accounts, use current balance
                    $calculatedBalance = $account->current_balance;
                }
                
                // Store calculated balance for display
                $account->display_balance = $calculatedBalance;
            } else {
                // For non-income accounts, use stored balance
                $account->display_balance = $account->current_balance;
            }
            
            return $account;
        });

        // Calculate totals (from all accounts, not just filtered)
        $allAccounts = FinancialAccount::where('status', 'active')->get();
        
        // Recalculate totals including income accounts from service records
        $allAccountsWithBalances = $allAccounts->map(function($account) use ($appointmentRevenue, $labRevenue, $radiologyRevenue, $surgeryRevenue, $admissionRevenue, $pharmacyRevenue, $emergencyRevenue) {
            if ($account->account_category === 'Income') {
                $accountName = strtolower(trim($account->account_name));
                if (stripos($accountName, 'surgery') !== false) {
                    return $surgeryRevenue;
                } elseif (stripos($accountName, 'appointment') !== false) {
                    return $appointmentRevenue;
                } elseif (stripos($accountName, 'laboratory') !== false || stripos($accountName, 'lab') !== false) {
                    return $labRevenue;
                } elseif (stripos($accountName, 'radiology') !== false) {
                    return $radiologyRevenue;
                } elseif (stripos($accountName, 'admission') !== false) {
                    return $admissionRevenue;
                } elseif (stripos($accountName, 'pharmacy') !== false) {
                    return $pharmacyRevenue;
                } elseif (stripos($accountName, 'emergency') !== false) {
                    return $emergencyRevenue;
                } elseif (stripos($accountName, 'other service') !== false) {
                    return 0;
                }
            }
            return $account->current_balance;
        });
        
        $totalBalance = $allAccountsWithBalances->sum();
        $activeAccounts = $allAccounts->count();

        return view('financial-accounts.index', compact('accounts', 'totalBalance', 'activeAccounts'));
    }

    /**
     * Show the form for creating a new account
     */
    public function create()
    {
        $this->authorize('create', FinancialAccount::class);

        return view('financial-accounts.create');
    }

    /**
     * Store a newly created account
     */
    public function store(Request $request)
    {
        $this->authorize('create', FinancialAccount::class);

        try {
            $validated = $request->validate([
                'account_name' => 'required|string|max:255|unique:financial_accounts,account_name',
                'account_number' => 'nullable|string|max:255|unique:financial_accounts,account_number',
                'account_type' => 'required|in:Receivable,Bank and Cash,Current Assets,Non-current Assets,Prepayments,Fixed Assets,Payable,Credit Card,Current Liability,Non-current Liability,Equity,Current Year Earnings,Income,Other Income,Expenses,Other Expenses,Depreciation,Cost of Revenue,Off-Balance Sheet',
                'account_category' => 'required|in:Asset,Liability,Equity,Income,Expense',
                'opening_balance' => 'required|numeric|min:0',
                'currency' => 'required|string|max:10',
                'description' => 'nullable|string',
                'status' => 'required|in:active,inactive,closed',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // If AJAX request, return JSON with validation errors
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors()
                ], 422);
            }
            throw $e;
        }

        try {
            $account = FinancialAccount::create([
                'account_name' => $validated['account_name'],
                'account_number' => $validated['account_number'] ?? null,
                'account_type' => $validated['account_type'],
                'account_category' => $validated['account_category'],
                'current_balance' => 0, // Start at 0, transaction will set it correctly
                'opening_balance' => $validated['opening_balance'],
                'currency' => $validated['currency'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
                'created_by' => Auth::id(),
            ]);

            // Record opening balance as initial transaction if > 0
            // For opening balance, we need to set the balance directly, not increment it
            if ($validated['opening_balance'] > 0) {
                // Create the transaction record
                $transaction = \App\Models\FinancialTransaction::create([
                    'financial_account_id' => $account->id,
                    'transaction_type' => 'income',
                    'source_type' => 'App\\Models\\FinancialAccount',
                    'source_id' => $account->id,
                    'amount' => $validated['opening_balance'],
                    'previous_balance' => 0,
                    'new_balance' => $validated['opening_balance'],
                    'transaction_date' => now(),
                    'description' => 'Opening Balance',
                    'status' => 'completed',
                    'created_by' => Auth::id(),
                ]);
                
                // Set the balance directly to opening_balance (don't increment)
                $account->update(['current_balance' => $validated['opening_balance']]);
            } else {
                // If opening balance is 0, ensure current_balance is also 0
                $account->update(['current_balance' => 0]);
            }

            // If AJAX request, return JSON response
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Financial account created successfully!',
                    'account' => [
                        'id' => $account->id,
                        'account_name' => $account->account_name,
                        'account_number' => $account->account_number,
                    ]
                ]);
            }

            return redirect()->route('financial-accounts.show', $account)
                ->with('success', '✅ Financial account created successfully!');
        } catch (\Exception $e) {
            // If AJAX request, return JSON error
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create account: ' . $e->getMessage()
                ], 500);
            }
            throw $e;
        }
    }

    /**
     * Display the specified account
     */
    public function show(FinancialAccount $account, Request $request)
    {
        $this->authorize('view', $account);

        $account->load(['creator', 'updater']);

        // Fix double-counted opening balance issue
        $openingBalance = floatval($account->opening_balance ?? 0);
        $currentBalance = floatval($account->current_balance ?? 0);
        $hasTransactions = $account->transactions()->exists();
        
        if ($openingBalance > 0) {
            // Check if balance is double-counted (exactly 2x opening balance with only opening balance transaction)
            $openingBalanceTransactions = $account->transactions()
                ->where('description', 'like', '%Opening Balance%')
                ->where('source_type', 'App\\Models\\FinancialAccount')
                ->count();
            
            $totalTransactions = $account->transactions()->count();
            
            // If current_balance is exactly 2x opening_balance and we have opening balance transaction(s)
            if (abs($currentBalance - ($openingBalance * 2)) < 0.01 && $openingBalanceTransactions > 0) {
                // Fix: set current_balance to opening_balance (the transaction already recorded it)
                $account->update(['current_balance' => $openingBalance]);
                $account->refresh();
            } elseif (!$hasTransactions && $currentBalance == 0 && $openingBalance > 0) {
                // No transactions but has opening balance - set current_balance to opening_balance
                $account->update(['current_balance' => $openingBalance]);
                $account->refresh();
            }
        }

        // Get transactions with filters
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $transactionType = $request->get('transaction_type');
        $sourceType = $request->get('source_type');

        $transactions = $this->transactionService->getAccountTransactions(
            $account,
            $startDate,
            $endDate,
            $transactionType,
            $sourceType
        );

        // Get journal entries that include this account
        $journalEntriesQuery = \App\Models\JournalEntry::where('status', 'posted')
            ->whereHas('items', function($q) use ($account) {
                $q->where('financial_account_id', $account->id);
            })
            ->with(['items' => function($q) use ($account) {
                $q->where('financial_account_id', $account->id);
            }, 'items.account', 'creator'])
            ->orderBy('accounting_date', 'desc')
            ->orderBy('id', 'desc');

        // Apply date filters if provided
        if ($startDate) {
            $journalEntriesQuery->where('accounting_date', '>=', $startDate);
        }
        if ($endDate) {
            $journalEntriesQuery->where('accounting_date', '<=', $endDate);
        }

        $journalEntries = $journalEntriesQuery->get();

        // Calculate statistics
        $totalIncome = $account->getTotalIncome();
        $totalExpenses = $account->getTotalExpenses();
        $netBalance = $totalIncome - $totalExpenses;

        return view('financial-accounts.show', compact(
            'account',
            'transactions',
            'journalEntries',
            'totalIncome',
            'totalExpenses',
            'netBalance'
        ));
    }

    /**
     * Show the form for editing the account
     */
    public function edit(FinancialAccount $account)
    {
        $this->authorize('update', $account);

        return view('financial-accounts.edit', compact('account'));
    }

    /**
     * Update the account
     */
    public function update(Request $request, FinancialAccount $account)
    {
        $this->authorize('update', $account);

        $validated = $request->validate([
            'account_name' => 'required|string|max:255|unique:financial_accounts,account_name,' . $account->id,
            'account_number' => 'nullable|string|max:255|unique:financial_accounts,account_number,' . $account->id,
            'account_type' => 'required|in:Receivable,Bank and Cash,Current Assets,Non-current Assets,Prepayments,Fixed Assets,Payable,Credit Card,Current Liability,Non-current Liability,Equity,Current Year Earnings,Income,Other Income,Expenses,Other Expenses,Depreciation,Cost of Revenue,Off-Balance Sheet',
            'account_category' => 'required|in:Asset,Liability,Equity,Income,Expense',
            'currency' => 'required|string|max:10',
            'opening_balance' => 'nullable|numeric',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive,closed',
        ]);

        $oldOpeningBalance = $account->opening_balance ?? 0;
        $newOpeningBalance = $validated['opening_balance'] ?? $account->opening_balance ?? 0;
        
        // Check if account has any transactions before updating
        $hasTransactions = $account->transactions()->exists();
        
        $account->update([
            'account_name' => $validated['account_name'],
            'account_number' => $validated['account_number'] ?? null,
            'account_type' => $validated['account_type'],
            'account_category' => $validated['account_category'],
            'currency' => $validated['currency'],
            'opening_balance' => $newOpeningBalance,
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
            'updated_by' => Auth::id(),
        ]);
        
        // If opening balance changed, recalculate current balance
        if ($oldOpeningBalance != $newOpeningBalance) {
            if (!$hasTransactions) {
                // No transactions yet, so current_balance = opening_balance
                $account->update(['current_balance' => $newOpeningBalance]);
            } else {
                // Has transactions, recalculate balance from opening_balance + transactions
                $account->refresh(); // Refresh to get updated opening_balance
                $account->recalculateBalance();
            }
        } elseif (!$hasTransactions && $account->current_balance == 0) {
            // If no transactions and current balance is 0, set it to opening balance
            $account->update(['current_balance' => $newOpeningBalance]);
        }

        return redirect()->route('financial-accounts.show', $account)
            ->with('success', '✅ Account updated successfully!');
    }

    /**
     * Toggle account status (enable/disable)
     */
    public function toggleStatus(FinancialAccount $account)
    {
        $this->authorize('toggleStatus', $account);

        $newStatus = $account->status === 'active' ? 'inactive' : 'active';
        
        $account->update([
            'status' => $newStatus,
            'updated_by' => Auth::id(),
        ]);

        $statusText = $newStatus === 'active' ? 'enabled' : 'disabled';
        
        return redirect()->back()
            ->with('success', "✅ Account {$statusText} successfully!");
    }

    /**
     * Manage account balance (adjust manually)
     */
    public function manageBalance(Request $request, FinancialAccount $account)
    {
        $this->authorize('manageBalance', $account);

        $validated = $request->validate([
            'adjustment_type' => 'required|in:add,subtract,set',
            'amount' => 'required|numeric|min:0',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($account, $validated) {
            $amount = $validated['amount'];
            $previousBalance = $account->current_balance;

            switch ($validated['adjustment_type']) {
                case 'add':
                    $newBalance = $previousBalance + $amount;
                    $account->credit($amount);
                    $transactionType = 'income';
                    $description = "Manual balance adjustment: Added {$amount}";
                    break;
                
                case 'subtract':
                    if ($previousBalance < $amount) {
                        throw new \Exception('Insufficient balance for this adjustment.');
                    }
                    $newBalance = $previousBalance - $amount;
                    $account->debit($amount);
                    $transactionType = 'expense';
                    $description = "Manual balance adjustment: Subtracted {$amount}";
                    break;
                
                case 'set':
                    $difference = $amount - $previousBalance;
                    $account->current_balance = $amount;
                    $newBalance = $amount;
                    if ($difference > 0) {
                        $transactionType = 'income';
                        $description = "Manual balance adjustment: Set to {$amount} (added {$difference})";
                    } else {
                        $transactionType = 'expense';
                        $description = "Manual balance adjustment: Set to {$amount} (subtracted " . abs($difference) . ")";
                    }
                    break;
            }

            $account->save();

            // Record transaction
            FinancialTransaction::create([
                'financial_account_id' => $account->id,
                'transaction_type' => $transactionType,
                'amount' => abs($amount - ($validated['adjustment_type'] === 'set' ? $previousBalance : 0)),
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'description' => $description,
                'notes' => "Reason: {$validated['reason']}" . ($validated['notes'] ? "\n{$validated['notes']}" : ''),
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => now(),
            ]);
        });

        return redirect()->back()
            ->with('success', '✅ Account balance adjusted successfully!');
    }

    /**
     * Get active accounts for dropdown (JSON)
     */
    public function getActiveAccounts()
    {
        $this->authorize('selectForPayment', FinancialAccount::class);

        $accounts = FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get(['id', 'account_name', 'account_type', 'current_balance']);

        return response()->json($accounts);
    }

    /**
     * Delete the specified account
     */
    public function destroy(FinancialAccount $account)
    {
        $this->authorize('delete', $account);

        // Check if account has any transactions - DO NOT ALLOW DELETION IF TRANSACTIONS EXIST
        $transactionCount = $account->transactions()->count();
        if ($transactionCount > 0) {
            return redirect()->route('financial-accounts.index')
                ->with('error', "❌ Cannot delete account '{$account->account_name}'. This account has {$transactionCount} transaction(s). Only accounts with no transactions can be deleted.");
        }

        // Check for other related records
        $hasTransfers = $account->transfersFrom()->count() > 0 || $account->transfersTo()->count() > 0;
        $hasJournalEntries = \App\Models\JournalEntryItem::where('financial_account_id', $account->id)->exists();
        $hasAccountingLines = \App\Models\AccountingTransactionLine::where('account_id', $account->id)->exists();

        DB::transaction(function () use ($account, $hasTransfers) {
            // Soft delete related transfers (if any)
            if ($hasTransfers) {
                $account->transfersFrom()->delete();
                $account->transfersTo()->delete();
            }

            // Note: JournalEntryItem and AccountingTransactionLine don't use SoftDeletes
            // They will remain in the database but will reference a soft-deleted account
            // This is acceptable for audit trail purposes

            // Soft delete the account itself
            $account->delete();
        });

        $warnings = [];
        if ($hasTransfers) {
            $warnings[] = 'All related account transfers have been deleted.';
        }
        if ($hasJournalEntries || $hasAccountingLines) {
            $warnings[] = 'Related journal entries and accounting transaction lines remain for audit purposes.';
        }

        $message = '✅ Financial account deleted successfully.';
        if (!empty($warnings)) {
            $message .= ' ' . implode(' ', $warnings);
        }

        return redirect()->route('financial-accounts.index')
            ->with('success', $message);
    }
}










