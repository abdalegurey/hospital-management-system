<?php

namespace App\Services;

use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\Admission;
use App\Models\PharmacyInvoice;
use App\Models\Appointment;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class PatientDebtService
{
    /**
     * Get all unpaid and partial invoices across all modules
     */
    public function getAllDebts(array $filters = []): Collection
    {
        $debts = collect();

        // Get Lab Request debts
        $labDebts = $this->getLabRequestDebts($filters);
        $debts = $debts->merge($labDebts);

        // Get Radiology Request debts
        $radiologyDebts = $this->getRadiologyRequestDebts($filters);
        $debts = $debts->merge($radiologyDebts);

        // Get Surgery debts
        $surgeryDebts = $this->getSurgeryDebts($filters);
        $debts = $debts->merge($surgeryDebts);

        // Get Admission debts
        $admissionDebts = $this->getAdmissionDebts($filters);
        $debts = $debts->merge($admissionDebts);

        // Get Pharmacy Invoice debts
        $pharmacyDebts = $this->getPharmacyInvoiceDebts($filters);
        $debts = $debts->merge($pharmacyDebts);

        // Get Appointment debts (if any)
        $appointmentDebts = $this->getAppointmentDebts($filters);
        $debts = $debts->merge($appointmentDebts);

        // Sort by date (newest first)
        return $debts->sortByDesc(function ($debt) {
            return $debt['date'] ?? now();
        })->values();
    }

    /**
     * Get debts for a specific patient
     */
    public function getPatientDebts(int $patientId, array $filters = []): Collection
    {
        $filters['patient_id'] = $patientId;
        return $this->getAllDebts($filters);
    }

    /**
     * Get Lab Request debts
     */
    protected function getLabRequestDebts(array $filters = []): Collection
    {
        $query = LabRequest::with(['patient', 'doctor', 'paymentReceiver'])
            ->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment']);

        // Apply filters
        if (isset($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        if (isset($filters['payment_status'])) {
            $statusMap = [
                'unpaid' => ['Unpaid', 'Pending Payment'],
                'partial' => ['Partial'],
            ];
            if (isset($statusMap[$filters['payment_status']])) {
                $query->whereIn('payment_status', $statusMap[$filters['payment_status']]);
            }
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->get()->map(function ($labRequest) {
            $totalAmount = (float)($labRequest->total_amount ?? 0);
            $discount = (float)($labRequest->discount ?? 0);
            $paidAmount = (float)($labRequest->paid_amount ?? 0);
            
            // Calculate amount after discount
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            // Balance = amount after discount - paid amount
            $balance = max(0, $amountAfterDiscount - $paidAmount);

            return [
                'id' => $labRequest->id,
                'type' => 'Lab Request',
                'service_type' => 'Lab',
                'reference_id' => 'LAB-' . $labRequest->id,
                'patient_id' => $labRequest->patient_id,
                'patient_name' => $labRequest->patient ? $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name : 'N/A',
                'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'payment_status' => $this->normalizePaymentStatus($labRequest->payment_status),
                'date' => $labRequest->created_at ?? now(),
                'model' => $labRequest,
            ];
        });
    }

    /**
     * Get Radiology Request debts
     */
    protected function getRadiologyRequestDebts(array $filters = []): Collection
    {
        $query = RadiologyRequest::with(['patient', 'doctor', 'paymentReceivedBy'])
            ->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'pending', 'partially_paid']);

        // Apply filters
        if (isset($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        if (isset($filters['payment_status'])) {
            $statusMap = [
                'unpaid' => ['Unpaid', 'Pending Payment', 'pending'],
                'partial' => ['Partial', 'partially_paid'],
            ];
            if (isset($statusMap[$filters['payment_status']])) {
                $query->whereIn('payment_status', $statusMap[$filters['payment_status']]);
            }
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->get()->map(function ($radiologyRequest) {
            $totalAmount = (float)($radiologyRequest->total_amount ?? 0);
            $discount = (float)($radiologyRequest->discount ?? 0);
            $paidAmount = (float)($radiologyRequest->amount_paid ?? 0);
            
            // Calculate amount after discount
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            // Balance = amount after discount - paid amount
            $balance = max(0, $amountAfterDiscount - $paidAmount);

            return [
                'id' => $radiologyRequest->id,
                'type' => 'Radiology Request',
                'service_type' => 'Radiology',
                'reference_id' => $radiologyRequest->request_number ?? 'RAD-' . $radiologyRequest->id,
                'patient_id' => $radiologyRequest->patient_id,
                'patient_name' => $radiologyRequest->patient ? $radiologyRequest->patient->first_name . ' ' . $radiologyRequest->patient->last_name : 'N/A',
                'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'payment_status' => $this->normalizePaymentStatus($radiologyRequest->payment_status),
                'date' => $radiologyRequest->created_at ?? now(),
                'model' => $radiologyRequest,
            ];
        });
    }

    /**
     * Get Surgery debts
     */
    protected function getSurgeryDebts(array $filters = []): Collection
    {
        $query = Surgery::with(['patient', 'doctor', 'paymentReceivedBy'])
            ->whereIn('payment_status', ['pending', 'partially_paid', 'Pending', 'Partial']);

        // Apply filters
        if (isset($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        if (isset($filters['payment_status'])) {
            $statusMap = [
                'unpaid' => ['pending', 'Pending'],
                'partial' => ['partially_paid', 'Partial'],
            ];
            if (isset($statusMap[$filters['payment_status']])) {
                $query->whereIn('payment_status', $statusMap[$filters['payment_status']]);
            }
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->get()->map(function ($surgery) {
            // Surgery: final_amount already accounts for discount (surgery_cost - discount)
            // But let's calculate it explicitly to ensure accuracy
            $surgeryCost = (float)($surgery->surgery_cost ?? $surgery->price ?? 0);
            $discount = (float)($surgery->discount ?? 0);
            $totalAmount = max(0, $surgeryCost - $discount); // Amount after discount
            $paidAmount = (float)($surgery->amount_paid ?? 0);
            $balance = max(0, $totalAmount - $paidAmount);

            return [
                'id' => $surgery->id,
                'uuid' => $surgery->uuid,
                'type' => 'Surgery',
                'service_type' => 'Surgery',
                'reference_id' => 'SURG-' . $surgery->id,
                'patient_id' => $surgery->patient_id,
                'patient_name' => $surgery->patient ? $surgery->patient->first_name . ' ' . $surgery->patient->last_name : 'N/A',
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance' => max(0, $balance),
                'payment_status' => $this->normalizePaymentStatus($surgery->payment_status),
                'date' => $surgery->created_at ?? now(),
                'model' => $surgery,
            ];
        });
    }

    /**
     * Get Admission debts
     */
    protected function getAdmissionDebts(array $filters = []): Collection
    {
        $query = Admission::with(['patient', 'doctor', 'paymentReceivedBy', 'ward'])
            ->whereIn('payment_status', ['Unpaid', 'Partial']);

        // Apply filters
        if (isset($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        if (isset($filters['payment_status'])) {
            $statusMap = [
                'unpaid' => ['Unpaid'],
                'partial' => ['Partial'],
            ];
            if (isset($statusMap[$filters['payment_status']])) {
                $query->whereIn('payment_status', $statusMap[$filters['payment_status']]);
            }
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->get()->map(function ($admission) {
            // For admissions, total_amount should already account for discount
            // But let's use the billing service to ensure accuracy
            try {
                $billingService = app(\App\Services\AdmissionBillingService::class);
                $billing = $billingService->calculateBill($admission);
                $totalAmount = (float)($billing['total_amount'] ?? $admission->total_amount ?? 0);
                $paidAmount = (float)($billing['amount_paid'] ?? $admission->amount_paid ?? 0);
                $balance = (float)($billing['balance'] ?? max(0, $totalAmount - $paidAmount));
            } catch (\Exception $e) {
                // Fallback to direct calculation if billing service fails
                $totalAmount = (float)($admission->total_amount ?? 0);
                $paidAmount = (float)($admission->amount_paid ?? 0);
                $balance = max(0, $totalAmount - $paidAmount);
            }

            return [
                'id' => $admission->id,
                'type' => 'Admission',
                'service_type' => 'Admission',
                'reference_id' => 'ADM-' . $admission->id,
                'patient_id' => $admission->patient_id,
                'patient_name' => $admission->patient ? $admission->patient->first_name . ' ' . $admission->patient->last_name : 'N/A',
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance' => max(0, $balance),
                'payment_status' => $this->normalizePaymentStatus($admission->payment_status),
                'date' => $admission->created_at ?? now(),
                'model' => $admission,
            ];
        });
    }

    /**
     * Get Pharmacy Invoice debts
     */
    protected function getPharmacyInvoiceDebts(array $filters = []): Collection
    {
        $query = PharmacyInvoice::with(['patient', 'pharmacist'])
            ->whereIn('payment_status', ['unpaid', 'partially_paid']);

        // Apply filters
        if (isset($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        if (isset($filters['payment_status'])) {
            $statusMap = [
                'unpaid' => ['unpaid'],
                'partial' => ['partially_paid'],
            ];
            if (isset($statusMap[$filters['payment_status']])) {
                $query->whereIn('payment_status', $statusMap[$filters['payment_status']]);
            }
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('invoice_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('invoice_date', '<=', $filters['date_to']);
        }

        return $query->get()->map(function ($pharmacyInvoice) {
            $totalAmount = $pharmacyInvoice->grand_total ?? 0;
            $paidAmount = $pharmacyInvoice->amount_paid ?? 0;
            $balance = $pharmacyInvoice->balance ?? ($totalAmount - $paidAmount);

            return [
                'id' => $pharmacyInvoice->id,
                'type' => 'Pharmacy Invoice',
                'service_type' => 'Pharmacy',
                'reference_id' => $pharmacyInvoice->invoice_number ?? 'PHARM-' . $pharmacyInvoice->id,
                'patient_id' => $pharmacyInvoice->patient_id,
                'patient_name' => $pharmacyInvoice->patient 
                    ? $pharmacyInvoice->patient->first_name . ' ' . $pharmacyInvoice->patient->last_name 
                    : ($pharmacyInvoice->customer_name ?? 'Walk-in Customer'),
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance' => max(0, $balance),
                'payment_status' => $this->normalizePaymentStatus($pharmacyInvoice->payment_status),
                'date' => $pharmacyInvoice->invoice_date ?? $pharmacyInvoice->created_at ?? now(),
                'model' => $pharmacyInvoice,
            ];
        });
    }

    /**
     * Get Appointment debts (if any unpaid appointments)
     */
    protected function getAppointmentDebts(array $filters = []): Collection
    {
        $query = Appointment::with(['patient', 'doctor'])
            ->where('payment_status', 'Unpaid')
            ->where('is_free', false)
            ->where('consultation_fee', '>', 0);

        // Apply filters
        if (isset($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('appointment_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('appointment_date', '<=', $filters['date_to']);
        }

        return $query->get()->map(function ($appointment) {
            $totalAmount = $appointment->consultation_fee ?? 0;
            $paidAmount = $appointment->amount_paid ?? 0;
            $balance = $totalAmount - $paidAmount;

            return [
                'id' => $appointment->id,
                'type' => 'Appointment',
                'service_type' => 'Appointment',
                'reference_id' => 'APT-' . $appointment->id,
                'patient_id' => $appointment->patient_id,
                'patient_name' => $appointment->patient ? $appointment->patient->first_name . ' ' . $appointment->patient->last_name : 'N/A',
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance' => max(0, $balance),
                'payment_status' => 'Unpaid',
                'date' => $appointment->appointment_date ?? $appointment->created_at ?? now(),
                'model' => $appointment,
            ];
        });
    }

    /**
     * Normalize payment status to standard format
     */
    protected function normalizePaymentStatus(?string $status): string
    {
        if (!$status) {
            return 'Unpaid';
        }

        $status = strtolower($status);
        
        if (in_array($status, ['unpaid', 'pending payment', 'pending'])) {
            return 'Unpaid';
        }
        
        if (in_array($status, ['partial', 'partially_paid', 'partially paid'])) {
            return 'Partial';
        }
        
        return 'Unpaid';
    }

    /**
     * Get total outstanding balance for all debts
     */
    public function getTotalOutstandingBalance(array $filters = []): float
    {
        $debts = $this->getAllDebts($filters);
        return $debts->sum('balance');
    }

    /**
     * Get debts grouped by service type
     */
    public function getDebtsGroupedByService(array $filters = []): array
    {
        $debts = $this->getAllDebts($filters);
        
        return $debts->groupBy('service_type')->map(function ($group) {
            return [
                'count' => $group->count(),
                'total_balance' => $group->sum('balance'),
                'items' => $group->values(),
            ];
        })->toArray();
    }

    /**
     * Get debts for bulk printing
     */
    public function getDebtsForBulkPrint(array $debtIds): Collection
    {
        $allDebts = $this->getAllDebts();
        
        return $allDebts->filter(function ($debt) use ($debtIds) {
            // Match by type and id
            $debtKey = $debt['type'] . '-' . $debt['id'];
            return in_array($debtKey, $debtIds);
        })->values();
    }
}

