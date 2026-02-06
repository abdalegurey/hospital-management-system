<?php

namespace App\Policies;

use App\Models\LabRequest;
use App\Models\User;
use App\Services\DoctorProfileService;
use Illuminate\Auth\Access\Response;

class LabRequestPolicy
{
    /**
     * Determine whether the user can view any lab requests.
     */
    public function viewAny(User $user): bool
    {
        // Doctors, Lab Technicians, Receptionists, and Admin can view lab requests
        // HR_Manager should NOT have access to lab requests
        return in_array($user->role, ['Admin', 'Doctor', 'transplant_hear_doctor', 'Lab Technician', 'Lab_Technician', 'Receptionist'], true);
    }

    /**
     * Determine whether the user can view the lab request.
     */
    public function view(User $user, LabRequest $labRequest): bool
    {
        // Admin can view any request
        if ($user->role === 'Admin') {
            return true;
        }

        // Doctor (including transplant hair doctor) can view only their own requests
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ($user->role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile($user);
            }
            return $labRequest->doctor_id === $user->doctor->id;
        }

        // Lab Technician can view paid/processing requests
        if (in_array($user->role, ['Lab Technician', 'Lab_Technician'], true)) {
            return $labRequest->payment_status === 'Paid';
        }

        // Receptionist can view all requests (for payment processing)
        if ($user->role === 'Receptionist') {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create lab requests.
     */
    public function create(User $user): bool
    {
        // Admin, Receptionist, and Doctors can create lab requests
        if ($user->role === 'Admin') {
            return true;
        }
        
        if (in_array($user->role, ['Receptionist', 'Receptionalist'], true)) {
            return true;
        }
        
        if ($user->role === 'Doctor' && $user->doctor !== null) {
            return true;
        }

        if ($user->role === 'transplant_hear_doctor') {
            // Doctor profile will be provisioned on demand by controllers/middleware.
            return true;
        }
        
        return false;
    }

    /**
     * Determine whether the user can update the lab request.
     */
    public function update(User $user, LabRequest $labRequest): Response
    {
        // Admin can update unpaid requests
        if ($user->role === 'Admin') {
            if ($labRequest->payment_status === 'Paid' || $labRequest->status === LabRequest::STATUS_CANCELLED) {
                return Response::deny('Cannot edit lab requests that are paid or cancelled.');
            }
            return Response::allow();
        }

        // Receptionist can update unpaid requests
        if (in_array($user->role, ['Receptionist', 'Receptionalist'], true)) {
            if ($labRequest->payment_status === 'Paid' || $labRequest->status === LabRequest::STATUS_CANCELLED) {
                return Response::deny('Cannot edit lab requests that are paid or cancelled.');
            }
            return Response::allow();
        }

        // Doctors (including transplant hair doctors) can update their own unpaid requests
        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true) || !$user->doctor) {
            return Response::deny('Only doctors can edit lab requests.');
        }

        if ($labRequest->doctor_id !== $user->doctor->id) {
            return Response::deny('You can only edit your own lab requests.');
        }

        if ($labRequest->payment_status === 'Paid') {
            return Response::deny('Cannot edit lab requests that have been paid or processed.');
        }

        if ($labRequest->status === LabRequest::STATUS_CANCELLED) {
            return Response::deny('Cannot edit cancelled lab requests.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete the lab request.
     */
    public function delete(User $user, LabRequest $labRequest): Response
    {
        // Only doctors (including transplant hair doctors) can delete
        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true) || !$user->doctor) {
            return Response::deny('Only doctors can delete lab requests.');
        }

        // Check if doctor owns this request
        if ($labRequest->doctor_id !== $user->doctor->id) {
            return Response::deny('You can only delete your own lab requests.');
        }

        // Check if request has been paid or completed
        if ($labRequest->payment_status === 'Paid') {
            return Response::deny('Cannot delete lab requests that have been paid or processed.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can restore the lab request.
     */
    public function restore(User $user, LabRequest $labRequest): bool
    {
        // Only admin can restore
        return $user->role === 'Admin';
    }

    /**
     * Determine whether the user can permanently delete the lab request.
     */
    public function forceDelete(User $user, LabRequest $labRequest): bool
    {
        // Only admin can force delete
        return $user->role === 'Admin';
    }

    /**
     * Determine whether the user can view results.
     */
    public function viewResults(User $user, LabRequest $labRequest): bool
    {
        // Admin can view any results
        if ($user->role === 'Admin' || (method_exists($user, 'hasRole') && $user->hasRole('Admin'))) {
            return true;
        }

        // Doctor (including transplant hair doctor) can view results of their own requests
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ($user->role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile($user);
            }

            if (!$user->doctor) {
                return false;
            }

            return $labRequest->doctor_id === $user->doctor->id
                && $labRequest->result_status === 'Completed';
        }

        // Lab Technician can view results they entered
        if (
            in_array($user->role, ['Lab Technician', 'Lab_Technician'], true) ||
            (method_exists($user, 'hasRole') && $user->hasRole('Lab_Technician'))
        ) {
            // Lab technicians can view any request that is paid and assigned for processing or completed
            return $labRequest->payment_status === 'Paid';
        }

        return false;
    }

    public function updateStatus(User $user, LabRequest $labRequest): bool
    {
        $hasSpatieRoles = method_exists($user, 'hasRole');

        if (in_array($user->role, ['Admin', 'Receptionist'], true)) {
            return true;
        }

        if ($hasSpatieRoles && ($user->hasRole('Admin') || $user->hasRole('Receptionist'))) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can view processed lab results and take actions.
     * Only DOCTOR role can access returned lab results workflow.
     */
    public function viewProcessedResults(User $user, LabRequest $labRequest): bool
    {
        // Only Doctor roles can view processed results
        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            return false;
        }
        if ($user->role === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile($user);
        }
        if (!$user->doctor) {
            return false;
        }

        // Check if doctor owns this request
        if ($labRequest->doctor_id !== $user->doctor->id) {
            return false;
        }

        // Check if results are processed
        return $labRequest->isProcessed();
    }

    /**
     * Determine whether the user can take actions on processed results.
     * Only DOCTOR role can take actions.
     */
    public function takeActionOnResults(User $user, LabRequest $labRequest): bool
    {
        // Only Doctor roles can take actions
        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            return false;
        }
        if ($user->role === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile($user);
        }
        if (!$user->doctor) {
            return false;
        }

        // Check if doctor owns this request
        if ($labRequest->doctor_id !== $user->doctor->id) {
            return false;
        }

        // Check if results are processed
        return $labRequest->isProcessed();
    }
}
