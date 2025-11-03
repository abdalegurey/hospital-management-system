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
        'invoice_number',
        'total_amount',
        'discount',
        'tax',
        'final_amount',
        'status',
        'due_date',
        'notes',
    ];

    protected $casts = [
        'due_date' => 'datetime',
    ];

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

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function getTotalPaidAttribute()
    {
        return $this->payments()->where('status', 'Completed')->sum('amount');
    }

    public function getRemainingBalanceAttribute()
    {
        return $this->final_amount - $this->total_paid;
    }

    public function getPaymentStatusAttribute()
    {
        if ($this->total_paid >= $this->final_amount) {
            return 'Paid';
        } elseif ($this->total_paid > 0) {
            return 'Partial';
        }
        return 'Pending';
    }
}
