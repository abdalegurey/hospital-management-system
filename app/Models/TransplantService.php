<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransplantService extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'service_name',
        'price',
        'status',
        'created_by',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    // Relationships
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function serviceRecords()
    {
        return $this->belongsToMany(TransplantServiceRecord::class, 'transplant_service_items', 'transplant_service_id', 'transplant_service_record_id')
            ->withPivot('service_price')
            ->withTimestamps();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    // Helper Methods
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
