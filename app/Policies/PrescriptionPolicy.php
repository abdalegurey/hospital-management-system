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
        // Admin, Doctor, Pharmacist, and transplant hair doctors can access listings
        return in_array($user->role, ['Admin', 'Doctor', 'Pharmacist', 'transplant_hear_doctor'], true);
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

        // Doctors can only view their own prescriptions
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if (!$user->doctor) {
                return false;
            }

            return (int) $prescription->doctor_id === (int) $user->doctor->id;
        }

        return false;
    }

    /**
     * Determine whether the user can create prescriptions.
     */
    public function create(User $user): bool
    {
        // Doctors and transplant hair doctors can create prescriptions (must have a linked Doctor profile)
        return in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true) && $user->doctor !== null;
    }

    /**
     * Determine whether the user can update the prescription.
     */
    public function update(User $user, Prescription $prescription): Response
    {
        // Admin and Pharmacist can edit any prescription
        if (in_array($user->role, ['Admin', 'Pharmacist'], true)) {
            return Response::allow();
        }

        // Doctors (including transplant hair doctors) can update their own prescriptions
        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true) || !$user->doctor) {
            return Response::deny('Only doctors, pharmacists, or admins can edit prescriptions.');
        }

        // Check if doctor owns this prescription
        if ($prescription->doctor_id !== $user->doctor->id) {
            return Response::deny('You can only edit your own prescriptions.');
        }

        // Doctors cannot edit completed prescriptions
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
        // Only doctors (including transplant hair doctors) can delete
        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true) || !$user->doctor) {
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
