<?php

namespace App\Http\Controllers;

use App\Models\FinancialAccount;
use App\Models\AccountTransfer;
use App\Services\FinancialTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountTransferController extends Controller
{
    protected $transactionService;

    public function __construct(FinancialTransactionService $transactionService)
    {
        $this->middleware('auth');
        $this->transactionService = $transactionService;
    }

    /**
     * Display a listing of transfers
     */
    public function index(Request $request)
    {
        // Only Accountant and Admin can view transfers
        if (!in_array(Auth::user()->role, ['Admin', 'Accountant'])) {
            abort(403, 'Only Accountant and Admin can view account transfers.');
        }

        $query = AccountTransfer::with(['fromAccount', 'toAccount', 'transferredBy']);

        // Filters
        if ($request->has('from_account_id')) {
            $query->where('from_account_id', $request->from_account_id);
        }

        if ($request->has('to_account_id')) {
            $query->where('to_account_id', $request->to_account_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('start_date')) {
            $query->whereDate('transfer_date', '>=', $request->start_date);
        }

        if ($request->has('end_date')) {
            $query->whereDate('transfer_date', '<=', $request->end_date);
        }

        $transfers = $query->orderBy('transfer_date', 'desc')->paginate(20);

        $accounts = FinancialAccount::where('status', 'active')->orderBy('account_name')->get();

        return view('account-transfers.index', compact('transfers', 'accounts'));
    }

    /**
     * Show the form for creating a new transfer
     */
    public function create()
    {
        // Only Accountant and Admin can create transfers
        if (!in_array(Auth::user()->role, ['Admin', 'Accountant'])) {
            abort(403, 'Only Accountant and Admin can transfer money between accounts.');
        }

        $accounts = FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('account-transfers.create', compact('accounts'));
    }

    /**
     * Store a newly created transfer
     */
    public function store(Request $request)
    {
        // Only Accountant and Admin can create transfers
        if (!in_array(Auth::user()->role, ['Admin', 'Accountant'])) {
            abort(403, 'Only Accountant and Admin can transfer money between accounts.');
        }

        $validated = $request->validate([
            'from_account_id' => 'required|exists:financial_accounts,id',
            'to_account_id' => 'required|exists:financial_accounts,id|different:from_account_id',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'transfer_date' => 'nullable|date',
        ]);

        // Check if accounts are different
        if ($validated['from_account_id'] === $validated['to_account_id']) {
            return back()->withErrors(['to_account_id' => 'Source and destination accounts must be different.'])->withInput();
        }

        $fromAccount = FinancialAccount::findOrFail($validated['from_account_id']);
        $toAccount = FinancialAccount::findOrFail($validated['to_account_id']);

        // Check if source account has sufficient balance
        if ($fromAccount->current_balance < $validated['amount']) {
            return back()->withErrors(['amount' => 'Insufficient balance in source account.'])->withInput();
        }

        try {
            DB::transaction(function () use ($validated, $fromAccount, $toAccount) {
                // Record transactions
                $transactions = $this->transactionService->recordTransfer(
                    fromAccount: $fromAccount,
                    toAccount: $toAccount,
                    amount: $validated['amount'],
                    reason: $validated['reason'],
                    notes: $validated['notes']
                );

                // Create transfer record
                AccountTransfer::create([
                    'from_account_id' => $fromAccount->id,
                    'to_account_id' => $toAccount->id,
                    'amount' => $validated['amount'],
                    'reason' => $validated['reason'],
                    'notes' => $validated['notes'] ?? null,
                    'transferred_by' => Auth::id(),
                    'debit_transaction_id' => $transactions['debit_transaction']->id,
                    'credit_transaction_id' => $transactions['credit_transaction']->id,
                    'status' => 'completed',
                    'transfer_date' => $validated['transfer_date'] ?? now(),
                ]);
            });

            return redirect()->route('account-transfers.index')
                ->with('success', '✅ Money transferred successfully between accounts!');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Display the specified transfer
     */
    public function show(AccountTransfer $transfer)
    {
        // Only Accountant and Admin can view transfers
        if (!in_array(Auth::user()->role, ['Admin', 'Accountant'])) {
            abort(403, 'Only Accountant and Admin can view account transfers.');
        }

        $transfer->load([
            'fromAccount',
            'toAccount',
            'transferredBy',
            'approvedBy',
            'debitTransaction',
            'creditTransaction'
        ]);

        return view('account-transfers.show', compact('transfer'));
    }
}










