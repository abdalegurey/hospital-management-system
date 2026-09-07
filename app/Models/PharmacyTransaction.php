<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PharmacyTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_id',
        'transaction_type',
        'batch_number',
        'quantity',
        'unit_price',
        'total_amount',
        'created_by',
        'notes',
        'transaction_date',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'transaction_date' => 'datetime',
    ];

    // Relationships
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function pharmacist()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Extract invoice number from IN transaction notes.
     */
    public static function extractInvoiceNumberFromNotes(?string $notes): ?string
    {
        if (! filled($notes)) {
            return null;
        }

        if (preg_match('/Invoice:\s*([^\s,.(]+)/i', $notes, $matches)) {
            return trim($matches[1]);
        }

        if (preg_match('/Purchase:\s*([^\s,.(]+)/i', $notes, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    /**
     * Linked medicine purchase for IN / restock rows (when notes contain invoice number).
     */
    public function resolvedMedicinePurchase(): ?MedicinePurchase
    {
        if ($this->transaction_type !== 'IN') {
            return null;
        }

        if ($this->relationLoaded('medicinePurchase') && $this->medicinePurchase) {
            return $this->medicinePurchase;
        }

        $invoiceNumber = self::extractInvoiceNumberFromNotes($this->notes);
        if (! $invoiceNumber) {
            return null;
        }

        return MedicinePurchase::query()
            ->where('invoice_number', $invoiceNumber)
            ->first();
    }

    public function resolvedPurchaseDate(): ?Carbon
    {
        if ($this->transaction_type !== 'IN') {
            return null;
        }

        $purchase = $this->resolvedMedicinePurchase();

        return $purchase?->purchase_date
            ? Carbon::parse($purchase->purchase_date)
            : ($this->transaction_date ? Carbon::parse($this->transaction_date) : null);
    }

    // Scopes
    public function scopeInTransactions($query)
    {
        return $query->where('transaction_type', 'IN');
    }

    public function scopeOutTransactions($query)
    {
        return $query->where('transaction_type', 'OUT');
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        // Ensure dates are Carbon instances
        if (!$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        } else {
            $startDate = $startDate->copy()->startOfDay();
        }
        if (!$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        } else {
            $endDate = $endDate->copy()->endOfDay();
        }
        // Use whereBetween with Carbon instances (Laravel handles conversion)
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }

    // Static methods for reporting
    public static function getInQuantity($startDate = null, $endDate = null)
    {
        // Ensure dates are Carbon instances if provided
        if ($startDate && !$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        }
        if ($endDate && !$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }
        
        $query = self::inTransactions();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->sum('quantity');
    }

    public static function getOutQuantity($startDate = null, $endDate = null)
    {
        // Ensure dates are Carbon instances if provided
        if ($startDate && !$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        }
        if ($endDate && !$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }
        
        $query = self::outTransactions();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->sum('quantity');
    }

    public static function getTotalInAmount($startDate = null, $endDate = null)
    {
        // Ensure dates are Carbon instances if provided
        if ($startDate && !$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        }
        if ($endDate && !$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }
        
        $query = self::inTransactions();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->sum('total_amount');
    }

    public static function getTotalOutAmount($startDate = null, $endDate = null)
    {
        // Ensure dates are Carbon instances if provided
        if ($startDate && !$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        }
        if ($endDate && !$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }
        
        $query = self::outTransactions();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->sum('total_amount');
    }
}
