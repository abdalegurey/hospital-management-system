<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property-read FinancialAccount|null $account
 * @property-read \Illuminate\Database\Eloquent\Model|null $source
 * @property string|null $source_type
 * @property int|string|null $source_id
 * @property int|null $financial_account_id
 * @property \Illuminate\Support\Carbon|null $transaction_date
 */
class FinancialTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'transaction_number',
        'financial_account_id',
        'transaction_type',
        'source_type',
        'source_id',
        'accounting_transaction_id',
        'amount',
        'original_amount',
        'previous_balance',
        'new_balance',
        'payment_method',
        'description',
        'notes',
        'patient_id',
        'doctor_id',
        'created_by',
        'edited_by',
        'approved_by',
        'related_transfer_id',
        'status',
        'transaction_date',
        'edited_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'original_amount' => 'decimal:2',
        'previous_balance' => 'decimal:2',
        'new_balance' => 'decimal:2',
        'transaction_date' => 'datetime',
        'edited_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            if (! empty($transaction->transaction_number)) {
                return;
            }

            $year = date('Y');
            $prefix = 'TXN-'.$year.'-';

            // Include soft-deleted rows: numbers must stay unique in the DB, and reversals/edits soft-delete older rows.
            $maxSeq = static::withTrashed()
                ->where('transaction_number', 'like', $prefix.'%')
                ->pluck('transaction_number')
                ->map(function (string $num) use ($prefix): int {
                    if (! str_starts_with($num, $prefix)) {
                        return 0;
                    }

                    return (int) substr($num, strlen($prefix));
                })
                ->max();

            $next = (int) ($maxSeq ?? 0) + 1;
            $transaction->transaction_number = $prefix.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        });
    }

    // Relationships
    public function account()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function source()
    {
        return $this->morphTo();
    }

    public function accountingTransaction(): BelongsTo
    {
        return $this->belongsTo(AccountingTransaction::class, 'accounting_transaction_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    public function relatedTransfer()
    {
        return $this->belongsTo(self::class, 'related_transfer_id');
    }

    // Scopes
    public function scopeIncome($query)
    {
        return $query->where('transaction_type', 'income');
    }

    public function scopeExpense($query)
    {
        return $query->where('transaction_type', 'expense');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeForAccount($query, $accountId)
    {
        return $query->where('financial_account_id', $accountId);
    }

    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }

    public function scopeBySource($query, $sourceType)
    {
        return $query->where('source_type', $sourceType);
    }

    // Helper Methods
    public function getSourceNameAttribute()
    {
        return match($this->source_type) {
            'App\\Models\\JournalEntry' => 'Journal Entry',
            'App\\Models\\LabRequest' => 'Lab Request',
            'App\\Models\\Surgery' => 'Surgery',
            'App\\Models\\RadiologyRequest' => 'Radiology Request',
            'App\\Models\\Appointment' => 'Appointment',
            'App\\Models\\Admission' => 'Admission',
            'App\\Models\\EmergencyBilling' => 'Emergency Billing',
            'App\\Models\\PharmacySale' => 'Pharmacy Sale',
            'App\\Models\\PharmacyInvoice' => 'Pharmacy Invoice',
            'App\\Models\\Prescription' => 'Prescription',
            'App\\Models\\Invoice' => 'Invoice',
            default => 'Other',
        };
    }

    public function isIncome(): bool
    {
        return in_array($this->transaction_type, ['income', 'transfer_in']);
    }

    public function isExpense(): bool
    {
        return in_array($this->transaction_type, ['expense', 'transfer_out']);
    }

    public function journalEntryDisplay(): ?string
    {
        $tx = $this->relationLoaded('accountingTransaction')
            ? $this->accountingTransaction
            : ($this->accounting_transaction_id ? $this->accountingTransaction()->first() : null);

        if ($tx) {
            return self::formatAccountingTransactionRef($tx);
        }

        $source = $this->relationLoaded('source') ? $this->source : $this->source()->first();
        if ($source && method_exists($source, 'journalEntryDisplay')) {
            return $source->journalEntryDisplay();
        }

        return null;
    }

    public function journalEntryUrl(): ?string
    {
        $tx = $this->relationLoaded('accountingTransaction')
            ? $this->accountingTransaction
            : ($this->accounting_transaction_id ? $this->accountingTransaction()->first() : null);

        if ($tx) {
            if ($tx->journal_entry_id) {
                return route('accounting.journal-entries.show', $tx->journal_entry_id);
            }

            if ($tx->source_type === JournalEntry::class && $tx->source_id) {
                return route('accounting.journal-entries.show', $tx->source_id);
            }
        }

        $source = $this->relationLoaded('source') ? $this->source : $this->source()->first();
        if ($source && method_exists($source, 'journalEntryUrl')) {
            return $source->journalEntryUrl();
        }

        return null;
    }

    public static function formatAccountingTransactionRef(AccountingTransaction $tx): string
    {
        if ($tx->source_type === JournalEntry::class && $tx->source_id) {
            $je = JournalEntry::find($tx->source_id);

            return $je?->entry_number ?? ($tx->transaction_number ?: $tx->reference);
        }

        return $tx->transaction_number ?: ($tx->reference ?? ('AT-' . $tx->id));
    }
}
