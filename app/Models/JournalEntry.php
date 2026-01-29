<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class JournalEntry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'entry_number',
        'reference',
        'accounting_date',
        'journal_type',
        'status',
        'total_debit',
        'total_credit',
        'notes',
        'created_by',
        'posted_by',
        'posted_at',
    ];

    protected $casts = [
        'accounting_date' => 'date',
        'total_debit' => 'decimal:2',
        'total_credit' => 'decimal:2',
        'posted_at' => 'datetime',
    ];

    // Relationships
    public function items()
    {
        return $this->hasMany(JournalEntryItem::class)->orderBy('sequence');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    // Scopes
    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    // Methods
    public function isBalanced()
    {
        return abs($this->total_debit - $this->total_credit) < 0.01;
    }

    public function post()
    {
        if (!$this->isBalanced()) {
            throw new \Exception('Journal entry is not balanced. Debits and credits must be equal.');
        }

        if ($this->status === 'posted') {
            throw new \Exception('Journal entry is already posted.');
        }

        \DB::transaction(function () {
            // Generate unique transaction numbers for all items before creating them
            // This prevents duplicate transaction numbers when creating multiple records
            $itemCount = $this->items->count();
            $transactionNumbers = [];
            
            // Get the latest transaction number for this year
            $latestTransaction = \App\Models\FinancialTransaction::withTrashed()
                ->where('transaction_number', 'like', 'TXN-' . date('Y') . '-%')
                ->orderByRaw('CAST(SUBSTRING(transaction_number, -6) AS UNSIGNED) DESC')
                ->lockForUpdate()
                ->first();
            
            $startNumber = 1;
            if ($latestTransaction && $latestTransaction->transaction_number) {
                $lastNumber = (int) substr($latestTransaction->transaction_number, -6);
                $startNumber = $lastNumber + 1;
            }
            
            // Generate transaction numbers for all items
            for ($i = 0; $i < $itemCount; $i++) {
                $transactionNumbers[] = 'TXN-' . date('Y') . '-' . str_pad($startNumber + $i, 6, '0', STR_PAD_LEFT);
            }
            
            // Create financial transactions for each item
            $itemIndex = 0;
            foreach ($this->items as $item) {
                $account = $item->account;
                $amount = $item->debit > 0 ? $item->debit : $item->credit;
                
                // Get previous balance before update
                $previousBalance = $account->current_balance;
                
                // Update account balance based on account category
                // Asset accounts: Debit increases, Credit decreases
                // Liability/Equity/Income accounts: Debit decreases, Credit increases
                // Expense accounts: Debit increases, Credit decreases
                if (in_array($account->account_category, ['Asset', 'Expense'])) {
                    if ($item->debit > 0) {
                        $account->increment('current_balance', $item->debit);
                    } else {
                        $account->decrement('current_balance', $item->credit);
                    }
                } else {
                    // Liability, Equity, Income
                    if ($item->credit > 0) {
                        $account->increment('current_balance', $item->credit);
                    } else {
                        $account->decrement('current_balance', $item->debit);
                    }
                }
                
                // Refresh to get new balance
                $account->refresh();
                $newBalance = $account->current_balance;

                // Create financial transaction record with pre-generated transaction number
                FinancialTransaction::create([
                    'transaction_number' => $transactionNumbers[$itemIndex],
                    'financial_account_id' => $item->financial_account_id,
                    'transaction_type' => $item->debit > 0 ? 'income' : 'expense',
                    'amount' => $amount,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'transaction_date' => $this->accounting_date,
                    'description' => ($item->label ?? '') . ($item->partner ? ' - ' . $item->partner : '') . ' (Journal: ' . $this->entry_number . ')',
                    'source_type' => self::class,
                    'source_id' => $this->id,
                    'created_by' => auth()->id(),
                    'status' => 'completed',
                ]);
                
                $itemIndex++;
            }

            $this->update([
                'status' => 'posted',
                'posted_by' => auth()->id(),
                'posted_at' => now(),
            ]);
        });
    }

    public static function generateEntryNumber()
    {
        $year = date('Y');
        $month = date('m');
        $lastEntry = self::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('id', 'desc')
            ->first();

        if ($lastEntry && preg_match('/JE\/(\d{4})\/(\d{2})\/(\d+)/', $lastEntry->entry_number, $matches)) {
            $nextNumber = intval($matches[3]) + 1;
        } else {
            $nextNumber = 1;
        }

        return sprintf('JE/%s/%s/%04d', $year, $month, $nextNumber);
    }
}
