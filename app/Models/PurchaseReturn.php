<?php

namespace App\Models;

use App\Traits\HasJournalEntryReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PurchaseReturn extends Model
{
    use HasFactory, HasJournalEntryReference;

    protected $fillable = [
        'journal_entry_id',
        'return_number',
        'purchase_id',
        'medicine_id',
        'supplier_id',
        'returned_quantity',
        'unit_price',
        'returned_amount',
        'purchase_quantity_before',
        'purchase_amount_before',
        'purchase_quantity_after',
        'purchase_amount_after',
        'inventory_quantity_before',
        'inventory_value_before',
        'inventory_quantity_after',
        'inventory_value_after',
        'supplier_payable_before',
        'supplier_payable_after',
        'reason',
        'notes',
        'processed_by',
        'return_date',
    ];

    protected $casts = [
        'returned_quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'returned_amount' => 'decimal:2',
        'purchase_quantity_before' => 'integer',
        'purchase_amount_before' => 'decimal:2',
        'purchase_quantity_after' => 'integer',
        'purchase_amount_after' => 'decimal:2',
        'inventory_quantity_before' => 'integer',
        'inventory_value_before' => 'decimal:2',
        'inventory_quantity_after' => 'integer',
        'inventory_value_after' => 'decimal:2',
        'supplier_payable_before' => 'decimal:2',
        'supplier_payable_after' => 'decimal:2',
        'return_date' => 'datetime',
    ];

    /**
     * Boot method to auto-generate return number
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($return) {
            if (!$return->return_number) {
                $return->return_number = self::generateReturnNumber();
            }
            if (!$return->return_date) {
                $return->return_date = now();
            }
        });
    }

    /**
     * Generate unique return number
     */
    public static function generateReturnNumber()
    {
        do {
            $year = date('Y');
            $month = date('m');
            $random = strtoupper(Str::random(4));
            $returnNumber = "RET-{$year}{$month}-{$random}";
        } while (self::where('return_number', $returnNumber)->exists());

        return $returnNumber;
    }

    /**
     * Get the purchase record
     */
    public function purchase()
    {
        return $this->belongsTo(MedicinePurchase::class, 'purchase_id');
    }

    /**
     * Get the medicine
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the supplier
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the user who processed this return
     */
    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}







