<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PharmacyReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'return_number',
        'pharmacy_sale_id',
        'pharmacy_invoice_id',
        'prescription_id',
        'patient_id',
        'medicine_id',
        'type_of_medicine_id',
        'medicine_name',
        'quantity',
        'return_type',
        'unit_price',
        'purchase_price',
        'total_amount',
        'total_cost',
        'profit',
        'cogs_breakdown',
        'financial_account_id',
        'reason',
        'notes',
        'processed_by',
        'returned_at',
    ];

    protected $casts = [
        'returned_at' => 'datetime',
        'unit_price' => 'decimal:2',
        'purchase_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'profit' => 'decimal:2',
        'cogs_breakdown' => 'array',
    ];

    /**
     * Boot method to auto-generate return number and create journal entries
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($return) {
            if (!$return->return_number) {
                $return->return_number = self::generateReturnNumber();
            }
        });
        
        static::created(function ($return) {
            // Create automatic journal entries to reverse COGS and inventory (double-entry bookkeeping)
            // This ensures proper accounting: Reverse Revenue, Reverse Cost of Sales, Restore Inventory Asset
            if ($return->total_cost !== null && $return->total_cost > 0) {
                \App\Services\PharmacyReturnAccountingService::createJournalEntries($return);
            }
        });
        
        static::updated(function ($return) {
            // Update journal entries if return cost changed
            if ($return->isDirty(['total_cost', 'total_amount', 'quantity'])) {
                \App\Services\PharmacyReturnAccountingService::updateJournalEntries($return);
            }
        });
        
        static::deleting(function ($return) {
            // Delete journal entries when return is deleted
            \App\Services\PharmacyReturnAccountingService::deleteJournalEntries($return);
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
     * Get the sale this return is for
     */
    public function sale()
    {
        return $this->belongsTo(PharmacySale::class, 'pharmacy_sale_id');
    }

    /**
     * Get the invoice this return is for
     */
    public function invoice()
    {
        return $this->belongsTo(PharmacyInvoice::class, 'pharmacy_invoice_id');
    }

    /**
     * Get the prescription this return is for
     */
    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    /**
     * Get the patient
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Get the medicine
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the type of medicine
     */
    public function typeOfMedicine()
    {
        return $this->belongsTo(TypeOfMedicine::class, 'type_of_medicine_id');
    }

    /**
     * Get the financial account
     */
    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    /**
     * Get the user who processed this return
     */
    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
