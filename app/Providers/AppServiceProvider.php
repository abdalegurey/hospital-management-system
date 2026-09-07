<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Doctrine\DBAL\Types\Type;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\View\Composers\SidebarComposer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register ENUM type with Doctrine DBAL to prevent "Unknown column type 'enum'" error
        // This is required when using doctrine/dbal with MySQL ENUM columns
        try {
            if (!Type::hasType('enum')) {
                Type::addType('enum', 'Doctrine\DBAL\Types\StringType');
            }
            
            // Map MySQL ENUM to Doctrine StringType
            // Only do this if we have a database connection
            if (DB::connection()->getPdo()) {
                $platform = DB::getDoctrineConnection()->getDatabasePlatform();
                if (method_exists($platform, 'registerDoctrineTypeMapping')) {
                    $platform->registerDoctrineTypeMapping('enum', 'string');
                }
            }
        } catch (\Exception $e) {
            // Silently fail if database is not available (e.g., during composer install)
            // This prevents errors during initial setup
        }

        View::composer('layouts.admin-sidebar', SidebarComposer::class);
    }
}
