<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PharmacySale extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_type',
        'prescription_id',
        'patient_id',
        'customer_name',
        'customer_phone',
        'invoice_id',
        'pharmacist_id',
        'medicine_id',
        'medicine_name',
        'quantity',
        'unit_price',
        'total_amount',
        'notes',
        'sold_at',
        'financial_account_id',
    ];

    protected $casts = [
        'sold_at' => 'datetime',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    /**
     * Get the prescription for this sale
     */
    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    /**
     * Get the patient who purchased the medicine
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Get the pharmacist who processed the sale
     */
    public function pharmacist()
    {
        return $this->belongsTo(User::class, 'pharmacist_id');
    }

    /**
     * Get the medicine from inventory (if matched)
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the invoice for this sale
     */
    public function invoice()
    {
        return $this->belongsTo(PharmacyInvoice::class, 'invoice_id');
    }

    /**
     * Get the financial account for this sale
     */
    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    /**
     * Scopes
     */
    public function scopePrescriptionSales($query)
    {
        return $query->where('sale_type', 'prescription');
    }

    public function scopeWalkInSales($query)
    {
        return $query->where('sale_type', 'walk-in');
    }

    /**
     * Get daily sales total
     */
    public static function dailyTotal($date = null)
    {
        $date = $date ?? Carbon::today();
        return self::whereDate('sold_at', $date)->sum('total_amount');
    }

    /**
     * Get monthly sales total
     */
    public static function monthlyTotal($year = null, $month = null)
    {
        $year = $year ?? Carbon::now()->year;
        $month = $month ?? Carbon::now()->month;
        
        return self::whereYear('sold_at', $year)
            ->whereMonth('sold_at', $month)
            ->sum('total_amount');
    }

    /**
     * Get yearly sales total
     */
    public static function yearlyTotal($year = null)
    {
        $year = $year ?? Carbon::now()->year;
        return self::whereYear('sold_at', $year)->sum('total_amount');
    }

    /**
     * Get sales count for a period
     */
    public static function salesCount($period = 'today')
    {
        $query = self::query();
        
        switch ($period) {
            case 'today':
                $query->whereDate('sold_at', Carbon::today());
                break;
            case 'month':
                $query->whereYear('sold_at', Carbon::now()->year)
                      ->whereMonth('sold_at', Carbon::now()->month);
                break;
            case 'year':
                $query->whereYear('sold_at', Carbon::now()->year);
                break;
        }
        
        return $query->count();
    }
}
