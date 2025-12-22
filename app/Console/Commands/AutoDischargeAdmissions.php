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

        // Find all active admissions where expected discharge date has been reached
        $admissions = Admission::whereIn('status', ['Admitted', 'Under Observation', 'Recovering', 'Ready for Discharge'])
            ->whereNotNull('expected_discharge_date')
            ->where('expected_discharge_date', '<=', now())
            ->get();

        $count = 0;
        foreach ($admissions as $admission) {
            if ($admission->autoDischarge()) {
                $count++;
                $this->info("Discharged admission #{$admission->id} for patient {$admission->patient->first_name} {$admission->patient->last_name}");
            }
        }

        if ($count > 0) {
            $this->info("✅ Successfully auto-discharged {$count} admission(s).");
        } else {
            $this->info('No admissions ready for automatic discharge.');
        }

        return Command::SUCCESS;
    }
}
