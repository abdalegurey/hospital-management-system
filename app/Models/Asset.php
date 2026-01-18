<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'asset_type',
        'purchase_date',
        'acquisition_date',
        'purchase_cost',
        'useful_life_years',
        'depreciation_method',
        'salvage_value',
        'status',
        'notes',
        'financial_account_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'acquisition_date' => 'date',
        'purchase_cost' => 'decimal:2',
        'salvage_value' => 'decimal:2',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_DISPOSED = 'disposed';
    
    public const ASSET_TYPE_OPENING = 'opening_asset';
    public const ASSET_TYPE_PURCHASED = 'purchased_asset';
    
    /**
     * Check if this is an opening asset (pre-system)
     */
    public function isOpeningAsset(): bool
    {
        return $this->asset_type === self::ASSET_TYPE_OPENING;
    }
    
    /**
     * Check if this is a purchased asset (post-system)
     */
    public function isPurchasedAsset(): bool
    {
        return $this->asset_type === self::ASSET_TYPE_PURCHASED;
    }

    /*
     * Relationships
     */
    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /*
     * Accounting helpers
     */

    /**
     * Get annual depreciation amount using straight-line method.
     */
    public function getAnnualDepreciation(): float
    {
        $cost = (float)($this->purchase_cost ?? 0);
        $salvage = (float)($this->salvage_value ?? 0);
        $life = max(1, (int)($this->useful_life_years ?? 1));

        return max(0, ($cost - $salvage) / $life);
    }

    /**
     * Calculate accumulated depreciation up to a given date.
     */
    public function getAccumulatedDepreciation(Carbon $asOfDate): float
    {
        if (!$this->purchase_date) {
            return 0.0;
        }

        $purchaseDate = $this->purchase_date instanceof Carbon
            ? $this->purchase_date
            : Carbon::parse($this->purchase_date);

        if ($asOfDate->lt($purchaseDate)) {
            return 0.0;
        }

        $lifeYears = max(1, (int)($this->useful_life_years ?? 1));
        $daysTotal = $lifeYears * 365;
        $daysUsed = min($daysTotal, $purchaseDate->diffInDays($asOfDate));

        $annualDep = $this->getAnnualDepreciation();
        $dailyDep = $annualDep / 365;

        $accumulated = $dailyDep * $daysUsed;

        // Cap at (cost - salvage)
        $maxDep = max(0, (float)$this->purchase_cost - (float)($this->salvage_value ?? 0));

        return min($maxDep, $accumulated);
    }

    /**
     * Get book value (net asset value) at a given date.
     */
    public function getBookValue(Carbon $asOfDate): float
    {
        $cost = (float)($this->purchase_cost ?? 0);
        $accumDep = $this->getAccumulatedDepreciation($asOfDate);

        return max(0, $cost - $accumDep);
    }

    /**
     * Get depreciation expense for a specific period (start → end).
     */
    public function getDepreciationForPeriod(Carbon $startDate, Carbon $endDate): float
    {
        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $beforeStart = $this->getAccumulatedDepreciation($startDate->copy()->subDay());
        $atEnd = $this->getAccumulatedDepreciation($endDate);

        return max(0.0, $atEnd - $beforeStart);
    }
}

