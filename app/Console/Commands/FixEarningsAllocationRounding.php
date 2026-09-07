<?php

namespace App\Console\Commands;

use App\Services\EarningsAllocationJournalService;
use Illuminate\Console\Command;

class FixEarningsAllocationRounding extends Command
{
    protected $signature = 'journal:fix-earnings-allocation-rounding';

    protected $description = 'Repost earnings allocation journals with exact capital splits (no rounding drift)';

    public function handle(EarningsAllocationJournalService $service): int
    {
        $fixed = $service->fixAllPostedAllocationEntries();
        $gapFixed = $service->reconcileUnallocatedEarningsGap();

        $allFixed = array_values(array_unique(array_merge($fixed, $gapFixed)));

        if ($allFixed === []) {
            $this->info('No earnings allocation journals needed correction.');

            return self::SUCCESS;
        }

        $this->info('Fixed ' . count($allFixed) . ' journal(s): ' . implode(', ', $allFixed));

        if ($gapFixed !== []) {
            $remaining = $service->getCurrentYearUnallocatedEarnings();
            $this->info('Current year unallocated earnings after gap fix: $' . number_format($remaining, 3));
        }

        return self::SUCCESS;
    }
}
