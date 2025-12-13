<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class DeleteAllTableData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:delete-all 
                            {--tables=* : Specific tables to delete from}
                            {--confirm : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete all data from specified tables (use with caution!)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Default tables to delete from (based on user's request)
        $defaultTables = [
            'appointments',
            'lab_requests',
            'radiology_requests',
            'pharmacy_sales',
            'pharmacy_invoices',
            'surgeries',
        ];

        $tables = $this->option('tables') ?: $defaultTables;

        // Display warning
        $this->warn('⚠️  WARNING: This will DELETE ALL DATA from the following tables:');
        $this->line('');
        foreach ($tables as $table) {
            $count = DB::table($table)->count();
            $this->line("  - {$table} ({$count} records)");
        }
        $this->line('');

        // Confirmation
        if (!$this->option('confirm')) {
            if (!$this->confirm('Are you absolutely sure you want to delete ALL data from these tables? This cannot be undone!', false)) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        try {
            DB::beginTransaction();

            // Disable foreign key checks temporarily
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            $deletedCounts = [];
            
            foreach ($tables as $table) {
                if (!DB::getSchemaBuilder()->hasTable($table)) {
                    $this->warn("Table '{$table}' does not exist. Skipping...");
                    continue;
                }

                $count = DB::table($table)->count();
                
                // Delete all records (using DELETE instead of TRUNCATE to avoid FK issues)
                DB::table($table)->delete();
                
                $deletedCounts[$table] = $count;
                $this->info("✓ Deleted {$count} records from '{$table}'");
            }

            // Re-enable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            // Log the action
            Log::warning('All Table Data Deleted via Command', [
                'tables' => $tables,
                'deleted_counts' => $deletedCounts,
                'executed_by' => 'Console Command',
                'timestamp' => now()->toDateTimeString(),
            ]);

            DB::commit();

            $this->info('');
            $this->info('✅ Successfully deleted all data from specified tables!');
            $this->info('Total records deleted: ' . array_sum($deletedCounts));

            return 0;

        } catch (\Exception $e) {
            DB::rollBack();
            
            $this->error('❌ Error deleting data: ' . $e->getMessage());
            Log::error('Delete All Table Data Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return 1;
        }
    }
}

