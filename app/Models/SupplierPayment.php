<?php

namespace App\Models;

use App\Traits\HasJournalEntryReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends Model
{
    use HasFactory, HasJournalEntryReference;

    protected $fillable = [
        'supplier_id',
        'parent_supplier_payment_id',
        'medicine_id',
        'financial_account_id',
        'amount',
        'original_amount',
        'discount_type',
        'discount_value',
        'discount_amount',
        'previous_balance',
        'new_balance',
        'payment_method',
        'notes',
        'created_by',
        'payment_date',
        'journal_entry_id',
    ];

    protected $casts = [
        'payment_date' => 'datetime',
        'amount' => 'decimal:2',
        'original_amount' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'previous_balance' => 'decimal:2',
        'new_balance' => 'decimal:2',
    ];

    /**
     * Get the supplier for this payment
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /** Header payment when this row is an allocation breakdown */
    public function parentPayment()
    {
        return $this->belongsTo(SupplierPayment::class, 'parent_supplier_payment_id');
    }

    /** Item-level lines for a grouped payment */
    public function allocationChildren()
    {
        return $this->hasMany(SupplierPayment::class, 'parent_supplier_payment_id')->orderBy('id');
    }

    /**
     * Get the medicine (inventory item) for this payment
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the financial account used for this payment
     */
    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    /**
     * Get the user who made this payment
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope for date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('payment_date', [$startDate, $endDate]);
    }

    /**
     * Get total payments for a date range
     */
    public static function getTotalPayments($startDate = null, $endDate = null)
    {
        $query = self::query();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->sum('amount');
    }
}
