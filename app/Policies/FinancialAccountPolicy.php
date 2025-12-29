<?php

namespace App\Policies;

use App\Models\FinancialAccount;
use App\Models\User;

class FinancialAccountPolicy
{
    /**
     * Determine if user can view any accounts
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Accountant']);
    }

    /**
     * Determine if user can view the account
     */
    public function view(User $user, FinancialAccount $account): bool
    {
        return in_array($user->role, ['Admin', 'Accountant']);
    }

    /**
     * Determine if user can create accounts
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Accountant']);
    }

    /**
     * Determine if user can update the account
     */
    public function update(User $user, FinancialAccount $account): bool
    {
        return in_array($user->role, ['Admin', 'Accountant']);
    }

    /**
     * Determine if user can delete the account
     */
    public function delete(User $user, FinancialAccount $account): bool
    {
        return in_array($user->role, ['Admin', 'Accountant']);
    }

    /**
     * Determine if user can manage account balance
     */
    public function manageBalance(User $user, FinancialAccount $account): bool
    {
        return in_array($user->role, ['Admin', 'Accountant']);
    }

    /**
     * Determine if user can enable/disable account
     */
    public function toggleStatus(User $user, FinancialAccount $account): bool
    {
        return in_array($user->role, ['Admin', 'Accountant']);
    }

    /**
     * Determine if user can view transactions
     */
    public function viewTransactions(User $user, FinancialAccount $account): bool
    {
        return in_array($user->role, ['Admin', 'Accountant']);
    }

    /**
     * Determine if user can select account for payments (Receptionist, Pharmacist)
     */
    public function selectForPayment(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Accountant', 'Receptionist', 'Pharmacist']);
    }
}















