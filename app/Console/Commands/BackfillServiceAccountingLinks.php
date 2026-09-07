<?php

namespace App\Console\Commands;

use App\Models\AccountingTransaction;
use App\Models\Admission;
use App\Models\FinancialTransaction;
use App\Models\PharmacySale;
use App\Models\ServiceAccountingLink;
use App\Services\AdmissionBillingService;
use App\Services\JournalEntryLinkService;
use App\Services\PharmacyReturnAccountingService;
use App\Services\PharmacySaleAccountingService;
use App\Services\SalesDiscountAccountingService;
use App\Services\ServiceAccountingLinkService;
use App\Services\ServiceJournalEntryService;
use Illuminate\Console\Command;

class BackfillServiceAccountingLinks extends Command
{
    protected $signature = 'accounting:backfill-service-links';

    protected $description = 'Link existing accounting_transactions to service records (appointments, lab, pharmacy, etc.)';

    public function handle(ServiceAccountingLinkService $linkService): int
    {
        $pharmacySynced = 0;
        PharmacySale::query()
            ->where('total_amount', '>', 0)
            ->orderBy('id')
            ->chunkById(100, function ($sales) use (&$pharmacySynced) {
                foreach ($sales as $sale) {
                    try {
                        PharmacySaleAccountingService::syncDoubleEntryAccounting($sale);
                        $pharmacySynced++;
                    } catch (\Throwable $e) {
                        $this->warn("Pharmacy sale #{$sale->id}: {$e->getMessage()}");
                    }
                }
            });
        $this->info("Synced {$pharmacySynced} pharmacy sale(s) into accounting_transactions.");

        $invoiceLinked = 0;
        \App\Models\PharmacyInvoice::query()
            ->whereNull('journal_entry_id')
            ->orderBy('id')
            ->each(function (\App\Models\PharmacyInvoice $invoice) use ($linkService, &$invoiceLinked) {
                if ($linkService->syncPharmacyInvoiceJournalFromSales($invoice)) {
                    $invoiceLinked++;
                }
            });
        $this->info("Linked journal_entry_id on {$invoiceLinked} pharmacy invoice(s).");

        $orphansRemoved = 0;
        $orphanSaleIds = AccountingTransaction::query()
            ->where('source_type', PharmacySale::class)
            ->where('status', 'posted')
            ->distinct()
            ->pluck('source_id')
            ->filter(fn ($id) => ! PharmacySale::whereKey($id)->exists());

        foreach ($orphanSaleIds as $orphanId) {
            try {
                $count = app(SalesDiscountAccountingService::class)
                    ->deletePostedAccountingTransactionsForSource(PharmacySale::class, $orphanId);
                if ($count > 0) {
                    $orphansRemoved++;
                }
            } catch (\Throwable $e) {
                $this->warn("Orphan pharmacy sale #{$orphanId}: {$e->getMessage()}");
            }
        }
        if ($orphansRemoved > 0) {
            $this->info("Removed accounting for {$orphansRemoved} deleted pharmacy sale(s).");
        }

        $returnsReposted = 0;
        \App\Models\PharmacyReturn::query()
            ->orderBy('id')
            ->each(function (\App\Models\PharmacyReturn $return) use (&$returnsReposted) {
                try {
                    PharmacyReturnAccountingService::updateJournalEntries($return);
                    $returnsReposted++;
                } catch (\Throwable $e) {
                    $this->warn("Pharmacy return #{$return->id}: {$e->getMessage()}");
                }
            });
        $this->info("Reposted journal entries for {$returnsReposted} pharmacy return(s).");

        $admissionSynced = 0;
        Admission::query()
            ->whereNull('journal_entry_id')
            ->orderBy('id')
            ->each(function (Admission $admission) use (&$admissionSynced) {
                try {
                    app(AdmissionBillingService::class)->syncRevenueJournal($admission);
                    $admissionSynced++;
                } catch (\Throwable $e) {
                    $this->warn("Admission #{$admission->id}: {$e->getMessage()}");
                }
            });
        $this->info("Synced revenue journal for {$admissionSynced} admission(s) missing journal_entry_id.");

        $sourceTypes = [
            'App\\Models\\Appointment',
            'App\\Models\\Surgery',
            'App\\Models\\LabRequest',
            'App\\Models\\RadiologyRequest',
            'App\\Models\\TransplantAppointment',
            'App\\Models\\TransplantServiceRecord',
            'App\\Models\\Admission',
            'App\\Models\\EmergencyBilling',
            'App\\Models\\PharmacyInvoice',
            'App\\Models\\PharmacySale',
        ];

        $created = 0;

        foreach ($sourceTypes as $sourceType) {
            $transactions = AccountingTransaction::query()
                ->where('source_type', $sourceType)
                ->where('status', 'posted')
                ->whereNotNull('source_id')
                ->get();

            foreach ($transactions as $tx) {
                $exists = ServiceAccountingLink::where('accounting_transaction_id', $tx->id)->exists();
                if ($exists) {
                    continue;
                }

                $linkService->recordLink($sourceType, $tx->source_id, $tx);
                $created++;
            }
        }

        $this->info("Created {$created} service accounting link(s).");

        $mirrored = 0;
        AccountingTransaction::query()
            ->where('status', 'posted')
            ->whereNull('journal_entry_id')
            ->orderBy('id')
            ->chunkById(50, function ($rows) use (&$mirrored) {
                $mirror = app(ServiceJournalEntryService::class);
                foreach ($rows as $tx) {
                    try {
                        $mirror->mirrorExistingTransaction($tx);
                        $mirrored++;
                    } catch (\Throwable $e) {
                        $this->warn("Accounting TX #{$tx->id}: {$e->getMessage()}");
                    }
                }
            });
        $this->info("Mirrored {$mirrored} accounting transaction(s) into journal_entries.");

        $attached = 0;
        $linkService = app(ServiceAccountingLinkService::class);
        AccountingTransaction::query()
            ->whereNotNull('journal_entry_id')
            ->whereNotNull('source_type')
            ->whereNotNull('source_id')
            ->orderBy('id')
            ->each(function (AccountingTransaction $tx) use ($linkService, &$attached) {
                $linkType = $linkService->inferLinkTypePublic($tx->reference ?? '');
                $linkService->attachJournalEntryToSource(
                    $tx->source_type,
                    (int) $tx->source_id,
                    (int) $tx->journal_entry_id,
                    $linkType
                );
                ServiceAccountingLink::query()
                    ->where('accounting_transaction_id', $tx->id)
                    ->update(['journal_entry_id' => $tx->journal_entry_id]);
                $attached++;
            });
        $this->info("Attached journal_entry_id on {$attached} service record(s).");

        $ftLinked = 0;
        FinancialTransaction::query()
            ->whereNull('accounting_transaction_id')
            ->whereNotNull('source_type')
            ->whereNotNull('source_id')
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($linkService, &$ftLinked) {
                foreach ($rows as $ft) {
                    $tx = AccountingTransaction::query()
                        ->where('source_type', $ft->source_type)
                        ->where('source_id', $ft->source_id)
                        ->where('status', 'posted')
                        ->where(function ($q) {
                            $q->where('reference', 'like', 'RCPT%')
                                ->orWhere('description', 'like', '%Payment%');
                        })
                        ->orderByDesc('id')
                        ->first();

                    if ($tx) {
                        $linkService->linkFinancialTransaction($ft, $tx);
                        $ftLinked++;
                    }
                }
            });
        $this->info("Linked {$ftLinked} financial transaction(s) to accounting entries.");

        $payableExpenseLinks = app(JournalEntryLinkService::class)->backfillAll();
        $this->info(sprintf(
            'Linked journal_entry_id — expenses: %d, payable invoices: %d, supplier payments: %d',
            $payableExpenseLinks['expenses'] ?? 0,
            $payableExpenseLinks['payable_invoices'] ?? 0,
            $payableExpenseLinks['supplier_payments'] ?? 0
        ));

        return self::SUCCESS;
    }
}
