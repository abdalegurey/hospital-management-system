<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmergencyBillingEditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'emergency_billing_id',
        'old_amount',
        'new_amount',
        'user_id',
        'notes',
        'edited_at',
    ];

    protected $casts = [
        'old_amount' => 'decimal:2',
        'new_amount' => 'decimal:2',
        'edited_at' => 'datetime',
    ];

    // Relationships
    public function emergencyBilling()
    {
        return $this->belongsTo(EmergencyBilling::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
