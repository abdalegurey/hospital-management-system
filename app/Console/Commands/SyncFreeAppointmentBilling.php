<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\AccountingTransaction;
use App\Services\SalesDiscountAccountingService;
use Illuminate\Console\Command;

class SyncFreeAppointmentBilling extends Command
{
    protected $signature = 'accounting:sync-free-appointments {--dry-run : List only, do not reverse}';

    protected $description = 'Reverse RCPT/REV journals for appointments marked Free (or zero fee) that still have posted payments';

    public function handle(SalesDiscountAccountingService $salesDiscountService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $appointments = Appointment::query()
            ->where(function ($q) {
                $q->where('payment_status', 'Free')
                    ->orWhere('is_free', true)
                    ->orWhere(function ($sub) {
                        $sub->where('consultation_fee', '<=', 0)
                            ->where('amount_paid', '<=', 0);
                    });
            })
            ->get();

        $fixed = 0;

        foreach ($appointments as $appointment) {
            $hasReceipt = AccountingTransaction::query()
                ->where('source_type', Appointment::class)
                ->where('source_id', $appointment->id)
                ->where('status', 'posted')
                ->where('reference', 'like', 'RCPT-%')
                ->exists();

            if (!$hasReceipt) {
                continue;
            }

            $voided = AccountingTransaction::query()
                ->where('source_type', Appointment::class)
                ->where('source_id', $appointment->id)
                ->where('status', 'posted')
                ->where('reference', 'like', 'VOID-RCPT-%')
                ->exists();

            if ($voided) {
                continue;
            }

            $this->warn("Appointment #{$appointment->id} ({$appointment->payment_status}): has RCPT but no VOID");

            if ($dryRun) {
                continue;
            }

            $salesDiscountService->reversePostedServiceBilling(
                sourceType: Appointment::class,
                sourceId: $appointment->id,
                transactionDate: now(),
                descriptionPrefix: "Appointment #{$appointment->id}"
            );

            $fixed++;
            $this->info("  Reversed billing for appointment #{$appointment->id}");
        }

        if ($dryRun) {
            $this->info('Dry run complete.');
        } else {
            $this->info("Reversed billing for {$fixed} appointment(s).");
        }

        return self::SUCCESS;
    }
}
