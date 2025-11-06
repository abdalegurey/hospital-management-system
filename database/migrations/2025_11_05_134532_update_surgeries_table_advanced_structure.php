<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration updates the surgeries table to include advanced fields:
     * - receptionist_id (for payment/scheduling handler)
     * - scheduled_time (separate time field)
     * - surgery_cost (renamed from price)
     * - payment_status (separate enum for payment tracking)
     * - Updated status enum values
     * - surgery_description (renamed from description)
     */
    public function up(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            // Add UUID column (unique identifier, kept alongside auto-increment id for compatibility)
            if (!Schema::hasColumn('surgeries', 'uuid')) {
                $table->uuid('uuid')->unique()->nullable()->after('id');
            }

            // Add receptionist_id foreign key (nullable - can be set later)
            if (!Schema::hasColumn('surgeries', 'receptionist_id')) {
                $table->foreignId('receptionist_id')->nullable()->after('doctor_id')
                    ->constrained('users')->onDelete('set null');
            }

            // Add surgery_description column (keep description for backward compatibility)
            if (!Schema::hasColumn('surgeries', 'surgery_description')) {
                $table->text('surgery_description')->nullable()->after('surgery_type');
            }

            // Add surgery_date (separate DATE field, can be used alongside scheduled_date)
            if (!Schema::hasColumn('surgeries', 'surgery_date')) {
                $table->date('surgery_date')->nullable()->after('surgery_description');
            }

            // Add scheduled_time (separate TIME column)
            if (!Schema::hasColumn('surgeries', 'scheduled_time')) {
                $table->time('scheduled_time')->nullable()->after('scheduled_date');
            }

            // Add surgery_cost column (keep price for backward compatibility)
            if (!Schema::hasColumn('surgeries', 'surgery_cost')) {
                $table->decimal('surgery_cost', 10, 2)->default(0)->after('surgery_description');
            }

            // Ensure discount column exists with default
            if (!Schema::hasColumn('surgeries', 'discount')) {
                $table->decimal('discount', 10, 2)->default(0.00)->after('surgery_cost');
            }

            // Ensure amount_paid exists
            if (!Schema::hasColumn('surgeries', 'amount_paid')) {
                $table->decimal('amount_paid', 10, 2)->default(0)->after('discount');
            }

            // Add payment_status enum (separate from status)
            if (!Schema::hasColumn('surgeries', 'payment_status')) {
                $table->enum('payment_status', ['pending', 'paid', 'partially_paid'])
                    ->default('pending')
                    ->after('amount_paid');
            }

            // Update status enum to new values
            // Note: Laravel doesn't support direct enum modification, so we'll use string and validate in model
            if (Schema::hasColumn('surgeries', 'status')) {
                // Change to string to allow new enum values
                $table->string('status')->default('scheduled')->change();
            } else {
                $table->string('status')->default('scheduled');
            }

            // Ensure operation_room exists
            if (!Schema::hasColumn('surgeries', 'operation_room')) {
                $table->string('operation_room')->nullable()->after('scheduled_time');
            }

            // Ensure notes exists
            if (!Schema::hasColumn('surgeries', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
        });

        // Copy data from description to surgery_description if description exists
        if (Schema::hasColumn('surgeries', 'surgery_description') && Schema::hasColumn('surgeries', 'description')) {
            DB::statement('UPDATE surgeries SET surgery_description = description WHERE description IS NOT NULL AND surgery_description IS NULL');
        }

        // Copy data from scheduled_date to surgery_date if scheduled_date exists
        if (Schema::hasColumn('surgeries', 'surgery_date') && Schema::hasColumn('surgeries', 'scheduled_date')) {
            DB::statement('UPDATE surgeries SET surgery_date = DATE(scheduled_date) WHERE scheduled_date IS NOT NULL AND surgery_date IS NULL');
        }

        // Extract time from scheduled_date to scheduled_time if scheduled_date exists
        if (Schema::hasColumn('surgeries', 'scheduled_time') && Schema::hasColumn('surgeries', 'scheduled_date')) {
            DB::statement('UPDATE surgeries SET scheduled_time = TIME(scheduled_date) WHERE scheduled_date IS NOT NULL AND scheduled_time IS NULL');
        }

        // Copy data from price to surgery_cost if price exists
        if (Schema::hasColumn('surgeries', 'surgery_cost') && Schema::hasColumn('surgeries', 'price')) {
            DB::statement('UPDATE surgeries SET surgery_cost = price WHERE price IS NOT NULL AND surgery_cost = 0');
        }

        // Generate UUIDs for existing records that don't have one
        if (Schema::hasColumn('surgeries', 'uuid')) {
            $surgeries = DB::table('surgeries')->whereNull('uuid')->get();
            foreach ($surgeries as $surgery) {
                DB::table('surgeries')
                    ->where('id', $surgery->id)
                    ->update(['uuid' => \Illuminate\Support\Str::uuid()->toString()]);
            }
        }

        // Update status values to match new enum (if needed)
        // Convert old status values to new format
        DB::statement("
            UPDATE surgeries 
            SET status = CASE 
                WHEN status = 'Scheduled' OR status = 'awaiting_payment' THEN 'scheduled'
                WHEN status = 'In Progress' THEN 'in_progress'
                WHEN status = 'Completed' OR status = 'completed' THEN 'completed'
                WHEN status = 'Cancelled' THEN 'cancelled'
                ELSE 'scheduled'
            END
        ");

        // Set payment_status based on amount_paid and surgery_cost
        DB::statement("
            UPDATE surgeries 
            SET payment_status = CASE 
                WHEN amount_paid = 0 OR amount_paid IS NULL THEN 'pending'
                WHEN amount_paid >= (COALESCE(surgery_cost, price, 0) - COALESCE(discount, 0)) THEN 'paid'
                ELSE 'partially_paid'
            END
        ");

        // Drop old price column after migration (if exists and surgery_cost exists)
        Schema::table('surgeries', function (Blueprint $table) {
            if (Schema::hasColumn('surgeries', 'price') && Schema::hasColumn('surgeries', 'surgery_cost')) {
                $table->dropColumn('price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            // Drop new columns
            if (Schema::hasColumn('surgeries', 'uuid')) {
                $table->dropColumn('uuid');
            }

            if (Schema::hasColumn('surgeries', 'receptionist_id')) {
                $table->dropForeign(['receptionist_id']);
                $table->dropColumn('receptionist_id');
            }

            if (Schema::hasColumn('surgeries', 'surgery_date')) {
                $table->dropColumn('surgery_date');
            }

            if (Schema::hasColumn('surgeries', 'scheduled_time')) {
                $table->dropColumn('scheduled_time');
            }

            if (Schema::hasColumn('surgeries', 'payment_status')) {
                $table->dropColumn('payment_status');
            }

            // Rename surgery_cost back to price
            if (Schema::hasColumn('surgeries', 'surgery_cost') && !Schema::hasColumn('surgeries', 'price')) {
                $table->decimal('price', 10, 2)->default(0)->after('surgery_description');
                DB::statement('UPDATE surgeries SET price = surgery_cost WHERE surgery_cost IS NOT NULL');
                $table->dropColumn('surgery_cost');
            }

            // Drop surgery_description (description column will remain if it exists)
            if (Schema::hasColumn('surgeries', 'surgery_description')) {
                $table->dropColumn('surgery_description');
            }

            // Restore old status enum
            if (Schema::hasColumn('surgeries', 'status')) {
                $table->string('status')->default('Scheduled')->change();
            }
        });
    }
};
