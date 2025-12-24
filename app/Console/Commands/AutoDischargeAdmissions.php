<?php

namespace App\Console\Commands;

use App\Models\Admission;
use Illuminate\Console\Command;

class AutoDischargeAdmissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admissions:auto-discharge';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically discharge admissions when expected discharge date is reached';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for admissions ready for automatic discharge...');

        $count = 0;

        // 1. Find all active admissions where expected discharge date has been reached
        $admissionsByExpectedDate = Admission::whereIn('status', ['Admitted', 'Under Observation', 'Recovering', 'Ready for Discharge'])
            ->whereNotNull('expected_discharge_date')
            ->where('expected_discharge_date', '<=', now())
            ->get();

        foreach ($admissionsByExpectedDate as $admission) {
            if ($admission->autoDischarge()) {
                $count++;
                $this->info("Auto-discharged admission #{$admission->id} for patient {$admission->patient->first_name} {$admission->patient->last_name} (expected date reached)");
            }
        }

        // 2. Find all active admissions where discharge_date is set but status is not Discharged
        // This handles cases where discharge_date was manually set but status wasn't updated
        $admissionsByDischargeDate = Admission::whereIn('status', ['Admitted', 'Under Observation', 'Recovering', 'Ready for Discharge'])
            ->whereNotNull('discharge_date')
            ->where('discharge_date', '<=', now())
            ->get();

        foreach ($admissionsByDischargeDate as $admission) {
            // Ensure status is updated to Discharged and ward capacity is released
            if ($admission->updateStatusWithCapacity('Discharged')) {
                $count++;
                $this->info("Updated admission #{$admission->id} status to Discharged (discharge date reached)");
            }
        }

        if ($count > 0) {
            $this->info("✅ Successfully processed {$count} admission(s).");
        } else {
            $this->info('No admissions ready for automatic discharge.');
        }

        return Command::SUCCESS;
    }
}
