<?php

namespace App\Models;

use App\Traits\HasJournalEntryReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MedicinePurchase extends Model
{
    use HasFactory, HasJournalEntryReference;

    protected $fillable = [
        'journal_entry_id',
        'invoice_number',
        'medicine_id',
        'supplier_id',
        'stock_type', // 'purchased' or 'opening'
        'payment_type',
        'financial_account_id',
        'category',
        'quantity',
        'returned_quantity',
        'returned_amount',
        'purchase_price',
        'gross_total',
        'discount_type',
        'discount_value',
        'discount_amount',
        'net_cost',
        'total_cost', // Keep for backward compatibility
        'purchase_date',
        'batch_number',
        'expiry_date',
        'notes',
        'added_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'expiry_date' => 'date',
        'purchase_price' => 'decimal:4',
        'gross_total' => 'decimal:4',
        'discount_value' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'net_cost' => 'decimal:4',
        'total_cost' => 'decimal:4',
        'returned_quantity' => 'integer',
        'returned_amount' => 'decimal:2',
    ];

    /**
     * Line net from current quantity, unit cost, and discount rules (ignores stale stored net_cost).
     * Matches the updating() hook so list totals and dashboard cards stay consistent.
     */
    public function computedLineNetCost(): float
    {
        $gross = (float) $this->quantity * (float) $this->purchase_price;
        $discount = 0.0;

        if ($this->discount_type === 'percentage' && $this->discount_value) {
            $discount = ($gross * (float) $this->discount_value) / 100;
        } elseif ($this->discount_type === 'fixed' && $this->discount_value) {
            $discount = min((float) $this->discount_value, $gross);
        }

        return max(0.0, $gross - $discount);
    }

    /**
     * Per-unit absorbed cost from current quantity and discount rules (avoids stale net_cost / total_cost).
     */
    public function computedLineUnitCost(): float
    {
        $qty = (float) $this->quantity;
        if ($qty <= 0) {
            return 0.0;
        }

        return $this->computedLineNetCost() / $qty;
    }

    /**
     * @param  Builder<MedicinePurchase>  $builder
     */
    public static function aggregateSumComputedLineNet(Builder $builder): float
    {
        $lineSql = <<<'SQL'
(
    (quantity * purchase_price) -
    (
        CASE
            WHEN discount_type = 'percentage' AND COALESCE(discount_value, 0) > 0
                THEN (quantity * purchase_price) * (discount_value / 100)
            WHEN discount_type = 'fixed' AND COALESCE(discount_value, 0) > 0
                THEN LEAST(COALESCE(discount_value, 0), quantity * purchase_price)
            ELSE 0
        END
    )
)
SQL;
        $lineSql = preg_replace('/\s+/', ' ', trim($lineSql));

        $scalar = $builder->clone()
            ->toBase()
            ->reorder()
            ->selectRaw('COALESCE(SUM(' . $lineSql . '), 0) as __aggregate_line_net')
            ->value('__aggregate_line_net');

        return (float) $scalar;
    }

    /**
     * Boot method to auto-generate invoice number and calculate costs
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($purchase) {
            if (!$purchase->invoice_number) {
                $purchase->invoice_number = self::generateInvoiceNumber();
            }
            
            // Calculate gross total
            if (!$purchase->gross_total && $purchase->purchase_price && $purchase->quantity) {
                $purchase->gross_total = $purchase->purchase_price * $purchase->quantity;
            }
            
            // Calculate discount amount
            if ($purchase->discount_type === 'percentage' && $purchase->discount_value) {
                $purchase->discount_amount = ($purchase->gross_total * $purchase->discount_value) / 100;
            } elseif ($purchase->discount_type === 'fixed' && $purchase->discount_value) {
                $purchase->discount_amount = min($purchase->discount_value, $purchase->gross_total);
            } else {
                $purchase->discount_amount = 0;
            }
            
            // Calculate net cost
            $purchase->net_cost = $purchase->gross_total - $purchase->discount_amount;
            
            // Update total_cost for backward compatibility (use net_cost)
            if (!$purchase->total_cost) {
                $purchase->total_cost = $purchase->net_cost;
            }
        });
        
        static::updating(function ($purchase) {
            // Recalculate on update if relevant fields changed
            // BUT: Skip recalculation if gross_total, net_cost, or total_cost are already being set
            // This allows manual updates (like from purchase returns) to set these values directly
            if ($purchase->isDirty(['purchase_price', 'quantity', 'discount_type', 'discount_value']) 
                && !$purchase->isDirty(['gross_total', 'net_cost', 'total_cost'])) {
                // Only recalculate if the cost fields weren't explicitly set
                $purchase->gross_total = $purchase->purchase_price * $purchase->quantity;
                
                if ($purchase->discount_type === 'percentage' && $purchase->discount_value) {
                    $purchase->discount_amount = ($purchase->gross_total * $purchase->discount_value) / 100;
                } elseif ($purchase->discount_type === 'fixed' && $purchase->discount_value) {
                    $purchase->discount_amount = min($purchase->discount_value, $purchase->gross_total);
                } else {
                    $purchase->discount_amount = 0;
                }
                
                $purchase->net_cost = $purchase->gross_total - $purchase->discount_amount;
                $purchase->total_cost = $purchase->net_cost;
            }
        });
    }

    /**
     * Generate unique invoice number
     */
    public static function generateInvoiceNumber()
    {
        do {
            $year = date('Y');
            $month = date('m');
            $random = strtoupper(Str::random(4));
            $invoiceNumber = "PUR-{$year}{$month}-{$random}";
        } while (self::where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }

    /**
     * Get the medicine for this purchase
     */
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the supplier for this purchase
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function isCashPurchase(): bool
    {
        return ($this->payment_type ?? 'on_account') === 'cash';
    }

    public function paymentTypeLabel(): string
    {
        return $this->isCashPurchase() ? 'Cash / Bank' : 'On Account';
    }

    public function resolvedFinancialAccount(): ?FinancialAccount
    {
        if ($this->relationLoaded('financialAccount') && $this->financialAccount) {
            return $this->financialAccount;
        }

        if (! empty($this->financial_account_id)) {
            return FinancialAccount::find($this->financial_account_id);
        }

        if (! $this->isCashPurchase()) {
            return null;
        }

        $journalEntry = $this->resolveJournalEntryModel();
        if (! $journalEntry) {
            return null;
        }

        $journalEntry->loadMissing('items.account');

        foreach ($journalEntry->items as $item) {
            if ((float) ($item->credit ?? 0) <= 0 || ! $item->account) {
                continue;
            }

            if ($this->isCashBankAccount($item->account)) {
                return $item->account;
            }
        }

        return null;
    }

    public function paymentAccountLabel(): ?string
    {
        return $this->resolvedFinancialAccount()?->account_name;
    }

    protected function isCashBankAccount(FinancialAccount $account): bool
    {
        if (($account->account_category ?? '') !== 'Asset') {
            return false;
        }

        return ($account->account_type ?? '') === 'Bank and Cash'
            || in_array($account->account_type, ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other'], true);
    }

    /**
     * Get the user who added this purchase
     */
    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Get all returns for this purchase
     */
    public function returns()
    {
        return $this->hasMany(PurchaseReturn::class, 'purchase_id');
    }

    /**
     * Get original quantity (before any returns)
     * Original = current quantity + returned quantity
     */
    public function getOriginalQuantityAttribute()
    {
        return $this->quantity + ($this->returned_quantity ?? 0);
    }

    /**
     * Get net quantity (current available after returns)
     * quantity field now represents the current available quantity
     */
    public function getNetQuantityAttribute()
    {
        return $this->quantity;
    }

    /**
     * Get net amount (current purchase cost after returns)
     * total_cost now represents the current cost after returns
     */
    public function getNetAmountAttribute()
    {
        return $this->net_cost ?? $this->total_cost ?? 0;
    }

    /**
     * Check if purchase has returns
     */
    public function hasReturns()
    {
        return ($this->returned_quantity ?? 0) > 0;
    }

    /**
     * Check if purchase can be returned
     */
    public function canBeReturned()
    {
        return $this->quantity > 0; // quantity field is now the current available quantity
    }

    /**
     * Scope for date range
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('purchase_date', [$startDate, $endDate]);
    }

    /**
     * Get total purchase cost for a date range (opening + purchased stock).
     */
    public static function getTotalCost($startDate = null, $endDate = null)
    {
        $query = self::query();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }

        return self::aggregateSumComputedLineNet($query);
    }

    /**
     * Get daily purchase cost
     */
    public static function getDailyCost($date = null)
    {
        $date = $date ?? now();

        return self::aggregateSumComputedLineNet(
            self::query()->whereDate('purchase_date', $date)
        );
    }

    /**
     * Get monthly purchase cost
     */
    public static function getMonthlyCost($year = null, $month = null)
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;

        return self::aggregateSumComputedLineNet(
            self::query()
                ->whereYear('purchase_date', $year)
                ->whereMonth('purchase_date', $month)
        );
    }

    /**
     * Get yearly purchase cost
     */
    public static function getYearlyCost($year = null)
    {
        $year = $year ?? now()->year;

        return self::aggregateSumComputedLineNet(
            self::query()->whereYear('purchase_date', $year)
        );
    }
}
