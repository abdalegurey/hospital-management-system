<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PharmacyInvoice extends Model
{
    use HasFactory, \App\Traits\HasServiceAccountingLinks;

    protected $fillable = [
        'journal_entry_id',
        'invoice_number',
        'sale_type',
        'prescription_id',
        'patient_id',
        'customer_id',
        'customer_name',
        'customer_phone',
        'items',
        'subtotal',
        'tax',
        'discount',
        'grand_total',
        'amount_paid',
        'balance',
        'payment_status',
        'payment_method',
        'pharmacist_id',
        'financial_account_id',
        'invoice_date',
    ];

    protected $casts = [
        'items' => 'array',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'discount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance' => 'decimal:2',
        'invoice_date' => 'datetime',
    ];

    // Relationships
    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function customer()
    {
        return $this->belongsTo(PharmacyCustomer::class, 'customer_id');
    }

    public function pharmacist()
    {
        return $this->belongsTo(User::class, 'pharmacist_id');
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function sales()
    {
        return $this->hasMany(PharmacySale::class, 'invoice_id');
    }

    /**
     * Units still on the invoice (per pharmacy_sale line minus returns).
     * Falls back to summed JSON items when no sale rows exist.
     */
    public function netUnitsSold(): int
    {
        if (!$this->relationLoaded('sales')) {
            $this->load([
                'sales' => fn ($q) => $q->withSum('returns', 'quantity'),
            ]);
        }

        if ($this->sales->isEmpty()) {
            $items = is_array($this->items) ? $this->items : [];

            return (int) collect($items)->sum(fn ($row) => (int) ($row['quantity'] ?? 0));
        }

        return (int) $this->sales->sum(function (PharmacySale $sale) {
            $attrs = $sale->getAttributes();
            $returned = array_key_exists('returns_sum_quantity', $attrs)
                ? (int) $attrs['returns_sum_quantity']
                : (int) $sale->returns()->sum('quantity');

            return max(0, (int) $sale->quantity - $returned);
        });
    }

    /**
     * Line rows for printable invoice (reflects pharmacy returns). Falls back to JSON items when there are no sale rows.
     *
     * @return Collection<int, array{medicine_name: string, quantity: int, qty_returned: int, unit_price: float, discount: float, total: float}>
     */
    public function displayLineItemsForPrint(): Collection
    {
        $this->loadMissing('sales.returns');

        if ($this->sales->isEmpty()) {
            return collect(is_array($this->items) ? $this->items : [])->values()->map(function ($item) {
                return [
                    'medicine_name' => $item['medicine_name'] ?? '',
                    'quantity' => (int) ($item['quantity'] ?? 0),
                    'qty_returned' => 0,
                    'unit_price' => (float) ($item['unit_price'] ?? 0),
                    'discount' => (float) ($item['discount'] ?? 0),
                    'total' => (float) ($item['total'] ?? 0),
                ];
            });
        }

        return $this->sales->sortBy('id')->values()->map(function (PharmacySale $sale) {
            $returnedQty = (int) $sale->returns->sum('quantity');
            $returnedAmt = (float) $sale->returns->sum('total_amount');
            $origQty = max(1, (int) $sale->quantity);
            $remainingQty = max(0, (int) $sale->quantity - $returnedQty);
            $netTotal = max(0.0, (float) $sale->total_amount - $returnedAmt);

            $origDisc = (float) ($sale->discount ?? 0);
            $lineDiscShown = round($origDisc * ($remainingQty / $origQty), 2);

            return [
                'medicine_name' => $sale->medicine_name,
                'quantity' => $remainingQty,
                'qty_returned' => $returnedQty,
                'unit_price' => (float) $sale->unit_price,
                'discount' => $lineDiscShown,
                'total' => round($netTotal, 2),
            ];
        });
    }

    /**
     * Sum of printable line totals (after returns), for subtotal alignment on invoices with sale rows.
     */
    public function displayLineItemsSubtotal(): float
    {
        return round((float) $this->displayLineItemsForPrint()->sum(fn ($row) => (float) ($row['total'] ?? 0)), 2);
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class, 'invoice_id');
    }

    // Boot method to auto-generate invoice number
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {
            if (!$invoice->invoice_number) {
                $invoice->invoice_number = self::generateInvoiceNumber();
            }
        });
    }

    // Generate unique invoice number
    public static function generateInvoiceNumber()
    {
        do {
            $year = date('Y');
            $month = date('m');
            $random = strtoupper(Str::random(4));
            $invoiceNumber = "INV-{$year}{$month}-{$random}";
        } while (self::where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }

    // Scopes
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        // Ensure dates are Carbon instances with proper boundaries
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
        return $query->whereBetween('invoice_date', [$startDate, $endDate]);
    }

    public function scopePrescriptionSales($query)
    {
        return $query->where('sale_type', 'prescription');
    }

    public function scopeInvoiceSales($query)
    {
        return $query->where('sale_type', 'invoice');
    }

    public function scopeWalkInSales($query)
    {
        return $query->where('sale_type', 'walk-in');
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopePartiallyPaid($query)
    {
        return $query->where('payment_status', 'partially_paid');
    }

    // Helper methods for partial payments
    public function addPayment($amount, $paymentMethod, $notes = null, $receivedBy = null, $discount = 0, $paymentStatus = null, $paymentDate = null)
    {
        $receivedBy = $receivedBy ?? auth()->id();
        $discount = $discount ?? 0;
        $paymentAt = $paymentDate ? \Carbon\Carbon::parse($paymentDate) : now();
        
        // Get total of all previous discounts from all payments
        $totalPreviousDiscounts = $this->payments()->sum('discount');
        
        // Calculate total amount due after all discounts (including this one)
        $totalDiscounts = $totalPreviousDiscounts + $discount;
        $totalDueAfterDiscounts = max(0, $this->grand_total - $totalDiscounts);
        
        // Calculate current amount paid (before this payment)
        $currentAmountPaid = $this->amount_paid ?? 0;
        
        // Calculate new balance after this payment
        $newAmountPaid = $currentAmountPaid + $amount;
        $newBalance = max(0, $totalDueAfterDiscounts - $newAmountPaid);

        // Create payment record
        $payment = $this->payments()->create([
            'amount_paid' => $amount,
            'discount' => $discount,
            'remaining_balance' => $newBalance,
            'payment_method' => $paymentMethod,
            'notes' => $notes,
            'received_by' => $receivedBy,
            'payment_date' => $paymentAt,
        ]);

        // Update invoice: add payment amount
        $this->setAttribute('amount_paid', round($newAmountPaid, 2));
        $this->setAttribute('balance', round($newBalance, 2));
        
        // Update payment status
        // If user explicitly set status to "paid" and balance is effectively 0, mark as paid
        // Also mark as paid if balance is 0 or very close to 0 (within 0.01 for floating point precision)
        if ($paymentStatus === 'paid' || $newBalance <= 0.01) {
            $this->payment_status = 'paid';
            $this->setAttribute('balance', 0.0); // Ensure balance is exactly 0 when paid
        } elseif ($newAmountPaid > 0 && $newBalance > 0.01) {
            $this->payment_status = 'partially_paid';
        } else {
            $this->payment_status = 'unpaid';
        }
        
        $this->save();

        return $payment;
    }

    public function getPaymentProgressAttribute()
    {
        if ($this->grand_total <= 0) return 0;
        return min(100, ($this->amount_paid / $this->grand_total) * 100);
    }

    /**
     * Recalculate balance and payment status based on payments and discounts
     * This method ensures accuracy after discounts are applied
     */
    public function recalculateBalanceAndStatus()
    {
        // Get total discounts from all payments
        $totalDiscounts = $this->payments()->sum('discount');
        
        // Calculate total amount due after all discounts
        $totalDueAfterDiscounts = max(0, $this->grand_total - $totalDiscounts);
        
        // Get current amount paid
        $amountPaid = $this->amount_paid ?? 0;
        
        // Calculate new balance
        $newBalance = max(0, $totalDueAfterDiscounts - $amountPaid);
        
        // Update balance
        $this->setAttribute('balance', round($newBalance, 2));
        
        // Update payment status based on balance
        if ($newBalance <= 0.01) {
            // Balance is effectively zero, mark as paid
            $this->payment_status = 'paid';
            $this->setAttribute('balance', 0.0); // Ensure balance is exactly 0
        } elseif ($amountPaid > 0 && $newBalance > 0.01) {
            // Some payment made but balance remains
            $this->payment_status = 'partially_paid';
        } else {
            // No payment made
            $this->payment_status = 'unpaid';
        }
        
        $this->save();
        
        return $this;
    }

    public function isFullyPaid()
    {
        // Recalculate to ensure accuracy
        $totalDiscounts = $this->payments()->sum('discount');
        $totalDueAfterDiscounts = max(0, $this->grand_total - $totalDiscounts);
        $effectiveBalance = max(0, $totalDueAfterDiscounts - ($this->amount_paid ?? 0));
        
        return $this->payment_status === 'paid' || $effectiveBalance <= 0.01;
    }

    public function isPartiallyPaid()
    {
        return $this->payment_status === 'partially_paid';
    }

    public function isUnpaid()
    {
        return $this->payment_status === 'unpaid' || $this->amount_paid <= 0;
    }

    // Static methods for reporting
    public static function getTotalRevenue($startDate = null, $endDate = null)
    {
        // Ensure dates are Carbon instances if provided
        if ($startDate && !$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        }
        if ($endDate && !$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }
        
        // Get revenue from paid invoices
        $invoiceRevenue = self::paid();
        if ($startDate && $endDate) {
            $invoiceRevenue->byDateRange($startDate, $endDate);
        }
        $invoiceTotal = $invoiceRevenue
            ->with('payments')
            ->get()
            ->sum(function($invoice) {
                return self::calculateNetInvoiceAmount($invoice);
            });
        
        // Get revenue from walk-in sales (PharmacySale table) - account for returns
        $walkInSales = \App\Models\PharmacySale::walkInSales();
        if ($startDate && $endDate) {
            // Use whereBetween with Carbon instances (Laravel handles conversion)
            $walkInSales->whereBetween('sold_at', [$startDate, $endDate]);
        }
        $walkInSales = $walkInSales->with(['returns', 'invoice.payments'])->get();
        
        $walkInTotal = $walkInSales->sum(function($sale) {
            return \App\Models\PharmacySale::calculateNetAmountAfterDiscounts($sale);
        });
        
        return $invoiceTotal + $walkInTotal;
    }

    public static function getHospitalSales($startDate = null, $endDate = null)
    {
        // Ensure dates are Carbon instances if provided
        if ($startDate && !$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        }
        if ($endDate && !$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }
        
        $query = self::paid()->prescriptionSales();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->with('payments')->get()->sum(function($invoice) {
            return self::calculateNetInvoiceAmount($invoice);
        });
    }

    public static function getInvoiceSales($startDate = null, $endDate = null)
    {
        // Ensure dates are Carbon instances if provided
        if ($startDate && !$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        }
        if ($endDate && !$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }
        
        $query = self::paid()->invoiceSales();
        if ($startDate && $endDate) {
            $query->byDateRange($startDate, $endDate);
        }
        return $query->with('payments')->get()->sum(function($invoice) {
            return self::calculateNetInvoiceAmount($invoice);
        });
    }

    public static function getWalkInSales($startDate = null, $endDate = null)
    {
        // Ensure dates are Carbon instances if provided
        if ($startDate && !$startDate instanceof \Carbon\Carbon) {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        }
        if ($endDate && !$endDate instanceof \Carbon\Carbon) {
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
        }
        
        // Walk-in sales are tracked in pharmacy_sales without invoices
        // Calculate net sales after returns
        $sales = \App\Models\PharmacySale::walkInSales();
        if ($startDate && $endDate) {
            $sales->whereBetween('sold_at', [$startDate, $endDate]);
        }
        $sales = $sales->with(['returns', 'invoice.payments'])->get();
        
        return $sales->sum(function($sale) {
            return \App\Models\PharmacySale::calculateNetAmountAfterDiscounts($sale);
        });
    }

    public static function getDailyRevenue($date = null)
    {
        $date = $date ?? now();
        if (!$date instanceof \Carbon\Carbon) {
            $date = \Carbon\Carbon::parse($date);
        }
        
        $dateString = $date->format('Y-m-d');
        
        // Get revenue from paid invoices (using invoice_date)
        $invoiceRevenue = self::paid()
            ->whereDate('invoice_date', $dateString)
            ->with('payments')
            ->get()
            ->sum(function($invoice) {
                return self::calculateNetInvoiceAmount($invoice);
            });
        
        // Get revenue from walk-in sales (using sold_at) - account for returns
        $walkInSales = \App\Models\PharmacySale::walkInSales()
            ->whereDate('sold_at', $dateString)
            ->with(['returns', 'invoice.payments'])
            ->get();
        
        $walkInRevenue = $walkInSales->sum(function($sale) {
            return \App\Models\PharmacySale::calculateNetAmountAfterDiscounts($sale);
        });
        
        return $invoiceRevenue + $walkInRevenue;
    }

    public static function getMonthlyRevenue($year = null, $month = null)
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;
        
        // Get revenue from paid invoices (using invoice_date)
        $invoiceRevenue = self::paid()
            ->whereYear('invoice_date', $year)
            ->whereMonth('invoice_date', $month)
            ->with('payments')
            ->get()
            ->sum(function($invoice) {
                return self::calculateNetInvoiceAmount($invoice);
            });
        
        // Get revenue from walk-in sales (using sold_at) - account for returns
        $walkInSales = \App\Models\PharmacySale::walkInSales()
            ->whereYear('sold_at', $year)
            ->whereMonth('sold_at', $month)
            ->with(['returns', 'invoice.payments'])
            ->get();
        
        $walkInRevenue = $walkInSales->sum(function($sale) {
            return \App\Models\PharmacySale::calculateNetAmountAfterDiscounts($sale);
        });
        
        return $invoiceRevenue + $walkInRevenue;
    }

    public static function getYearlyRevenue($year = null)
    {
        $year = $year ?? now()->year;
        
        // Get revenue from paid invoices (using invoice_date)
        $invoiceRevenue = self::paid()
            ->whereYear('invoice_date', $year)
            ->with('payments')
            ->get()
            ->sum(function($invoice) {
                return self::calculateNetInvoiceAmount($invoice);
            });
        
        // Get revenue from walk-in sales (using sold_at) - account for returns
        $walkInSales = \App\Models\PharmacySale::walkInSales()
            ->whereYear('sold_at', $year)
            ->with(['returns', 'invoice.payments'])
            ->get();
        
        $walkInRevenue = $walkInSales->sum(function($sale) {
            return \App\Models\PharmacySale::calculateNetAmountAfterDiscounts($sale);
        });
        
        return $invoiceRevenue + $walkInRevenue;
    }

    private static function calculateNetInvoiceAmount(self $invoice): float
    {
        $grandTotal = floatval($invoice->grand_total ?? 0);
        $paymentDiscount = 0.0;

        if ($invoice->relationLoaded('payments')) {
            $paymentDiscount = floatval($invoice->payments->sum('discount'));
        } else {
            $paymentDiscount = floatval($invoice->payments()->sum('discount'));
        }

        return max(0, $grandTotal - $paymentDiscount);
    }
}
