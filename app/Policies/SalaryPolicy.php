<?php

namespace App\Policies;

use App\Models\SalaryRecord;
use App\Models\User;

class SalaryPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        $userRole = trim($user->role ?? '');
        $userRoleLower = strtolower($userRole);
        
        // Check multiple role variations (case-insensitive)
        $allowedRoles = [
            'hr_manager', 'hr manager', 'hrmanager',
            'admin',
            'accountant'
        ];
        
        $isAllowed = false;
        foreach ($allowedRoles as $allowedRole) {
            if (strtolower($allowedRole) === $userRoleLower) {
                $isAllowed = true;
                break;
            }
        }
        
        // Also check normalized (remove underscores and spaces)
        if (!$isAllowed) {
            $normalizedUserRole = strtolower(str_replace(['_', ' '], '', $userRole));
            $normalizedAllowed = ['hrmanager', 'admin', 'accountant'];
            $isAllowed = in_array($normalizedUserRole, $normalizedAllowed);
        }
        
        return $isAllowed;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, SalaryRecord $salaryRecord): bool
    {
        // Case-insensitive role check
        $normalizedRole = strtolower(trim($user->role ?? ''));
        $allowedRoles = ['hr_manager', 'hr manager', 'hrmanager', 'admin', 'accountant'];
        return in_array($normalizedRole, $allowedRoles);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Case-insensitive role check
        $normalizedRole = strtolower(trim($user->role ?? ''));
        $allowedRoles = ['hr_manager', 'hr manager', 'hrmanager', 'admin'];
        return in_array($normalizedRole, $allowedRoles);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, SalaryRecord $salaryRecord): bool
    {
        // HR_Manager and Admin can edit, but only if unpaid
        $normalizedRole = strtolower(trim($user->role ?? ''));
        $allowedRoles = ['hr_manager', 'hr manager', 'hrmanager', 'admin'];
        if (!in_array($normalizedRole, $allowedRoles)) {
            return false;
        }
        
        return $salaryRecord->payment_status === 'unpaid';
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SalaryRecord $salaryRecord): bool
    {
        // Only Admin can delete, and only if unpaid
        $normalizedRole = strtolower(trim($user->role ?? ''));
        return $normalizedRole === 'admin' && $salaryRecord->payment_status === 'unpaid';
    }

    /**
     * Determine whether the user can pay the salary.
     */
    public function pay(User $user, SalaryRecord $salaryRecord): bool
    {
        // Only Admin and Accountant can pay salaries
        // HR_Manager CANNOT pay salaries
        $normalizedRole = strtolower(trim($user->role ?? ''));
        $allowedRoles = ['admin', 'accountant'];
        return in_array($normalizedRole, $allowedRoles) && $salaryRecord->payment_status === 'unpaid';
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, SalaryRecord $salaryRecord): bool
    {
        $normalizedRole = strtolower(trim($user->role ?? ''));
        return $normalizedRole === 'admin';
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, SalaryRecord $salaryRecord): bool
    {
        $normalizedRole = strtolower(trim($user->role ?? ''));
        return $normalizedRole === 'admin';
    }
}
