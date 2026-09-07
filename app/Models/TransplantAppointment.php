<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransplantAppointment extends Model
{
    use HasFactory, \App\Traits\HasServiceAccountingLinks;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_OPTIONS = [
        self::STATUS_SCHEDULED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'journal_entry_id',
        'patient_id',
        'transplant_doctor_id',
        'created_by',
        'appointment_date',
        'appointment_day',
        'daily_number',
        'completed_at',
        'status',
        'reason',
        'notes',
        'consultation_fee',
        'discount',
        'payment_status',
        'amount_paid',
        'payment_method',
        'payment_date',
        'payment_received_by',
        'financial_account_id',
    ];

    protected $casts = [
        'appointment_date' => 'datetime',
        'appointment_day' => 'date',
        'completed_at' => 'datetime',
        'payment_date' => 'datetime',
        'consultation_fee' => 'decimal:2',
        'discount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($appointment) {
            if (isset($appointment->consultation_fee) && $appointment->consultation_fee < 0) {
                $appointment->consultation_fee = 0;
            }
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

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function paymentReceivedBy()
    {
        return $this->belongsTo(User::class, 'payment_received_by');
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function serviceRecords()
    {
        return $this->hasMany(TransplantServiceRecord::class, 'transplant_appointment_id');
    }

    // Scopes
    public function scopeScheduled($query)
    {
        return $query->where('status', self::STATUS_SCHEDULED);
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    public function scopeForDoctor($query, $doctorId)
    {
        return $query->where('transplant_doctor_id', $doctorId);
    }

    // Helper Methods
    public function canBeStarted(): bool
    {
        return $this->status === self::STATUS_SCHEDULED;
    }

    public function canBeCompleted(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS]);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'Paid';
    }

    public function isUnpaid(): bool
    {
        return $this->payment_status === 'Unpaid';
    }

    public function isPartial(): bool
    {
        return $this->payment_status === 'Partial';
    }

    public function getRemainingBalanceAttribute(): float
    {
        return max(0, (float)$this->consultation_fee - (float)$this->amount_paid);
    }
}
