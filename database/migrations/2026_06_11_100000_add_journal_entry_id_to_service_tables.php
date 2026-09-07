<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $serviceTables = [
        'appointments',
        'surgeries',
        'lab_requests',
        'radiology_requests',
        'transplant_appointments',
        'admissions',
        'pharmacy_invoices',
        'pharmacy_sales',
    ];

    public function up(): void
    {
        foreach ($this->serviceTables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'journal_entry_id')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->foreignId('journal_entry_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('journal_entries')
                        ->nullOnDelete();
                });
            }
        }

        if (Schema::hasTable('accounting_transactions') && ! Schema::hasColumn('accounting_transactions', 'journal_entry_id')) {
            Schema::table('accounting_transactions', function (Blueprint $table) {
                $table->foreignId('journal_entry_id')
                    ->nullable()
                    ->after('source_id')
                    ->constrained('journal_entries')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('service_accounting_links') && ! Schema::hasColumn('service_accounting_links', 'journal_entry_id')) {
            Schema::table('service_accounting_links', function (Blueprint $table) {
                $table->foreignId('journal_entry_id')
                    ->nullable()
                    ->after('accounting_transaction_id')
                    ->constrained('journal_entries')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_accounting_links') && Schema::hasColumn('service_accounting_links', 'journal_entry_id')) {
            Schema::table('service_accounting_links', function (Blueprint $table) {
                $table->dropConstrainedForeignId('journal_entry_id');
            });
        }

        if (Schema::hasTable('accounting_transactions') && Schema::hasColumn('accounting_transactions', 'journal_entry_id')) {
            Schema::table('accounting_transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('journal_entry_id');
            });
        }

        foreach ($this->serviceTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'journal_entry_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('journal_entry_id');
                });
            }
        }
    }
};
