<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RadiologyRequest;
use Illuminate\Support\Facades\DB;

class FixRadiologyRequests extends Command
{
    protected $signature = 'radiology:fix-requests {--dry-run : Show what would be fixed without making changes}';
    protected $description = 'Fix radiology requests to have only one test per request';

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
            $this->newLine();
        }

        $requests = RadiologyRequest::with(['radiologyTest', 'radiologyTests'])->get();
        $fixed = 0;
        $errors = 0;

        DB::beginTransaction();
        try {
            foreach ($requests as $request) {
                $testCount = $request->radiologyTests()->count();
                $singleTestId = $request->radiology_test_id;
                
                if ($testCount > 1) {
                    $this->line("Request #{$request->id}: Found {$testCount} tests, should have 1");
                    
                    // Get the correct test (from radiology_test_id)
                    if ($singleTestId) {
                        // Detach all tests
                        $request->radiologyTests()->detach();
                        
                        // Attach only the correct test
                        $correctTest = \App\Models\RadiologyTest::find($singleTestId);
                        if ($correctTest) {
                            $testPrice = $request->test_price ?? $correctTest->price ?? $correctTest->standard_price ?? 0;
                            
                            if (!$dryRun) {
                                $request->radiologyTests()->attach($singleTestId, [
                                    'test_price' => $testPrice,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                            
                            $this->info("  ✓ Fixed: Now has only test '{$correctTest->test_name}' (ID: {$singleTestId})");
                            $fixed++;
                        } else {
                            $this->error("  ✗ Error: Test ID {$singleTestId} not found");
                            $errors++;
                        }
                    } else {
                        $this->warn("  ⚠️  No radiology_test_id set, skipping");
                    }
                } elseif ($testCount === 0 && $singleTestId) {
                    // No tests attached but should have one
                    $correctTest = \App\Models\RadiologyTest::find($singleTestId);
                    if ($correctTest) {
                        $testPrice = $request->test_price ?? $correctTest->price ?? $correctTest->standard_price ?? 0;
                        
                        if (!$dryRun) {
                            $request->radiologyTests()->attach($singleTestId, [
                                'test_price' => $testPrice,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                        
                        $this->info("  ✓ Added missing test '{$correctTest->test_name}' (ID: {$singleTestId})");
                        $fixed++;
                    }
                }
            }

            if ($dryRun) {
                DB::rollBack();
                $this->newLine();
                $this->info("Dry run complete. {$fixed} requests would be fixed, {$errors} errors.");
                $this->info("Run without --dry-run to apply changes.");
            } else {
                DB::commit();
                $this->newLine();
                $this->info("✓ Fixed {$fixed} requests. {$errors} errors.");
            }
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Error: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
}

