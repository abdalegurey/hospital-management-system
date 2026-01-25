<?php

namespace App\Http\Controllers;

use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Models\FinancialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = JournalEntry::with(['creator', 'poster', 'items.account']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'posted'); // Default to posted
        }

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
    public function create()
    {
        $accounts = FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('accounting.journal-entries.create', compact('accounts'));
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
            'items' => 'required|array|min:2',
            'items.*.financial_account_id' => 'required|exists:financial_accounts,id',
            'items.*.partner' => 'nullable|string|max:255',
            'items.*.label' => 'required|string|max:255',
            'items.*.debit' => 'required|numeric|min:0',
            'items.*.credit' => 'required|numeric|min:0',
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

                if ($debit > 0 && $credit > 0) {
                    throw new \Exception('Each line item must have either debit OR credit, not both.');
                }

                JournalEntryItem::create([
                    'journal_entry_id' => $entry->id,
                    'financial_account_id' => $itemData['financial_account_id'],
                    'partner' => $itemData['partner'] ?? null,
                    'label' => $itemData['label'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'sequence' => $sequence++,
                ]);

                $totalDebit += $debit;
                $totalCredit += $credit;
            }

            // Validate balance
            if (abs($totalDebit - $totalCredit) > 0.01) {
                throw new \Exception('Journal entry is not balanced. Total Debit: ' . number_format($totalDebit, 2) . ', Total Credit: ' . number_format($totalCredit, 2));
            }

            $entry->update([
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
            ]);

            DB::commit();

            return redirect()->route('accounting.journal-entries.show', $entry)
                ->with('success', '✅ Journal entry created successfully!');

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
    public function edit(JournalEntry $journalEntry)
    {
        if ($journalEntry->status === 'posted') {
            return back()->with('error', 'Cannot edit posted journal entries.');
        }

        $journalEntry->load('items');
        $accounts = FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('accounting.journal-entries.edit', compact('journalEntry', 'accounts'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, JournalEntry $journalEntry)
    {
        if ($journalEntry->status === 'posted') {
            return back()->with('error', 'Cannot update posted journal entries.');
        }

        $validated = $request->validate([
            'reference' => 'nullable|string|max:255',
            'accounting_date' => 'required|date',
            'journal_type' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:2',
            'items.*.financial_account_id' => 'required|exists:financial_accounts,id',
            'items.*.partner' => 'nullable|string|max:255',
            'items.*.label' => 'required|string|max:255',
            'items.*.debit' => 'required|numeric|min:0',
            'items.*.credit' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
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

                if ($debit > 0 && $credit > 0) {
                    throw new \Exception('Each line item must have either debit OR credit, not both.');
                }

                JournalEntryItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'financial_account_id' => $itemData['financial_account_id'],
                    'partner' => $itemData['partner'] ?? null,
                    'label' => $itemData['label'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'sequence' => $sequence++,
                ]);

                $totalDebit += $debit;
                $totalCredit += $credit;
            }

            // Validate balance
            if (abs($totalDebit - $totalCredit) > 0.01) {
                throw new \Exception('Journal entry is not balanced. Total Debit: ' . number_format($totalDebit, 2) . ', Total Credit: ' . number_format($totalCredit, 2));
            }

            $journalEntry->update([
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
            ]);

            DB::commit();

            return redirect()->route('accounting.journal-entries.show', $journalEntry)
                ->with('success', '✅ Journal entry updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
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
    public function destroy(JournalEntry $journalEntry)
    {
        if ($journalEntry->status === 'posted') {
            return back()->with('error', 'Cannot delete posted journal entries.');
        }

        $journalEntry->delete();

        return redirect()->route('accounting.journal-entries.index')
            ->with('success', '✅ Journal entry deleted successfully!');
    }
}
