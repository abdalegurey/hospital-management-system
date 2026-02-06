<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransplantServiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'transplant_service_record_id',
        'transplant_service_id',
        'service_price',
    ];

    protected $casts = [
        'service_price' => 'decimal:2',
    ];

    // Relationships
    public function serviceRecord()
    {
        return $this->belongsTo(TransplantServiceRecord::class, 'transplant_service_record_id');
    }

    public function transplantService()
    {
        return $this->belongsTo(TransplantService::class, 'transplant_service_id');
    }
}
