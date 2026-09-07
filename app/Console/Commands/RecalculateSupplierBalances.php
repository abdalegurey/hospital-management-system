<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;

class RecalculateSupplierBalances extends Command
{
    protected $signature = 'suppliers:recalculate-balances {--supplier= : Specific supplier ID to recalculate}';
    protected $description = 'Recalculate all supplier balances and payment balances';

    public function handle()
    {
        $supplierId = $this->option('supplier');
        
        if ($supplierId) {
            $suppliers = Supplier::where('id', $supplierId)->get();
            if ($suppliers->isEmpty()) {
                $this->error("Supplier with ID {$supplierId} not found.");
                return 1;
            }
        } else {
            $suppliers = Supplier::all();
        }
        
        $this->info("Recalculating balances for " . $suppliers->count() . " supplier(s)...");
        $this->newLine();
        
        $bar = $this->output->createProgressBar($suppliers->count());
        $bar->start();
        
        $fixed = 0;
        $errors = 0;
        
        foreach ($suppliers as $supplier) {
            try {
                DB::beginTransaction();
                
                // Get all payments for this supplier ordered chronologically
                $allPayments = $supplier->payments()
                    ->orderBy('payment_date')
                    ->orderBy('id')
                    ->get();
                
                // Recalculate payment balances in chronological order
                $totalPayable = $supplier->total_payable;
                $runningBalance = $totalPayable;
                
                foreach ($allPayments as $payment) {
                    $previousBalance = $runningBalance;
                    $runningBalance = max(0, $runningBalance - $payment->amount);
                    
                    $payment->update([
                        'previous_balance' => $previousBalance,
                        'new_balance' => $runningBalance,
                    ]);
                }
                
                // Recalculate supplier balance
                $supplier->refresh();
                $supplier->updateBalance();
                
                DB::commit();
                $fixed++;
                $bar->advance();
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("\nError recalculating supplier {$supplier->name} (ID: {$supplier->id}): " . $e->getMessage());
                $errors++;
                $bar->advance();
            }
        }
        
        $bar->finish();
        $this->newLine(2);
        $this->info("✅ Recalculation complete!");
        $this->info("   Fixed: {$fixed} supplier(s)");
        if ($errors > 0) {
            $this->warn("   Errors: {$errors} supplier(s)");
        }
        
        // Show summary for specific supplier
        if ($supplierId && $fixed > 0) {
            $supplier = Supplier::find($supplierId);
            $supplier->refresh();
            $this->newLine();
            $this->info("Supplier: {$supplier->name}");
            $this->info("  Total Payable: $" . number_format($supplier->total_payable, 2));
            $this->info("  Total Paid: $" . number_format($supplier->total_paid, 2));
            $this->info("  Balance: $" . number_format($supplier->balance, 2));
        }
        
        return 0;
    }
}




















