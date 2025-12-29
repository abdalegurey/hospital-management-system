<?php

namespace Database\Seeders;

use App\Models\FinancialAccount;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FinancialAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get first Admin or Accountant user for created_by
        $admin = User::whereIn('role', ['Admin', 'Accountant'])->first();
        
        if (!$admin) {
            // If no admin exists, create a default admin or use user ID 1
            $admin = User::first() ?? (object)['id' => 1];
        }

        $defaultAccounts = [
            [
                'account_name' => 'Cash',
                'account_type' => 'Cash',
                'current_balance' => 0.00,
                'opening_balance' => 0.00,
                'currency' => 'USD',
                'status' => 'active',
                'description' => 'Cash account for physical cash transactions',
                'created_by' => $admin->id,
            ],
            [
                'account_name' => 'Sahal',
                'account_type' => 'Mobile Money',
                'current_balance' => 0.00,
                'opening_balance' => 0.00,
                'currency' => 'USD',
                'status' => 'active',
                'description' => 'Sahal mobile money account',
                'created_by' => $admin->id,
            ],
            [
                'account_name' => 'EVC Plus',
                'account_type' => 'Mobile Money',
                'current_balance' => 0.00,
                'opening_balance' => 0.00,
                'currency' => 'USD',
                'status' => 'active',
                'description' => 'EVC Plus mobile money account',
                'created_by' => $admin->id,
            ],
        ];

        foreach ($defaultAccounts as $account) {
            FinancialAccount::firstOrCreate(
                ['account_name' => $account['account_name']],
                $account
            );
        }

        $this->command->info('Default financial accounts seeded successfully!');
    }
}















