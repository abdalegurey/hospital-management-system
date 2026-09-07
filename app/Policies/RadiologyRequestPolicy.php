<?php

namespace App\Policies;

use App\Models\RadiologyRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RadiologyRequestPolicy
{
    /**
     * Determine whether the user can view any radiology requests.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            'Admin',
            'Receptionist',
            'Receptionalist',
            'Doctor',
            'Radiologist',
            'Accountant',
            'transplant_hear_doctor',
        ], true);
    }

    /**
     * Determine whether the user can view the radiology request.
     */
    public function view(User $user, RadiologyRequest $radiologyRequest): Response
    {
        // Admin/Receptionist/Accountant/Radiologist can view any request
        if (in_array($user->role, ['Admin', 'Receptionist', 'Receptionalist', 'Accountant', 'Radiologist'], true)) {
            return Response::allow();
        }

        // Doctors (including transplant hair doctors) can only view their own requests
        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true) || !$user->doctor) {
            return Response::deny('Only doctors can view radiology requests.');
        }

        if ((int)$radiologyRequest->doctor_id !== (int)$user->doctor->id) {
            return Response::deny('You can only view your own radiology requests.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can update the radiology request.
     */
    public function update(User $user, RadiologyRequest $radiologyRequest): Response
    {
        if ($radiologyRequest->status === \App\Models\RadiologyRequest::STATUS_CANCELLED) {
            return Response::deny('Cannot edit cancelled radiology requests.');
        }

        if (in_array($radiologyRequest->payment_status, ['Paid', 'paid'], true)) {
            return Response::deny('Cannot edit radiology requests that have been paid.');
        }

        // Admin/Receptionist can update unpaid requests
        if (in_array($user->role, ['Admin', 'Receptionist', 'Receptionalist'], true)) {
            return Response::allow();
        }

        // Doctors (including transplant hair doctors) can update their own unpaid requests
        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true) || !$user->doctor) {
            return Response::deny('Only doctors can edit radiology requests.');
        }

        if ((int)$radiologyRequest->doctor_id !== (int)$user->doctor->id) {
            return Response::deny('You can only edit your own radiology requests.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete the radiology request.
     */
    public function delete(User $user, RadiologyRequest $radiologyRequest): Response
    {
        if ($radiologyRequest->status === \App\Models\RadiologyRequest::STATUS_CANCELLED) {
            return Response::deny('Cannot delete cancelled radiology requests.');
        }

        if (in_array($radiologyRequest->payment_status, ['Paid', 'paid'], true)) {
            return Response::deny('Cannot delete radiology requests that have been paid.');
        }

        // Admin/Receptionist can delete unpaid requests
        if (in_array($user->role, ['Admin', 'Receptionist', 'Receptionalist'], true)) {
            return Response::allow();
        }

        // Doctors (including transplant hair doctors) can delete their own unpaid requests
        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true) || !$user->doctor) {
            return Response::deny('Only doctors can delete radiology requests.');
        }

        if ((int)$radiologyRequest->doctor_id !== (int)$user->doctor->id) {
            return Response::deny('You can only delete your own radiology requests.');
        }

        return Response::allow();
    }
}
















