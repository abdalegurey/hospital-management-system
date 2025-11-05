<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Medicine;

class CheckInventoryItem extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:check {item_name : The name of the medicine/item to check}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check inventory information for a medicine/item including stock quantity, cost price, and selling price';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $itemName = $this->argument('item_name');
        
        // Search for medicine by name (case-insensitive)
        $medicine = Medicine::where('name', 'LIKE', '%' . $itemName . '%')
            ->orWhere('generic_name', 'LIKE', '%' . $itemName . '%')
            ->orWhere('sku', 'LIKE', '%' . $itemName . '%')
            ->first();
        
        if (!$medicine) {
            $this->error("❌ Item '{$itemName}' not found in inventory.");
            $this->info("\n💡 Tip: Try searching with a partial name or check spelling.");
            return 1;
        }
        
        // Calculate values
        $currentStock = $medicine->stock_quantity;
        $unitCost = $medicine->cost ?? 0;
        $unitSellingPrice = $medicine->unit_price;
        $totalCostPrice = $unitCost * $currentStock;
        $totalSellingPrice = $unitSellingPrice * $currentStock;
        
        // Display formatted output
        $this->displayInventoryInfo($medicine, $currentStock, $unitCost, $unitSellingPrice, $totalCostPrice, $totalSellingPrice);
        
        return 0;
    }
    
    /**
     * Display inventory information in a formatted way
     */
    private function displayInventoryInfo($medicine, $currentStock, $unitCost, $unitSellingPrice, $totalCostPrice, $totalSellingPrice)
    {
        $this->line('');
        $this->line('═══════════════════════════════════════════════════════════════');
        $this->line('           ' . strtoupper($medicine->name) . ' - INVENTORY INFORMATION');
        $this->line('═══════════════════════════════════════════════════════════════');
        $this->line('');
        
        // Basic Information
        $this->info('📦 Medicine Name:        ' . $medicine->name);
        if ($medicine->generic_name) {
            $this->line('🔬 Generic Name:          ' . $medicine->generic_name);
        }
        $this->line('🏷️  SKU:                  ' . ($medicine->sku ?? 'N/A'));
        if ($medicine->manufacturer) {
            $this->line('🏭 Manufacturer:          ' . $medicine->manufacturer);
        }
        $this->line('');
        
        // Current Stock
        $stockColor = $currentStock > 0 ? 'info' : 'error';
        $this->{$stockColor}('📊 CURRENT QUANTITY IN STOCK:  ' . number_format($currentStock) . ' units');
        $this->line('');
        
        // Cost Price Information
        $this->comment('💰 COST PRICE INFORMATION:');
        if ($unitCost > 0) {
            $this->line('   • Unit Cost Price:      $' . number_format($unitCost, 2));
            $this->line('   • Total Cost (Stock):   $' . number_format($totalCostPrice, 2));
        } else {
            $this->warn('   • Unit Cost Price:      $0.00 (Not set)');
            $this->warn('   • Total Cost (Stock):   $0.00');
            $this->line('   ⚠️  Cost price is not configured for this item');
        }
        $this->line('');
        
        // Selling Price Information
        $this->comment('💵 SELLING PRICE INFORMATION:');
        $this->line('   • Unit Selling Price:   $' . number_format($unitSellingPrice, 2));
        $this->info('   • Total Selling Value:  $' . number_format($totalSellingPrice, 2));
        $this->line('');
        
        // Profit Margin (if cost is set)
        if ($unitCost > 0) {
            $profitPerUnit = $unitSellingPrice - $unitCost;
            $totalProfit = $profitPerUnit * $currentStock;
            $profitMargin = (($unitSellingPrice - $unitCost) / $unitCost) * 100;
            
            $this->comment('📈 PROFIT MARGIN:');
            $this->line('   • Profit per Unit:      $' . number_format($profitPerUnit, 2));
            $this->info('   • Total Profit:         $' . number_format($totalProfit, 2));
            $this->line('   • Profit Margin:        ' . number_format($profitMargin, 2) . '%');
            $this->line('');
        }
        
        // Additional Information
        if ($medicine->min_stock_level) {
            $this->line('📋 Minimum Stock Level:   ' . number_format($medicine->min_stock_level) . ' units');
            if ($currentStock <= $medicine->min_stock_level) {
                $this->error('   ⚠️  WARNING: Stock is at or below minimum level!');
            }
            $this->line('');
        }
        
        if ($medicine->expiry_date) {
            $expiryDate = $medicine->expiry_date->format('M d, Y');
            $daysUntilExpiry = now()->diffInDays($medicine->expiry_date, false);
            if ($daysUntilExpiry < 0) {
                $this->error('⚠️  Expiry Date:          ' . $expiryDate . ' (EXPIRED)');
            } elseif ($daysUntilExpiry <= 30) {
                $this->warn('⚠️  Expiry Date:          ' . $expiryDate . ' (Expires in ' . $daysUntilExpiry . ' days)');
            } else {
                $this->line('📅 Expiry Date:          ' . $expiryDate);
            }
            $this->line('');
        }
        
        $this->line('═══════════════════════════════════════════════════════════════');
        $this->line('');
    }
}
