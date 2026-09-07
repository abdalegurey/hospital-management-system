<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\FollowUp;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class FollowUpService
{
    /**
     * Create a follow-up record for any doctor action.
     * Only creates if follow_up_days is provided (OPTIONAL).
     *
     * @param Model $action - The action model (Surgery, Prescription, LabRequest, RadiologyRequest, Admission)
     * @param int $patientId
     * @param int $doctorId
     * @param int|null $followUpDays - OPTIONAL: Number of days for follow-up
     * @param string|null $instructions - OPTIONAL: Follow-up instructions
     * @param Carbon|null $actionDate - Date of the action (defaults to now)
     * @return FollowUp|null - Returns null if no follow_up_days provided
     */
    public function createFollowUp(
        Model $action,
        int $patientId,
        int $doctorId,
        ?int $followUpDays = null,
        ?string $instructions = null,
        ?Carbon $actionDate = null
    ): ?FollowUp {
        // If no follow-up days provided, don't create follow-up
        if (!$followUpDays || $followUpDays <= 0) {
            return null;
        }

        $actionDate = $actionDate ?? now();
        $followUpDate = $this->calculateFollowUpDate($actionDate, $followUpDays);

        return FollowUp::create([
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'followupable_type' => get_class($action),
            'followupable_id' => $action->id,
            'follow_up_days' => $followUpDays,
            'follow_up_date' => $followUpDate,
            'follow_up_instructions' => $instructions,
            'status' => FollowUp::STATUS_VALID,
            'created_by' => auth()->id(),
            'action_date' => $actionDate,
        ]);
    }

    /**
     * Calculate follow-up date from action date and days.
     */
    public function calculateFollowUpDate(Carbon $fromDate, int $days): Carbon
    {
        return $fromDate->copy()->addDays($days);
    }

    /**
     * Get the LATEST valid or expired follow-up for a patient (from ANY action).
     * Checks ALL actions: Surgery, Prescription, Lab, Radiology, Admission.
     *
     * @param int $patientId
     * @return FollowUp|null
     */
    public function getLatestFollowUp(int $patientId): ?FollowUp
    {
        return FollowUp::where('patient_id', $patientId)
            ->where('status', '!=', FollowUp::STATUS_COMPLETED)
            ->orderByDesc('action_date')
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * Get the LATEST VALID follow-up for a patient (from ANY action).
     *
     * @param int $patientId
     * @param int|null $doctorId - Optional: filter by doctor
     * @return FollowUp|null
     */
    public function getLatestValidFollowUp(int $patientId, ?int $doctorId = null): ?FollowUp
    {
        $query = FollowUp::where('patient_id', $patientId)
            ->where('status', '!=', FollowUp::STATUS_COMPLETED)
            ->where('follow_up_date', '>=', now());

        if ($doctorId) {
            $query->where('doctor_id', $doctorId);
        }

        return $query->orderByDesc('action_date')
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * Check if patient has ANY valid follow-up (from any action).
     *
     * @param int $patientId
     * @param int|null $doctorId - Optional: filter by doctor
     * @return bool
     */
    public function patientHasValidFollowUp(int $patientId, ?int $doctorId = null): bool
    {
        return $this->getLatestValidFollowUp($patientId, $doctorId) !== null;
    }

    /**
     * Get comprehensive follow-up status for a patient.
     * Returns data for receptionist display.
     *
     * @param int $patientId
     * @param int|null $doctorId - Optional: filter by doctor
     * @return array
     */
    public function getFollowUpStatus(int $patientId, ?int $doctorId = null): array
    {
        $latestFollowUp = $this->getLatestFollowUp($patientId);

        if (!$latestFollowUp) {
            return $this->emptyFollowUpStatus();
        }

        return $this->buildFollowUpStatusArray($latestFollowUp);
    }

    /**
     * Follow-up status scoped to a specific appointment row.
     * New appointments must not inherit unrelated expired follow-ups from prior services.
     */
    public function getFollowUpStatusForAppointment(Appointment $appointment): array
    {
        $usedFollowUp = FollowUp::where('follow_up_appointment_id', $appointment->id)->first();
        if ($usedFollowUp) {
            return $this->buildFollowUpStatusArray($usedFollowUp, completed: true);
        }

        if (!$appointment->isFollowUpAppointment()) {
            $validFollowUp = $this->getLatestValidFollowUp($appointment->patient_id, $appointment->doctor_id);
            if ($validFollowUp) {
                return $this->buildFollowUpStatusArray($validFollowUp);
            }

            return $this->emptyFollowUpStatus();
        }

        $validFollowUp = $this->getLatestValidFollowUp($appointment->patient_id, $appointment->doctor_id);
        if ($validFollowUp) {
            return $this->buildFollowUpStatusArray($validFollowUp);
        }

        return $this->emptyFollowUpStatus();
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyFollowUpStatus(): array
    {
        return [
            'has_follow_up' => false,
            'status' => 'none',
            'follow_up' => null,
            'action_type' => null,
            'action_date' => null,
            'follow_up_date' => null,
            'days_remaining' => null,
            'is_valid' => false,
            'is_expired' => false,
            'is_completed' => false,
            'instructions' => null,
            'doctor_name' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFollowUpStatusArray(FollowUp $followUp, bool $completed = false): array
    {
        if (!$completed) {
            $followUp->updateStatus();
            $followUp->refresh();
        }

        $isValid = !$completed && $followUp->isValid();

        return [
            'has_follow_up' => true,
            'status' => $completed ? 'completed' : ($isValid ? 'valid' : 'expired'),
            'follow_up' => $followUp,
            'action_type' => $followUp->action_type,
            'action_date' => $followUp->action_date,
            'follow_up_date' => $followUp->follow_up_date,
            'days_remaining' => $followUp->getDaysRemaining(),
            'is_valid' => $isValid,
            'is_expired' => !$completed && !$isValid,
            'is_completed' => $completed,
            'instructions' => $followUp->follow_up_instructions,
            'doctor_name' => $followUp->doctor ? "Dr. {$followUp->doctor->first_name} {$followUp->doctor->last_name}" : 'Unknown',
        ];
    }

    /**
     * Determine appointment type based on follow-up status.
     * This is used during appointment creation.
     *
     * @param int $patientId
     * @param int $doctorId
     * @return array
     */
    public function determineAppointmentType(int $patientId, int $doctorId): array
    {
        $followUpStatus = $this->getFollowUpStatus($patientId, $doctorId);

        if ($followUpStatus['is_valid']) {
            return [
                'type' => 'follow_up',
                'fee' => 0,
                'follow_up_id' => $followUpStatus['follow_up']->id,
                'message' => "Valid follow-up from {$followUpStatus['action_type']} - No consultation fee required",
                'action_type' => $followUpStatus['action_type'],
                'action_date' => $followUpStatus['action_date'],
                'follow_up_date' => $followUpStatus['follow_up_date'],
                'days_remaining' => $followUpStatus['days_remaining'],
                'instructions' => $followUpStatus['instructions'],
            ];
        }

        // Get doctor's consultation fee for new appointment
        $doctor = \App\Models\Doctor::find($doctorId);
        $consultationFee = $doctor->consultation_fee ?? 500;

        $message = 'New appointment - Consultation fee: $' . number_format($consultationFee, 2);
        
        if ($followUpStatus['has_follow_up'] && $followUpStatus['is_expired']) {
            $message = "Previous follow-up expired - New consultation fee: $" . number_format($consultationFee, 2);
        }

        return [
            'type' => 'new_appointment',
            'fee' => $consultationFee,
            'follow_up_id' => null,
            'message' => $message,
            'action_type' => null,
            'action_date' => null,
            'follow_up_date' => null,
            'days_remaining' => null,
            'instructions' => null,
        ];
    }

    /**
     * Mark a follow-up as completed (used) when patient returns.
     *
     * @param int $followUpId
     * @param int|null $appointmentId - The appointment created from this follow-up
     * @return void
     */
    public function markFollowUpCompleted(int $followUpId, ?int $appointmentId = null): void
    {
        $followUp = FollowUp::find($followUpId);
        
        if ($followUp) {
            $followUp->markAsCompleted($appointmentId);
        }
    }

    /**
     * Get all follow-ups for a patient (history).
     *
     * @param int $patientId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPatientFollowUpHistory(int $patientId)
    {
        return FollowUp::with(['doctor', 'followupable', 'followUpAppointment'])
            ->where('patient_id', $patientId)
            ->orderByDesc('action_date')
            ->get();
    }

    /**
     * Update all expired follow-ups (can be run daily via cron).
     *
     * @return int - Number of follow-ups updated
     */
    public function updateExpiredFollowUps(): int
    {
        return FollowUp::where('status', FollowUp::STATUS_VALID)
            ->where('follow_up_date', '<', now())
            ->update(['status' => FollowUp::STATUS_EXPIRED]);
    }

    /**
     * Get all patients with valid follow-ups (for reminders).
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPatientsWithValidFollowUps()
    {
        return FollowUp::with(['patient', 'doctor', 'followupable'])
            ->where('status', FollowUp::STATUS_VALID)
            ->where('follow_up_date', '>=', now())
            ->orderBy('follow_up_date')
            ->get();
    }

    /**
     * Get all patients with expired follow-ups (for reminders).
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPatientsWithExpiredFollowUps()
    {
        return FollowUp::with(['patient', 'doctor', 'followupable'])
            ->where('status', FollowUp::STATUS_EXPIRED)
            ->orderBy('follow_up_date', 'desc')
            ->get();
    }

    /**
     * Check if a specific action has a follow-up.
     *
     * @param Model $action
     * @return FollowUp|null
     */
    public function getFollowUpForAction(Model $action): ?FollowUp
    {
        return FollowUp::where('followupable_type', get_class($action))
            ->where('followupable_id', $action->id)
            ->first();
    }

    /**
     * Delete a follow-up (if doctor wants to cancel it).
     *
     * @param int $followUpId
     * @return bool
     */
    public function deleteFollowUp(int $followUpId): bool
    {
        $followUp = FollowUp::find($followUpId);
        
        if ($followUp && $followUp->status !== FollowUp::STATUS_COMPLETED) {
            return $followUp->delete();
        }

        return false;
    }
}
