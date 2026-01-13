<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'appointment_id',
        'global_appointment_code',
        'invoice_number',
        'total_amount',
        'discount',
        'tax',
        'final_amount',
        'amount_paid',
        'remaining_balance',
        'status',
        'due_date',
        'issued_at',
        'paid_at',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'due_date' => 'datetime',
        'issued_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        // Auto-generate or copy global_appointment_code
        static::creating(function ($invoice) {
            // Set created_by and issued_at
            if (!$invoice->created_by) {
                $invoice->created_by = auth()->id();
            }
            if (!$invoice->issued_at) {
                $invoice->issued_at = now();
            }
            
            // Generate invoice number
            if (empty($invoice->invoice_number)) {
                $invoice->invoice_number = 'INV-' . date('Y') . '-' . str_pad(
                    static::whereYear('created_at', date('Y'))->count() + 1,
                    6,
                    '0',
                    STR_PAD_LEFT
                );
            }
            
            // Set default status
            if (!$invoice->status) {
                $invoice->status = 'Unpaid';
            }
            
            // Generate or copy global_appointment_code
            if (empty($invoice->global_appointment_code)) {
                if ($invoice->appointment_id) {
                    // If appointment_id is set, copy from appointment
                    $appointment = Appointment::find($invoice->appointment_id);
                    if ($appointment && $appointment->global_appointment_code) {
                        $invoice->global_appointment_code = $appointment->global_appointment_code;
                    }
                } else {
                    // If no appointment_id, generate an invoice specific code
                    $globalCodeService = app(\App\Services\GlobalAppointmentCodeService::class);
                    $invoice->global_appointment_code = $globalCodeService->generateInvoiceCode();
                }
            }
        });

        static::updating(function ($invoice) {
            if ($invoice->isDirty('appointment_id') && $invoice->appointment_id && empty($invoice->global_appointment_code)) {
                $appointment = Appointment::find($invoice->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $invoice->global_appointment_code = $appointment->global_appointment_code;
                }
            }
        });

        static::saving(function ($invoice) {
            $invoice->calculateBalance();
        });
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class, 'invoice_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function financialTransactions()
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function getTotalPaidAttribute()
    {
        return $this->amount_paid ?? $this->payments()->where('status', 'Completed')->sum('amount');
    }

    public function getOutstandingBalanceAttribute()
    {
        return $this->remaining_balance ?? max(0, $this->final_amount - $this->total_paid);
    }

    public function isPaid(): bool
    {
        return $this->status === 'Paid' || ($this->amount_paid >= $this->final_amount && $this->final_amount > 0);
    }

    public function isUnpaid(): bool
    {
        return $this->status === 'Unpaid' || $this->amount_paid == 0;
    }

    public function isPartiallyPaid(): bool
    {
        return $this->status === 'Partially Paid' || ($this->amount_paid > 0 && $this->amount_paid < $this->final_amount);
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && !$this->isPaid();
    }

    public function calculateBalance(): void
    {
        $this->amount_paid = $this->payments()->where('status', 'Completed')->sum('amount');
        $this->remaining_balance = max(0, $this->final_amount - $this->amount_paid);
        
        if ($this->amount_paid >= $this->final_amount && $this->final_amount > 0) {
            $this->status = 'Paid';
            if (!$this->paid_at) {
                $this->paid_at = now();
            }
        } elseif ($this->amount_paid > 0) {
            $this->status = 'Partially Paid';
        } else {
            $this->status = 'Unpaid';
        }
    }

}
