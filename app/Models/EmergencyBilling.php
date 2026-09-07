<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @method static Builder<static> query()
 * @method static Builder<static> where($column, $operator = null, $value = null, $boolean = 'and')
 * @method static Builder<static> whereBetween($column, iterable $values, $boolean = 'and', $not = false)
 */
class EmergencyBilling extends Model
{
    use HasFactory, SoftDeletes, \App\Traits\HasServiceAccountingLinks;

    protected $fillable = [
        'journal_entry_id',
        'patient_id',
        'subtotal',
        'discount',
        'total_amount',
        'amount_paid',
        'remaining_balance',
        'payment_status',
        'financial_account_id',
        'payment_date',
        'collected_by',
        'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'payment_date' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($billing) {
            $billing->normalizePaymentAmounts();
            $billing->updatePaymentStatus();
            $billing->updateRemainingBalance();
        });
    }

    /**
     * Cash actually collected (capped at net total after discount).
     */
    public function getRecognizedRevenueAttribute(): float
    {
        $paid = (float) ($this->amount_paid ?? 0);
        if ($paid <= 0) {
            return 0.0;
        }

        return min($paid, (float) ($this->total_amount ?? 0));
    }

    /**
     * Sum recognized emergency revenue for a query (net collected, not gross before discount).
     *
     * @param  Builder<static>|null  $query
     */
    public static function sumRecognizedRevenue(?Builder $query = null): float
    {
        /** @var Builder<static> $builder */
        $builder = $query !== null ? clone $query : static::query();

        return (float) $builder->where('amount_paid', '>', 0)
            ->sum(DB::raw('LEAST(COALESCE(amount_paid, 0), COALESCE(total_amount, 0))'));
    }

    /**
     * Paid emergency billings within a date range (payment_date, or created_at if payment_date is null).
     */
    public function scopePaidInDateRange(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->where('amount_paid', '>', 0)
            ->where(function (Builder $q) use ($start, $end) {
                $q->whereBetween('payment_date', [$start, $end])
                    ->orWhere(function (Builder $q2) use ($start, $end) {
                        $q2->whereNull('payment_date')
                            ->whereBetween('created_at', [$start, $end]);
                    });
            });
    }

    /**
     * Cap overpayments and align Paid status with net total.
     */
    public function normalizePaymentAmounts(): void
    {
        $totalAmount = max(0, (float) ($this->total_amount ?? 0));
        $amountPaid = max(0, (float) ($this->amount_paid ?? 0));

        if ($this->payment_status === 'Paid' && $totalAmount > 0) {
            $this->setAttribute('amount_paid', $totalAmount);
            return;
        }

        if ($amountPaid > $totalAmount) {
            $this->setAttribute('amount_paid', $totalAmount);
        }
    }

    // Relationships
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function collectedBy()
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function services()
    {
        return $this->belongsToMany(EmergencyService::class, 'emergency_billing_services', 'emergency_billing_id', 'emergency_service_id')
            ->withPivot('service_price')
            ->withTimestamps();
    }

    public function editLogs()
    {
        return $this->hasMany(EmergencyBillingEditLog::class);
    }

    // Scopes
    public function scopePaid($query)
    {
        return $query->where('payment_status', 'Paid');
    }

    public function scopePartial($query)
    {
        return $query->where('payment_status', 'Partial');
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'Unpaid');
    }

    // Helper Methods
    public function updatePaymentStatus(): void
    {
        $totalAmount = (float)$this->total_amount;
        $amountPaid = (float)$this->amount_paid;

        if ($amountPaid >= $totalAmount - 0.01) {
            $this->payment_status = 'Paid';
        } elseif ($amountPaid > 0) {
            $this->payment_status = 'Partial';
        } else {
            $this->payment_status = 'Unpaid';
        }
    }

    public function updateRemainingBalance(): void
    {
        $this->setAttribute(
            'remaining_balance',
            max(0, (float) $this->total_amount - (float) $this->amount_paid)
        );
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'Paid';
    }

    public function isPartial(): bool
    {
        return $this->payment_status === 'Partial';
    }

    public function isUnpaid(): bool
    {
        return $this->payment_status === 'Unpaid';
    }
}
