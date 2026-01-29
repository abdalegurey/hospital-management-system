<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'transaction_number',
        'financial_account_id',
        'transaction_type',
        'source_type',
        'source_id',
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
            if (empty($transaction->transaction_number)) {
                // Get the latest transaction number for this year, including soft-deleted ones
                // Use lockForUpdate to prevent race conditions when multiple transactions are created simultaneously
                $latestTransaction = static::withTrashed()
                    ->where('transaction_number', 'like', 'TXN-' . date('Y') . '-%')
                    ->orderByRaw('CAST(SUBSTRING(transaction_number, -6) AS UNSIGNED) DESC')
                    ->lockForUpdate()
                    ->first();
                
                if ($latestTransaction && $latestTransaction->transaction_number) {
                    // Extract the number part and increment
                    $lastNumber = (int) substr($latestTransaction->transaction_number, -6);
                    $number = $lastNumber + 1;
                } else {
                    $number = 1;
                }
                
                $transaction->transaction_number = 'TXN-' . date('Y') . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);
            }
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

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function editor()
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
}
