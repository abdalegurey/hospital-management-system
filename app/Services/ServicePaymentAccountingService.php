<?php

namespace App\Services;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;

/**
 * Standard double-entry for service payments (revenue + receipt + discount).
 */
class ServicePaymentAccountingService
{
    public function __construct(
        private readonly SalesDiscountAccountingService $salesDiscountAccounting
    ) {}

    public function recordServicePayment(
        string $sourceType,
        int|string $sourceId,
        FinancialAccount $cashAccount,
        float $grossAmount,
        float $discountAmount,
        float $amountPaid,
        $transactionDate = null,
        string $descriptionPrefix = 'Service'
    ): void {
        $grossAmount = max(0, (float) $grossAmount);
        $discountAmount = max(0, (float) $discountAmount);
        $amountPaid = max(0, (float) $amountPaid);

        if ($grossAmount <= 0.0001 && $amountPaid <= 0.0001) {
            return;
        }

        $this->salesDiscountAccounting->recordRevenueRecognitionIfMissing(
            sourceType: $sourceType,
            sourceId: $sourceId,
            grossAmount: $grossAmount,
            discountAmount: $discountAmount,
            transactionDate: $transactionDate ?? now(),
            description: "{$descriptionPrefix} #{$sourceId} Revenue"
        );

        if ($discountAmount > 0.0001) {
            $this->salesDiscountAccounting->applyDiscountAdjustmentIfNeeded(
                sourceType: $sourceType,
                sourceId: $sourceId,
                discountAmount: $discountAmount,
                transactionDate: $transactionDate ?? now(),
                description: "{$descriptionPrefix} #{$sourceId} Discount"
            );
        }

        if ($amountPaid > 0.0001) {
            $receiptTx = $this->salesDiscountAccounting->recordPaymentReceipt(
                cashAccount: $cashAccount,
                sourceType: $sourceType,
                sourceId: $sourceId,
                amount: $amountPaid,
                transactionDate: $transactionDate ?? now(),
                description: "{$descriptionPrefix} #{$sourceId} Payment"
            );

            if ($receiptTx) {
                $this->linkLatestFinancialTransaction($sourceType, $sourceId, $receiptTx);
            }
        }
    }

    private function linkLatestFinancialTransaction(
        string $sourceType,
        int|string $sourceId,
        $accountingTransaction
    ): void {
        $ft = FinancialTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->whereNull('accounting_transaction_id')
            ->latest('id')
            ->first();

        if ($ft && $accountingTransaction) {
            app(ServiceAccountingLinkService::class)->linkFinancialTransaction($ft, $accountingTransaction);
        }
    }
}
