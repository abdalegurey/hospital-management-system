<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SetDefaultUserRolesSeeder extends Seeder
{
    public function run(): void
    {
        // Set roles for existing users based on email patterns or manually
        $users = User::whereNull('role')->get();
        
        foreach ($users as $user) {
            // Default role - you can customize this logic
            $user->role = 'Admin'; // or set based on email, name, etc.
            $user->status = 'active';
            $user->save();
            
            $this->command->info("Set role '{$user->role}' for user: {$user->name} ({$user->email})");
        }
        
        // Or set specific users manually:
        /*
        User::where('email', 'abdalegureyguled@gmail.com')->update(['role' => 'Admin']);
        User::where('email', 'abdaleguleddev@gmail.com')->update(['role' => 'Doctor']);
        */
        
        $this->command->info('Default roles set for users without roles.');
    }
}




