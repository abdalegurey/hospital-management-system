<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\FinancialAccount;
use App\Models\User;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Get first Admin or Accountant user for created_by
        $admin = User::whereIn('role', ['Admin', 'Accountant'])->first();
        
        if (!$admin) {
            // If no admin exists, use user ID 1 or create a default
            $admin = User::first() ?? (object)['id' => 1];
        }

        // Create "Appointment Transplant Hair Income" account if it doesn't exist
        $appointmentAccount = FinancialAccount::where('account_name', 'Appointment Transplant Hair Income')
            ->where('account_category', 'Income')
            ->first();
            
        if (!$appointmentAccount) {
            FinancialAccount::create([
                'account_name' => 'Appointment Transplant Hair Income',
                'account_type' => 'Income',
                'account_category' => 'Income',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => 'USD',
                'status' => 'active',
                'description' => 'Income from Transplant Hair Doctor appointments',
                'created_by' => $admin->id ?? 1,
            ]);
        }

        // Create "Services Transplant Hair Income" account if it doesn't exist
        $servicesAccount = FinancialAccount::where('account_name', 'Services Transplant Hair Income')
            ->where('account_category', 'Income')
            ->first();
            
        if (!$servicesAccount) {
            FinancialAccount::create([
                'account_name' => 'Services Transplant Hair Income',
                'account_type' => 'Income',
                'account_category' => 'Income',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => 'USD',
                'status' => 'active',
                'description' => 'Income from Transplant Hair services',
                'created_by' => $admin->id ?? 1,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Optionally delete the accounts (commented out to preserve data)
        // FinancialAccount::where('account_name', 'Appointment Transplant Hair Income')->delete();
        // FinancialAccount::where('account_name', 'Services Transplant Hair Income')->delete();
    }
};
