<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PharmacySale;
use App\Models\PharmacyReturn;
use Carbon\Carbon;

class CheckCostOfSales extends Command
{
    protected $signature = 'accounting:check-cogs {start_date?} {end_date?}';
    protected $description = 'Check Cost of Sales calculation for a date range';

    public function handle()
    {
        $startDate = $this->argument('start_date') ? Carbon::parse($this->argument('start_date'))->startOfDay() : Carbon::parse('2026-01-01')->startOfDay();
        $endDate = $this->argument('end_date') ? Carbon::parse($this->argument('end_date'))->endOfDay() : Carbon::parse('2026-01-21')->endOfDay();
        
        $this->info("Checking Cost of Sales from {$startDate->format('Y-m-d')} to {$endDate->format('Y-m-d')}");
        $this->newLine();
        
        // Get all sales in the period
        $sales = PharmacySale::whereBetween('sold_at', [$startDate, $endDate])
            ->with('medicine')
            ->orderBy('sold_at')
            ->get();
        
        $this->info("=== SALES IN PERIOD ===");
        $this->table(
            ['ID', 'Date', 'Medicine', 'Qty', 'Unit Price', 'Total Amount', 'Purchase Price', 'Total Cost', 'Profit'],
            $sales->map(function($sale) {
                return [
                    $sale->id,
                    $sale->sold_at->format('Y-m-d H:i'),
                    $sale->medicine_name,
                    $sale->quantity,
                    number_format($sale->unit_price, 2),
                    number_format($sale->total_amount, 2),
                    $sale->purchase_price ? number_format($sale->purchase_price, 4) : 'N/A',
                    $sale->total_cost ? number_format($sale->total_cost, 4) : 'N/A',
                    $sale->profit ? number_format($sale->profit, 4) : 'N/A',
                ];
            })
        );
        
        $totalCost = $sales->sum('total_cost');
        $this->info("Total Cost of Sales (from stored total_cost): $" . number_format($totalCost, 4));
        $this->newLine();
        
        // Check returns
        $returns = PharmacyReturn::whereBetween('returned_at', [$startDate, $endDate])
            ->with('sale.medicine')
            ->get();
        
        if ($returns->count() > 0) {
            $this->info("=== RETURNS IN PERIOD ===");
            $this->table(
                ['ID', 'Date', 'Sale ID', 'Medicine', 'Qty', 'Return Cost'],
                $returns->map(function($return) {
                    $returnCost = 0;
                    
                    // CRITICAL: Use stored total_cost from the return itself (calculated using FIFO/LIFO at return time)
                    // Priority 1: Use return's stored total_cost (most accurate, based on inventory valuation method)
                    if ($return->total_cost !== null && $return->total_cost > 0) {
                        $returnCost = floatval($return->total_cost);
                    }
                    // Priority 2: Use return's stored purchase_price
                    elseif ($return->purchase_price !== null && $return->purchase_price > 0 && $return->quantity > 0) {
                        $returnCost = floatval($return->purchase_price) * floatval($return->quantity);
                    }
                    // Priority 3: Fallback to original sale's total_cost (proportional)
                    elseif ($return->sale && $return->sale->total_cost && $return->sale->total_cost > 0 && $return->sale->quantity > 0) {
                        $returnCost = (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
                    }
                    // Priority 4: Use original sale's purchase_price
                    elseif ($return->sale && $return->sale->purchase_price && $return->sale->purchase_price > 0) {
                        $returnCost = floatval($return->sale->purchase_price) * floatval($return->quantity);
                    }
                    
                    return [
                        $return->id,
                        $return->returned_at->format('Y-m-d H:i'),
                        $return->pharmacy_sale_id ?? 'N/A',
                        $return->sale ? $return->sale->medicine_name : ($return->medicine_name ?? 'N/A'),
                        $return->quantity,
                        number_format($returnCost, 4),
                    ];
                })
            );
            
            $totalReturnCost = $returns->sum(function($return) {
                // CRITICAL: Use stored total_cost from the return itself (calculated using FIFO/LIFO at return time)
                // Priority 1: Use return's stored total_cost (most accurate, based on inventory valuation method)
                if ($return->total_cost !== null && $return->total_cost > 0) {
                    return floatval($return->total_cost);
                }
                // Priority 2: Use return's stored purchase_price
                elseif ($return->purchase_price !== null && $return->purchase_price > 0 && $return->quantity > 0) {
                    return floatval($return->purchase_price) * floatval($return->quantity);
                }
                // Priority 3: Fallback to original sale's total_cost (proportional)
                elseif ($return->sale && $return->sale->total_cost && $return->sale->total_cost > 0 && $return->sale->quantity > 0) {
                    return (floatval($return->sale->total_cost) / floatval($return->sale->quantity)) * floatval($return->quantity);
                }
                // Priority 4: Use original sale's purchase_price
                elseif ($return->sale && $return->sale->purchase_price && $return->sale->purchase_price > 0) {
                    return floatval($return->sale->purchase_price) * floatval($return->quantity);
                }
                return 0;
            });
            
            $this->info("Total Return Costs: $" . number_format($totalReturnCost, 4));
            $this->newLine();
            
            $netCost = $totalCost - $totalReturnCost;
            $this->info("Net Cost of Sales (after returns): $" . number_format($netCost, 4));
        } else {
            $this->info("No returns in this period.");
            $this->newLine();
            $this->info("Net Cost of Sales: $" . number_format($totalCost, 4));
        }
        
        // Check if any sales have missing total_cost
        $salesWithoutCost = $sales->filter(function($sale) {
            return !$sale->total_cost || $sale->total_cost <= 0;
        });
        
        if ($salesWithoutCost->count() > 0) {
            $this->warn("WARNING: Found {$salesWithoutCost->count()} sales without total_cost:");
            foreach ($salesWithoutCost as $sale) {
                $this->warn("  Sale ID {$sale->id}: {$sale->medicine_name} - Qty: {$sale->quantity}, Purchase Price: " . ($sale->purchase_price ?? 'N/A'));
            }
        }
        
        return 0;
    }
}

