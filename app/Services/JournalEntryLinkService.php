<?php

namespace App\Services;

use App\Models\AccountingTransaction;
use App\Models\Expense;
use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\PayableInvoice;
use App\Models\PharmacyReturn;
use App\Models\PurchaseReturn;
use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class JournalEntryLinkService
{
    public function attachFromTransaction(Model $model, ?AccountingTransaction $transaction, bool $force = false): void
    {
        if (! $transaction || ! $transaction->journal_entry_id) {
            return;
        }

        if (method_exists($model, 'attachJournalEntryId')) {
            $model->attachJournalEntryId((int) $transaction->journal_entry_id, $force);
        }
    }

    /**
     * Backfill journal_entry_id from posted accounting transactions.
     */
    public function backfillTable(string $modelClass): int
    {
        if (! class_exists($modelClass)) {
            return 0;
        }

        $model = new $modelClass;
        $table = $model->getTable();

        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'journal_entry_id')) {
            return 0;
        }

        $updated = 0;

        AccountingTransaction::query()
            ->where('source_type', $modelClass)
            ->where('status', 'posted')
            ->whereNotNull('journal_entry_id')
            ->orderBy('id')
            ->chunkById(200, function ($transactions) use ($modelClass, &$updated) {
                foreach ($transactions as $transaction) {
                    $record = $modelClass::find($transaction->source_id);
                    if (! $record || ! empty($record->journal_entry_id)) {
                        continue;
                    }

                    $record->forceFill(['journal_entry_id' => $transaction->journal_entry_id])->save();
                    $updated++;
                }
            });

        return $updated;
    }

    public function backfillAll(): array
    {
        return [
            'expenses' => $this->backfillTable(Expense::class),
            'payable_invoices' => $this->backfillTable(PayableInvoice::class),
            'supplier_payments' => $this->backfillTable(SupplierPayment::class),
            'medicine_purchases' => $this->backfillTable(MedicinePurchase::class),
            'purchase_returns' => $this->backfillTable(PurchaseReturn::class),
            'pharmacy_returns' => $this->backfillTable(PharmacyReturn::class),
            'medicines' => $this->backfillMedicinesFromPurchases(),
        ];
    }

    public function backfillMedicinesFromPurchases(): int
    {
        if (! Schema::hasTable('medicines') || ! Schema::hasColumn('medicines', 'journal_entry_id')) {
            return 0;
        }

        $updated = 0;

        MedicinePurchase::query()
            ->whereNotNull('journal_entry_id')
            ->orderByDesc('id')
            ->chunkById(200, function ($purchases) use (&$updated) {
                foreach ($purchases as $purchase) {
                    if (! $purchase->medicine_id) {
                        continue;
                    }

                    $medicine = Medicine::find($purchase->medicine_id);
                    if (! $medicine || ! empty($medicine->journal_entry_id)) {
                        continue;
                    }

                    $medicine->forceFill(['journal_entry_id' => $purchase->journal_entry_id])->save();
                    $updated++;
                }
            });

        return $updated;
    }
}
