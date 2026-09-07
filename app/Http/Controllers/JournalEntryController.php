<?php

namespace App\Http\Controllers;

use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Models\FinancialAccount;
use App\Models\Partner;
use App\Services\JournalAccountingRuleService;
use App\Services\ManualJournalEntryDeletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    /**
     * Get journal entry data as JSON (for modal display)
     */
    public function getJson(JournalEntry $journalEntry)
    {
        $journalEntry->load(['creator', 'poster', 'items.account']);
        
        // Calculate totals from items if not set
        $totalDebit = floatval($journalEntry->total_debit ?? 0);
        $totalCredit = floatval($journalEntry->total_credit ?? 0);
        
        if ($totalDebit == 0 && $totalCredit == 0) {
            $totalDebit = $journalEntry->items->sum('debit');
            $totalCredit = $journalEntry->items->sum('credit');
        }
        
        return response()->json([
            'success' => true,
            'journal_entry' => [
                'id' => $journalEntry->id,
                'entry_number' => $journalEntry->entry_number,
                'reference' => $journalEntry->reference,
                'journal_type' => $journalEntry->journal_type,
                'status' => $journalEntry->status,
                'accounting_date' => $journalEntry->accounting_date->format('F d, Y'),
                'created_by' => $journalEntry->creator->name ?? 'System',
                'notes' => $journalEntry->notes,
                'items' => $journalEntry->items->map(function($item) {
                    return [
                        'account_name' => $item->account->account_name,
                        'account_code' => $item->account->account_code,
                        'partner' => $item->partner,
                        'label' => $item->label,
                        'debit' => floatval($item->debit ?? 0),
                        'credit' => floatval($item->credit ?? 0),
                    ];
                }),
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'is_balanced' => abs($totalDebit - $totalCredit) < 0.001,
            ]
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = JournalEntry::with(['creator', 'poster', 'items.account']);

        // Filter by status if provided, otherwise show all (both draft and posted)
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        // If no status filter or 'all' is selected, show both draft and posted

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('entry_number', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('journal_type', 'like', "%{$search}%")
                  ->orWhereHas('items', function($q) use ($search) {
                      $q->where('partner', 'like', "%{$search}%")
                        ->orWhere('label', 'like', "%{$search}%");
                  });
            });
        }

        // Date filter
        if ($request->filled('date_from')) {
            $query->where('accounting_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('accounting_date', '<=', $request->date_to);
        }

        $entries = $query->orderByDesc('accounting_date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('accounting.journal-entries.index', compact('entries'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(JournalAccountingRuleService $ruleService)
    {
        $formContext = $ruleService->getFormContext();
        $partners = Partner::orderBy('name')->get();

        return view('accounting.journal-entries.create', array_merge($formContext, [
            'partners' => $partners,
            'journalEntry' => null,
        ]));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'reference' => 'nullable|string|max:255',
            'accounting_date' => 'required|date',
            'journal_type' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'submit_action' => 'nullable|in:draft,post',
            'items' => 'required|array|min:2',
            'items.*.financial_account_id' => 'required|exists:financial_accounts,id',
            'items.*.partner' => 'nullable|string|max:255',
            'items.*.label' => 'nullable|string|max:255',
            'items.*.notes' => 'nullable|string|max:500',
            'items.*.debit' => 'nullable|numeric|min:0',
            'items.*.credit' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $entry = JournalEntry::create([
                'entry_number' => JournalEntry::generateEntryNumber(),
                'reference' => $validated['reference'] ?? null,
                'accounting_date' => $validated['accounting_date'],
                'journal_type' => $validated['journal_type'],
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $totalDebit = 0;
            $totalCredit = 0;
            $sequence = 0;

            foreach ($validated['items'] as $itemData) {
                $debit = floatval($itemData['debit'] ?? 0);
                $credit = floatval($itemData['credit'] ?? 0);

                if ($debit <= 0 && $credit <= 0) {
                    throw new \Exception('Each line item must have a debit OR credit amount.');
                }

                if ($debit > 0 && $credit > 0) {
                    throw new \Exception('Each line item must have either debit OR credit, not both.');
                }

                JournalEntryItem::create([
                    'journal_entry_id' => $entry->id,
                    'financial_account_id' => $itemData['financial_account_id'],
                    'partner' => $itemData['partner'] ?? null,
                    'label' => $itemData['label'] ?? null,
                    'notes' => $itemData['notes'] ?? null,
                    'debit' => $debit,
                    'credit' => $credit,
                    'sequence' => $sequence++,
                ]);

                $totalDebit += $debit;
                $totalCredit += $credit;
            }

            // Validate balance
            if (abs($totalDebit - $totalCredit) > 0.001) {
                throw new \Exception('Journal entry is not balanced. Total Debit: ' . number_format($totalDebit, 3) . ', Total Credit: ' . number_format($totalCredit, 3));
            }

            $entry->update([
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
            ]);

            DB::commit();

            $message = '✅ Journal entry saved as draft! You can now post it from the edit page.';

            return redirect()->route('accounting.journal-entries.edit', $entry)
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(JournalEntry $journalEntry)
    {
        $journalEntry->load(['items.account', 'creator', 'poster']);
        return view('accounting.journal-entries.show', compact('journalEntry'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(JournalEntry $journalEntry, JournalAccountingRuleService $ruleService)
    {
        $journalEntry->load('items');
        $formContext = $ruleService->getFormContext();
        $partners = Partner::orderBy('name')->get();

        return view('accounting.journal-entries.edit', array_merge($formContext, [
            'partners' => $partners,
            'journalEntry' => $journalEntry,
        ]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, JournalEntry $journalEntry)
    {
        $validated = $request->validate([
            'reference' => 'nullable|string|max:255',
            'accounting_date' => 'required|date',
            'journal_type' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'submit_action' => 'nullable|in:draft,post',
            'items' => 'required|array|min:2',
            'items.*.financial_account_id' => 'required|exists:financial_accounts,id',
            'items.*.partner' => 'nullable|string|max:255',
            'items.*.label' => 'nullable|string|max:255',
            'items.*.notes' => 'nullable|string|max:500',
            'items.*.debit' => 'nullable|numeric|min:0',
            'items.*.credit' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $wasPosted = $journalEntry->status === 'posted';
            $postAfterSave = ! $wasPosted && ($validated['submit_action'] ?? 'draft') === 'post';
            
            // If entry was posted, reverse the old transactions first
            if ($wasPosted) {
                $this->reversePostedEntry($journalEntry);
            }

            $journalEntry->update([
                'reference' => $validated['reference'] ?? null,
                'accounting_date' => $validated['accounting_date'],
                'journal_type' => $validated['journal_type'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Delete existing items
            $journalEntry->items()->delete();

            $totalDebit = 0;
            $totalCredit = 0;
            $sequence = 0;

            foreach ($validated['items'] as $itemData) {
                $debit = floatval($itemData['debit'] ?? 0);
                $credit = floatval($itemData['credit'] ?? 0);

                if ($debit <= 0 && $credit <= 0) {
                    throw new \Exception('Each line item must have a debit OR credit amount.');
                }

                if ($debit > 0 && $credit > 0) {
                    throw new \Exception('Each line item must have either debit OR credit, not both.');
                }

                JournalEntryItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'financial_account_id' => $itemData['financial_account_id'],
                    'partner' => $itemData['partner'] ?? null,
                    'label' => $itemData['label'] ?? null,
                    'notes' => $itemData['notes'] ?? null,
                    'debit' => $debit,
                    'credit' => $credit,
                    'sequence' => $sequence++,
                ]);

                $totalDebit += $debit;
                $totalCredit += $credit;
            }

            // Validate balance
            if (abs($totalDebit - $totalCredit) > 0.001) {
                throw new \Exception('Journal entry is not balanced. Total Debit: ' . number_format($totalDebit, 3) . ', Total Credit: ' . number_format($totalCredit, 3));
            }

            $journalEntry->update([
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
            ]);

            // If entry was posted, re-post it with new values
            if ($wasPosted) {
                // Allow reposting by temporarily setting status to draft
                $journalEntry->update(['status' => 'draft']);
                $journalEntry->refresh();
                $journalEntry->post();
            } elseif ($postAfterSave) {
                $journalEntry->post();
            }

            // Ensure account balances are recalculated from posted ledger lines
            \App\Models\FinancialAccount::where('status', 'active')
                ->get()
                ->each(function ($account) {
                    $account->recalculateBalance();
                });

            DB::commit();

            if ($journalEntry->status === 'posted') {
                $freshEntry = $journalEntry->fresh(['items.account']);
                try {
                    app(\App\Services\SupplierManualPurchaseSyncService::class)->syncFromJournalEntry($freshEntry);
                    app(\App\Services\SupplierManualPaymentSyncService::class)->syncFromJournalEntry($freshEntry);
                } catch (\Throwable $e) {
                    \Log::warning('Supplier sync after journal edit failed: ' . $e->getMessage());
                }
            }

            $message = $wasPosted
                ? '✅ Journal entry updated successfully! Balance Sheet and Income Statement have been updated.'
                : ($postAfterSave
                    ? '✅ Journal entry posted successfully!'
                    : '✅ Journal entry updated successfully!');

            return redirect()->route('accounting.journal-entries.show', $journalEntry)
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Reverse a posted journal entry (undo its effects on accounts)
     */
    private function reversePostedEntry(JournalEntry $journalEntry)
    {
        app(ManualJournalEntryDeletionService::class)->reversePostedEffects($journalEntry);
    }

    /**
     * Post the journal entry (make it official)
     */
    public function post(JournalEntry $journalEntry)
    {
        try {
            $journalEntry->post();
            return back()->with('success', '✅ Journal entry posted successfully! Balance Sheet and Income Statement will be updated.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(JournalEntry $journalEntry, ManualJournalEntryDeletionService $deletionService)
    {
        try {
            $wasPosted = $journalEntry->status === 'posted';
            $deletionService->delete($journalEntry);

            $message = $wasPosted
                ? '✅ Manual journal entry deleted. Balance Sheet and Income Statement have been updated.'
                : '✅ Journal entry deleted successfully!';

            return redirect()->route('accounting.journal-entries.index')
                ->with('success', $message);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'Could not delete journal entry: ' . $e->getMessage());
        }
    }
}
