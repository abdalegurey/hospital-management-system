<?php

namespace Database\Seeders;

use App\Models\FinancialAccount;
use App\Models\User;
use Illuminate\Database\Seeder;

class FinancialAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // created_by FK must reference an existing user — never invent id 1
        $admin = User::whereIn('role', ['Admin', 'Accountant'])->first()
            ?? User::query()->first();

        if (!$admin) {
            $admin = User::query()->firstOrCreate(
                ['email' => 'financial-accounts.seed@localhost'],
                [
                    'name' => 'Financial accounts seed user',
                    'password' => 'password',
                    'role' => 'Admin',
                    'status' => 'active',
                ]
            );
            $this->command->warn(
                'No user found — created `' . $admin->email . '` (password: password). Change credentials after seeding.'
            );
        }

        $this->command->info('🌱 Seeding comprehensive Chart of Accounts...');

        // Comprehensive Chart of Accounts from spreadsheet
        $accounts = [
            // ===== ASSETS =====
            // Current Assets
            ['account_code' => '101000', 'account_name' => 'Current Assets', 'account_type' => 'Current Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '101401', 'account_name' => 'Suspense Account', 'account_type' => 'Current Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '101402', 'account_name' => 'Salam Bank', 'account_type' => 'Bank and Cash', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '101405', 'account_name' => 'Outstanding Receipts', 'account_type' => 'Current Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '101412', 'account_name' => 'Premier Bank', 'account_type' => 'Bank and Cash', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '101501', 'account_name' => 'USD Cash', 'account_type' => 'Bank and Cash', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '1015011', 'account_name' => 'Pharmacy Golis (6)', 'account_type' => 'Bank and Cash', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '1015014', 'account_name' => 'Pharmacy MyCash ()', 'account_type' => 'Bank and Cash', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '1015025', 'account_name' => 'Pharmacy E-dahab ()', 'account_type' => 'Bank and Cash', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '101504', 'account_name' => 'Reception GOLIS ()', 'account_type' => 'Bank and Cash', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '101508', 'account_name' => 'Pharmacy EVC ()', 'account_type' => 'Bank and Cash', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '101509', 'account_name' => 'Outstanding Receipts', 'account_type' => 'Current Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            
            // Fixed Assets
            ['account_code' => '110022', 'account_name' => 'Electronics', 'account_type' => 'Fixed Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '141000', 'account_name' => 'Inventory Valuation', 'account_type' => 'Current Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '151000', 'account_name' => 'NON MEDICAL GOODS', 'account_type' => 'Current Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '19990', 'account_name' => 'Inventory Adjustment Gain/loss', 'account_type' => 'Current Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            
            // Receivables
            ['account_code' => '201000', 'account_name' => 'Account Receivable', 'account_type' => 'Receivable', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '201010', 'account_name' => 'Tax Paid', 'account_type' => 'Current Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            
            // Prepayments
            ['account_code' => '211000', 'account_name' => 'Rent Advance', 'account_type' => 'Prepayments', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '211100', 'account_name' => 'Bills to receive', 'account_type' => 'Receivable', 'account_category' => 'Asset', 'opening_balance' => 0],
            
            // Fixed Assets
            ['account_code' => '251000', 'account_name' => 'Furniture', 'account_type' => 'Fixed Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '301000', 'account_name' => 'Medical Eqipment', 'account_type' => 'Fixed Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '301010', 'account_name' => 'LAND', 'account_type' => 'Fixed Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            
            // ===== LIABILITIES =====
            ['account_code' => '400000', 'account_name' => 'Account Payable', 'account_type' => 'Payable', 'account_category' => 'Liability', 'opening_balance' => 0],
            ['account_code' => '500000', 'account_name' => 'Tax Received', 'account_type' => 'Current Liability', 'account_category' => 'Liability', 'opening_balance' => 0],
            ['account_code' => '600000', 'account_name' => 'Tax Payable', 'account_type' => 'Current Liability', 'account_category' => 'Liability', 'opening_balance' => 0],
            ['account_code' => '630000', 'account_name' => 'Bank Loans', 'account_type' => 'Non-current Liability', 'account_category' => 'Liability', 'opening_balance' => 0],
            ['account_code' => '85555', 'account_name' => 'Employee Deduction', 'account_type' => 'Current Liability', 'account_category' => 'Liability', 'opening_balance' => 0],
            
            // ===== EQUITY =====
            ['account_code' => '301100', 'account_name' => 'Opening Equity (fixed asset)', 'account_type' => 'Equity', 'account_category' => 'Equity', 'opening_balance' => 0],
            ['account_code' => '301001', 'account_name' => 'Opening Equity (inventory for sale)', 'account_type' => 'Equity', 'account_category' => 'Equity', 'opening_balance' => 0],
            ['account_code' => '301002', 'account_name' => 'Dividends', 'account_type' => 'Equity', 'account_category' => 'Equity', 'opening_balance' => 0],
            ['account_code' => '301003', 'account_name' => 'Retained Earnings', 'account_type' => 'Current Year Earnings', 'account_category' => 'Equity', 'opening_balance' => 0],
            
            // ===== INCOME =====
            ['account_code' => '400001', 'account_name' => 'Pharmacy Sales Income', 'account_type' => 'Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400002', 'account_name' => 'Other Service Income', 'account_type' => 'Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400003', 'account_name' => 'Laboratory Income', 'account_type' => 'Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400004', 'account_name' => 'Radiology Income', 'account_type' => 'Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400005', 'account_name' => 'Admission Income', 'account_type' => 'Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400006', 'account_name' => 'Appointment Income', 'account_type' => 'Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400007', 'account_name' => 'Emergency Income', 'account_type' => 'Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400012', 'account_name' => 'Surgery Income', 'account_type' => 'Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400008', 'account_name' => 'Discount Received', 'account_type' => 'Other Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400009', 'account_name' => 'Foreign Exchange Gain', 'account_type' => 'Other Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400010', 'account_name' => 'Cash Difference Gain', 'account_type' => 'Other Income', 'account_category' => 'Income', 'opening_balance' => 0],
            ['account_code' => '400011', 'account_name' => 'Other Income', 'account_type' => 'Other Income', 'account_category' => 'Income', 'opening_balance' => 0],
            
            // ===== COST OF REVENUE =====
            ['account_code' => '500001', 'account_name' => 'Cost of Goods Sold', 'account_type' => 'Cost of Revenue', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '500002', 'account_name' => 'Discount Allowed', 'account_type' => 'Cost of Revenue', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '500003', 'account_name' => 'Inventory Scrap loss', 'account_type' => 'Cost of Revenue', 'account_category' => 'Expense', 'opening_balance' => 0],
            
            // ===== EXPENSES =====
            ['account_code' => '600001', 'account_name' => 'Expenses', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '600002', 'account_name' => 'Transportation', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '600003', 'account_name' => 'Staff meals', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '6003301', 'account_name' => 'Commission expenses', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '611000', 'account_name' => 'Office Supplies', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630001', 'account_name' => 'Utility Expenses', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630002', 'account_name' => 'Advertisement Expenses', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630003', 'account_name' => 'Consumed Products', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630004', 'account_name' => 'Petty Cah Expense', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630005', 'account_name' => 'Rent expenses', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630006', 'account_name' => 'Insurance Expense', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630007', 'account_name' => 'Bank Fees', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630008', 'account_name' => 'Basic Salary Expenses', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630009', 'account_name' => 'Salaries & wages Expenses', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630010', 'account_name' => 'Foreign Exchange Loss', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630011', 'account_name' => 'Cash Difference Loss', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630012', 'account_name' => 'Repaires & Maintainance', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630013', 'account_name' => 'RD Expenses', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630014', 'account_name' => 'charity account /sadaqa', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '630015', 'account_name' => 'sales discount', 'account_type' => 'Expenses', 'account_category' => 'Expense', 'opening_balance' => 0],
            
            // ===== DEPRECIATION =====
            ['account_code' => '700001', 'account_name' => 'depreciation expense', 'account_type' => 'Depreciation', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '700002', 'account_name' => 'depreciation expense TABLE', 'account_type' => 'Depreciation', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '700003', 'account_name' => 'Vehicles depreciation exp', 'account_type' => 'Depreciation', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '700004', 'account_name' => 'laptop dep exp', 'account_type' => 'Depreciation', 'account_category' => 'Expense', 'opening_balance' => 0],
            ['account_code' => '251100', 'account_name' => 'Accumulated Depreciation', 'account_type' => 'Accumulated Depreciation', 'account_category' => 'Asset', 'opening_balance' => 0],
            
            // ===== OTHER =====
            ['account_code' => '800001', 'account_name' => 'Inventory Clearing Acc', 'account_type' => 'Current Assets', 'account_category' => 'Asset', 'opening_balance' => 0],
            ['account_code' => '900001', 'account_name' => 'Undistributed Profits/Losses', 'account_type' => 'Current Year Earnings', 'account_category' => 'Equity', 'opening_balance' => 0],
            ['account_code' => '999999', 'account_name' => 'COMMERCIAL INVENTORY', 'account_type' => 'Off-Balance Sheet', 'account_category' => 'Asset', 'opening_balance' => 0],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($accounts as $accountData) {
            try {
                $account = FinancialAccount::firstOrCreate(
                    [
                        'account_name' => $accountData['account_name'],
                    ],
                    [
                        'account_number' => $accountData['account_code'],
                        'account_type' => $accountData['account_type'],
                        'account_category' => $accountData['account_category'],
                        'current_balance' => $accountData['opening_balance'],
                        'opening_balance' => $accountData['opening_balance'],
                        'currency' => 'USD',
                        'status' => 'active',
                        'description' => 'Seeded from Chart of Accounts',
                        'created_by' => $admin->id,
                    ]
                );

                if ($account->wasRecentlyCreated) {
                    $created++;
                } else {
                    $skipped++;
                }
            } catch (\Exception $e) {
                $this->command->warn("Failed to create account: {$accountData['account_name']} - {$e->getMessage()}");
                $skipped++;
            }
        }

        $this->command->info("✅ Chart of Accounts seeding completed!");
        $this->command->info("   Created: {$created} accounts");
        $this->command->info("   Skipped (already exist): {$skipped} accounts");
    }
}
