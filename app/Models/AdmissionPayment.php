<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdmissionPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'amount',
        'payment_for_date',
        'payment_date',
        'received_by',
        'payment_method',
        'notes',
    ];

    protected $casts = [
        'payment_for_date' => 'date',
        'payment_date' => 'datetime',
        'amount' => 'decimal:2',
    ];

    // Relationships
    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
