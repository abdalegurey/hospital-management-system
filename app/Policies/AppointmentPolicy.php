<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function updateStatus(User $user, Appointment $appointment): bool
    {
        // Admin and Receptionist can update any appointment status
        if ($this->isReceptionist($user) || $this->isAdmin($user)) {
            return true;
        }

        // Doctors can update status of their own appointments
        if ($this->isDoctor($user) && $user->doctor && $appointment->doctor_id === $user->doctor->id) {
            return true;
        }

        return false;
    }

    private function isReceptionist(User $user): bool
    {
        $hasSpatieRoles = method_exists($user, 'hasRole');

        return in_array($user->role, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true)
            || ($hasSpatieRoles && ($user->hasRole('Receptionist') || $user->hasRole('Receptionalist')));
    }

    private function isAdmin(User $user): bool
    {
        $hasSpatieRoles = method_exists($user, 'hasRole');

        return in_array($user->role, ['Admin', 'admin'], true)
            || ($hasSpatieRoles && $user->hasRole('Admin'));
    }

    private function isDoctor(User $user): bool
    {
        $hasSpatieRoles = method_exists($user, 'hasRole');

        return in_array($user->role, ['Doctor', 'doctor'], true)
            || ($hasSpatieRoles && $user->hasRole('Doctor'));
    }
}

