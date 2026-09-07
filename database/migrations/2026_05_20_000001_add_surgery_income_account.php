<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\FinancialAccount;
use App\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        $createdBy = User::whereIn('role', ['Admin', 'Accountant'])->value('id')
            ?? User::query()->value('id');

        if ($createdBy === null) {
            return;
        }

        $exists = FinancialAccount::where('account_name', 'Surgery Income')
            ->where('account_category', 'Income')
            ->exists();

        if ($exists) {
            return;
        }

        FinancialAccount::create([
            'account_name' => 'Surgery Income',
            'account_number' => '400012',
            'account_type' => 'Income',
            'account_category' => 'Income',
            'current_balance' => 0,
            'opening_balance' => 0,
            'currency' => 'USD',
            'status' => 'active',
            'description' => 'Income from surgery procedures',
            'created_by' => $createdBy,
        ]);
    }

    public function down(): void
    {
        // Preserve data; account may have transactions
    }
};
