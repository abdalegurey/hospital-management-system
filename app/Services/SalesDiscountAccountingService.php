<?php

namespace App\Services;

use App\Models\AccountingTransaction;
use App\Models\AccountingTransactionLine;
use App\Models\Appointment;
use App\Models\FinancialAccount;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class SalesDiscountAccountingService
{
    public function recordRevenueRecognitionIfMissing(
        string $sourceType,
        int|string $sourceId,
        float $grossAmount,
        float $discountAmount,
        $transactionDate = null,
        ?string $description = null,
        ?string $reference = null
    ): ?AccountingTransaction {
        $grossAmount = max(0, (float) $grossAmount);
        $discountAmount = max(0, (float) $discountAmount);

        if ($grossAmount <= 0.0001) {
            return null;
        }

        $existing = $this->findRevenueRecognitionEntry($sourceType, $sourceId);
        if ($existing) {
            $this->ensureServiceJournalEntryLinked($sourceType, $sourceId, $existing, 'revenue');
            // REV may have been posted at service creation (discount 0); sync when payment adds a discount.
            $this->syncRevenueRecognitionToCurrentDiscount($sourceType, $sourceId, $grossAmount, $discountAmount);

            return $existing->fresh(['lines']);
        }

        $netAmount = max(0, $grossAmount - $discountAmount);
        $revenueAccount = $this->getRevenueAccountForSource($sourceType);
        $salesDiscountAccount = $this->getOrCreateSalesDiscountAccount($revenueAccount);
        $accountsReceivable = $this->getOrCreateAccountsReceivableAccount($revenueAccount);

        $entries = [];

        if ($netAmount > 0.0001) {
            $entries[] = [
                'account_id' => $accountsReceivable->id,
                'debit' => $netAmount,
                'credit' => 0,
                'description' => $description ?? 'Accounts Receivable',
            ];
        }

        if ($discountAmount > 0.0001) {
            $entries[] = [
                'account_id' => $salesDiscountAccount->id,
                'debit' => $discountAmount,
                'credit' => 0,
                'description' => $description ?? 'Sales Discount',
            ];
        }

        $entries[] = [
            'account_id' => $revenueAccount->id,
            'debit' => 0,
            'credit' => $grossAmount,
            'description' => $description ?? 'Revenue',
        ];

        $accountingService = app(DoubleEntryAccountingService::class);

        return $this->finalizeAccountingTransaction(
            $accountingService->createJournalEntry(
                $entries,
                $description ?? 'Revenue Recognition',
                $reference ?? $this->makeReference('REV', $sourceType, $sourceId),
                $sourceType,
                $sourceId,
                $transactionDate
            ),
            $sourceType,
            $sourceId,
            'revenue'
        );
    }

    /**
     * Cash-collected sale: Dr Bank/Cash / Cr Revenue (no Accounts Receivable).
     */
    public function recordCashRevenueRecognitionIfMissing(
        FinancialAccount $cashAccount,
        string $sourceType,
        int|string $sourceId,
        float $grossAmount,
        float $discountAmount = 0,
        $transactionDate = null,
        ?string $description = null,
        ?string $reference = null
    ): ?AccountingTransaction {
        $grossAmount = max(0, (float) $grossAmount);
        $discountAmount = max(0, (float) $discountAmount);

        if ($grossAmount <= 0.0001) {
            return null;
        }

        $existing = $this->findRevenueRecognitionEntry($sourceType, $sourceId);
        if ($existing) {
            $this->ensureServiceJournalEntryLinked($sourceType, $sourceId, $existing, 'revenue');
            $this->syncRevenueRecognitionToCurrentDiscount($sourceType, $sourceId, $grossAmount, $discountAmount);

            return $existing->fresh(['lines']);
        }

        $netAmount = max(0, $grossAmount - $discountAmount);
        $revenueAccount = $this->getRevenueAccountForSource($sourceType);
        $salesDiscountAccount = $this->getOrCreateSalesDiscountAccount($revenueAccount);

        $entries = [];

        if ($netAmount > 0.0001) {
            $entries[] = [
                'account_id' => $cashAccount->id,
                'debit' => $netAmount,
                'credit' => 0,
                'description' => $description ?? 'Cash Receipt',
            ];
        }

        if ($discountAmount > 0.0001) {
            $entries[] = [
                'account_id' => $salesDiscountAccount->id,
                'debit' => $discountAmount,
                'credit' => 0,
                'description' => $description ?? 'Sales Discount',
            ];
        }

        $entries[] = [
            'account_id' => $revenueAccount->id,
            'debit' => 0,
            'credit' => $grossAmount,
            'description' => $description ?? 'Revenue',
        ];

        $accountingService = app(DoubleEntryAccountingService::class);

        return $this->finalizeAccountingTransaction(
            $accountingService->createJournalEntry(
                $entries,
                $description ?? 'Revenue Recognition',
                $reference ?? $this->makeReference('REV', $sourceType, $sourceId),
                $sourceType,
                $sourceId,
                $transactionDate
            ),
            $sourceType,
            $sourceId,
            'revenue'
        );
    }

    /**
     * Remove all posted accounting_transactions (and journals) for a service source.
     */
    public function deletePostedAccountingTransactionsForSource(string $sourceType, int|string $sourceId): int
    {
        $deleted = 0;
        AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->orderByDesc('id')
            ->each(function (AccountingTransaction $tx) use (&$deleted) {
                $this->deletePostedAccountingTransaction($tx);
                $deleted++;
            });

        return $deleted;
    }

    /**
     * Post revenue recognition when a billable service is first created (Dr AR / Cr Revenue).
     */
    public function recognizeServiceOnCreation(
        string $sourceType,
        int|string $sourceId,
        float $grossAmount,
        float $discountAmount = 0,
        $transactionDate = null,
        ?string $description = null
    ): ?AccountingTransaction {
        return $this->recordRevenueRecognitionIfMissing(
            $sourceType,
            $sourceId,
            $grossAmount,
            $discountAmount,
            $transactionDate,
            $description
        );
    }

    /**
     * Convenience wrapper for Eloquent service models.
     */
    public function recognizeModelOnCreation(
        object $model,
        ?float $grossAmount = null,
        ?float $discountAmount = null,
        $transactionDate = null,
        ?string $description = null
    ): ?AccountingTransaction {
        $sourceType = $model::class;
        $grossAmount ??= (float) (
            $model->total_amount
            ?? $model->consultation_fee
            ?? $model->surgery_cost
            ?? $model->subtotal
            ?? 0
        );
        $discountAmount ??= (float) ($model->discount ?? 0);
        $transactionDate ??= $model->requested_at
            ?? $model->created_at
            ?? $model->appointment_date
            ?? $model->surgery_date
            ?? $model->admission_date
            ?? now();
        $description ??= class_basename($sourceType) . " #{$model->getKey()} Revenue";

        return $this->recognizeServiceOnCreation(
            $sourceType,
            $model->getKey(),
            $grossAmount,
            $discountAmount,
            $transactionDate,
            $description
        );
    }

    /**
     * Ensure the service row stores the linked journal entry id when the column exists.
     */
    public function ensureServiceJournalEntryLinked(
        string $sourceType,
        int|string $sourceId,
        ?AccountingTransaction $transaction,
        ?string $linkType = null
    ): void {
        if (! $transaction?->journal_entry_id) {
            return;
        }

        app(ServiceAccountingLinkService::class)->attachJournalEntryToSource(
            $sourceType,
            $sourceId,
            (int) $transaction->journal_entry_id,
            $linkType ?? app(ServiceAccountingLinkService::class)->inferLinkTypePublic($transaction->reference ?? '')
        );
    }

    private function finalizeAccountingTransaction(
        ?AccountingTransaction $transaction,
        string $sourceType,
        int|string $sourceId,
        ?string $linkType = null
    ): ?AccountingTransaction {
        if (! $transaction) {
            return null;
        }

        $fresh = $transaction->fresh();
        $this->ensureServiceJournalEntryLinked($sourceType, $sourceId, $fresh, $linkType);

        return $fresh;
    }

    public function recordPaymentReceipt(
        FinancialAccount $cashAccount,
        string $sourceType,
        int|string $sourceId,
        float $amount,
        $transactionDate = null,
        ?string $description = null,
        ?string $reference = null
    ): ?AccountingTransaction {
        $amount = max(0, (float) $amount);
        if ($amount <= 0.0001) {
            return null;
        }

        $accountsReceivable = $this->getOrCreateAccountsReceivableAccount($cashAccount);

        $baseRef = $this->makeReference('RCPT', $sourceType, $sourceId);

        if ($reference !== null) {
            $resolvedReference = $reference;
        } else {
            // Idempotent: double-submit of the same first receipt (same base ref + same amount)
            $dupSame = AccountingTransaction::where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->where('reference', $baseRef)
                ->where('status', 'posted')
                ->first();
            if ($dupSame
                && abs((float) $dupSame->total_amount - $amount) < 0.01
                && ! $this->isPaymentReceiptVoided($baseRef)) {
                return $this->finalizeAccountingTransaction($dupSame, $sourceType, $sourceId, 'receipt');
            }
            $resolvedReference = $this->allocateNextPaymentReceiptReference($sourceType, $sourceId, $baseRef);
        }

        $existing = AccountingTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('reference', $resolvedReference)
            ->where('status', 'posted')
            ->first();
        if ($existing
            && abs((float) $existing->total_amount - $amount) < 0.01
            && ! $this->isPaymentReceiptVoided($resolvedReference)) {
            return $this->finalizeAccountingTransaction($existing, $sourceType, $sourceId, 'receipt');
        }

        $entries = [
            [
                'account_id' => $cashAccount->id,
                'debit' => $amount,
                'credit' => 0,
                'description' => $description ?? 'Cash Receipt',
            ],
            [
                'account_id' => $accountsReceivable->id,
                'debit' => 0,
                'credit' => $amount,
                'description' => $description ?? 'Accounts Receivable',
            ],
        ];

        $accountingService = app(DoubleEntryAccountingService::class);

        return $this->finalizeAccountingTransaction(
            $accountingService->createJournalEntry(
                $entries,
                $description ?? 'Payment Receipt',
                $resolvedReference,
                $sourceType,
                $sourceId,
                $transactionDate
            ),
            $sourceType,
            $sourceId,
            'receipt'
        );
    }

    /**
     * First receipt uses base reference (e.g. RCPT-LABREQUEST-9). Further receipts use -P2, -P3, …
     * (partial payments or additional installments). Caller should wrap in a DB transaction with row locks
     * when duplicate parallel submits are possible.
     */
    private function allocateNextPaymentReceiptReference(
        string $sourceType,
        int|string $sourceId,
        string $baseRef
    ): string {
        return DB::transaction(function () use ($sourceType, $sourceId, $baseRef) {
            $receipts = AccountingTransaction::query()
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->where('status', 'posted')
                ->where(function ($q) use ($baseRef) {
                    $q->where('reference', $baseRef)
                        ->orWhere('reference', 'like', $baseRef . '-P%');
                })
                ->lockForUpdate()
                ->get();

            $activeCount = $receipts->filter(
                fn ($tx) => ! $this->isPaymentReceiptVoided((string) ($tx->reference ?? ''))
            )->count();

            if ($activeCount === 0) {
                $baseRowExists = $receipts->contains(fn ($tx) => ($tx->reference ?? '') === $baseRef);
                if (! $baseRowExists) {
                    return $baseRef;
                }

                $maxSuffix = 1;
                foreach ($receipts as $tx) {
                    $ref = (string) ($tx->reference ?? '');
                    if (preg_match('/-P(\d+)$/', $ref, $m)) {
                        $maxSuffix = max($maxSuffix, (int) $m[1]);
                    }
                }

                return $baseRef . '-P' . ($maxSuffix + 1);
            }

            return $baseRef . '-P' . ($activeCount + 1);
        });
    }

    /**
     * Whether this posted REV row is already reversed (legacy VOID-{ref} or VOID-{ref}-T{id}).
     */
    private function isRevenueTransactionVoided(AccountingTransaction $revenueTx): bool
    {
        $ref = (string) ($revenueTx->reference ?? '');
        if ($ref === '') {
            return false;
        }

        if (AccountingTransaction::query()
            ->where('reference', 'VOID-' . $ref . '-T' . $revenueTx->id)
            ->where('status', 'posted')
            ->exists()) {
            return true;
        }

        $legacyVoid = AccountingTransaction::query()
            ->where('reference', 'VOID-' . $ref)
            ->where('status', 'posted')
            ->orderByDesc('id')
            ->first();

        return $legacyVoid && (int) $legacyVoid->id > (int) $revenueTx->id;
    }

    private function isPaymentReceiptVoided(string $receiptReference): bool
    {
        if ($receiptReference === '') {
            return false;
        }

        return AccountingTransaction::query()
            ->where('reference', 'VOID-' . $receiptReference)
            ->where('status', 'posted')
            ->exists();
    }

    /**
     * Keep ledger (cash, AR, revenue) aligned when an appointment payment status changes.
     */
    public function syncAppointmentBilling(
        Appointment $appointment,
        string $oldPaymentStatus,
        float $oldAmountPaid = 0,
        ?int $oldFinancialAccountId = null,
        float $oldConsultationFee = 0
    ): void {
        $status = $appointment->payment_status;
        $sourceType = Appointment::class;
        $sourceId = $appointment->id;
        $gross = max(0, (float) $appointment->consultation_fee);
        $discount = max(0, (float) ($appointment->discount ?? 0));
        $paid = max(0, (float) ($appointment->amount_paid ?? 0));
        $prefix = "Appointment #{$sourceId}";
        $when = $appointment->appointment_date ?? now();

        DB::transaction(function () use (
            $appointment,
            $status,
            $sourceType,
            $sourceId,
            $gross,
            $discount,
            $paid,
            $prefix,
            $when,
            $oldPaymentStatus,
            $oldAmountPaid,
            $oldFinancialAccountId,
            $oldConsultationFee
        ) {
            $feeChanged = abs($gross - (float) $oldConsultationFee) > 0.01;
            $paidAmountChanged = abs($paid - (float) $oldAmountPaid) > 0.01;
            // Free (or zero fee with no payment): reverse all revenue and cash receipts
            if ($status === 'Free' || ($gross < 0.01 && $paid < 0.01)) {
                $this->reversePostedServiceBilling($sourceType, $sourceId, now(), $prefix);
                $this->recalculateServiceBillingAccounts($sourceType, $sourceId, $oldFinancialAccountId, $appointment->financial_account_id);

                return;
            }

            // Unpaid: recognize revenue → AR; no cash (reverse any prior receipts)
            if ($status === 'Unpaid') {
                $this->reversePaymentReceiptsOnly($sourceType, $sourceId, now(), $prefix);

                if ($gross > 0.01) {
                    $this->syncRevenueRecognitionToGross(
                        $sourceType,
                        $sourceId,
                        $gross,
                        $discount,
                        $when,
                        "{$prefix} Revenue"
                    );
                } else {
                    $this->reverseRevenueRecognitionOnly($sourceType, $sourceId, now(), $prefix);
                }

                $this->recalculateServiceBillingAccounts($sourceType, $sourceId, $oldFinancialAccountId, null);

                return;
            }

            // Paid / Partial: revenue + cash receipts
            if (in_array($status, ['Paid', 'Partial'], true)) {
                if ($gross > 0.01) {
                    $this->syncRevenueRecognitionToGross(
                        $sourceType,
                        $sourceId,
                        $gross,
                        $discount,
                        $when,
                        "{$prefix} Revenue"
                    );
                }

                if ($paid > 0.01 && $appointment->financial_account_id) {
                    $cashAccount = FinancialAccount::find($appointment->financial_account_id);
                    if ($cashAccount) {
                        $targetAccountId = (int) $appointment->financial_account_id;
                        $accountChanged = $oldFinancialAccountId
                            && (int) $oldFinancialAccountId !== $targetAccountId;
                        $receiptsOnWrongAccount = ! $this->activeReceiptsDebitCashAccount(
                            $sourceType,
                            $sourceId,
                            $targetAccountId
                        ) && $this->getNetPostedReceiptTotal($sourceType, $sourceId) > 0.01;
                        $mustRepostReceipts = $accountChanged
                            || $receiptsOnWrongAccount
                            || $feeChanged
                            || $paidAmountChanged;

                        if ($mustRepostReceipts) {
                            $this->reversePaymentReceiptsOnly($sourceType, $sourceId, now(), $prefix);
                            $this->recordPaymentReceipt(
                                cashAccount: $cashAccount,
                                sourceType: $sourceType,
                                sourceId: $sourceId,
                                amount: $paid,
                                transactionDate: $when,
                                description: "{$prefix} Payment"
                            );
                        } else {
                            $this->syncPaymentReceiptsToTargetAmount(
                                $cashAccount,
                                $sourceType,
                                $sourceId,
                                $paid,
                                $when,
                                $prefix
                            );
                        }
                    }
                } else {
                    $this->reversePaymentReceiptsOnly($sourceType, $sourceId, now(), $prefix);
                }

                $this->recalculateServiceBillingAccounts(
                    $sourceType,
                    $sourceId,
                    $oldFinancialAccountId,
                    $appointment->financial_account_id
                );
            }
        });
    }

    /**
     * Reverse all posted payment receipts (RCPT-*) and revenue recognition (REV-*) for a service.
     * Used when payment status changes to Free/Unpaid or a paid service is voided.
     */
    public function reversePostedServiceBilling(
        string $sourceType,
        int|string $sourceId,
        $transactionDate = null,
        ?string $descriptionPrefix = null
    ): void {
        $prefix = $descriptionPrefix ?? (class_basename($sourceType) . ' #' . $sourceId);

        $receipts = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'RCPT-%')
            ->orderBy('id')
            ->get();

        foreach ($receipts as $receipt) {
            $voidRef = 'VOID-' . $receipt->reference;
            if (AccountingTransaction::where('reference', $voidRef)->where('status', 'posted')->exists()) {
                continue;
            }

            $cashLine = $receipt->lines()->where('debit', '>', 0)->first();
            if (!$cashLine || !$cashLine->account) {
                continue;
            }

            $amount = (float) $cashLine->debit;
            if ($amount <= 0.0001) {
                continue;
            }

            $this->recordPaymentRefundAdjustment(
                cashAccount: $cashLine->account,
                sourceType: $sourceType,
                sourceId: $sourceId,
                amount: $amount,
                transactionDate: $transactionDate ?? $receipt->transaction_date,
                description: "{$prefix} — payment reversed",
                reference: $voidRef
            );
        }

        $this->reverseAllActiveRevenueRecognition($sourceType, $sourceId, $transactionDate, $prefix);
    }

    /**
     * Reverse posted RCPT-* journals only (leave REV / AR revenue recognition in place).
     */
    public function reversePaymentReceiptsOnly(
        string $sourceType,
        int|string $sourceId,
        $transactionDate = null,
        ?string $descriptionPrefix = null
    ): void {
        $prefix = $descriptionPrefix ?? (class_basename($sourceType) . ' #' . $sourceId);

        $receipts = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'RCPT-%')
            ->orderBy('id')
            ->get();

        foreach ($receipts as $receipt) {
            $voidRef = 'VOID-' . $receipt->reference;
            if (AccountingTransaction::where('reference', $voidRef)->where('status', 'posted')->exists()) {
                continue;
            }

            $cashLine = $receipt->lines()->where('debit', '>', 0)->first();
            if (!$cashLine || !$cashLine->account) {
                continue;
            }

            $amount = (float) $cashLine->debit;
            if ($amount <= 0.0001) {
                continue;
            }

            $this->recordPaymentRefundAdjustment(
                cashAccount: $cashLine->account,
                sourceType: $sourceType,
                sourceId: $sourceId,
                amount: $amount,
                transactionDate: $transactionDate ?? $receipt->transaction_date,
                description: "{$prefix} — payment reversed",
                reference: $voidRef
            );
        }
    }

    /**
     * Reverse posted REV-* journal only (e.g. appointment changed to Free).
     */
    public function reverseRevenueRecognitionOnly(
        string $sourceType,
        int|string $sourceId,
        $transactionDate = null,
        ?string $descriptionPrefix = null
    ): void {
        $prefix = $descriptionPrefix ?? (class_basename($sourceType) . ' #' . $sourceId);
        $this->reverseAllActiveRevenueRecognition($sourceType, $sourceId, $transactionDate, $prefix);
    }

    /**
     * Void every active REV-* for a source (handles re-posted revenue after fee changes).
     */
    private function reverseAllActiveRevenueRecognition(
        string $sourceType,
        int|string $sourceId,
        $transactionDate = null,
        ?string $descriptionPrefix = null
    ): void {
        $prefix = $descriptionPrefix ?? (class_basename($sourceType) . ' #' . $sourceId);

        $revenueTxs = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'REV-%')
            ->where('reference', 'not like', 'VOID-%')
            ->orderBy('id')
            ->get();

        $accountingService = app(DoubleEntryAccountingService::class);

        foreach ($revenueTxs as $revenueTx) {
            $ref = (string) ($revenueTx->reference ?? '');
            if ($ref === '' || str_starts_with($ref, 'VOID-')) {
                continue;
            }

            if ($this->isRevenueTransactionVoided($revenueTx)) {
                continue;
            }

            $voidRevRef = 'VOID-' . $ref . '-T' . $revenueTx->id;

            $entries = [];
            foreach ($revenueTx->lines()->with('account')->get() as $line) {
                $debit = (float) $line->credit;
                $credit = (float) $line->debit;
                if ($debit <= 0.0001 && $credit <= 0.0001) {
                    continue;
                }
                $entries[] = [
                    'account_id' => $line->account_id,
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => "{$prefix} — revenue reversed",
                ];
            }

            if (empty($entries)) {
                continue;
            }

            $accountingService->createJournalEntry(
                $entries,
                "{$prefix} — revenue reversal",
                $voidRevRef,
                $sourceType,
                $sourceId,
                $transactionDate ?? $revenueTx->transaction_date
            );
        }
    }

    /**
     * Post or void receipts so net cash collected for this source equals $targetPaid.
     */
    public function syncPaymentReceiptsToTargetAmount(
        FinancialAccount $cashAccount,
        string $sourceType,
        int|string $sourceId,
        float $targetPaid,
        $transactionDate = null,
        ?string $descriptionPrefix = null
    ): void {
        $prefix = $descriptionPrefix ?? (class_basename($sourceType) . ' #' . $sourceId);
        $current = $this->getNetPostedReceiptTotal($sourceType, $sourceId);
        $delta = round($targetPaid - $current, 2);

        if ($delta > 0.01) {
            $this->recordPaymentReceipt(
                cashAccount: $cashAccount,
                sourceType: $sourceType,
                sourceId: $sourceId,
                amount: $delta,
                transactionDate: $transactionDate,
                description: "{$prefix} Payment"
            );

            return;
        }

        if ($delta < -0.01) {
            $this->reversePaymentReceiptsOnly($sourceType, $sourceId, $transactionDate, $prefix);
            if ($targetPaid > 0.01) {
                $this->recordPaymentReceipt(
                    cashAccount: $cashAccount,
                    sourceType: $sourceType,
                    sourceId: $sourceId,
                    amount: $targetPaid,
                    transactionDate: $transactionDate,
                    description: "{$prefix} Payment"
                );
            }
        }
    }

    /**
     * True when every active RCPT for this source debits the expected cash account
     * (or there are no active receipts).
     */
    private function activeReceiptsDebitCashAccount(
        string $sourceType,
        int|string $sourceId,
        int $expectedCashAccountId
    ): bool {
        $voidedRefs = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'VOID-RCPT-%')
            ->pluck('reference')
            ->map(fn (string $ref) => substr($ref, 5))
            ->flip()
            ->all();

        $receipts = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'RCPT-%')
            ->with('lines')
            ->get();

        $activeCount = 0;
        foreach ($receipts as $receipt) {
            $ref = $receipt->reference ?? '';
            if ($ref !== '' && isset($voidedRefs[$ref])) {
                continue;
            }

            $activeCount++;
            $cashLine = $receipt->lines->first(fn ($line) => (float) $line->debit > 0.01);
            if (! $cashLine || (int) $cashLine->account_id !== $expectedCashAccountId) {
                return false;
            }
        }

        return true;
    }

    private function getNetPostedReceiptTotal(string $sourceType, int|string $sourceId): float
    {
        $voidedRefs = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'VOID-RCPT-%')
            ->pluck('reference')
            ->map(fn (string $ref) => substr($ref, 5))
            ->flip()
            ->all();

        $total = 0.0;
        $receipts = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'RCPT-%')
            ->get();

        foreach ($receipts as $receipt) {
            $ref = $receipt->reference ?? '';
            if ($ref !== '' && isset($voidedRefs[$ref])) {
                continue;
            }
            $total += (float) $receipt->total_amount;
        }

        return $total;
    }

    private function recalculateServiceBillingAccounts(
        string $sourceType,
        int|string $sourceId,
        ?int $oldCashAccountId = null,
        ?int $newCashAccountId = null
    ): void {
        $accountIds = AccountingTransactionLine::query()
            ->whereHas('transaction', function ($q) use ($sourceType, $sourceId) {
                $q->where('source_type', $sourceType)
                    ->where('source_id', $sourceId)
                    ->where('status', 'posted');
            })
            ->pluck('account_id')
            ->unique();

        if ($oldCashAccountId) {
            $accountIds->push($oldCashAccountId);
        }
        if ($newCashAccountId) {
            $accountIds->push($newCashAccountId);
        }

        $ar = FinancialAccount::whereIn('account_name', ['Account Receivable', 'Accounts Receivable', 'Accounts Receivables'])
            ->where('status', 'active')
            ->first();
        if ($ar) {
            $accountIds->push($ar->id);
        }

        try {
            $revenueAccount = $this->getRevenueAccountForSource($sourceType);
            $accountIds->push($revenueAccount->id);
        } catch (\Throwable $e) {
            // ignore if revenue account cannot be resolved
        }

        foreach ($accountIds->unique() as $accountId) {
            $account = FinancialAccount::find($accountId);
            if ($account) {
                $account->recalculateBalance();
            }
        }
    }

    public function recordPaymentRefundAdjustment(
        FinancialAccount $cashAccount,
        string $sourceType,
        int|string $sourceId,
        float $amount,
        $transactionDate = null,
        ?string $description = null,
        ?string $reference = null
    ): ?AccountingTransaction {
        $amount = max(0, (float) $amount);
        if ($amount <= 0.0001) {
            return null;
        }

        if ($reference) {
            $existing = AccountingTransaction::where('reference', $reference)
                ->where('status', 'posted')
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $accountsReceivable = $this->getOrCreateAccountsReceivableAccount($cashAccount);

        // Reverse part of previously recognized receipt:
        // Dr Accounts Receivable, Cr Cash/Bank
        $entries = [
            [
                'account_id' => $accountsReceivable->id,
                'debit' => $amount,
                'credit' => 0,
                'description' => $description ?? 'Accounts Receivable Refund Adjustment',
            ],
            [
                'account_id' => $cashAccount->id,
                'debit' => 0,
                'credit' => $amount,
                'description' => $description ?? 'Cash Refund Adjustment',
            ],
        ];

        $accountingService = app(DoubleEntryAccountingService::class);

        return $accountingService->createJournalEntry(
            $entries,
            $description ?? 'Payment Refund Adjustment',
            $reference ?? $this->makeReference('RFND', $sourceType, $sourceId),
            $sourceType,
            $sourceId,
            $transactionDate
        );
    }

    public function applyDiscountAdjustmentIfNeeded(
        string $sourceType,
        int|string $sourceId,
        float $discountAmount,
        $transactionDate = null,
        ?string $description = null
    ): ?AccountingTransaction {
        $discountAmount = max(0, (float) $discountAmount);
        if ($discountAmount <= 0.0001) {
            return null;
        }

        $existingAdjustment = AccountingTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('reference', $this->makeReference('DISC', $sourceType, $sourceId))
            ->orderBy('id', 'desc')
            ->first();

        if ($existingAdjustment) {
            return $existingAdjustment;
        }

        $salesDiscountAccount = $this->getOrCreateSalesDiscountAccount(
            $this->getRevenueAccountForSource($sourceType)
        );
        $accountsReceivable = $this->getOrCreateAccountsReceivableAccount($salesDiscountAccount);

        $existingDiscount = AccountingTransactionLine::whereHas('transaction', function($query) use ($sourceType, $sourceId) {
                $query->where('source_type', $sourceType)
                    ->where('source_id', $sourceId)
                    ->where('reference', 'like', 'REV-%')
                    ->where('status', 'posted');
            })
            ->where('account_id', $salesDiscountAccount->id)
            ->sum('debit');

        $difference = $discountAmount - (float) $existingDiscount;
        if ($difference <= 0.0001) {
            return null;
        }

        $entries = [
            [
                'account_id' => $salesDiscountAccount->id,
                'debit' => $difference,
                'credit' => 0,
                'description' => $description ?? 'Sales Discount Adjustment',
            ],
            [
                'account_id' => $accountsReceivable->id,
                'debit' => 0,
                'credit' => $difference,
                'description' => $description ?? 'Accounts Receivable Adjustment',
            ],
        ];

        $accountingService = app(DoubleEntryAccountingService::class);

        return $accountingService->createJournalEntry(
            $entries,
            $description ?? 'Sales Discount Adjustment',
            $this->makeReference('DISC', $sourceType, $sourceId),
            $sourceType,
            $sourceId,
            $transactionDate
        );
    }

    /**
     * Align posted REV-* with the current gross fee (e.g. after doctor change).
     * Voids and re-posts when the recognized amount no longer matches.
     */
    public function syncRevenueRecognitionToGross(
        string $sourceType,
        int|string $sourceId,
        float $grossAmount,
        float $discountAmount,
        $transactionDate = null,
        ?string $description = null
    ): void {
        $grossAmount = max(0, (float) $grossAmount);
        $discountAmount = max(0, min((float) $discountAmount, $grossAmount));

        if ($grossAmount < 0.01) {
            $this->reverseRevenueRecognitionOnly($sourceType, $sourceId, $transactionDate, $description);

            return;
        }

        $postedGross = $this->getPostedRevenueGross($sourceType, $sourceId);

        if ($postedGross !== null && abs($postedGross - $grossAmount) < 0.01) {
            $this->syncRevenueRecognitionToCurrentDiscount($sourceType, $sourceId, $grossAmount, $discountAmount);

            return;
        }

        if ($postedGross !== null) {
            $this->reverseRevenueRecognitionOnly($sourceType, $sourceId, $transactionDate, $description);
        }

        $this->recordRevenueRecognitionIfMissing(
            $sourceType,
            $sourceId,
            $grossAmount,
            $discountAmount,
            $transactionDate,
            $description
        );
    }

    private function getPostedRevenueGross(string $sourceType, int|string $sourceId): ?float
    {
        $receipts = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'REV-%')
            ->where('reference', 'not like', 'VOID-%')
            ->orderByDesc('id')
            ->get();

        foreach ($receipts as $tx) {
            $ref = (string) ($tx->reference ?? '');
            if ($ref === '' || str_starts_with($ref, 'VOID-')) {
                continue;
            }
            if ($this->isRevenueTransactionVoided($tx)) {
                continue;
            }

            $revenueLine = $tx->lines()->where('credit', '>', 0)->orderByDesc('credit')->first();
            if ($revenueLine) {
                return (float) $revenueLine->credit;
            }
        }

        return null;
    }

    public function syncRevenueRecognitionToCurrentDiscount(
        string $sourceType,
        int|string $sourceId,
        float $grossAmount,
        float $discountAmount
    ): void {
        $grossAmount = max(0, (float) $grossAmount);
        $discountAmount = max(0, min((float) $discountAmount, $grossAmount));
        $netAmount = max(0, $grossAmount - $discountAmount);

        $revenueTransaction = AccountingTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('reference', 'like', 'REV-%')
            ->where('status', 'posted')
            ->orderBy('id', 'desc')
            ->first();

        if (!$revenueTransaction) {
            return;
        }

        $lines = $revenueTransaction->lines()->with('account')->get();
        $revenueLine = $lines->where('credit', '>', 0)->sortByDesc('credit')->first();
        $debitLine = $lines->first(function ($line) {
            $name = strtolower((string) ($line->account->account_name ?? ''));
            $type = strtolower((string) ($line->account->account_type ?? ''));

            return str_contains($name, 'receivable')
                || str_contains($type, 'receivable')
                || str_contains($type, 'bank')
                || str_contains($type, 'cash')
                || str_contains($name, 'cash')
                || str_contains($name, 'bank');
        });

        if (! $revenueLine || ! $debitLine) {
            return;
        }

        $salesDiscountAccount = FinancialAccount::whereIn('account_name', ['Sales Discount', 'Sales Discounts'])
            ->where('status', 'active')
            ->first();

        $discountLine = $lines->first(function ($line) use ($salesDiscountAccount) {
            if ($salesDiscountAccount && (int) $line->account_id === (int) $salesDiscountAccount->id) {
                return true;
            }
            $name = strtolower((string) ($line->account->account_name ?? ''));
            return str_contains($name, 'sales discount');
        });

        $revenueLine->update(['credit' => $grossAmount, 'debit' => 0]);
        $debitLine->update(['debit' => $netAmount, 'credit' => 0]);

        if ($discountAmount > 0.0001) {
            if ($discountLine) {
                $discountLine->update(['debit' => $discountAmount, 'credit' => 0]);
            } elseif ($salesDiscountAccount) {
                $revenueTransaction->lines()->create([
                    'account_id' => $salesDiscountAccount->id,
                    'debit' => $discountAmount,
                    'credit' => 0,
                    'description' => "Discount adjustment for source #{$sourceId}",
                ]);
            }
        } elseif ($discountLine) {
            $discountLine->delete();
        }

        $discountAdjustments = AccountingTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('reference', 'like', 'DISC-%')
            ->get();

        foreach ($discountAdjustments as $adjustment) {
            $adjustment->lines()->delete();
            $adjustment->delete();
        }

        $revenueTransaction->update(['total_amount' => $grossAmount]);

        $accountIds = $revenueTransaction->lines()->pluck('account_id')->filter()->unique();
        foreach ($accountIds as $accountId) {
            $account = FinancialAccount::find($accountId);
            if ($account) {
                $account->recalculateBalance();
            }
        }

        $this->mirrorTransactionJournalEntry($revenueTransaction->fresh(['lines']), 'revenue');
    }

    /**
     * Keep journal_entries UI in sync after accounting transaction line edits.
     */
    public function mirrorTransactionJournalEntry(AccountingTransaction $transaction, ?string $linkType = null): void
    {
        $transaction->loadMissing('lines');

        if ($transaction->lines->count() < 2) {
            return;
        }

        $entries = $transaction->lines->map(fn ($line) => [
            'account_id' => $line->account_id,
            'debit' => (float) $line->debit,
            'credit' => (float) $line->credit,
            'description' => $line->description,
        ])->all();

        $journalService = app(ServiceJournalEntryService::class);
        $resolvedLinkType = $linkType ?? app(ServiceAccountingLinkService::class)->inferLinkTypePublic($transaction->reference ?? '');

        if ($transaction->journal_entry_id) {
            $journalService->createFromDoubleEntry(
                $entries,
                $transaction->description ?? 'Automated entry',
                $transaction->reference,
                $transaction->transaction_date,
                $transaction,
                $resolvedLinkType,
                (int) $transaction->journal_entry_id
            );

            return;
        }

        $journalService->mirrorExistingTransaction($transaction);
    }

    /**
     * After in-place payment receipt edits, refresh the RCPT journal entry and service link.
     */
    public function syncEditedPaymentReceipt(
        string $sourceType,
        int|string $sourceId,
        AccountingTransaction $receiptTransaction
    ): void {
        $this->mirrorTransactionJournalEntry($receiptTransaction->fresh(['lines']), 'receipt');

        $fresh = $receiptTransaction->fresh();
        if ($fresh->journal_entry_id) {
            app(ServiceAccountingLinkService::class)->attachJournalEntryToSource(
                $sourceType,
                $sourceId,
                (int) $fresh->journal_entry_id,
                'receipt'
            );
        }
    }

    /**
     * Align posted RCPT with amount_paid on the service row.
     * Updates the primary receipt in place instead of stacking RFND adjustments when discount changes.
     */
    public function syncPaymentReceiptToPaidAmount(
        FinancialAccount $cashAccount,
        string $sourceType,
        int|string $sourceId,
        float $desiredPaid,
        $transactionDate = null,
        ?string $description = null
    ): void {
        $desiredPaid = max(0, (float) $desiredPaid);
        $description ??= class_basename($sourceType) . " #{$sourceId} Payment";

        $receipts = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'RCPT-%')
            ->orderBy('id')
            ->get()
            ->filter(fn ($tx) => ! $this->isPaymentReceiptVoided((string) ($tx->reference ?? '')));

        $this->removePostedRefundAdjustments($sourceType, $sourceId);

        if ($receipts->isEmpty()) {
            if ($desiredPaid > 0.0001) {
                $this->recordPaymentReceipt(
                    cashAccount: $cashAccount,
                    sourceType: $sourceType,
                    sourceId: $sourceId,
                    amount: $desiredPaid,
                    transactionDate: $transactionDate ?? now(),
                    description: $description
                );
            }

            $this->normalizeReceiptCashAccountLines($sourceType, $sourceId, $cashAccount);

            return;
        }

        if ($receipts->count() === 1) {
            $receipt = $receipts->first();
            if ($desiredPaid > 0.0001 && abs((float) $receipt->total_amount - $desiredPaid) > 0.01) {
                $this->updateReceiptTransactionAmount($receipt, $cashAccount, $desiredPaid, $description);
            }

            $this->normalizeReceiptCashAccountLines($sourceType, $sourceId, $cashAccount);
            $this->syncEditedPaymentReceipt($sourceType, $sourceId, $receipt->fresh(['lines']));

            return;
        }

        $postedTotal = (float) $receipts->sum(fn ($tx) => (float) $tx->total_amount);
        $delta = $desiredPaid - $postedTotal;

        if ($delta > 0.01) {
            $this->recordPaymentReceipt(
                cashAccount: $cashAccount,
                sourceType: $sourceType,
                sourceId: $sourceId,
                amount: $delta,
                transactionDate: $transactionDate ?? now(),
                description: $description
            );
        } elseif ($delta < -0.01) {
            $latest = $receipts->sortByDesc('id')->first();
            $newAmount = max(0, (float) $latest->total_amount + $delta);
            if ($newAmount > 0.0001) {
                $this->updateReceiptTransactionAmount($latest, $cashAccount, $newAmount, $description);
                $this->syncEditedPaymentReceipt($sourceType, $sourceId, $latest->fresh(['lines']));
            }
        }

        $this->normalizeReceiptCashAccountLines($sourceType, $sourceId, $cashAccount);
    }

    private function removePostedRefundAdjustments(string $sourceType, int|string $sourceId): void
    {
        $refunds = AccountingTransaction::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'RFND-%')
            ->where('reference', 'not like', 'VOID-%')
            ->get();

        foreach ($refunds as $tx) {
            $this->deletePostedAccountingTransaction($tx);
        }
    }

    public function deletePostedAccountingTransaction(AccountingTransaction $tx): void
    {
        $accountIds = $tx->lines()->pluck('account_id')->filter()->unique();
        $journalEntryId = $tx->journal_entry_id;

        $tx->lines()->delete();
        $tx->delete();

        if ($journalEntryId) {
            app(ServiceJournalEntryService::class)->deleteJournalEntry((int) $journalEntryId);
        }

        foreach ($accountIds as $accountId) {
            $account = FinancialAccount::find((int) $accountId);
            if ($account) {
                $account->recalculateBalance();
            }
        }
    }

    private function updateReceiptTransactionAmount(
        AccountingTransaction $receipt,
        FinancialAccount $cashAccount,
        float $amount,
        ?string $description = null
    ): void {
        $amount = max(0, (float) $amount);
        $receipt->loadMissing(['lines.account']);
        $accountsReceivable = $this->getOrCreateAccountsReceivableAccount($cashAccount);

        $cashLine = $receipt->lines->first(function ($line) {
            $type = strtolower((string) ($line->account->account_type ?? ''));
            $name = strtolower((string) ($line->account->account_name ?? ''));

            return str_contains($type, 'bank')
                || str_contains($type, 'cash')
                || str_contains($name, 'reception');
        });
        $arLine = $receipt->lines->first(function ($line) use ($accountsReceivable) {
            if ((int) $line->account_id === (int) $accountsReceivable->id) {
                return true;
            }
            $name = strtolower((string) ($line->account->account_name ?? ''));

            return str_contains($name, 'receivable');
        });

        if (! $cashLine || ! $arLine) {
            return;
        }

        $affectedAccountIds = $receipt->lines->pluck('account_id')->filter()->unique();

        $cashLine->update([
            'account_id' => $cashAccount->id,
            'debit' => $amount,
            'credit' => 0,
        ]);
        $arLine->update([
            'debit' => 0,
            'credit' => $amount,
        ]);
        $receipt->update([
            'total_amount' => $amount,
            'description' => $description ?? $receipt->description,
        ]);

        $affectedAccountIds = $affectedAccountIds->push($cashAccount->id)->unique();
        foreach ($affectedAccountIds as $accountId) {
            $account = FinancialAccount::find((int) $accountId);
            if ($account) {
                $account->recalculateBalance();
            }
        }
    }

    private function normalizeReceiptCashAccountLines(
        string $sourceType,
        int|string $sourceId,
        FinancialAccount $cashAccount
    ): void {
        $cashLineQuery = AccountingTransactionLine::query()
            ->whereHas('transaction', function ($query) use ($sourceType, $sourceId) {
                $query->where('source_type', $sourceType)
                    ->where('source_id', $sourceId)
                    ->where('status', 'posted')
                    ->where(function ($sub) {
                        $sub->where('reference', 'like', 'RCPT-%')
                            ->orWhere('reference', 'like', 'RFND-%');
                    });
            })
            ->whereHas('account', function ($query) {
                $query->where('account_type', 'Bank and Cash');
            });

        $oldCashAccountIds = $cashLineQuery->pluck('account_id')->unique()->filter();
        $cashLineQuery->update(['account_id' => $cashAccount->id]);

        $affectedAccountIds = $oldCashAccountIds->push($cashAccount->id)->unique()->values();
        foreach ($affectedAccountIds as $affectedId) {
            $affected = FinancialAccount::find((int) $affectedId);
            if ($affected) {
                $affected->recalculateBalance();
            }
        }
    }

    private function findRevenueRecognitionEntry(string $sourceType, int|string $sourceId): ?AccountingTransaction
    {
        $transactions = AccountingTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->where('reference', 'like', 'REV-%')
            ->where('reference', 'not like', 'VOID-%')
            ->orderByDesc('id')
            ->get();

        foreach ($transactions as $tx) {
            $ref = (string) ($tx->reference ?? '');
            if ($ref === '') {
                continue;
            }
            if ($this->isRevenueTransactionVoided($tx)) {
                continue;
            }

            return $tx;
        }

        return null;
    }

    /**
     * Resolve revenue account using the same chart-of-accounts mapping as sales posting.
     */
    public function resolveRevenueAccountForSource(string $sourceType): FinancialAccount
    {
        if ($sourceType === \App\Models\PharmacyReturn::class) {
            $sourceType = \App\Models\PharmacySale::class;
        }

        return $this->getRevenueAccountForSource($sourceType);
    }

    public function resolveAccountsReceivableAccount(?FinancialAccount $referenceAccount = null): FinancialAccount
    {
        $referenceAccount ??= $this->resolveRevenueAccountForSource(\App\Models\PharmacySale::class);

        return $this->getOrCreateAccountsReceivableAccount($referenceAccount);
    }

    public function resolveSalesDiscountAccount(FinancialAccount $referenceAccount): FinancialAccount
    {
        return $this->getOrCreateSalesDiscountAccount($referenceAccount);
    }

    private function getRevenueAccountForSource(string $sourceType): FinancialAccount
    {
        $mapping = [
            'App\\Models\\PharmacySale' => 'Pharmacy Sales Income',
            'App\\Models\\PharmacyInvoice' => 'Pharmacy Sales Income',
            'App\\Models\\Prescription' => 'Pharmacy Sales Income',
            'App\\Models\\LabRequest' => 'Laboratory Income',
            'App\\Models\\RadiologyRequest' => 'Radiology Income',
            'App\\Models\\Appointment' => 'Appointment Income',
            'App\\Models\\Admission' => 'Admission Income',
            'App\\Models\\EmergencyBilling' => 'Emergency Income',
            'App\\Models\\Surgery' => 'Surgery Income',
            'App\\Models\\TransplantServiceRecord' => 'Services Transplant Hair Income',
            'App\\Models\\TransplantAppointment' => 'Services Transplant Hair Income',
            'App\\Models\\Invoice' => 'Other Service Income',
        ];

        $accountName = $mapping[$sourceType] ?? 'Other Service Income';

        $account = FinancialAccount::where('account_name', $accountName)->first();

        if (!$account) {
            $account = $this->firstOrCreateAccountByName($accountName, [
                'account_type' => 'Revenue',
                'account_category' => 'Income',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => 'USD',
                'status' => 'active',
                'description' => 'Auto-created revenue account',
                'created_by' => auth()->id(),
            ]);
        }

        if ($account->status !== 'active' || $account->account_category !== 'Income') {
            $account->update([
                'account_type' => 'Revenue',
                'account_category' => 'Income',
                'status' => 'active',
            ]);
        }

        return $account;
    }

    private function getOrCreateSalesDiscountAccount(FinancialAccount $referenceAccount): FinancialAccount
    {
        $account = FinancialAccount::whereIn('account_name', ['Sales Discount', 'Sales Discounts'])
            ->first();

        if (!$account) {
            $account = $this->firstOrCreateAccountByName('Sales Discount', [
                'account_type' => 'Contra Revenue',
                'account_category' => 'Income',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => $referenceAccount->currency ?? 'USD',
                'status' => 'active',
                'description' => 'Contra-revenue account for sales discounts',
                'created_by' => auth()->id(),
            ]);
        }

        if ($account->status !== 'active' || $account->account_category !== 'Income') {
            $account->update([
                'account_type' => 'Contra Revenue',
                'account_category' => 'Income',
                'status' => 'active',
            ]);
        }

        return $account;
    }

    private function getOrCreateAccountsReceivableAccount(FinancialAccount $referenceAccount): FinancialAccount
    {
        $account = FinancialAccount::whereIn('account_name', ['Account Receivable', 'Accounts Receivable', 'Accounts Receivables'])
            ->first();

        if (!$account) {
            $account = $this->firstOrCreateAccountByName('Account Receivable', [
                'account_type' => 'Accounts Receivable',
                'account_category' => 'Asset',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => $referenceAccount->currency ?? 'USD',
                'status' => 'active',
                'description' => 'Auto-created Accounts Receivable account',
                'created_by' => auth()->id(),
            ]);
        }

        if ($account->status !== 'active' || $account->account_category !== 'Asset') {
            $account->update([
                'account_type' => 'Accounts Receivable',
                'account_category' => 'Asset',
                'status' => 'active',
            ]);
        }

        return $account;
    }

    private function makeReference(string $prefix, string $sourceType, int|string $sourceId): string
    {
        $short = strtoupper(preg_replace('/[^A-Za-z]/', '', class_basename($sourceType)));
        $short = $short !== '' ? $short : 'SRC';

        return "{$prefix}-{$short}-{$sourceId}";
    }

    private function firstOrCreateAccountByName(string $accountName, array $defaults): FinancialAccount
    {
        try {
            return FinancialAccount::firstOrCreate(['account_name' => $accountName], $defaults);
        } catch (QueryException $exception) {
            $errorCode = (int) ($exception->errorInfo[1] ?? 0);
            if ($errorCode === 1062) {
                $existing = FinancialAccount::where('account_name', $accountName)->first();
                if ($existing) {
                    return $existing;
                }
            }

            throw $exception;
        }
    }
}

