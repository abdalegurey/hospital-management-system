<?php

namespace App\Console\Commands;

use App\Models\Medicine;
use App\Models\MedicinePurchase;
use App\Models\PharmacyTransaction;
use App\Services\OpeningStockAccountingService;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SyncPurchaseCostsFromExcel extends Command
{
    protected $signature = 'purchases:sync-costs-from-excel
                            {file : Path to the Excel file}
                            {--dry-run : Show changes without saving}';

    protected $description = 'Update opening-stock purchase prices from Excel (full precision, no per-line rounding)';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (!is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $spreadsheet = IOFactory::load($path);
        $rows = $spreadsheet->getSheet(0)->toArray();
        if (!empty($rows)) {
            array_shift($rows);
        }

        $toFloat = function ($value, $default = 0.0) {
            if (is_numeric($value)) {
                return (float) $value;
            }

            $cleaned = preg_replace('/[^\d.\-]/', '', (string) ($value ?? ''));
            if ($cleaned === '' || !is_numeric($cleaned)) {
                return (float) $default;
            }

            return (float) $cleaned;
        };

        $toInt = function ($value, $default = 0) use ($toFloat) {
            return (int) round($toFloat($value, $default));
        };

        $updated = 0;
        $skipped = 0;
        $excelTotal = 0.0;

        foreach ($rows as $index => $row) {
            $hasData = false;
            foreach ($row as $cell) {
                if (!empty(trim((string) ($cell ?? '')))) {
                    $hasData = true;
                    break;
                }
            }
            if (!$hasData) {
                continue;
            }

            $rowNumber = $index + 2;
            $medicineName = trim((string) ($row[0] ?? ''));
            $purchasePrice = $toFloat($row[4] ?? 0, 0);
            $quantity = $toInt($row[5] ?? 0, 0);

            if ($medicineName === '' || $purchasePrice <= 0 || $quantity <= 0) {
                $this->warn("Row {$rowNumber}: skipped (missing name, price, or quantity)");
                $skipped++;
                continue;
            }

            $lineGross = $quantity * $purchasePrice;
            $excelTotal += $lineGross;

            $medicine = Medicine::where('name', $medicineName)->first();
            if (!$medicine) {
                $this->warn("Row {$rowNumber}: medicine not found — {$medicineName}");
                $skipped++;
                continue;
            }

            $purchase = MedicinePurchase::where('medicine_id', $medicine->id)
                ->where('stock_type', 'opening')
                ->where('quantity', $quantity)
                ->orderByDesc('id')
                ->first();

            if (!$purchase) {
                $this->warn("Row {$rowNumber}: no opening-stock purchase for {$medicineName} (qty {$quantity})");
                $skipped++;
                continue;
            }

            $before = (float) $purchase->purchase_price;
            if (abs($before - $purchasePrice) < 0.00001) {
                continue;
            }

            $this->line("Row {$rowNumber}: {$medicineName} — price {$before} → {$purchasePrice}, line {$lineGross}");
            $updated++;

            if ($dryRun) {
                continue;
            }

            $purchase->purchase_price = $purchasePrice;
            $purchase->gross_total = $lineGross;
            $purchase->net_cost = $lineGross;
            $purchase->total_cost = $lineGross;
            $purchase->saveQuietly();

            OpeningStockAccountingService::createOpeningStockEntry($purchase->fresh(['medicine']));

            $medicine->cost = $purchasePrice;
            $medicine->saveQuietly();

            PharmacyTransaction::where('medicine_id', $medicine->id)
                ->where('transaction_type', 'IN')
                ->where('quantity', $quantity)
                ->orderByDesc('id')
                ->limit(1)
                ->update([
                    'unit_price' => $purchasePrice,
                    'total_amount' => $lineGross,
                ]);
        }

        $dbTotal = MedicinePurchase::aggregateSumComputedLineNet(MedicinePurchase::query());

        $this->newLine();
        $this->info('Rows updated: ' . $updated);
        $this->info('Rows skipped: ' . $skipped);
        $this->info('Excel computed total: ' . number_format($excelTotal, 6, '.', ''));
        $this->info('DB computed line net:  ' . number_format($dbTotal, 6, '.', ''));

        if ($dryRun) {
            $this->warn('Dry run — no changes saved.');
        }

        return self::SUCCESS;
    }
}
