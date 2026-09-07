<?php

use App\Models\FinancialAccount;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $createdBy = User::whereIn('role', ['Admin', 'Accountant'])->value('id')
            ?? User::query()->value('id');

        if ($createdBy === null) {
            return;
        }

        $exists = FinancialAccount::query()
            ->where('status', 'active')
            ->where(function ($query) {
                $query->where('account_name', 'Accumulated Depreciation')
                    ->orWhere('account_type', 'Accumulated Depreciation')
                    ->orWhere('account_name', 'like', '%accumulated%depreciation%')
                    ->orWhere('account_name', 'like', '%depreciation%accumulated%');
            })
            ->exists();

        if ($exists) {
            return;
        }

        FinancialAccount::create([
            'account_name' => 'Accumulated Depreciation',
            'account_number' => '251100',
            'account_type' => 'Accumulated Depreciation',
            'account_category' => 'Asset',
            'current_balance' => 0,
            'opening_balance' => 0,
            'currency' => 'USD',
            'status' => 'active',
            'description' => 'Contra-asset: accumulated depreciation on fixed assets',
            'created_by' => $createdBy,
        ]);
    }

    public function down(): void
    {
        // Preserve data; account may have journal entries
    }
};
