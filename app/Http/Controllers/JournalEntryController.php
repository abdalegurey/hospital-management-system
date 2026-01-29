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
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        // If no status filter or status is 'all', show all entries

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

        $partners = \App\Models\Partner::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('accounting.journal-entries.create', compact('accounts', 'partners'));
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
            'items.*.label' => 'nullable|string|max:255',
            'items.*.debit' => 'nullable|numeric|min:0',
            'items.*.credit' => 'nullable|numeric|min:0',
        ]);

        // Filter out empty items (no account selected or both debit and credit are 0)
        $validated['items'] = array_filter($validated['items'], function($item) {
            $hasAccount = !empty($item['financial_account_id']);
            $debit = floatval($item['debit'] ?? 0);
            $credit = floatval($item['credit'] ?? 0);
            return $hasAccount && ($debit > 0 || $credit > 0);
        });
        
        // Re-index array after filtering
        $validated['items'] = array_values($validated['items']);
        
        // Validate minimum items count after filtering
        if (count($validated['items']) < 2) {
            return back()->withErrors([
                'items' => 'At least 2 valid journal items are required. Each item must have an account and either a debit or credit amount.',
            ])->withInput();
        }
        
        // Custom validation: Each item must have either debit OR credit (not both, at least one)
        foreach ($validated['items'] as $index => $item) {
            $debit = floatval($item['debit'] ?? 0);
            $credit = floatval($item['credit'] ?? 0);
            
            if ($debit == 0 && $credit == 0) {
                return back()->withErrors([
                    "items.{$index}.debit" => 'Either debit or credit must be provided for this line item.',
                    "items.{$index}.credit" => 'Either debit or credit must be provided for this line item.',
                ])->withInput();
            }
            
            if ($debit > 0 && $credit > 0) {
                return back()->withErrors([
                    "items.{$index}.debit" => 'Each line item must have either debit OR credit, not both.',
                    "items.{$index}.credit" => 'Each line item must have either debit OR credit, not both.',
                ])->withInput();
            }
        }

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
        $journalEntry->load('items');
        $accounts = FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        $partners = \App\Models\Partner::where('status', 'active')
            ->orderBy('name')
            ->get();

        // Show warning if entry is posted
        if ($journalEntry->status === 'posted') {
            session()->flash('warning', '⚠️ This journal entry is posted. Editing will require re-posting to update the Balance Sheet and Income Statement.');
        }

        return view('accounting.journal-entries.edit', compact('journalEntry', 'accounts', 'partners'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, JournalEntry $journalEntry)
    {
        // Allow updating posted entries, but change status back to draft
        $wasPosted = $journalEntry->status === 'posted';
        
        if ($wasPosted) {
            // Unpost the entry by reversing the financial transactions
            // Reverse account balances
            foreach ($journalEntry->items as $item) {
                $account = $item->account;
                
                // Reverse the balance changes made during posting
                if (in_array($account->account_category, ['Asset', 'Expense'])) {
                    if ($item->debit > 0) {
                        $account->decrement('current_balance', $item->debit);
                    } else {
                        $account->increment('current_balance', $item->credit);
                    }
                } else {
                    // Liability, Equity, Income
                    if ($item->credit > 0) {
                        $account->decrement('current_balance', $item->credit);
                    } else {
                        $account->increment('current_balance', $item->debit);
                    }
                }
            }
            
            // Delete financial transactions created during posting
            \App\Models\FinancialTransaction::where('source_type', \App\Models\JournalEntry::class)
                ->where('source_id', $journalEntry->id)
                ->delete();
            
            // Change status to draft
            $journalEntry->status = 'draft';
            $journalEntry->posted_by = null;
            $journalEntry->posted_at = null;
        }

        $validated = $request->validate([
            'reference' => 'nullable|string|max:255',
            'accounting_date' => 'required|date',
            'journal_type' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:2',
            'items.*.financial_account_id' => 'required|exists:financial_accounts,id',
            'items.*.partner' => 'nullable|string|max:255',
            'items.*.label' => 'nullable|string|max:255',
            'items.*.debit' => 'nullable|numeric|min:0',
            'items.*.credit' => 'nullable|numeric|min:0',
        ]);

        // Filter out empty items (no account selected or both debit and credit are 0)
        $validated['items'] = array_filter($validated['items'], function($item) {
            $hasAccount = !empty($item['financial_account_id']);
            $debit = floatval($item['debit'] ?? 0);
            $credit = floatval($item['credit'] ?? 0);
            return $hasAccount && ($debit > 0 || $credit > 0);
        });
        
        // Re-index array after filtering
        $validated['items'] = array_values($validated['items']);
        
        // Validate minimum items count after filtering
        if (count($validated['items']) < 2) {
            return back()->withErrors([
                'items' => 'At least 2 valid journal items are required. Each item must have an account and either a debit or credit amount.',
            ])->withInput();
        }
        
        // Custom validation: Each item must have either debit OR credit (not both, at least one)
        foreach ($validated['items'] as $index => $item) {
            $debit = floatval($item['debit'] ?? 0);
            $credit = floatval($item['credit'] ?? 0);
            
            if ($debit == 0 && $credit == 0) {
                return back()->withErrors([
                    "items.{$index}.debit" => 'Either debit or credit must be provided for this line item.',
                    "items.{$index}.credit" => 'Either debit or credit must be provided for this line item.',
                ])->withInput();
            }
            
            if ($debit > 0 && $credit > 0) {
                return back()->withErrors([
                    "items.{$index}.debit" => 'Each line item must have either debit OR credit, not both.',
                    "items.{$index}.credit" => 'Each line item must have either debit OR credit, not both.',
                ])->withInput();
            }
        }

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

            $message = '✅ Journal entry updated successfully!';
            if ($wasPosted) {
                $message .= ' The entry has been unposted and needs to be re-posted to update the Balance Sheet and Income Statement.';
            }

            return redirect()->route('accounting.journal-entries.show', $journalEntry)
                ->with('success', $message);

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
