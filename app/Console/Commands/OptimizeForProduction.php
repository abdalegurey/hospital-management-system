<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class OptimizeForProduction extends Command
{
    protected $signature = 'app:optimize-production
                            {--clear : Clear all caches instead of building them}';

    protected $description = 'Cache config, routes, views, and events for faster production responses';

    public function handle(): int
    {
        if ($this->option('clear')) {
            $this->info('Clearing application caches...');
            Artisan::call('optimize:clear');
            $this->line(Artisan::output());

            return self::SUCCESS;
        }

        if (config('app.debug')) {
            $this->warn('APP_DEBUG is true. Set APP_DEBUG=false in production before deploying.');
        }

        $this->info('Building production caches (631+ routes benefit from route:cache)...');

        Artisan::call('config:cache');
        $this->line('  config:cache — done');

        try {
            Artisan::call('route:cache');
            $this->line('  route:cache — done');
        } catch (\Throwable $e) {
            $this->warn('  route:cache — skipped (duplicate route names must be fixed first)');
            $this->line('    '.$e->getMessage());
        }

        Artisan::call('view:cache');
        $this->line('  view:cache — done');

        if ($this->laravel->version() >= '10.0') {
            Artisan::call('event:cache');
            $this->line('  event:cache — done');
        }

        $this->newLine();
        $this->info('Production optimization complete.');
        $this->comment('Also ensure: OPcache enabled, APP_DEBUG=false, Redis for cache/session if available.');

        return self::SUCCESS;
    }
}
