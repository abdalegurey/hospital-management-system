<?php

namespace App\Policies;

use App\Models\HRStaff;
use App\Models\User;

class EmployeePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['HR_Manager', 'Admin', 'admin']);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, HRStaff $employee): bool
    {
        return in_array($user->role, ['HR_Manager', 'Admin', 'admin']);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['HR_Manager', 'Admin', 'admin']);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, HRStaff $employee): bool
    {
        return in_array($user->role, ['HR_Manager', 'Admin', 'admin']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, HRStaff $employee): bool
    {
        return in_array($user->role, ['Admin', 'admin']);
    }

    /**
     * Determine whether the user can approve the employee.
     */
    public function approve(User $user, HRStaff $employee): bool
    {
        // Only Admin can approve employees
        return in_array($user->role, ['Admin', 'admin']) && $employee->status === 'pending';
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, HRStaff $employee): bool
    {
        return in_array($user->role, ['Admin', 'admin']);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, HRStaff $employee): bool
    {
        return in_array($user->role, ['Admin', 'admin']);
    }
}
