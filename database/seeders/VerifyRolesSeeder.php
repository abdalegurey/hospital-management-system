<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class VerifyRolesSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'Admin',
            'Receptionist',
            'Doctor',
            'Pharmacist',
            'Lab_Technician',
            'Radiologist',
            'HR_Manager',
            'Finance_Officer',
            'Accountant',
            'Nurse'
        ];

        $this->command->info('=== Verifying Roles in Database ===');
        
        // Check ENUM values in users.role column
        $result = DB::select("SHOW COLUMNS FROM users WHERE Field = 'role'");
        if (!empty($result)) {
            $this->command->info('Current ENUM definition: ' . $result[0]->Type);
            preg_match_all("/'([^']+)'/", $result[0]->Type, $matches);
            $existingRoles = $matches[1] ?? [];
            $this->command->info('Available roles in ENUM: ' . implode(', ', $existingRoles));
        }

        // Ensure all roles exist in Spatie Permission system
        $this->command->info("\n=== Creating Roles in Spatie Permission System ===");
        foreach ($roles as $roleName) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $this->command->info("✓ Role '{$roleName}' ready");
        }

        $this->command->info("\n=== All Roles Available ===");
        $allRoles = Role::all();
        foreach ($allRoles as $role) {
            $this->command->info("- {$role->name}");
        }

        $this->command->info("\n✅ You can now choose any of these roles from the dropdown in phpMyAdmin!");
    }
}




