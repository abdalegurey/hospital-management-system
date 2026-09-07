<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'company_name',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'notes',
        'status',
        'total_balance',
        'last_payment_date',
        'last_purchase_date',
    ];

    protected $casts = [
        'total_balance' => 'decimal:2',
        'last_payment_date' => 'datetime',
        'last_purchase_date' => 'datetime',
    ];

    /**
     * Get all medicines linked to this supplier
     */
    public function medicines()
    {
        return $this->hasMany(Medicine::class);
    }

    /**
     * Get all purchases from this supplier
     * CRITICAL: Excludes opening stock (opening stock has no supplier)
     */
    public function purchases()
    {
        return $this->hasMany(MedicinePurchase::class)->where('stock_type', 'purchased');
    }

    /**
     * Get total purchase amount from this supplier
     * CRITICAL: Excludes opening stock; uses canonical line cost (qty × price − discount).
     */
    public function getTotalPurchaseAmountAttribute()
    {
        return MedicinePurchase::aggregateSumComputedLineNet(
            MedicinePurchase::query()->where('supplier_id', $this->id)->where('stock_type', 'purchased')
        );
    }

    /**
     * Get total purchases count
     * CRITICAL: Excludes opening stock
     */
    public function getTotalPurchasesAttribute()
    {
        return $this->purchases()->where('stock_type', 'purchased')->count();
    }

    /**
     * Payments made to this supplier
     */
    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /**
     * Payable invoices (hospital owes) matched by supplier name or company name.
     */
    public function payableInvoicesQuery()
    {
        $names = collect([$this->name, $this->company_name])
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value) => mb_strtolower(trim($value)))
            ->unique()
            ->values();

        if ($names->isEmpty()) {
            return PayableInvoice::query()->whereRaw('1 = 0');
        }

        return PayableInvoice::query()->where(function ($query) use ($names) {
            foreach ($names as $name) {
                $query->orWhereRaw('LOWER(TRIM(company_supplier_name)) = ?', [$name]);
            }
        });
    }

    /**
     * Total from hospital payable invoices linked to this supplier.
     */
    public function getPayableInvoiceTotalAttribute(): float
    {
        return (float) $this->payableInvoicesQuery()->sum('total_amount');
    }

    /**
     * Amount paid on hospital payable invoices for this supplier.
     */
    public function getPayableInvoicePaidAttribute(): float
    {
        return (float) $this->payableInvoicesQuery()->sum('amount_paid');
    }

    /**
     * Active Account Payable ledger account IDs.
     */
    protected function accountsPayableAccountIds()
    {
        return FinancialAccount::query()
            ->where('status', 'active')
            ->where('account_category', 'Liability')
            ->where(function ($query) {
                $query->where('account_name', 'Account Payable')
                    ->orWhere('account_name', 'Accounts Payable')
                    ->orWhereRaw('LOWER(account_name) LIKE ?', ['%account payable%']);
            })
            ->pluck('id');
    }

    /**
     * Medicines with on-account purchases from this supplier (purchase history, not medicine.supplier_id).
     */
    public function payableMedicinesQuery()
    {
        $medicineIds = $this->pharmacyOnAccountPurchasesQuery()
            ->whereNotNull('medicine_id')
            ->distinct()
            ->pluck('medicine_id');

        if ($medicineIds->isEmpty()) {
            return Medicine::query()->whereRaw('1 = 0');
        }

        return Medicine::query()->whereIn('id', $medicineIds);
    }

    /**
     * Whether this supplier has on-account purchase history for a medicine.
     */
    public function ownsPayableMedicine(int $medicineId): bool
    {
        return $this->pharmacyOnAccountPurchasesQuery()
            ->where('medicine_id', $medicineId)
            ->exists();
    }

    /**
     * Inventory rows for supplier payment UI (scoped balances, balance > 0).
     *
     * @return \Illuminate\Support\Collection<int, array{id: int, name: string, category: string, payable: float, paid: float, balance: float}>
     */
    public function payableMedicineRows()
    {
        return $this->payableMedicinesQuery()
            ->with('category')
            ->orderBy('name')
            ->get()
            ->map(function (Medicine $medicine) {
                return [
                    'id' => $medicine->id,
                    'name' => $medicine->name,
                    'category' => $medicine->category ? $medicine->category->name : 'N/A',
                    'payable' => $medicine->supplierPayableFor($this),
                    'paid' => $medicine->supplierPaidFor($this),
                    'balance' => $medicine->supplierBalanceFor($this),
                ];
            })
            ->filter(fn (array $item) => $item['balance'] > 0)
            ->values();
    }

    /**
     * Pharmacy purchases posted on account (credit AP) — excludes cash/bank purchases.
     */
    public function pharmacyOnAccountPurchasesQuery()
    {
        $purchaseJournalIds = MedicinePurchase::query()
            ->where('supplier_id', $this->id)
            ->where('stock_type', 'purchased')
            ->whereNotNull('journal_entry_id')
            ->pluck('journal_entry_id');

        $onAccountJournalIds = collect();

        if ($purchaseJournalIds->isNotEmpty()) {
            $onAccountJournalIds = JournalEntryItem::query()
                ->whereIn('journal_entry_id', $purchaseJournalIds)
                ->whereIn('financial_account_id', $this->accountsPayableAccountIds())
                ->where('credit', '>', 0.0001)
                ->pluck('journal_entry_id')
                ->unique();
        }

        return MedicinePurchase::query()
            ->where('supplier_id', $this->id)
            ->where('stock_type', 'purchased')
            ->where(function ($query) use ($onAccountJournalIds) {
                $query->whereNull('journal_entry_id')
                    ->orWhereIn('journal_entry_id', $onAccountJournalIds);
            });
    }

    /**
     * Pharmacy purchase payables only (on-account; excludes cash/bank purchases).
     */
    public function getPharmacyPayableAttribute(): float
    {
        return MedicinePurchase::aggregateSumComputedLineNet(
            $this->pharmacyOnAccountPurchasesQuery()
        );
    }

    /**
     * Root supplier payment IDs with a posted cash/bank ledger transaction.
     *
     * @return list<int>
     */
    public function settledPharmacyPaymentIds(): array
    {
        return FinancialTransaction::query()
            ->where('source_type', SupplierPayment::class)
            ->whereNotNull('source_id')
            ->where('status', '!=', 'reversed')
            ->whereIn('transaction_type', ['expense', 'liability_payment'])
            ->pluck('source_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Payments applied to pharmacy purchases only (not hospital payable invoices).
     */
    public function getPharmacyPaidAttribute(): float
    {
        $settledRootIds = $this->settledPharmacyPaymentIds();

        if ($settledRootIds === []) {
            return 0.0;
        }

        return (float) $this->payments()
            ->whereIn('id', $settledRootIds)
            ->sum('amount');
    }

    /**
     * Outstanding hospital payable invoice balance for this supplier.
     */
    public function getPayableInvoiceBalanceAttribute(): float
    {
        return (float) $this->payableInvoicesQuery()->sum('remaining_balance');
    }

    /**
     * Supplier balance not already posted to Account Payable via hospital payable journals.
     * Use this for balance-sheet overlay to avoid double counting.
     */
    public function getUnledgeredSupplierBalanceAttribute(): float
    {
        $journaledPurchaseTotal = MedicinePurchase::aggregateSumComputedLineNet(
            $this->pharmacyOnAccountPurchasesQuery()->whereNotNull('journal_entry_id')
        );

        $journaledReturnTotal = (float) PurchaseReturn::query()
            ->where('supplier_id', $this->id)
            ->whereNotNull('journal_entry_id')
            ->sum('returned_amount');

        $unjournaledPurchases = max(0, (float) $this->pharmacy_payable - $journaledPurchaseTotal + $journaledReturnTotal);

        return max(0, round($unjournaledPurchases - (float) $this->pharmacy_paid, 2));
    }

    /**
     * Amount to show on balance sheet "Supplier Payables" for this supplier.
     * Excludes pharmacy and invoice balances already posted to Account Payable.
     */
    public function getBalanceSheetPayableAmountAttribute(): float
    {
        $amount = max(0, (float) $this->unledgered_supplier_balance);

        $amount += (float) $this->payableInvoicesQuery()
            ->whereNull('journal_entry_id')
            ->whereIn('payment_status', ['Unpaid', 'Partial', 'unpaid', 'partial'])
            ->sum('remaining_balance');

        return round($amount, 2);
    }

    /**
     * Sum of pharmacy-only supplier balances for balance sheet overlay.
     */
    public static function unledgeredPayablesOverlayTotal(): float
    {
        $total = 0.0;

        foreach (self::where('status', 'active')->get() as $supplier) {
            $supplier->updateBalance();
            $total += max(0, $supplier->unledgered_supplier_balance);
        }

        return round($total, 2);
    }

    /**
     * Supplier amounts for balance sheet "Supplier Payables" line — excludes balances
     * already credited to Account Payable via posted manual journals.
     */
    public static function balanceSheetSupplierPayablesTotal(): float
    {
        $total = self::unledgeredPayablesOverlayTotal();

        if (\Schema::hasTable('payable_invoices')) {
            $total += (float) PayableInvoice::query()
                ->whereNull('journal_entry_id')
                ->whereIn('payment_status', ['Unpaid', 'Partial', 'unpaid', 'partial'])
                ->sum('remaining_balance');
        }

        return round($total, 2);
    }

    /**
     * Journal entry IDs for on-account pharmacy purchases (AP credit posted).
     */
    protected function pharmacyJournalEntryIds()
    {
        return $this->pharmacyOnAccountPurchasesQuery()
            ->whereNotNull('journal_entry_id')
            ->pluck('journal_entry_id');
    }

    /**
     * Payable invoices mirrored from posted pharmacy purchase journals (same AP credit).
     */
    protected function pharmacyMirroredPayableInvoicesQuery()
    {
        $journalIds = $this->pharmacyJournalEntryIds();

        if ($journalIds->isEmpty()) {
            return $this->payableInvoicesQuery()->whereRaw('1 = 0');
        }

        return $this->payableInvoicesQuery()->whereIn('journal_entry_id', $journalIds);
    }

    /**
     * Invoice amounts that duplicate pharmacy purchase payables (avoid counting twice).
     */
    public function getPharmacyMirroredInvoicePayableAttribute(): float
    {
        return (float) $this->pharmacyMirroredPayableInvoicesQuery()->sum('total_amount');
    }

    /**
     * Payments recorded on pharmacy-mirrored invoices (deduped from total paid).
     */
    public function getPharmacyMirroredInvoicePaidAttribute(): float
    {
        return (float) $this->pharmacyMirroredPayableInvoicesQuery()->sum('amount_paid');
    }

    public function pharmacyMirroredInvoicePayableForPeriod(?string $dateFrom = null, ?string $dateTo = null): float
    {
        $query = $this->pharmacyMirroredPayableInvoicesQuery();

        if (filled($dateFrom) && filled($dateTo)) {
            $query->whereBetween('invoice_date', [$dateFrom, $dateTo]);
        }

        return (float) $query->sum('total_amount');
    }

    public function pharmacyMirroredInvoicePaidForPeriod(?string $dateFrom = null, ?string $dateTo = null): float
    {
        $query = $this->pharmacyMirroredPayableInvoicesQuery();

        if (filled($dateFrom) && filled($dateTo)) {
            $query->whereBetween('invoice_date', [$dateFrom, $dateTo]);
        }

        return (float) $query->sum('amount_paid');
    }

    /**
     * Total amount payable to supplier
     * CRITICAL: Calculate directly from purchases, not from medicines
     * This ensures purchases are correctly attributed even if medicine's supplier_id changes
     * Uses computed line net (qty × purchase_price − discounts) so stale net_cost rows cannot inflate payables.
     * Includes hospital payable invoices matched by supplier/company name.
     * Excludes payable invoices mirrored from pharmacy purchase journals (already in pharmacy_payable).
     */
    public function getTotalPayableAttribute()
    {
        return round(
            (float) $this->pharmacy_payable
            + (float) $this->payable_invoice_total
            - (float) $this->pharmacy_mirrored_invoice_payable,
            2
        );
    }

    /**
     * Total amount paid to supplier
     * CRITICAL: Only count payments that have financial transactions (real payments)
     * This prevents counting distributed item payments that don't have transactions
     */
    public function getTotalPaidAttribute()
    {
        return round(
            (float) $this->pharmacy_paid
            + (float) $this->payable_invoice_paid
            - (float) $this->pharmacy_mirrored_invoice_paid,
            2
        );
    }

    /**
     * Remaining balance to supplier — always from live payable minus paid (not stale cache).
     */
    public function getBalanceAttribute()
    {
        return $this->calculated_balance;
    }

    /**
     * Live balance: pharmacy + hospital payables minus all recorded payments.
     */
    public function getCalculatedBalanceAttribute(): float
    {
        return max(0, round((float) $this->total_payable - (float) $this->total_paid, 2));
    }

    /**
     * Resolve supplier from journal line partner / dropdown label.
     */
    public static function findByPartnerLabel(?string $partner): ?self
    {
        if (! filled($partner)) {
            return null;
        }

        $candidates = collect([trim($partner)]);

        if (preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/u', trim($partner), $matches)) {
            $candidates->push(trim($matches[1]), trim($matches[2]));
        }

        foreach ($candidates->filter()->unique() as $candidate) {
            $normalized = mb_strtolower($candidate);
            $found = static::query()
                ->where(function ($query) use ($normalized) {
                    $query->whereRaw('LOWER(TRIM(name)) = ?', [$normalized])
                        ->orWhereRaw('LOWER(TRIM(company_name)) = ?', [$normalized]);
                })
                ->first();

            if ($found) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Human-readable supplier label for dropdowns (no duplicate name/company).
     */
    public function getDisplayNameAttribute(): string
    {
        $name = trim((string) $this->name);
        $company = trim((string) ($this->company_name ?? ''));

        if ($company !== '' && strcasecmp($company, $name) !== 0) {
            return "{$name} ({$company})";
        }

        return $name;
    }

    /**
     * Update supplier balance cache from live payable − paid totals.
     */
    public function updateBalance()
    {
        $this->refresh();

        foreach ($this->payableInvoicesQuery()->get() as $invoice) {
            $paidFromRows = (float) $invoice->payments()->sum('payment_amount');
            if (abs($paidFromRows - (float) $invoice->amount_paid) > 0.001) {
                $invoice->recalculateFromPayments();
            }
        }

        $calculated = $this->calculated_balance;
        $this->setAttribute('total_balance', $calculated);
        $this->save();
    }

    /**
     * Payment status: paid / partial / unpaid / none
     */
    public function getPaymentStatusAttribute(): string
    {
        if ($this->total_payable <= 0) {
            return 'none';
        }

        if ($this->balance <= 0.01) {
            return 'paid';
        }

        if ($this->total_paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    /**
     * Pharmacy purchases plus hospital payable invoices linked to this supplier.
     */
    public function getActivityCountAttribute(): int
    {
        return (int) $this->purchases()->count() + (int) $this->payableInvoicesQuery()->count();
    }

    /**
     * Pharmacy purchase payables for an optional date range.
     */
    public function pharmacyPayableForPeriod(?string $dateFrom = null, ?string $dateTo = null): float
    {
        $query = $this->pharmacyOnAccountPurchasesQuery();

        if (filled($dateFrom) && filled($dateTo)) {
            $query->whereBetween('purchase_date', [$dateFrom, $dateTo]);
        }

        return MedicinePurchase::aggregateSumComputedLineNet($query);
    }

    /**
     * Pharmacy payments for an optional date range (real payments only).
     */
    public function pharmacyPaidForPeriod(?string $dateFrom = null, ?string $dateTo = null): float
    {
        $paymentIdsWithTransactions = FinancialTransaction::where('source_type', SupplierPayment::class)
            ->whereNotNull('source_id')
            ->pluck('source_id')
            ->unique()
            ->toArray();

        $query = $this->payments()->whereIn('id', $paymentIdsWithTransactions);

        if (filled($dateFrom) && filled($dateTo)) {
            $query->whereBetween('payment_date', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay(),
            ]);
        }

        return (float) $query->sum('amount');
    }

    /**
     * Hospital payable invoice totals for an optional date range.
     */
    public function payableInvoiceTotalForPeriod(?string $dateFrom = null, ?string $dateTo = null): float
    {
        $query = $this->payableInvoicesQuery();

        if (filled($dateFrom) && filled($dateTo)) {
            $query->whereBetween('invoice_date', [$dateFrom, $dateTo]);
        }

        return (float) $query->sum('total_amount');
    }

    /**
     * Hospital payable invoice payments for an optional date range.
     */
    public function payableInvoicePaidForPeriod(?string $dateFrom = null, ?string $dateTo = null): float
    {
        $invoiceIds = $this->payableInvoicesQuery()->pluck('id');

        if ($invoiceIds->isEmpty()) {
            return 0.0;
        }

        $query = PayablePayment::query()->whereIn('payable_invoice_id', $invoiceIds);

        if (filled($dateFrom) && filled($dateTo)) {
            $query->whereBetween('payment_date', [$dateFrom, $dateTo]);
        }

        return (float) $query->sum('payment_amount');
    }

    /**
     * Purchases plus invoices in a date range.
     */
    public function activityCountForPeriod(string $dateFrom, string $dateTo): int
    {
        $purchases = (int) $this->purchases()
            ->whereBetween('purchase_date', [$dateFrom, $dateTo])
            ->count();

        $invoices = (int) $this->payableInvoicesQuery()
            ->whereBetween('invoice_date', [$dateFrom, $dateTo])
            ->count();

        return $purchases + $invoices;
    }

    /**
     * Row totals for supplier index / PDF (all-time or period-scoped).
     *
     * @return array{payable: float, paid: float, balance: float, activity_count: int, payment_status: string}
     */
    public function totalsForPeriod(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $hasPeriod = filled($dateFrom) && filled($dateTo);

        if (! $hasPeriod) {
            $payable = (float) $this->total_payable;
            $paid = (float) $this->total_paid;
            $activityCount = (int) $this->activity_count;
        } else {
            $payable = $this->pharmacyPayableForPeriod($dateFrom, $dateTo)
                + $this->payableInvoiceTotalForPeriod($dateFrom, $dateTo)
                - $this->pharmacyMirroredInvoicePayableForPeriod($dateFrom, $dateTo);
            $paid = $this->pharmacyPaidForPeriod($dateFrom, $dateTo)
                + $this->payableInvoicePaidForPeriod($dateFrom, $dateTo)
                - $this->pharmacyMirroredInvoicePaidForPeriod($dateFrom, $dateTo);
            $activityCount = $this->activityCountForPeriod($dateFrom, $dateTo);
        }

        $balance = max(0, round($payable - $paid, 2));

        return [
            'payable' => round($payable, 2),
            'paid' => round($paid, 2),
            'balance' => $balance,
            'activity_count' => $activityCount,
            'payment_status' => $this->resolvePaymentStatusFromAmounts($payable, $paid, $balance),
        ];
    }

    /**
     * Payment status from payable / paid / balance amounts.
     */
    public function resolvePaymentStatusFromAmounts(float $payable, float $paid, float $balance): string
    {
        if ($payable <= 0) {
            return 'none';
        }

        if ($balance <= 0.01) {
            return 'paid';
        }

        if ($paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    /**
     * Scope for active suppliers
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for inactive suppliers
     */
    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }
}
