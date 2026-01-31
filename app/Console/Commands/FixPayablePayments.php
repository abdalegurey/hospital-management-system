<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PayablePayment;
use App\Models\PayableInvoice;
use App\Models\FinancialAccount;
use App\Services\DoubleEntryAccountingService;
use Illuminate\Support\Facades\DB;

class FixPayablePayments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payable:fix-payments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retroactively create journal entries for existing payable payments that don\'t have double-entry accounting';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Fixing payable payments - creating missing journal entries...');
        
        // Set auth user for the command (use system user or first admin)
        $systemUser = \App\Models\User::whereHas('roles', function($q) {
            $q->where('name', 'admin');
        })->first() ?? \App\Models\User::first();
        
        if ($systemUser) {
            auth()->login($systemUser);
        }
        
        // Get all payments and check if they have journal entries
        $allPayments = PayablePayment::with('payableInvoice')->get();
        $paymentsToFix = [];
        
        foreach ($allPayments as $payment) {
            // Check if a journal entry exists for this payment
            $hasJournalEntry = \App\Models\AccountingTransaction::where('source_type', PayablePayment::class)
                ->where('source_id', $payment->id)
                ->where('status', 'posted')
                ->exists();
            
            if (!$hasJournalEntry) {
                $paymentsToFix[] = $payment;
            }
        }
        
        $this->info("Found " . count($paymentsToFix) . " payments without journal entries.");
        
        if (count($paymentsToFix) === 0) {
            $this->info('All payments already have journal entries. Nothing to fix.');
            return 0;
        }
        
        $accountingService = app(DoubleEntryAccountingService::class);
        $fixed = 0;
        $errors = 0;
        
        foreach ($paymentsToFix as $payment) {
            DB::beginTransaction();
            try {
                $invoice = $payment->payableInvoice;
                if (!$invoice) {
                    $this->warn("Payment {$payment->id} has no invoice, skipping...");
                    DB::rollBack();
                    $errors++;
                    continue;
                }
                
                // Get the liability account
                $liabilityAccountName = $invoice->company_supplier_name . ' (Payable)';
                $liabilityAccount = FinancialAccount::where('account_name', $liabilityAccountName)
                    ->where('account_category', 'Liability')
                    ->first();
                
                if (!$liabilityAccount) {
                    $this->warn("Liability account '{$liabilityAccountName}' not found for payment {$payment->id}, skipping...");
                    DB::rollBack();
                    $errors++;
                    continue;
                }
                
                // Get the cash/bank account
                $cashAccount = FinancialAccount::find($payment->financial_account_id);
                if (!$cashAccount) {
                    $this->warn("Cash account {$payment->financial_account_id} not found for payment {$payment->id}, skipping...");
                    DB::rollBack();
                    $errors++;
                    continue;
                }
                
                // Create journal entry
                $journalEntry = $accountingService->createJournalEntry(
                    [
                        [
                            'account_id' => $liabilityAccount->id,
                            'debit' => $payment->payment_amount,
                            'credit' => 0,
                            'description' => 'Payable Payment - Liability Reduction (Retroactive)',
                        ],
                        [
                            'account_id' => $cashAccount->id,
                            'debit' => 0,
                            'credit' => $payment->payment_amount,
                            'description' => 'Payable Payment - Cash/Bank (Retroactive)',
                        ],
                    ],
                    'Payable Payment (Retroactive): ' . $invoice->invoice_number . ' - ' . $invoice->company_supplier_name,
                    'PAY-PMT-RETRO-' . ($invoice->invoice_number ?? $invoice->id) . '-' . $payment->id,
                    PayablePayment::class,
                    $payment->id,
                    $payment->payment_date
                );
                
                // Recalculate balances
                $liabilityAccount->recalculateBalance();
                $cashAccount->recalculateBalance();
                
                DB::commit();
                $fixed++;
                $this->info("✓ Fixed payment {$payment->id} (Invoice: {$invoice->invoice_number}, Amount: {$payment->payment_amount})");
                
            } catch (\Exception $e) {
                DB::rollBack();
                $errors++;
                $this->error("✗ Error fixing payment {$payment->id}: " . $e->getMessage());
            }
        }
        
        $this->info("\nCompleted!");
        $this->info("Fixed: {$fixed}");
        $this->info("Errors: {$errors}");
        
        return 0;
    }
}

