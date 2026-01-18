<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ExpenseType;
use Illuminate\Support\Facades\DB;

class ExpenseTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $expenseTypes = [
            // MANDATORY: Salary Expenses (MUST have employee_id)
            ['expense_name' => 'Salary', 'category' => 'salary', 'status' => 'active'],
            ['expense_name' => 'Staff Salary', 'category' => 'salary', 'status' => 'active'],
            ['expense_name' => 'Doctor Salary', 'category' => 'salary', 'status' => 'active'],
            ['expense_name' => 'Nurse Salary', 'category' => 'salary', 'status' => 'active'],
            ['expense_name' => 'Admin Salary', 'category' => 'salary', 'status' => 'active'],
            
            // MANDATORY: Operational Expenses
            ['expense_name' => 'Operational', 'category' => 'operational', 'status' => 'active'],
            ['expense_name' => 'Consumables', 'category' => 'operational', 'status' => 'active'],
            ['expense_name' => 'Transport', 'category' => 'operational', 'status' => 'active'],
            ['expense_name' => 'Office Supplies', 'category' => 'operational', 'status' => 'active'],
            
            // MANDATORY: Utilities
            ['expense_name' => 'Utilities', 'category' => 'utilities', 'status' => 'active'],
            ['expense_name' => 'Electricity', 'category' => 'utilities', 'status' => 'active'],
            ['expense_name' => 'Water', 'category' => 'utilities', 'status' => 'active'],
            ['expense_name' => 'Internet', 'category' => 'utilities', 'status' => 'active'],
            ['expense_name' => 'Phone', 'category' => 'utilities', 'status' => 'active'],
            
            // MANDATORY: Maintenance
            ['expense_name' => 'Maintenance', 'category' => 'maintenance', 'status' => 'active'],
            ['expense_name' => 'Equipment Maintenance', 'category' => 'maintenance', 'status' => 'active'],
            ['expense_name' => 'Building Maintenance', 'category' => 'maintenance', 'status' => 'active'],
            ['expense_name' => 'Vehicle Maintenance', 'category' => 'maintenance', 'status' => 'active'],
            
            // MANDATORY: Other
            ['expense_name' => 'Other', 'category' => 'other', 'status' => 'active'],
            
            // Professional Fees (Optional but useful)
            ['expense_name' => 'Consultant Fees', 'category' => 'professional_fees', 'status' => 'active'],
            ['expense_name' => 'External Doctor Fees', 'category' => 'professional_fees', 'status' => 'active'],
            ['expense_name' => 'Legal Fees', 'category' => 'professional_fees', 'status' => 'active'],
            ['expense_name' => 'Audit Fees', 'category' => 'professional_fees', 'status' => 'active'],
            
            // Supplier Expenses
            ['expense_name' => 'Vendor Payments', 'category' => 'supplier', 'status' => 'active'],
        ];

        foreach ($expenseTypes as $type) {
            // Check if expense type already exists
            $existing = ExpenseType::where('expense_name', $type['expense_name'])->first();
            
            if (!$existing) {
                ExpenseType::create([
                    'expense_name' => $type['expense_name'],
                    'category' => $type['category'],
                    'status' => $type['status'],
                    'created_by' => 1, // Admin user ID (adjust if needed)
                ]);
            } else {
                // Update existing to include category if missing
                if (!isset($existing->category) || empty($existing->category)) {
                    $existing->update(['category' => $type['category']]);
                }
            }
        }
    }
}
