<?php

namespace App\Console\Commands;

use App\Models\AccountingTransaction;
use App\Models\FinancialAccount;
use Illuminate\Console\Command;

class DedupeDuplicatePaymentReceipts extends Command
{
    protected $signature = 'accounting:dedupe-payment-receipts {--dry-run : List duplicates without deleting}';

    protected $description = 'Remove duplicate posted RCPT journals (same source + reference), keeping the oldest entry';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $groups = AccountingTransaction::query()
            ->where('reference', 'like', 'RCPT-%')
            ->where('status', 'posted')
            ->selectRaw('source_type, source_id, reference, COUNT(*) as cnt, MIN(id) as keep_id')
            ->groupBy('source_type', 'source_id', 'reference')
            ->having('cnt', '>', 1)
            ->get();

        if ($groups->isEmpty()) {
            $this->info('No duplicate payment receipts found.');

            return self::SUCCESS;
        }

        $accountIds = [];

        foreach ($groups as $g) {
            $dupes = AccountingTransaction::query()
                ->where('source_type', $g->source_type)
                ->where('source_id', $g->source_id)
                ->where('reference', $g->reference)
                ->where('status', 'posted')
                ->orderBy('id')
                ->get();

            $keepId = (int) $g->keep_id;
            $this->warn("Duplicate group: {$g->reference} ({$g->source_type} #{$g->source_id}) — {$dupes->count()} copies, keeping id {$keepId}");

            foreach ($dupes as $tx) {
                if ((int) $tx->id === $keepId) {
                    continue;
                }
                if ($dryRun) {
                    $this->line("  [dry-run] would delete transaction id {$tx->id}");

                    continue;
                }
                foreach ($tx->lines as $line) {
                    $accountIds[(int) $line->account_id] = true;
                }
                $tx->lines()->delete();
                $tx->forceDelete();
                $this->line("  deleted transaction id {$tx->id}");
            }
        }

        if ($dryRun) {
            $this->info('Dry run only — no changes made.');

            return self::SUCCESS;
        }

        foreach (array_keys($accountIds) as $accountId) {
            $account = FinancialAccount::find($accountId);
            if ($account) {
                $account->recalculateBalance();
            }
        }

        $this->info('Recalculated balances for affected accounts.');

        return self::SUCCESS;
    }
}
