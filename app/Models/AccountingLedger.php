<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property-read \App\Models\User|null $createdBy
 * @property string|null $reference_type
 * @property int|string|null $reference_id
 * @property string|null $entry_type
 * @property float|string|null $amount
 * @property float|string|null $balance
 * @property \Illuminate\Support\Carbon|null $entry_date
 */
class AccountingLedger extends Model
{
    use HasFactory;

    /** @var array<string, int> Next LED-YYYY-###### sequence per year (in-request bump for batch inserts) */
    protected static array $nextSequenceByYear = [];

    protected $table = 'accounting_ledger';

    protected $fillable = [
        'entry_number',
        'entry_date',
        'account_type',
        'account_name',
        'entry_type',
        'amount',
        'reference_type',
        'reference_id',
        'description',
        'balance',
        'created_by',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'amount' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ledger) {
            if (! empty($ledger->entry_number)) {
                return;
            }

            $year = $ledger->entry_date ? $ledger->entry_date->format('Y') : date('Y');

            if (! isset(static::$nextSequenceByYear[$year])) {
                $prefix = "LED-{$year}-";
                $max = static::where('entry_number', 'like', $prefix . '%')
                    ->pluck('entry_number')
                    ->map(fn (string $num) => (int) substr($num, -6))
                    ->max();

                static::$nextSequenceByYear[$year] = (int) ($max ?? 0);
            }

            static::$nextSequenceByYear[$year]++;
            $ledger->entry_number = sprintf('LED-%s-%06d', $year, static::$nextSequenceByYear[$year]);
        });
    }

    // Relationships
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeDebits($query)
    {
        return $query->where('entry_type', 'Debit');
    }

    public function scopeCredits($query)
    {
        return $query->where('entry_type', 'Credit');
    }

    public function scopeByAccountType($query, $accountType)
    {
        return $query->where('account_type', $accountType);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('entry_date', [$startDate, $endDate]);
    }

    public function scopeByReference($query, $referenceType, $referenceId)
    {
        return $query->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId);
    }
}




