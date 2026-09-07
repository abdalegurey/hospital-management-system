<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolesSeeder extends Seeder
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

        foreach ($roles as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $this->command->info("✓ Role '{$roleName}' created/verified in Spatie roles table");
        }

        $this->command->info('All roles have been seeded successfully!');
    }
}




