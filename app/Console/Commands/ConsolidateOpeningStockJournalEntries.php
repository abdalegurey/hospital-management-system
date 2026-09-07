<?php

namespace App\Console\Commands;

use App\Services\OpeningStockAccountingService;
use Illuminate\Console\Command;

class ConsolidateOpeningStockJournalEntries extends Command
{
    protected $signature = 'opening-stock:consolidate-journals {--dry-run : Show how many entries would merge}';

    protected $description = 'Merge per-item OPEN-STOCK journal entries into one OPEN-STOCK-IMPORT line per bulk upload';

    public function handle(): int
    {
        if ($this->option('dry-run')) {
            $count = \App\Models\AccountingTransaction::query()
                ->where('status', 'posted')
                ->where('reference', 'like', 'OPEN-STOCK-%')
                ->where('reference', 'not like', 'OPEN-STOCK-IMPORT%')
                ->count();

            $this->info('Per-line opening stock journal entries: ' . $count);
            if ($count <= 1) {
                $this->info('Nothing to consolidate.');
            } else {
                $this->warn('Run without --dry-run to merge into one journal entry.');
            }

            return self::SUCCESS;
        }

        $result = OpeningStockAccountingService::consolidatePerPurchaseEntries();

        if ($result['merged'] === 0) {
            $this->info('Nothing to consolidate (already one entry or no opening stock journals).');

            return self::SUCCESS;
        }

        $this->info('Merged ' . $result['merged'] . ' journal entries into one.');
        $this->info('Reference: ' . $result['reference']);
        $this->info('Total amount: $' . number_format($result['total'], 2));

        return self::SUCCESS;
    }
}
