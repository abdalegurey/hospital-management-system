<?php

namespace App\Http\Controllers;

use App\Models\FinancialAccount;
use App\Models\AccountTransfer;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Services\FinancialTransactionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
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

        $transfers = $this->buildTransfersQuery($request)->paginate(20);
        $accounts = FinancialAccount::where('status', 'active')->orderBy('account_name')->get();

        return view('account-transfers.index', compact('transfers', 'accounts'));
    }

    /**
     * PDF report for filtered transfers (same filters as the index page).
     */
    public function exportPdf(Request $request)
    {
        if (!in_array(Auth::user()->role, ['Admin', 'Accountant'])) {
            abort(403, 'Only Accountant and Admin can export account transfers.');
        }

        $transfers = $this->buildTransfersQuery($request)->get();
        $filterSummary = $this->buildTransferFilterSummary($request);
        $totalAmount = (float) $transfers->sum('amount');
        $completedAmount = (float) $transfers->where('status', 'completed')->sum('amount');

        $pdf = Pdf::loadView('account-transfers.list-pdf', compact(
            'transfers',
            'filterSummary',
            'totalAmount',
            'completedAmount'
        ))->setPaper('a4', 'landscape');

        $filename = 'account-transfers-' . now()->format('Y-m-d-His') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * @return Builder<AccountTransfer>
     */
    private function buildTransfersQuery(Request $request): Builder
    {
        $query = AccountTransfer::query()
            ->with(['fromAccount', 'toAccount', 'transferredBy', 'journalEntry']);

        if ($request->filled('from_account_id')) {
            $query->where('from_account_id', $request->from_account_id);
        }

        if ($request->filled('to_account_id')) {
            $query->where('to_account_id', $request->to_account_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->where('transfer_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->where('transfer_date', '<=', $request->end_date);
        }

        $query->orderByDesc('transfer_date');

        return $query;
    }

    /**
     * @return array<string, string>
     */
    private function buildTransferFilterSummary(Request $request): array
    {
        $fromAccount = $request->filled('from_account_id')
            ? FinancialAccount::find($request->from_account_id)
            : null;
        $toAccount = $request->filled('to_account_id')
            ? FinancialAccount::find($request->to_account_id)
            : null;

        return [
            'From Account' => $fromAccount?->account_name ?? 'All Accounts',
            'To Account' => $toAccount?->account_name ?? 'All Accounts',
            'Status' => $request->filled('status') ? ucfirst($request->status) : 'All Status',
            'Start Date' => $request->filled('start_date')
                ? \Carbon\Carbon::parse($request->start_date)->format('M d, Y')
                : 'Any',
            'End Date' => $request->filled('end_date')
                ? \Carbon\Carbon::parse($request->end_date)->format('M d, Y')
                : 'Any',
        ];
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

        $accounts = FinancialAccount::query()
            ->where('status', 'active')
            ->whereIn('account_type', FinancialAccount::liquidityAccountTypes())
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

        $fromAccount = FinancialAccount::query()
            ->where('status', 'active')
            ->whereIn('account_type', FinancialAccount::liquidityAccountTypes())
            ->findOrFail($validated['from_account_id']);
        $toAccount = FinancialAccount::query()
            ->where('status', 'active')
            ->whereIn('account_type', FinancialAccount::liquidityAccountTypes())
            ->findOrFail($validated['to_account_id']);

        try {
            DB::transaction(function () use ($validated, $fromAccount, $toAccount) {
                $transfer = AccountTransfer::create([
                    'from_account_id' => $fromAccount->id,
                    'to_account_id' => $toAccount->id,
                    'amount' => $validated['amount'],
                    'reason' => $validated['reason'],
                    'notes' => $validated['notes'] ?? null,
                    'transferred_by' => Auth::id(),
                    'status' => 'pending',
                    'transfer_date' => $validated['transfer_date'] ?? now(),
                ]);

                $journalDate = \Carbon\Carbon::parse($validated['transfer_date'] ?? now())->toDateString();
                $entryNumber = JournalEntry::generateEntryNumber();

                $journalEntry = JournalEntry::create([
                    'entry_number' => $entryNumber,
                    'reference' => $transfer->transfer_number,
                    'accounting_date' => $journalDate,
                    'journal_type' => 'general',
                    'status' => 'draft',
                    'total_debit' => $validated['amount'],
                    'total_credit' => $validated['amount'],
                    'notes' => 'Account transfer: ' . $fromAccount->account_name . ' -> ' . $toAccount->account_name
                        . ($validated['reason'] ? ' | Reason: ' . $validated['reason'] : ''),
                    'created_by' => Auth::id(),
                ]);

                JournalEntryItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'financial_account_id' => $toAccount->id,
                    'label' => 'Transfer in to ' . $toAccount->account_name,
                    'debit' => $validated['amount'],
                    'credit' => 0,
                    'sequence' => 1,
                ]);

                JournalEntryItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'financial_account_id' => $fromAccount->id,
                    'label' => 'Transfer out from ' . $fromAccount->account_name,
                    'debit' => 0,
                    'credit' => $validated['amount'],
                    'sequence' => 2,
                ]);

                $transfer->update([
                    'journal_entry_id' => $journalEntry->id,
                ]);
            });

            return redirect()->route('account-transfers.index')
                ->with('success', '✅ Transfer saved as pending. Mark it completed when ready to move the money.');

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
            'creditTransaction',
            'journalEntry',
        ]);

        return view('account-transfers.show', compact('transfer'));
    }

    /**
     * Show the form for editing transfer metadata.
     */
    public function edit(AccountTransfer $transfer)
    {
        if (!in_array(Auth::user()->role, ['Admin', 'Accountant'])) {
            abort(403, 'Only Accountant and Admin can edit account transfers.');
        }

        $transfer->load(['fromAccount', 'toAccount']);

        return view('account-transfers.edit', compact('transfer'));
    }

    /**
     * Update transfer metadata.
     */
    public function update(Request $request, AccountTransfer $transfer)
    {
        if (!in_array(Auth::user()->role, ['Admin', 'Accountant'])) {
            abort(403, 'Only Accountant and Admin can edit account transfers.');
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'transfer_date' => 'nullable|date',
            'status' => 'required|in:pending,completed,cancelled',
        ]);

        try {
            DB::transaction(function () use ($validated, $transfer) {
                $transfer->update([
                    'reason' => $validated['reason'],
                    'notes' => $validated['notes'] ?? null,
                    'transfer_date' => $validated['transfer_date'] ?? $transfer->transfer_date,
                    'status' => $validated['status'],
                ]);

                $this->transactionService->syncTransferFinancialState($transfer, $validated['status']);

                if ($transfer->journalEntry) {
                    $transfer->journalEntry->update([
                        'accounting_date' => \Carbon\Carbon::parse($validated['transfer_date'] ?? $transfer->transfer_date)->toDateString(),
                        'notes' => 'Account transfer: '
                            . optional($transfer->fromAccount)->account_name
                            . ' -> '
                            . optional($transfer->toAccount)->account_name
                            . (! empty($validated['reason']) ? ' | Reason: ' . $validated['reason'] : ''),
                        'status' => $validated['status'] === 'completed' ? 'posted' : 'draft',
                        'posted_by' => $validated['status'] === 'completed' ? Auth::id() : null,
                        'posted_at' => $validated['status'] === 'completed' ? now() : null,
                    ]);
                } else {
                    // Backfill missing journal_entry_id for legacy transfers
                    $entryNumber = JournalEntry::generateEntryNumber();
                    $journalEntry = JournalEntry::create([
                        'entry_number' => $entryNumber,
                        'reference' => $transfer->transfer_number,
                        'accounting_date' => \Carbon\Carbon::parse($validated['transfer_date'] ?? $transfer->transfer_date)->toDateString(),
                        'journal_type' => 'general',
                        'status' => $validated['status'] === 'completed' ? 'posted' : 'draft',
                        'total_debit' => $transfer->amount,
                        'total_credit' => $transfer->amount,
                        'notes' => 'Account transfer: '
                            . optional($transfer->fromAccount)->account_name
                            . ' -> '
                            . optional($transfer->toAccount)->account_name
                            . (! empty($validated['reason']) ? ' | Reason: ' . $validated['reason'] : ''),
                        'created_by' => Auth::id(),
                        'posted_by' => $validated['status'] === 'completed' ? Auth::id() : null,
                        'posted_at' => $validated['status'] === 'completed' ? now() : null,
                    ]);

                    JournalEntryItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'financial_account_id' => $transfer->to_account_id,
                        'label' => 'Transfer in to ' . optional($transfer->toAccount)->account_name,
                        'debit' => $transfer->amount,
                        'credit' => 0,
                        'sequence' => 1,
                    ]);

                    JournalEntryItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'financial_account_id' => $transfer->from_account_id,
                        'label' => 'Transfer out from ' . optional($transfer->fromAccount)->account_name,
                        'debit' => 0,
                        'credit' => $transfer->amount,
                        'sequence' => 2,
                    ]);

                    $transfer->update([
                        'journal_entry_id' => $journalEntry->id,
                    ]);
                }
            });
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        return redirect()->route('account-transfers.show', $transfer)
            ->with('success', '✅ Transfer updated successfully.');
    }

    /**
     * Post a pending transfer (complete money movement and journal entry).
     */
    public function post(AccountTransfer $transfer)
    {
        if (!in_array(Auth::user()->role, ['Admin', 'Accountant'])) {
            abort(403, 'Only Accountant and Admin can post account transfers.');
        }

        if ($transfer->status !== 'pending') {
            return back()->withErrors(['error' => 'Only pending transfers can be posted.']);
        }

        try {
            DB::transaction(function () use ($transfer) {
                $transfer->update(['status' => 'completed']);

                $this->transactionService->syncTransferFinancialState($transfer, 'completed');

                $transfer->loadMissing(['fromAccount', 'toAccount', 'journalEntry']);

                if ($transfer->journalEntry) {
                    $transfer->journalEntry->update([
                        'accounting_date' => \Carbon\Carbon::parse($transfer->transfer_date)->toDateString(),
                        'notes' => 'Account transfer: '
                            . optional($transfer->fromAccount)->account_name
                            . ' -> '
                            . optional($transfer->toAccount)->account_name
                            . (! empty($transfer->reason) ? ' | Reason: ' . $transfer->reason : ''),
                        'status' => 'posted',
                        'posted_by' => Auth::id(),
                        'posted_at' => now(),
                    ]);
                }
            });
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('account-transfers.index')
            ->with('success', '✅ Transfer posted successfully. Money has been moved between accounts.');
    }

    /**
     * Soft-delete transfer record.
     */
    public function destroy(AccountTransfer $transfer)
    {
        if (!in_array(Auth::user()->role, ['Admin', 'Accountant'])) {
            abort(403, 'Only Accountant and Admin can delete account transfers.');
        }

        try {
            DB::transaction(function () use ($transfer) {
                if ($transfer->status === 'completed') {
                    $this->transactionService->reverseTransferEffects($transfer);
                }

                if ($transfer->journalEntry) {
                    $transfer->journalEntry->update([
                        'status' => 'draft',
                        'posted_by' => null,
                        'posted_at' => null,
                    ]);
                }

                $transfer->delete();
            });
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('account-transfers.index')
            ->with('success', '✅ Transfer deleted successfully.');
    }
}










