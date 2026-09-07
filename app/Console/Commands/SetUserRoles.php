<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetUserRoles extends Command
{
    protected $signature = 'users:set-roles {--email=} {--role=} {--id=}';
    protected $description = 'Set roles for users';

    public function handle()
    {
        $email = $this->option('email');
        $role = $this->option('role');
        $id = $this->option('id');

        $validRoles = ['Admin', 'Receptionist', 'Doctor', 'Radiologist', 'Pharmacist', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse'];
        
        if (!$role || !in_array($role, $validRoles)) {
            $this->error('Invalid role. Valid roles: ' . implode(', ', $validRoles));
            return;
        }

        $query = User::query();

        if ($id) {
            $query->where('id', $id);
        } elseif ($email) {
            $query->where('email', $email);
        } else {
            $this->error('Please provide --id or --email option');
            $this->info('Usage: php artisan users:set-roles --id=1 --role=Admin');
            $this->info('   or: php artisan users:set-roles --email=user@example.com --role=Doctor');
            return;
        }

        $users = $query->get();

        if ($users->isEmpty()) {
            $this->error('No users found matching the criteria.');
            return;
        }

        foreach ($users as $user) {
            $user->role = $role;
            $user->save();
            $this->info("✓ Set role '{$role}' for user: {$user->name} (ID: {$user->id}, Email: {$user->email})");
        }
    }
}
