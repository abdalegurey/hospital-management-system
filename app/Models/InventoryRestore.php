<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryRestore extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_id',
        'restored_quantity',
        'restore_type',
        'reason',
        'previous_quantity',
        'new_quantity',
        'previous_total_cost',
        'new_total_cost',
        'performed_by',
        'notes',
    ];

    protected $casts = [
        'restored_quantity' => 'integer',
        'previous_quantity' => 'integer',
        'new_quantity' => 'integer',
        'previous_total_cost' => 'decimal:2',
        'new_total_cost' => 'decimal:2',
    ];

    /**
     * Get the medicine for this restore
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the user who performed this restore
     */
    public function performedBy()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /**
     * Boot method for auto-logging
     */
    protected static function boot()
    {
        parent::boot();

        static::created(function ($restore) {
            AuditLog::log('inventory_restore', $restore->medicine, [
                'quantity' => $restore->previous_quantity,
            ], [
                'quantity' => $restore->new_quantity,
                'restored' => $restore->restored_quantity,
            ]);
        });
    }
}
