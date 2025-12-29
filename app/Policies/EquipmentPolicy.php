<?php

namespace App\Policies;

use App\Models\Equipment;
use App\Models\User;

class EquipmentPolicy
{
    /**
     * Determine whether the user can view any equipment.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['Admin', 'HR_Manager'], true);
    }

    /**
     * Determine whether the user can view the equipment.
     */
    public function view(User $user, Equipment $equipment): bool
    {
        return in_array($user->role, ['Admin', 'HR_Manager'], true);
    }

    /**
     * Determine whether the user can create equipment.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['Admin', 'HR_Manager'], true);
    }

    /**
     * Determine whether the user can update the equipment.
     */
    public function update(User $user, Equipment $equipment): bool
    {
        return in_array($user->role, ['Admin', 'HR_Manager'], true);
    }

    /**
     * Determine whether the user can delete the equipment.
     */
    public function delete(User $user, Equipment $equipment): bool
    {
        return in_array($user->role, ['Admin', 'HR_Manager'], true);
    }
}





