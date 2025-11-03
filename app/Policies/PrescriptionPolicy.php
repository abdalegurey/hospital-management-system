<?php

namespace App\Policies;

use App\Models\Prescription;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PrescriptionPolicy
{
    /**
     * Determine whether the user can view any prescriptions.
     */
    public function viewAny(User $user): bool
    {
        // Admin, Doctor, Pharmacist can view all prescriptions
        return in_array($user->role, ['Admin', 'Doctor', 'Pharmacist']);
    }

    /**
     * Determine whether the user can view the prescription.
     */
    public function view(User $user, Prescription $prescription): bool
    {
        // Admin and Pharmacist can view any prescription
        if (in_array($user->role, ['Admin', 'Pharmacist'])) {
            return true;
        }

        // Doctor can view all prescriptions (including others for reference)
        if ($user->role === 'Doctor') {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create prescriptions.
     */
    public function create(User $user): bool
    {
        // Only doctors can create prescriptions
        return $user->role === 'Doctor' && $user->doctor !== null;
    }

    /**
     * Determine whether the user can update the prescription.
     */
    public function update(User $user, Prescription $prescription): Response
    {
        // Only doctors can update
        if ($user->role !== 'Doctor' || !$user->doctor) {
            return Response::deny('Only doctors can edit prescriptions.');
        }

        // Check if doctor owns this prescription
        if ($prescription->doctor_id !== $user->doctor->id) {
            return Response::deny('You can only edit your own prescriptions.');
        }

        // Check if prescription is completed
        if ($prescription->status === 'Completed') {
            return Response::deny('Cannot edit a completed prescription. It has already been processed by the pharmacy.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete the prescription.
     */
    public function delete(User $user, Prescription $prescription): Response
    {
        // Only doctors can delete
        if ($user->role !== 'Doctor' || !$user->doctor) {
            return Response::deny('Only doctors can delete prescriptions.');
        }

        // Check if doctor owns this prescription
        if ($prescription->doctor_id !== $user->doctor->id) {
            return Response::deny('You can only delete your own prescriptions.');
        }

        // Check if prescription is completed
        if ($prescription->status === 'Completed') {
            return Response::deny('Cannot delete a completed prescription. It has already been processed by the pharmacy.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can restore the prescription.
     */
    public function restore(User $user, Prescription $prescription): bool
    {
        // Only admin can restore
        return $user->role === 'Admin';
    }

    /**
     * Determine whether the user can permanently delete the prescription.
     */
    public function forceDelete(User $user, Prescription $prescription): bool
    {
        // Only admin can force delete
        return $user->role === 'Admin';
    }
}
