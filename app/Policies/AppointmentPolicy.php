<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function updateStatus(User $user, Appointment $appointment): bool
    {
        return $this->isReceptionist($user) || $this->isAdmin($user);
    }

    private function isReceptionist(User $user): bool
    {
        $hasSpatieRoles = method_exists($user, 'hasRole');

        return in_array($user->role, ['Receptionist', 'receptionist'], true)
            || ($hasSpatieRoles && $user->hasRole('Receptionist'));
    }

    private function isAdmin(User $user): bool
    {
        $hasSpatieRoles = method_exists($user, 'hasRole');

        return in_array($user->role, ['Admin', 'admin'], true)
            || ($hasSpatieRoles && $user->hasRole('Admin'));
    }
}

