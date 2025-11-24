# Migration Fixes Applied

All migrations have been updated to check if tables/columns exist before creating/adding them.
This allows the consolidated migration (`2024_01_01_000000_create_all_tables.php`) to run first and create all tables,
and subsequent migrations will skip if tables/columns already exist.

## Fixes Applied:
1. All table creation migrations now check `if (!Schema::hasTable())` before creating
2. All column addition migrations now check `if (!Schema::hasColumn())` before adding
3. Consolidated migration runs first and creates all base tables

## Command to Run:
```bash
php artisan migrate:fresh --seed
```

This will:
1. Drop all tables
2. Run all migrations in order
3. Seed the database with demo data




