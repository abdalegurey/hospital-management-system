<?php

namespace App\Services;

use App\Models\AccountingTransaction;
use App\Models\FinancialTransaction;
use App\Models\PharmacyInvoice;
use App\Models\PharmacySale;
use App\Models\ServiceAccountingLink;
use App\Services\PharmacySaleAccountingService;
use Illuminate\Support\Facades\Schema;

class ServiceAccountingLinkService
{
    public function recordLink(
        string $sourceType,
        int|string $sourceId,
        AccountingTransaction $transaction,
        ?string $linkType = null
    ): ServiceAccountingLink {
        $linkType = $linkType ?? $this->inferLinkType($transaction->reference ?? '');

        $link = ServiceAccountingLink::firstOrCreate(
            ['accounting_transaction_id' => $transaction->id],
            [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'link_type' => $linkType,
            ]
        );

        if ($transaction->journal_entry_id && ! $link->journal_entry_id) {
            $link->update(['journal_entry_id' => $transaction->journal_entry_id]);
        }

        if ($transaction->journal_entry_id) {
            $this->attachJournalEntryToSource($sourceType, $sourceId, $transaction->journal_entry_id, $linkType);
        }

        return $link;
    }

    public function attachJournalEntryToSource(
        string $sourceType,
        int|string $sourceId,
        int $journalEntryId,
        ?string $linkType = null
    ): void {
        if (! class_exists($sourceType)) {
            return;
        }

        $model = $sourceType::find($sourceId);
        if (! $model) {
            return;
        }

        if (! \Illuminate\Support\Facades\Schema::hasColumn($model->getTable(), 'journal_entry_id')) {
            return;
        }

        // Receipt (cash collected) is the primary journal reference on the service row.
        if ($linkType === 'receipt' || ! $model->journal_entry_id) {
            $model->forceFill(['journal_entry_id' => $journalEntryId])->save();
        }

        $this->propagateMedicineJournalFromPurchase($sourceType, $sourceId, $journalEntryId);
        $this->propagatePharmacyInvoiceJournalFromSale($sourceType, $sourceId, $journalEntryId, $linkType);
    }

    /**
     * Credit pharmacy invoices inherit the revenue journal from their sale line(s).
     */
    protected function propagatePharmacyInvoiceJournalFromSale(
        string $sourceType,
        int|string $sourceId,
        int $journalEntryId,
        ?string $linkType = null
    ): void {
        if ($sourceType !== PharmacySale::class) {
            return;
        }

        if ($linkType !== null && ! in_array($linkType, ['revenue', 'receipt'], true)) {
            return;
        }

        $sale = PharmacySale::find($sourceId);
        if (! $sale?->invoice_id) {
            return;
        }

        $invoice = PharmacyInvoice::find($sale->invoice_id);
        if (! $invoice) {
            return;
        }

        if ($linkType === 'receipt' || empty($invoice->journal_entry_id)) {
            $invoice->attachJournalEntryId($journalEntryId, $linkType === 'receipt');
        }
    }

    /**
     * Backfill / repair journal_entry_id on pharmacy_invoices from linked sale revenue journals.
     */
    public function syncPharmacyInvoiceJournalFromSales(PharmacyInvoice $invoice): bool
    {
        if (! Schema::hasColumn($invoice->getTable(), 'journal_entry_id')) {
            return false;
        }

        $invoice->loadMissing('sales');

        foreach ($invoice->sales as $sale) {
            $revenueTx = AccountingTransaction::query()
                ->where('source_type', PharmacySale::class)
                ->where('source_id', $sale->id)
                ->where('status', 'posted')
                ->where(function ($q) {
                    $q->where('reference', 'like', 'REV-%')
                        ->orWhere('reference', 'like', 'REV_%');
                })
                ->whereNotNull('journal_entry_id')
                ->orderBy('id')
                ->first();

            if ($revenueTx) {
                $this->attachJournalEntryToSource(
                    PharmacyInvoice::class,
                    $invoice->id,
                    (int) $revenueTx->journal_entry_id,
                    'revenue'
                );

                return true;
            }

            if ((float) ($sale->total_amount ?? 0) > 0.009) {
                PharmacySaleAccountingService::syncDoubleEntryAccounting($sale->fresh());

                $revenueTx = AccountingTransaction::query()
                    ->where('source_type', PharmacySale::class)
                    ->where('source_id', $sale->id)
                    ->where('status', 'posted')
                    ->where(function ($q) {
                        $q->where('reference', 'like', 'REV-%')
                            ->orWhere('reference', 'like', 'REV_%');
                    })
                    ->whereNotNull('journal_entry_id')
                    ->orderBy('id')
                    ->first();

                if ($revenueTx) {
                    $this->attachJournalEntryToSource(
                        PharmacyInvoice::class,
                        $invoice->id,
                        (int) $revenueTx->journal_entry_id,
                        'revenue'
                    );

                    return true;
                }
            }
        }

        return false;
    }

    protected function propagateMedicineJournalFromPurchase(string $sourceType, int|string $sourceId, int $journalEntryId): void
    {
        if ($sourceType !== \App\Models\MedicinePurchase::class) {
            return;
        }

        $purchase = \App\Models\MedicinePurchase::find($sourceId);
        if (! $purchase?->medicine_id) {
            return;
        }

        $medicine = \App\Models\Medicine::find($purchase->medicine_id);
        if ($medicine && empty($medicine->journal_entry_id)) {
            $medicine->forceFill(['journal_entry_id' => $journalEntryId])->save();
        }
    }

    public function inferLinkTypePublic(string $reference): string
    {
        return $this->inferLinkType($reference);
    }

    public function linkFinancialTransaction(
        FinancialTransaction $financialTransaction,
        AccountingTransaction $accountingTransaction
    ): void {
        if (! $financialTransaction->accounting_transaction_id) {
            $financialTransaction->update([
                'accounting_transaction_id' => $accountingTransaction->id,
            ]);
        }
    }

    private function inferLinkType(string $reference): string
    {
        $ref = strtoupper($reference);

        if (str_starts_with($ref, 'REV-') || str_starts_with($ref, 'REV_')) {
            return 'revenue';
        }
        if (str_starts_with($ref, 'RCPT-') || str_starts_with($ref, 'RCPT_')) {
            return 'receipt';
        }
        if (str_starts_with($ref, 'DISC-') || str_contains($ref, 'DISCOUNT')) {
            return 'discount';
        }
        if (str_starts_with($ref, 'VOID-')) {
            return 'void';
        }
        if (str_starts_with($ref, 'COGS-') || str_contains($ref, 'COGS')) {
            return 'cogs';
        }

        return 'other';
    }
}
