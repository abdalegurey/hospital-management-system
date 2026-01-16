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
    public function index()
    {
        $this->authorize('viewAny', FinancialAccount::class);

        $accounts = FinancialAccount::with(['creator', 'updater'])
            ->withCount('transactions')
            ->orderBy('account_name')
            ->get();

        // Calculate totals
        $totalBalance = $accounts->where('status', 'active')->sum('current_balance');
        $activeAccounts = $accounts->where('status', 'active')->count();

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

        $validated = $request->validate([
            'account_name' => 'required|string|max:255|unique:financial_accounts,account_name',
            'account_number' => 'nullable|string|max:255|unique:financial_accounts,account_number',
            'account_type' => 'required|in:Cash,Mobile Money,Bank Account,Credit Card,Other',
            'opening_balance' => 'required|numeric|min:0',
            'currency' => 'required|string|max:10',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive,closed',
        ]);

        // Create account with opening balance set to 0 initially
        // The opening balance transaction will set the correct balance
        $account = FinancialAccount::create([
            'account_name' => $validated['account_name'],
            'account_number' => $validated['account_number'] ?? null,
            'account_type' => $validated['account_type'],
            'current_balance' => 0, // Start at 0, will be set by opening balance transaction
            'opening_balance' => $validated['opening_balance'],
            'currency' => $validated['currency'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
            'created_by' => Auth::id(),
        ]);

        // Record opening balance as initial transaction if > 0
        // This will properly increment the balance from 0 to opening_balance
        if ($validated['opening_balance'] > 0) {
            $this->transactionService->recordIncome(
                account: $account,
                amount: $validated['opening_balance'],
                sourceType: 'App\\Models\\FinancialAccount',
                sourceId: $account->id,
                description: 'Opening Balance',
                notes: 'Initial account balance'
            );
        }

        return redirect()->route('financial-accounts.show', $account)
            ->with('success', '✅ Financial account created successfully!');
    }

    /**
     * Display the specified account
     */
    public function show(FinancialAccount $account, Request $request)
    {
        $this->authorize('view', $account);

        $account->load(['creator', 'updater']);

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

        // If no filters are applied, ensure opening balance transaction is included
        // Check if opening balance transaction exists and is not in the results
        if (empty($startDate) && empty($endDate) && empty($transactionType) && empty($sourceType)) {
            $openingBalanceTransaction = $account->transactions()
                ->where('source_type', 'App\\Models\\FinancialAccount')
                ->where('description', 'like', '%Opening Balance%')
                ->first();
            
            if ($openingBalanceTransaction && !$transactions->contains('id', $openingBalanceTransaction->id)) {
                $transactions->prepend($openingBalanceTransaction);
            }
        }

        // Calculate statistics from filtered transactions
        $totalIncome = $transactions->whereIn('transaction_type', ['income', 'transfer_in'])->sum('amount');
        $totalExpenses = $transactions->whereIn('transaction_type', ['expense', 'transfer_out'])->sum('amount');
        $netBalance = $totalIncome - $totalExpenses;

        return view('financial-accounts.show', compact(
            'account',
            'transactions',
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
            'account_type' => 'required|in:Cash,Mobile Money,Bank Account,Credit Card,Other',
            'currency' => 'required|string|max:10',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive,closed',
        ]);

        $account->update([
            'account_name' => $validated['account_name'],
            'account_number' => $validated['account_number'] ?? null,
            'account_type' => $validated['account_type'],
            'currency' => $validated['currency'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
            'updated_by' => Auth::id(),
        ]);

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
                    // Use proper increment/decrement instead of direct assignment
                    if ($difference > 0) {
                        $account->credit($difference);
                        $transactionType = 'income';
                        $description = "Manual balance adjustment: Set to {$amount} (added {$difference})";
                    } else {
                        $account->debit(abs($difference));
                        $transactionType = 'expense';
                        $description = "Manual balance adjustment: Set to {$amount} (subtracted " . abs($difference) . ")";
                    }
                    $newBalance = $amount;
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
     * Show transaction details
     */
    public function showTransaction(FinancialTransaction $transaction)
    {
        // Load all relationships
        $transaction->load([
            'account',
            'source',
            'patient',
            'doctor',
            'creator',
            'approver',
            'editor',
            'relatedTransfer'
        ]);

        // Get the account for authorization check
        $account = $transaction->account;
        $this->authorize('view', $account);

        return view('financial-accounts.transaction-details', compact('transaction', 'account'));
    }
}










