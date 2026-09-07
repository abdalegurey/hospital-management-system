<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransplantServiceRecord extends Model
{
    use HasFactory, SoftDeletes, \App\Traits\HasServiceAccountingLinks;

    protected $fillable = [
        'journal_entry_id',
        'patient_id',
        'transplant_doctor_id',
        'transplant_appointment_id',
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

        // Auto-update payment_status and remaining_balance when amount_paid changes
        static::saving(function ($record) {
            $record->updatePaymentStatus();
            $record->updateRemainingBalance();
        });
    }

    // Relationships
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function transplantDoctor()
    {
        return $this->belongsTo(User::class, 'transplant_doctor_id');
    }

    public function transplantAppointment()
    {
        return $this->belongsTo(TransplantAppointment::class, 'transplant_appointment_id');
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
        return $this->belongsToMany(TransplantService::class, 'transplant_service_items', 'transplant_service_record_id', 'transplant_service_id')
            ->withPivot('service_price')
            ->withTimestamps();
    }

    public function serviceItems()
    {
        return $this->hasMany(TransplantServiceItem::class, 'transplant_service_record_id');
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

    public function scopeForDoctor($query, $doctorId)
    {
        return $query->where('transplant_doctor_id', $doctorId);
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
        $this->remaining_balance = max(0, (float)$this->total_amount - (float)$this->amount_paid);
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
