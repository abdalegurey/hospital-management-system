<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('radiology_requests')) {
            // Add approval_status column if missing
            if (!Schema::hasColumn('radiology_requests', 'approval_status')) {
                Schema::table('radiology_requests', function (Blueprint $table) {
                    $table->enum('approval_status', ['Pending Approval', 'Approved', 'Rejected'])->default('Pending Approval')->after('payment_status');
                });
            }
            
            // Add approved boolean column if missing (after approval_status if it exists, otherwise after payment_status)
            if (!Schema::hasColumn('radiology_requests', 'approved')) {
                Schema::table('radiology_requests', function (Blueprint $table) {
                    if (Schema::hasColumn('radiology_requests', 'approval_status')) {
                        $table->boolean('approved')->default(false)->after('approval_status');
                    } else {
                        $table->boolean('approved')->default(false)->after('payment_status');
                    }
                });
            }
            
            // Add approved_by column if missing
            if (!Schema::hasColumn('radiology_requests', 'approved_by')) {
                Schema::table('radiology_requests', function (Blueprint $table) {
                    if (Schema::hasColumn('radiology_requests', 'approval_status')) {
                        $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null')->after('approval_status');
                    } else {
                        $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null')->after('payment_status');
                    }
                });
            }
            
            // Add approved_at column if missing
            if (!Schema::hasColumn('radiology_requests', 'approved_at')) {
                Schema::table('radiology_requests', function (Blueprint $table) {
                    if (Schema::hasColumn('radiology_requests', 'approved_by')) {
                        $table->timestamp('approved_at')->nullable()->after('approved_by');
                    } elseif (Schema::hasColumn('radiology_requests', 'approval_status')) {
                        $table->timestamp('approved_at')->nullable()->after('approval_status');
                    } else {
                        $table->timestamp('approved_at')->nullable()->after('payment_status');
                    }
                });
            }
            
            // Add approval_notes column if missing
            if (!Schema::hasColumn('radiology_requests', 'approval_notes')) {
                Schema::table('radiology_requests', function (Blueprint $table) {
                    if (Schema::hasColumn('radiology_requests', 'approved_at')) {
                        $table->text('approval_notes')->nullable()->after('approved_at');
                    } elseif (Schema::hasColumn('radiology_requests', 'approved_by')) {
                        $table->text('approval_notes')->nullable()->after('approved_by');
                    } else {
                        $table->text('approval_notes')->nullable()->after('payment_status');
                    }
                });
            }
            
            // Add invoice_id column if missing
            if (!Schema::hasColumn('radiology_requests', 'invoice_id')) {
                Schema::table('radiology_requests', function (Blueprint $table) {
                    $table->foreignId('invoice_id')->nullable()->constrained('invoices')->onDelete('set null')->after('financial_account_id');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('radiology_requests')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                if (Schema::hasColumn('radiology_requests', 'invoice_id')) {
                    $table->dropForeign(['invoice_id']);
                    $table->dropColumn('invoice_id');
                }
                if (Schema::hasColumn('radiology_requests', 'approved')) {
                    $table->dropColumn('approved');
                }
                if (Schema::hasColumn('radiology_requests', 'approval_notes')) {
                    $table->dropColumn('approval_notes');
                }
                if (Schema::hasColumn('radiology_requests', 'approved_at')) {
                    $table->dropColumn('approved_at');
                }
                if (Schema::hasColumn('radiology_requests', 'approved_by')) {
                    $table->dropForeign(['approved_by']);
                    $table->dropColumn('approved_by');
                }
                if (Schema::hasColumn('radiology_requests', 'approval_status')) {
                    $table->dropColumn('approval_status');
                }
            });
        }
    }
};
