<?php

namespace App\Console\Commands;

use App\Models\MedicinePurchase;
use Illuminate\Console\Command;

class RecalculatePurchaseLineCosts extends Command
{
    protected $signature = 'purchases:recalculate-costs {--dry-run : Show changes without saving}';

    protected $description = 'Recalculate gross_total, net_cost, and total_cost from quantity × purchase_price (fixes import mismatches)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $fixed = 0;
        $totalBefore = 0.0;
        $totalAfter = 0.0;

        MedicinePurchase::orderBy('id')->chunk(100, function ($purchases) use ($dryRun, &$fixed, &$totalBefore, &$totalAfter) {
            foreach ($purchases as $purchase) {
                $before = (float) ($purchase->total_cost ?? 0);
                $totalBefore += $before;

                $gross = (float) $purchase->quantity * (float) $purchase->purchase_price;
                $discount = 0.0;
                if ($purchase->discount_type === 'percentage' && $purchase->discount_value) {
                    $discount = ($gross * (float) $purchase->discount_value) / 100;
                } elseif ($purchase->discount_type === 'fixed' && $purchase->discount_value) {
                    $discount = min((float) $purchase->discount_value, $gross);
                }
                $net = max(0.0, $gross - $discount);

                $totalAfter += $net;

                if (abs($before - $net) > 0.01
                    || abs((float) ($purchase->gross_total ?? 0) - $gross) > 0.01) {
                    $fixed++;
                    if (!$dryRun) {
                        $purchase->gross_total = $gross;
                        $purchase->discount_amount = $discount;
                        $purchase->net_cost = $net;
                        $purchase->total_cost = $net;
                        $purchase->saveQuietly();
                    }
                }
            }
        });

        $this->info('Rows updated: ' . $fixed);
        $this->info('Sum total_cost before: $' . number_format($totalBefore, 4));
        $this->info('Sum total_cost after:  $' . number_format($totalAfter, 4));
        $this->info('Computed line net (UI): $' . number_format(
            MedicinePurchase::aggregateSumComputedLineNet(MedicinePurchase::query()),
            4
        ));

        if ($dryRun) {
            $this->warn('Dry run — no changes saved. Run without --dry-run to apply.');
        }

        return self::SUCCESS;
    }
}
