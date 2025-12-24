<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdmissionEquipment extends Model
{
    use HasFactory;

    protected $table = 'admission_equipment';

    protected $fillable = [
        'admission_id',
        'equipment_id',
        'usage_type',
        'quantity',
        'unit_price',
        'total_cost',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }
}
