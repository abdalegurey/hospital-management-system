<?php

namespace App\Models;

use App\Traits\HasJournalEntryReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PayableInvoice extends Model
{
    use HasFactory, HasJournalEntryReference;

    protected $fillable = [
        'invoice_number',
        'company_supplier_name',
        'service_description',
        'invoice_date',
        'due_date',
        'total_amount',
        'amount_paid',
        'remaining_balance',
        'payment_status',
        'notes',
        'created_by',
        'updated_by',
        'journal_entry_id',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {
            if (!$invoice->invoice_number) {
                $invoice->invoice_number = self::generateInvoiceNumber();
            }
            if (!$invoice->created_by) {
                $invoice->created_by = auth()->id();
            }
            // Initialize amounts
            if ($invoice->amount_paid === null) {
                $invoice->amount_paid = 0;
            }
            if ($invoice->remaining_balance === null) {
                $invoice->remaining_balance = $invoice->total_amount ?? 0;
            }
            if (!$invoice->payment_status) {
                $invoice->payment_status = 'Unpaid';
            }
        });

        static::updating(function ($invoice) {
            if (!$invoice->updated_by) {
                $invoice->updated_by = auth()->id();
            }
            // Auto-update payment status based on amounts
            $invoice->updatePaymentStatus();
        });

        // Audit logging
        static::created(function ($invoice) {
            PayableAuditLog::logAction('created', $invoice, null, $invoice->toArray());
        });

        static::updated(function ($invoice) {
            PayableAuditLog::logAction('updated', $invoice, $invoice->getOriginal(), $invoice->getChanges());
        });
    }

    /**
     * Generate unique invoice number
     */
    public static function generateInvoiceNumber(): string
    {
        do {
            $year = date('Y');
            $month = date('m');
            $random = strtoupper(Str::random(4));
            $invoiceNumber = "PAY-{$year}{$month}-{$random}";
        } while (self::where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }

    /**
     * Update payment status based on amounts
     */
    public function updatePaymentStatus(): void
    {
        if ($this->remaining_balance <= 0.01) {
            $this->payment_status = 'Paid';
            $this->remaining_balance = 0;
        } elseif ($this->amount_paid > 0) {
            $this->payment_status = 'Partial';
        } else {
            $this->payment_status = 'Unpaid';
        }
    }

    /**
     * Calculate remaining balance
     */
    public function calculateBalance(): float
    {
        return max(0, $this->total_amount - $this->amount_paid);
    }

    /**
     * Recalculate amount_paid and remaining_balance from payment rows.
     */
    public function recalculateFromPayments(): void
    {
        $paid = (float) $this->payments()->sum('payment_amount');
        $this->amount_paid = $paid;
        $this->remaining_balance = max(0, (float) $this->total_amount - $paid);
        $this->updatePaymentStatus();

        if (! $this->updated_by) {
            $this->updated_by = auth()->id() ?? $this->created_by ?? 1;
        }

        $this->save();
    }

    /**
     * Check if invoice is fully paid
     */
    public function isFullyPaid(): bool
    {
        return $this->payment_status === 'Paid' || $this->remaining_balance <= 0.01;
    }

    /**
     * Check if invoice is partially paid
     */
    public function isPartiallyPaid(): bool
    {
        return $this->payment_status === 'Partial';
    }

    /**
     * Check if invoice is unpaid
     */
    public function isUnpaid(): bool
    {
        return $this->payment_status === 'Unpaid';
    }

    // Relationships
    public function payments()
    {
        return $this->hasMany(PayablePayment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function auditLogs()
    {
        return $this->hasMany(PayableAuditLog::class);
    }

    // Scopes
    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'Unpaid');
    }

    public function scopePartial($query)
    {
        return $query->where('payment_status', 'Partial');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'Paid');
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('invoice_date', [$startDate, $endDate]);
    }
}
