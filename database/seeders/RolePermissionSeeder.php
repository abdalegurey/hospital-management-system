<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $guard = 'web';

        $permissions = [
            'patients.view-any',
            'patients.manage',
            'patients.analytics',
            'appointments.create',
            'appointments.manage',
            'appointments.view-own',
            'appointments.analytics',
            'consultation-fees.manage',
            'lab.tests.manage',
            'lab.requests.create',
            'lab.requests.process',
            'lab.results.view',
            'lab.payments.manage',
            'radiology.tests.manage',
            'radiology.requests.create',
            'radiology.requests.process',
            'radiology.results.view',
            'radiology.payments.manage',
            'pharmacy.manage',
            'finance.manage',
            'finance.analytics',
            'hr.manage',
            'hr.analytics',
            'analytics.receptionist',
            'analytics.finance',
            'notifications.receive.appointments',
            'notifications.receive.lab',
            'notifications.receive.radiology',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => $guard]);
        }

        $roles = [
            'Admin' => $permissions,
            'Receptionist' => [
                'patients.view-any',
                'patients.manage',
                'appointments.create',
                'appointments.manage',
                'appointments.analytics',
                'patients.analytics',
                'lab.requests.create',
                'lab.payments.manage',
                'radiology.requests.create',
                'radiology.payments.manage',
                'analytics.receptionist',
                'notifications.receive.appointments',
                'notifications.receive.lab',
                'notifications.receive.radiology',
            ],
            'Doctor' => [
                'patients.view-any',
                'appointments.view-own',
                'lab.requests.create',
                'lab.results.view',
                'radiology.requests.create',
                'radiology.results.view',
                'notifications.receive.lab',
                'notifications.receive.radiology',
                'notifications.receive.appointments',
            ],
            'Lab_Technician' => [
                'lab.tests.manage',
                'lab.requests.process',
                'lab.results.view',
                'notifications.receive.lab',
            ],
            'Radiologist' => [
                'radiology.tests.manage',
                'radiology.requests.process',
                'radiology.results.view',
                'notifications.receive.radiology',
            ],
            'Radiology_Technician' => [
                'radiology.tests.manage',
                'radiology.requests.process',
                'radiology.results.view',
                'notifications.receive.radiology',
            ],
            'HR_Manager' => [
                'hr.manage',
                'hr.analytics',
                'consultation-fees.manage',
                'patients.view-any',
            ],
            'Finance_Officer' => [
                'finance.manage',
                'finance.analytics',
                'analytics.finance',
            ],
            'Accountant' => [
                'finance.manage',
                'finance.analytics',
            ],
            'Pharmacist' => [
                'pharmacy.manage',
            ],
            'Nurse' => [
                'patients.view-any',
                'appointments.view-own',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => $guard]
            );

            $role->syncPermissions($rolePermissions);
        }

        User::query()->each(function (User $user) {
            $user->syncSpatieRoleFromColumn();
        });
    }
}

