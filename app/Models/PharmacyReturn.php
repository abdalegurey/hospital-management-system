<?php

namespace App\Models;

use App\Traits\HasJournalEntryReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property-read PharmacySale|null $sale
 * @property float|string|null $total_cost
 * @property float|string|null $purchase_price
 * @property int|null $quantity
 * @property int|null $medicine_id
 */
class PharmacyReturn extends Model
{
    use HasFactory, HasJournalEntryReference;

    protected $fillable = [
        'journal_entry_id',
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
            $return->normalizeCogsFromSale();
        });
        
        static::created(function ($return) {
            // Create ledger reversals whenever there is refund and/or COGS (revenue reversal must exist even if COGS is zero)
            if (((float) ($return->total_amount ?? 0)) > 0 || ((float) ($return->total_cost ?? 0)) > 0) {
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
            \App\Services\PharmacyReturnAccountingService::deleteJournalEntries($return);
            \App\Services\PharmacyReturnAccountingService::deleteDoubleEntryJournalPublic($return);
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
     * Set total_cost / cogs_breakdown from the linked sale's FIFO layers (LIFO return).
     */
    public function normalizeCogsFromSale(): void
    {
        if (!$this->pharmacy_sale_id || (int) ($this->quantity ?? 0) <= 0) {
            return;
        }

        $sale = $this->relationLoaded('sale') ? $this->sale : PharmacySale::find($this->pharmacy_sale_id);
        if (!$sale || empty($sale->cogs_breakdown)) {
            return;
        }

        $result = (new \App\Services\InventoryValuationService())->calculateReturnCostWithBreakdown(
            (int) ($this->medicine_id ?? $sale->medicine_id),
            (int) $this->quantity,
            $sale->cogs_breakdown,
            $this->returned_at ?? now()
        );

        if ((float) ($result['total_cost'] ?? 0) <= 0) {
            return;
        }

        $this->total_cost = $result['total_cost'];
        $this->cogs_breakdown = $result['breakdown'] ?? null;
        if ($this->total_amount !== null) {
            $this->profit = round((float) $this->total_amount - (float) $this->total_cost, 2);
        }
    }

    /**
     * Get the sale this return is for
     */
    public function sale()
    {
        return $this->belongsTo(PharmacySale::class, 'pharmacy_sale_id');
    }

    /**
     * Returned COGS amount: prefer stored breakdown over total_cost (decimal:2).
     */
    public function resolvedCogsAmount(): float
    {
        $fromBreakdown = PharmacySale::amountFromCogsBreakdown($this->cogs_breakdown);
        if ($fromBreakdown > 0.00001) {
            return $fromBreakdown;
        }
        if ($this->total_cost !== null && (float) $this->total_cost > 0) {
            return (float) $this->total_cost;
        }
        if ($this->purchase_price !== null && (float) $this->purchase_price > 0 && (float) $this->quantity > 0) {
            return (float) $this->purchase_price * (float) $this->quantity;
        }
        if ($this->sale && $this->sale->total_cost && $this->sale->total_cost > 0 && $this->sale->quantity > 0) {
            return ((float) $this->sale->total_cost / (float) $this->sale->quantity) * (float) $this->quantity;
        }
        if ($this->sale && $this->sale->purchase_price && (float) $this->sale->purchase_price > 0) {
            return (float) $this->sale->purchase_price * (float) $this->quantity;
        }

        return 0.0;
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
