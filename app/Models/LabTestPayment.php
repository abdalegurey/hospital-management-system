<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabTestPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'lab_test_id',
        'patient_id',
        'receptionist_id',
        'amount',
        'payment_method',
        'transaction_id',
        'notes',
        'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public function labTest()
    {
        return $this->belongsTo(LabTest::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function receptionist()
    {
        return $this->belongsTo(User::class, 'receptionist_id');
    }

    public static function getPaymentMethods(): array
    {
        return [
            'Cash' => 'Cash',
            'Card' => 'Credit/Debit Card',
            'Insurance' => 'Insurance',
            'Online' => 'Online Payment',
        ];
    }
}






