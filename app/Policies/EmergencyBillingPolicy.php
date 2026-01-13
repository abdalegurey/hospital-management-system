<?php

namespace App\Policies;

use App\Models\EmergencyBilling;
use App\Models\User;

class EmergencyBillingPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Receptionist, Admin, Accountant can view emergency billings
        return in_array($user->role, ['Receptionist', 'Admin', 'Accountant'], true);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EmergencyBilling $emergencyBilling): bool
    {
        // Receptionist, Admin, Accountant can view emergency billings
        return in_array($user->role, ['Receptionist', 'Admin', 'Accountant'], true);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only Receptionist can create emergency billings
        return $user->role === 'Receptionist';
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, EmergencyBilling $emergencyBilling): bool
    {
        // Receptionist can edit payments, Admin and Accountant can view all
        if ($user->role === 'Receptionist') {
            return true; // Receptionist can edit payments
        }
        
        // Admin and Accountant can view but not edit (edit is for Receptionist only)
        return in_array($user->role, ['Admin', 'Accountant'], true);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, EmergencyBilling $emergencyBilling): bool
    {
        // Only Admin can delete
        return $user->role === 'Admin';
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, EmergencyBilling $emergencyBilling): bool
    {
        // Admin and Accountant can restore
        return in_array($user->role, ['Admin', 'Accountant'], true);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, EmergencyBilling $emergencyBilling): bool
    {
        // Only Admin can permanently delete
        return $user->role === 'Admin';
    }
}
