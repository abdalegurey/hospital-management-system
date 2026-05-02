<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('supplier_payments', 'parent_supplier_payment_id')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->unsignedBigInteger('parent_supplier_payment_id')->nullable()->after('supplier_id');
                $table->foreign('parent_supplier_payment_id')
                    ->references('id')
                    ->on('supplier_payments')
                    ->nullOnDelete();
            });
        }

        $this->backfillParents();
    }

    private function backfillParents(): void
    {
        if (! Schema::hasColumn('supplier_payments', 'parent_supplier_payment_id')) {
            return;
        }

        $tq = DB::table('financial_transactions')
            ->where('source_type', 'App\\Models\\SupplierPayment')
            ->where('transaction_type', 'expense')
            ->whereNotNull('source_id');
        if (Schema::hasColumn('financial_transactions', 'deleted_at')) {
            $tq->whereNull('deleted_at');
        }
        $rootIds = $tq->distinct()->pluck('source_id')->all();

        if (empty($rootIds)) {
            return;
        }

        foreach ($rootIds as $rootId) {
            $root = DB::table('supplier_payments')->where('id', $rootId)->first();
            if (! $root) {
                continue;
            }

            $nextRootId = DB::table('supplier_payments')
                ->where('supplier_id', $root->supplier_id)
                ->whereIn('id', $rootIds)
                ->where('id', '>', $root->id)
                ->orderBy('id')
                ->value('id');

            $orphansQuery = DB::table('supplier_payments')
                ->where('supplier_id', $root->supplier_id)
                ->whereNull('parent_supplier_payment_id')
                ->whereNotNull('medicine_id')
                ->where('notes', 'like', 'Distributed from%')
                ->where('id', '>', $root->id);

            if ($nextRootId) {
                $orphansQuery->where('id', '<', $nextRootId);
            }

            $orphansQuery->update(['parent_supplier_payment_id' => $rootId]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('supplier_payments', 'parent_supplier_payment_id')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->dropForeign(['parent_supplier_payment_id']);
                $table->dropColumn('parent_supplier_payment_id');
            });
        }
    }
};
