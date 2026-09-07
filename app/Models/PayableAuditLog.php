<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayableAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'payable_invoice_id',
        'payable_payment_id',
        'action_type',
        'user_id',
        'old_values',
        'new_values',
        'description',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Log an action for a payable invoice
     */
    public static function logAction(
        string $actionType,
        ?PayableInvoice $invoice = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?PayablePayment $payment = null,
        ?string $description = null
    ): void {
        self::create([
            'payable_invoice_id' => $invoice?->id,
            'payable_payment_id' => $payment?->id,
            'action_type' => $actionType,
            'user_id' => auth()->id()
                ?? $payment?->recorded_by
                ?? $invoice?->updated_by
                ?? $invoice?->created_by
                ?? 1,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'description' => $description ?? self::generateDescription($actionType, $invoice, $payment),
        ]);
    }

    /**
     * Generate description for audit log
     */
    protected static function generateDescription(
        string $actionType,
        ?PayableInvoice $invoice = null,
        ?PayablePayment $payment = null
    ): string {
        $descriptions = [
            'created' => 'Payable invoice created',
            'updated' => 'Payable invoice updated',
            'payment_recorded' => 'Payment recorded',
            'deleted' => 'Payable invoice deleted',
        ];

        $base = $descriptions[$actionType] ?? 'Action performed';

        if ($invoice) {
            $base .= ' for invoice: ' . $invoice->invoice_number;
        }

        if ($payment) {
            $base .= ' - Amount: $' . number_format($payment->payment_amount, 2);
        }

        return $base;
    }

    // Relationships
    public function payableInvoice()
    {
        return $this->belongsTo(PayableInvoice::class);
    }

    public function payablePayment()
    {
        return $this->belongsTo(PayablePayment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
