<?php

namespace App\Services;

use App\Models\Surgery;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SurgeryService
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Create a new surgery
     * 
     * @param array $data
     * @return Surgery
     * @throws ValidationException
     */
    public function create(array $data): Surgery
    {
        // Validate input data
        $validated = $this->validateCreate($data);

        DB::beginTransaction();
        try {
            // Set receptionist_id if not provided (current user if receptionist)
            if (!isset($validated['receptionist_id'])) {
                $user = Auth::user();
                if ($user && in_array(strtolower($user->role), ['receptionist', 'admin'])) {
                    $validated['receptionist_id'] = $user->id;
                }
            }

            // Set default status
            $validated['status'] = $validated['status'] ?? 'scheduled';
            $validated['payment_status'] = $validated['payment_status'] ?? 'pending';

            // Combine scheduled_date and scheduled_time if both provided
            if (isset($validated['scheduled_date']) && isset($validated['scheduled_time'])) {
                $validated['scheduled_date'] = $validated['scheduled_date'] . ' ' . $validated['scheduled_time'];
            }

            // Create surgery
            $surgery = Surgery::create($validated);

            // If payment is already made, update revenue
            if ($surgery->payment_status === 'paid') {
                $surgery->updateRevenue();
            }

            // Send notification to receptionist if payment is pending
            if ($surgery->payment_status === 'pending') {
                $this->notificationService->notifyReceptionistSurgeryAwaitingPayment($surgery);
            }

            DB::commit();
            return $surgery->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update surgery
     * 
     * @param Surgery $surgery
     * @param array $data
     * @return Surgery
     * @throws ValidationException
     */
    public function update(Surgery $surgery, array $data): Surgery
    {
        $validated = $this->validateUpdate($data, $surgery);

        DB::beginTransaction();
        try {
            // Combine scheduled_date and scheduled_time if both provided
            if (isset($validated['scheduled_date']) && isset($validated['scheduled_time'])) {
                $validated['scheduled_date'] = $validated['scheduled_date'] . ' ' . $validated['scheduled_time'];
            }

            $surgery->update($validated);

            // If payment status changed to paid, notify doctor
            if ($surgery->wasChanged('payment_status') && $surgery->payment_status === 'paid') {
                $this->notificationService->notifyDoctorSurgeryPaid($surgery);
                $this->notificationService->notifyReceptionistSurgeryPaymentConfirmed($surgery);
            }

            DB::commit();
            return $surgery->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update surgery status
     * 
     * @param Surgery $surgery
     * @param string $status
     * @return Surgery
     */
    public function updateStatus(Surgery $surgery, string $status): Surgery
    {
        $validStatuses = ['scheduled', 'in_progress', 'completed', 'cancelled'];
        
        if (!in_array($status, $validStatuses)) {
            throw new \InvalidArgumentException("Invalid status: {$status}");
        }

        // If completing surgery, ensure payment is made
        if ($status === 'completed' && !$surgery->isPaid()) {
            throw new \InvalidArgumentException("Cannot complete surgery: Payment is not fully completed.");
        }

        $surgery->status = $status;
        $surgery->save();

        return $surgery->fresh();
    }

    /**
     * Process payment for surgery
     * 
     * @param Surgery $surgery
     * @param array $paymentData
     * @return Surgery
     * @throws ValidationException
     */
    public function processPayment(Surgery $surgery, array $paymentData): Surgery
    {
        $validated = Validator::make($paymentData, [
            'amount_paid' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0|max:' . ($surgery->cost ?? 0),
            'payment_method' => 'nullable|in:cash,card,mobile,bank_transfer,insurance,other',
            'payment_received_by' => 'nullable|exists:users,id',
            'payment_date' => 'nullable|date',
        ])->validate();

        // Set receptionist who processed payment
        if (!isset($validated['payment_received_by'])) {
            $validated['payment_received_by'] = Auth::id();
        }

        // Set payment date if not provided
        if (!isset($validated['payment_date'])) {
            $validated['payment_date'] = now();
        }

        // Update discount if provided
        if (isset($validated['discount'])) {
            $surgery->discount = $validated['discount'];
        }

        // Update amount paid
        $surgery->amount_paid = $validated['amount_paid'];
        $surgery->payment_method = $validated['payment_method'] ?? null;
        $surgery->payment_received_by = $validated['payment_received_by'];
        $surgery->payment_date = $validated['payment_date'];

        // Update payment status (automatically handled by model)
        $surgery->updatePaymentStatus();
        
        // Save surgery (validation will happen in model)
        $surgery->save();

        // Notify doctor if payment is complete
        if ($surgery->payment_status === 'paid') {
            $this->notificationService->notifyDoctorSurgeryPaid($surgery);
            $this->notificationService->notifyReceptionistSurgeryPaymentConfirmed($surgery);
        }

        return $surgery->fresh();
    }

    /**
     * Get surgeries by patient
     * 
     * @param int $patientId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getByPatient(int $patientId)
    {
        return Surgery::forPatient($patientId)
            ->with(['patient', 'doctor', 'receptionist'])
            ->orderBy('scheduled_date', 'desc')
            ->get();
    }

    /**
     * Get surgeries by doctor
     * 
     * @param int $doctorId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getByDoctor(int $doctorId)
    {
        return Surgery::forDoctor($doctorId)
            ->with(['patient', 'doctor', 'receptionist'])
            ->orderBy('scheduled_date', 'desc')
            ->get();
    }

    /**
     * Get surgeries by status
     * 
     * @param string $status
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getByStatus(string $status)
    {
        return Surgery::byStatus($status)
            ->with(['patient', 'doctor', 'receptionist'])
            ->orderBy('scheduled_date', 'desc')
            ->get();
    }

    /**
     * Get surgeries by payment status
     * 
     * @param string $paymentStatus
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getByPaymentStatus(string $paymentStatus)
    {
        return Surgery::byPaymentStatus($paymentStatus)
            ->with(['patient', 'doctor', 'receptionist'])
            ->orderBy('scheduled_date', 'desc')
            ->get();
    }

    /**
     * Get upcoming surgeries
     * 
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUpcoming()
    {
        return Surgery::upcoming()
            ->with(['patient', 'doctor', 'receptionist'])
            ->orderBy('scheduled_date', 'asc')
            ->get();
    }

    /**
     * Delete surgery
     * 
     * @param Surgery $surgery
     * @return bool
     */
    public function delete(Surgery $surgery): bool
    {
        // Only allow deletion if surgery is cancelled or not yet started
        if (!in_array($surgery->status, ['cancelled', 'scheduled'])) {
            throw new \InvalidArgumentException("Cannot delete surgery with status: {$surgery->status}");
        }

        return $surgery->delete();
    }

    /**
     * Validate create data
     */
    protected function validateCreate(array $data): array
    {
        return Validator::make($data, [
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'receptionist_id' => 'nullable|exists:users,id',
            'surgery_type' => 'required|string|max:255',
            'surgery_description' => 'nullable|string',
            'surgery_cost' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'scheduled_date' => 'required|date',
            'scheduled_time' => 'nullable|date_format:H:i',
            'estimated_duration' => 'nullable|integer|min:1',
            'operation_room' => 'nullable|string|max:255',
            'status' => 'nullable|in:scheduled,in_progress,completed,cancelled',
            'payment_status' => 'nullable|in:pending,paid,partially_paid',
            'notes' => 'nullable|string',
        ])->validate();
    }

    /**
     * Validate update data
     */
    protected function validateUpdate(array $data, Surgery $surgery): array
    {
        $rules = [
            'patient_id' => 'sometimes|exists:patients,id',
            'doctor_id' => 'sometimes|exists:doctors,id',
            'receptionist_id' => 'nullable|exists:users,id',
            'surgery_type' => 'sometimes|string|max:255',
            'surgery_description' => 'nullable|string',
            'surgery_cost' => 'sometimes|numeric|min:0',
            'discount' => 'nullable|numeric|min:0|max:' . ($surgery->cost ?? 0),
            'scheduled_date' => 'sometimes|date',
            'scheduled_time' => 'nullable|date_format:H:i',
            'estimated_duration' => 'nullable|integer|min:1',
            'operation_room' => 'nullable|string|max:255',
            'status' => 'sometimes|in:scheduled,in_progress,completed,cancelled',
            'payment_status' => 'nullable|in:pending,paid,partially_paid',
            'notes' => 'nullable|string',
        ];

        // Validate amount_paid if provided
        if (isset($data['amount_paid'])) {
            $finalAmount = ($data['surgery_cost'] ?? $surgery->cost) - ($data['discount'] ?? $surgery->discount ?? 0);
            $rules['amount_paid'] = 'required|numeric|min:0|max:' . $finalAmount;
        }

        return Validator::make($data, $rules)->validate();
    }
}



