<?php

namespace App\Services;

use App\Events\AppointmentStarted;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\Prescription;
use App\Models\RadiologyRequest;
use App\Models\StatusChangeLog;
use App\Models\Surgery;
use Illuminate\Support\Facades\Auth;

class AppointmentStatusService
{
    public function markInProgressFromConsultation(?int $appointmentId): void
    {
        if (! $appointmentId) {
            return;
        }

        $appointment = Appointment::find($appointmentId);
        if (! $appointment) {
            return;
        }

        if (in_array($appointment->status, [Appointment::STATUS_CANCELLED, Appointment::STATUS_COMPLETED], true)) {
            return;
        }

        if ($appointment->status === Appointment::STATUS_IN_PROGRESS) {
            return;
        }

        $previousStatus = $appointment->status;
        $appointment->status = Appointment::STATUS_IN_PROGRESS;
        $appointment->save();

        $this->logStatusChange($appointment, Appointment::STATUS_IN_PROGRESS);

        if ($previousStatus !== Appointment::STATUS_IN_PROGRESS) {
            AppointmentStarted::dispatch($appointment);
        }
    }

    public function tryMarkCompletedFromConsultation(?int $appointmentId): void
    {
        if (! $appointmentId) {
            return;
        }

        $appointment = Appointment::find($appointmentId);
        if (! $appointment) {
            return;
        }

        if ($appointment->status === Appointment::STATUS_CANCELLED) {
            return;
        }

        if ($appointment->status === Appointment::STATUS_COMPLETED) {
            return;
        }

        if (! $this->allLinkedConsultationActionsComplete($appointment)) {
            return;
        }

        $appointment->status = Appointment::STATUS_COMPLETED;
        $appointment->completed_at = now();
        $appointment->save();

        $this->logStatusChange($appointment, Appointment::STATUS_COMPLETED);
    }

    public function allLinkedConsultationActionsComplete(Appointment $appointment): bool
    {
        $hasAny = false;

        $prescriptions = Prescription::query()
            ->where('appointment_id', $appointment->id)
            ->where('status', '!=', 'Cancelled')
            ->get();

        if ($prescriptions->isNotEmpty()) {
            $hasAny = true;
            foreach ($prescriptions as $prescription) {
                if ($prescription->status !== 'Completed') {
                    return false;
                }
            }
        }

        $labRequests = LabRequest::query()
            ->where('appointment_id', $appointment->id)
            ->where('status', '!=', LabRequest::STATUS_CANCELLED)
            ->get();

        if ($labRequests->isNotEmpty()) {
            $hasAny = true;
            foreach ($labRequests as $labRequest) {
                if (! $this->isLabRequestFulfilled($labRequest)) {
                    return false;
                }
            }
        }

        $radiologyRequests = RadiologyRequest::query()
            ->where('appointment_id', $appointment->id)
            ->where('status', '!=', RadiologyRequest::STATUS_CANCELLED)
            ->get();

        if ($radiologyRequests->isNotEmpty()) {
            $hasAny = true;
            foreach ($radiologyRequests as $radiologyRequest) {
                if (! $this->isRadiologyRequestFulfilled($radiologyRequest)) {
                    return false;
                }
            }
        }

        $surgeries = Surgery::query()
            ->where('appointment_id', $appointment->id)
            ->whereNotIn('status', ['Cancelled', 'cancelled'])
            ->get();

        if ($surgeries->isNotEmpty()) {
            $hasAny = true;
            foreach ($surgeries as $surgery) {
                if (! $this->isSurgeryFulfilled($surgery)) {
                    return false;
                }
            }
        }

        $admissions = Admission::query()
            ->where('appointment_id', $appointment->id)
            ->where('status', '!=', 'Cancelled')
            ->get();

        if ($admissions->isNotEmpty()) {
            $hasAny = true;
            foreach ($admissions as $admission) {
                if (! $this->isAdmissionFulfilled($admission)) {
                    return false;
                }
            }
        }

        return $hasAny;
    }

    private function isLabRequestFulfilled(LabRequest $labRequest): bool
    {
        if ($labRequest->approval_status === LabRequest::APPROVAL_APPROVED) {
            return true;
        }

        return in_array($labRequest->payment_status, ['Paid', 'Partial', 'Unpaid Allowed'], true);
    }

    private function isRadiologyRequestFulfilled(RadiologyRequest $radiologyRequest): bool
    {
        if ($radiologyRequest->approved || $radiologyRequest->approval_status === 'Approved') {
            return true;
        }

        return in_array($radiologyRequest->payment_status, ['Paid', 'Partial'], true);
    }

    private function isSurgeryFulfilled(Surgery $surgery): bool
    {
        if (in_array($surgery->payment_status, ['paid', 'partially_paid'], true)) {
            return true;
        }

        return in_array($surgery->status, ['Completed', 'completed'], true);
    }

    private function isAdmissionFulfilled(Admission $admission): bool
    {
        return in_array($admission->status, ['Discharged', 'Early Discharge'], true);
    }

    private function logStatusChange(Appointment $appointment, string $newStatus): void
    {
        StatusChangeLog::create([
            'receptionist_id' => Auth::id(),
            'appointment_id' => $appointment->id,
            'lab_request_id' => null,
            'new_status' => $newStatus,
        ]);
    }
}
