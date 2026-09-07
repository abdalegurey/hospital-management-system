<?php

namespace App\Console\Commands;

use App\Models\MedicinePurchase;
use App\Models\PharmacyReturn;
use App\Models\PurchaseReturn;
use App\Services\JournalEntryLinkService;
use App\Services\MedicinePurchaseAccountingService;
use App\Services\PharmacyReturnAccountingService;
use App\Services\PurchaseReturnAccountingService;
use Illuminate\Console\Command;

class BackfillMedicineJournalLinks extends Command
{
    protected $signature = 'accounting:backfill-medicine-journal-links {--post-missing : Create journals for purchases/returns that have none}';

    protected $description = 'Link journal_entry_id on medicines, purchases, purchase_returns, and pharmacy_returns';

    public function handle(JournalEntryLinkService $linkService): int
    {
        $posted = 0;

        if ($this->option('post-missing')) {
            MedicinePurchase::query()
                ->whereNull('journal_entry_id')
                ->orderBy('id')
                ->chunkById(100, function ($purchases) use (&$posted) {
                    foreach ($purchases as $purchase) {
                        try {
                            if (MedicinePurchaseAccountingService::syncPurchaseJournal($purchase)) {
                                $posted++;
                            }
                        } catch (\Throwable $e) {
                            $this->warn("Purchase #{$purchase->id}: {$e->getMessage()}");
                        }
                    }
                });

            PurchaseReturn::query()
                ->whereNull('journal_entry_id')
                ->orderBy('id')
                ->chunkById(100, function ($returns) use (&$posted) {
                    foreach ($returns as $return) {
                        try {
                            if (PurchaseReturnAccountingService::syncReturnJournal($return)) {
                                $posted++;
                            }
                        } catch (\Throwable $e) {
                            $this->warn("Purchase return #{$return->id}: {$e->getMessage()}");
                        }
                    }
                });

            PharmacyReturn::query()
                ->whereNull('journal_entry_id')
                ->orderBy('id')
                ->chunkById(100, function ($returns) use (&$posted) {
                    foreach ($returns as $return) {
                        try {
                            if (PharmacyReturnAccountingService::syncDoubleEntryJournal($return)) {
                                $posted++;
                            }
                        } catch (\Throwable $e) {
                            $this->warn("Pharmacy return #{$return->id}: {$e->getMessage()}");
                        }
                    }
                });

            $this->info("Posted or linked {$posted} missing journal(s).");
        }

        $results = $linkService->backfillAll();
        foreach ($results as $table => $count) {
            $this->info(ucfirst(str_replace('_', ' ', $table)) . ": {$count} linked");
        }

        return self::SUCCESS;
    }
}
