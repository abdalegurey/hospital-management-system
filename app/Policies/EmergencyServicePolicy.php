<?php

namespace App\Policies;

use App\Models\EmergencyService;
use App\Models\User;

class EmergencyServicePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Admin, HR_Manager, Accountant can view emergency services
        return in_array($user->role, ['Admin', 'HR_Manager', 'Accountant'], true);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EmergencyService $emergencyService): bool
    {
        // Admin, HR_Manager, Accountant can view emergency services
        return in_array($user->role, ['Admin', 'HR_Manager', 'Accountant'], true);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Admin, HR_Manager, Accountant can create emergency services
        return in_array($user->role, ['Admin', 'HR_Manager', 'Accountant'], true);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, EmergencyService $emergencyService): bool
    {
        // Admin, HR_Manager, Accountant can update emergency services
        return in_array($user->role, ['Admin', 'HR_Manager', 'Accountant'], true);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, EmergencyService $emergencyService): bool
    {
        // Admin, HR_Manager, Accountant can delete emergency services
        return in_array($user->role, ['Admin', 'HR_Manager', 'Accountant'], true);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, EmergencyService $emergencyService): bool
    {
        // Admin, HR_Manager, Accountant can restore emergency services
        return in_array($user->role, ['Admin', 'HR_Manager', 'Accountant'], true);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, EmergencyService $emergencyService): bool
    {
        // Only Admin can permanently delete
        return $user->role === 'Admin';
    }
}
