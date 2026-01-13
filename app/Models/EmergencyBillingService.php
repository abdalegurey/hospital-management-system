<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmergencyBillingService extends Model
{
    use HasFactory;

    protected $fillable = [
        'emergency_billing_id',
        'emergency_service_id',
        'service_price',
    ];

    protected $casts = [
        'service_price' => 'decimal:2',
    ];

    // Relationships
    public function emergencyBilling()
    {
        return $this->belongsTo(EmergencyBilling::class);
    }

    public function emergencyService()
    {
        return $this->belongsTo(EmergencyService::class);
    }
}
