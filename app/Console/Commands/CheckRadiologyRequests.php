<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RadiologyRequest;
use Illuminate\Support\Facades\DB;

class CheckRadiologyRequests extends Command
{
    protected $signature = 'radiology:check-requests';
    protected $description = 'Check radiology requests and their attached tests';

    public function handle()
    {
        $this->info('Checking Radiology Requests...');
        $this->newLine();

        $requests = RadiologyRequest::with(['patient', 'radiologyTest', 'radiologyTests'])->get();

        foreach ($requests as $request) {
            $testCount = $request->radiologyTests()->count();
            $singleTest = $request->radiologyTest;
            
            $this->line("Request #{$request->id} ({$request->request_number})");
            $this->line("  Patient: {$request->patient->first_name} {$request->patient->last_name}");
            $this->line("  Single Test ID: " . ($singleTest ? $singleTest->id : 'N/A'));
            $this->line("  Multi-Test Count: {$testCount}");
            
            if ($testCount > 0) {
                $this->line("  Multi-Tests:");
                foreach ($request->radiologyTests as $test) {
                    $this->line("    - {$test->test_name} (ID: {$test->id}, Price: $" . number_format($test->pivot->test_price ?? 0, 2) . ")");
                }
            }
            
            if ($testCount > 1) {
                $this->warn("  ⚠️  Multiple tests found!");
            }
            
            $this->newLine();
        }

        $this->info('Check complete!');
    }
}

