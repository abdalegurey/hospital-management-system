<?php

namespace App\Services;

use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\Admission;
use App\Models\PharmacyInvoice;
use App\Models\Appointment;
use App\Models\EmergencyBilling;
use App\Models\TransplantAppointment;
use App\Models\TransplantServiceRecord;
use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Models\Patient;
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

        // Get Emergency Billing debts
        $emergencyDebts = $this->getEmergencyBillingDebts($filters);
        $debts = $debts->merge($emergencyDebts);

        // Get Transplant Appointment debts
        $transplantAppointmentDebts = $this->getTransplantAppointmentDebts($filters);
        $debts = $debts->merge($transplantAppointmentDebts);

        // Get Transplant Service Record debts
        $transplantServiceDebts = $this->getTransplantServiceDebts($filters);
        $debts = $debts->merge($transplantServiceDebts);

        // Posted journal entries: customer sale on account (Accounts Receivable)
        $journalDebts = $this->getJournalReceivableDebts($filters);
        $debts = $debts->merge($journalDebts);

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
     * Include unpaid/partial lab requests, including approved ones (they are still debts until paid)
     */
    protected function getLabRequestDebts(array $filters = []): Collection
    {
        $query = LabRequest::with(['patient', 'doctor', 'paymentReceiver', 'approvedBy'])
            // CRITICAL: Exclude cancelled lab requests - they should not appear in patient debts
            ->where('status', '!=', LabRequest::STATUS_CANCELLED)
            ->where(function($q) {
                // Include unpaid/partial/unpaid allowed requests OR approved requests (even if paid, they might have balance)
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'Unpaid Allowed'])
                  ->orWhere('approval_status', 'Approved');
            })
            ->where(function($q) {
                // Only include if there's a balance (unpaid or partially paid)
                $q->whereColumn('paid_amount', '<', \DB::raw('(total_amount - COALESCE(discount, 0))'))
                  ->orWhere('paid_amount', 0);
            });

        // Apply filters
        if (isset($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        if (isset($filters['payment_status'])) {
            $statusMap = [
                'unpaid' => ['Unpaid', 'Pending Payment', 'Unpaid Allowed'],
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
            
            // Skip if fully paid (balance is 0 or less)
            if ($balance <= 0.01) {
                return null;
            }

            return [
                'id' => $labRequest->id,
                'type' => 'Lab Request',
                'service_type' => 'Lab',
                'reference_id' => 'LAB-' . $labRequest->id,
                'patient_id' => $labRequest->patient_id,
                'patient_name' => $labRequest->patient ? $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name : 'N/A',
                'patient_phone' => $labRequest->patient ? ($labRequest->patient->phone ?? $labRequest->patient->mobile ?? 'N/A') : 'N/A',
                'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'payment_status' => $this->normalizePaymentStatus($labRequest->payment_status),
                'approval_status' => $labRequest->approval_status ?? 'Pending Approval',
                'approved_by' => $labRequest->approvedBy ? $labRequest->approvedBy->name : null,
                'date' => $labRequest->created_at ?? now(),
                'model' => $labRequest,
            ];
        })->filter(); // Remove null values (fully paid requests)
    }

    /**
     * Get Radiology Request debts
     */
    protected function getRadiologyRequestDebts(array $filters = []): Collection
    {
        // CRITICAL: Include unpaid/partial radiology requests (approved or not) - they are patient debts
        // CRITICAL: Exclude cancelled radiology requests - they should not appear in patient debts
        $query = RadiologyRequest::with(['patient', 'doctor', 'paymentReceivedBy', 'invoice'])
            ->where('status', '!=', RadiologyRequest::STATUS_CANCELLED)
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
                'invoice_number' => $radiologyRequest->invoice ? $radiologyRequest->invoice->invoice_number : ($radiologyRequest->request_number ?? 'RAD-' . $radiologyRequest->id),
                'patient_id' => $radiologyRequest->patient_id,
                'patient_name' => $radiologyRequest->patient ? $radiologyRequest->patient->first_name . ' ' . $radiologyRequest->patient->last_name : 'N/A',
                'patient_phone' => $radiologyRequest->patient ? ($radiologyRequest->patient->phone ?? $radiologyRequest->patient->mobile ?? 'N/A') : 'N/A',
                'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                'paid_amount' => $paidAmount,
                'remaining_amount' => $balance, // Alias for balance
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
        // CRITICAL: Exclude cancelled surgeries - they should not appear in patient debts
        $query = Surgery::with(['patient', 'doctor', 'paymentReceivedBy'])
            ->where('status', '!=', 'Cancelled')
            ->where('status', '!=', 'cancelled')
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
                'patient_phone' => $surgery->patient ? ($surgery->patient->phone ?? $surgery->patient->mobile ?? 'N/A') : 'N/A',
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
        // Include all admissions and filter by calculated balance (more accurate than payment_status alone)
        $query = Admission::with(['patient', 'doctor', 'paymentReceivedBy', 'ward', 'equipmentUsages.equipment'])
            ->where(function($q) {
                // Include unpaid/partial by status OR by balance calculation
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment'])
                  ->orWhere(function($q2) {
                      // Also include if balance > 0 (using stored values as fallback)
                      $q2->whereColumn('amount_paid', '<', \DB::raw('(total_amount - COALESCE(discount, 0))'))
                         ->orWhere('amount_paid', 0);
                  });
            });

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

        return $query->get()->map(function ($admission) {
            // For admissions, always use the billing service to ensure accurate calculation
            // This recalculates days, ward charges, equipment costs, and applies discounts
            try {
                $billingService = app(\App\Services\AdmissionBillingService::class);
                $billing = $billingService->calculateBill($admission);
                $totalAmount = (float)($billing['total_amount'] ?? 0);
                $paidAmount = (float)($billing['amount_paid'] ?? 0);
                $balance = (float)($billing['balance'] ?? max(0, $totalAmount - $paidAmount));
            } catch (\Exception $e) {
                // Fallback to direct calculation if billing service fails
                $totalAmount = (float)($admission->total_amount ?? 0);
                $discount = (float)($admission->discount ?? 0);
                $paidAmount = (float)($admission->amount_paid ?? 0);
                // Apply discount if not already accounted for in total_amount
                $amountAfterDiscount = max(0, $totalAmount - $discount);
                $balance = max(0, $amountAfterDiscount - $paidAmount);
            }

            // Skip if balance is 0 or less (fully paid)
            if ($balance <= 0.01) {
                return null;
            }

            // Determine payment status based on actual balance calculation
            $actualPaymentStatus = ($balance <= 0.01) ? 'Paid' : (($paidAmount > 0) ? 'Partial' : 'Unpaid');

            return [
                'id' => $admission->id,
                'type' => 'Admission',
                'service_type' => 'Admission',
                'reference_id' => 'ADM-' . $admission->id,
                'patient_id' => $admission->patient_id,
                'patient_name' => $admission->patient ? $admission->patient->first_name . ' ' . $admission->patient->last_name : 'N/A',
                'patient_phone' => $admission->patient ? ($admission->patient->phone ?? $admission->patient->mobile ?? 'N/A') : 'N/A',
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance' => max(0, $balance),
                'payment_status' => $this->normalizePaymentStatus($actualPaymentStatus),
                'date' => $admission->created_at ?? now(),
                'model' => $admission,
            ];
        })->filter(); // Remove null values (fully paid admissions)
    }

    /**
     * Get Pharmacy Invoice debts
     */
    protected function getPharmacyInvoiceDebts(array $filters = []): Collection
    {
        $query = PharmacyInvoice::with(['patient', 'pharmacist'])
            ->withSum('payments', 'discount')
            ->where(function($q) {
                $q->whereIn('payment_status', ['unpaid', 'partial', 'partially_paid'])
                  ->orWhereRaw('COALESCE(grand_total, 0) > COALESCE(amount_paid, 0)');
            });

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
            $grand = (float) ($pharmacyInvoice->grand_total ?? 0);
            $paymentDiscounts = (float) ($pharmacyInvoice->payments_sum_discount ?? 0);
            $netDue = max(0, $grand - $paymentDiscounts);
            $paidAmount = (float) ($pharmacyInvoice->amount_paid ?? 0);
            // Match PharmacyInvoice::recalculateBalanceAndStatus (invoice discount already in grand_total).
            $balance = max(0, $netDue - $paidAmount);

            return [
                'id' => $pharmacyInvoice->id,
                'type' => 'Pharmacy Invoice',
                'service_type' => 'Pharmacy',
                'reference_id' => $pharmacyInvoice->invoice_number ?? 'PHARM-' . $pharmacyInvoice->id,
                'patient_id' => $pharmacyInvoice->patient_id,
                'patient_name' => $pharmacyInvoice->patient 
                    ? $pharmacyInvoice->patient->first_name . ' ' . $pharmacyInvoice->patient->last_name 
                    : ($pharmacyInvoice->customer_name ?? 'Walk-in Customer'),
                'patient_phone' => $pharmacyInvoice->patient 
                    ? ($pharmacyInvoice->patient->phone ?? $pharmacyInvoice->patient->mobile ?? $pharmacyInvoice->customer_phone ?? 'N/A') 
                    : ($pharmacyInvoice->customer_phone ?? 'N/A'),
                'total_amount' => $grand,
                'paid_amount' => $paidAmount,
                'balance' => max(0, $balance),
                'payment_status' => $this->normalizePaymentStatus($pharmacyInvoice->payment_status),
                'date' => $pharmacyInvoice->invoice_date ?? $pharmacyInvoice->created_at ?? now(),
                'model' => $pharmacyInvoice,
            ];
        });
    }

    /**
     * Get Appointment debts (if any unpaid or partial appointments)
     * CRITICAL: Exclude cancelled unpaid appointments - they should not appear in patient debts
     * Reason: The service was NOT delivered and NO receivable exists
     */
    protected function getAppointmentDebts(array $filters = []): Collection
    {
        $query = Appointment::with(['patient', 'doctor'])
            ->whereIn('payment_status', ['Unpaid', 'Partial'])
            ->where('is_free', false)
            // CRITICAL ACCOUNTING RULE: Exclude cancelled unpaid appointments
            // If status = cancelled AND payment_status = unpaid/partial, then NO receivable exists
            // Reason: The service was NOT delivered and NO receivable exists
            ->where('status', '!=', Appointment::STATUS_CANCELLED);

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
            $query->whereDate('appointment_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('appointment_date', '<=', $filters['date_to']);
        }

        return $query->get()->map(function ($appointment) {
            // For unpaid appointments, consultation_fee is 0, so use doctor's fee instead
            $storedFee = (float)($appointment->consultation_fee ?? 0);
            $paymentStatus = $appointment->payment_status ?? 'Unpaid';
            
            // If unpaid/partial and fee is 0, use doctor's consultation fee
            if (($paymentStatus === 'Unpaid' || $paymentStatus === 'Partial') && $storedFee <= 0) {
                // Ensure doctor relationship is loaded
                if (!$appointment->relationLoaded('doctor')) {
                    $appointment->load('doctor');
                }
                $totalAmount = (float)($appointment->doctor->consultation_fee ?? 0);
            } else {
                // Use stored fee if it exists and > 0, or doctor's fee as fallback
                $totalAmount = $storedFee > 0 ? $storedFee : ((float)($appointment->doctor->consultation_fee ?? 0));
            }
            
            $paidAmount = (float)($appointment->amount_paid ?? 0);
            $balance = max(0, $totalAmount - $paidAmount);

            // Skip if total amount is 0 or less AND payment status is Paid (free/paid appointments)
            // Include items with Unpaid or Partial status even if amount is 0
            if ($totalAmount <= 0 && $paymentStatus === 'Paid') {
                return null;
            }

            if ($totalAmount <= 0 && !in_array($paymentStatus, ['Unpaid', 'Partial'])) {
                return null;
            }

            return [
                'id' => $appointment->id,
                'type' => 'Appointment',
                'service_type' => 'Appointment',
                'reference_id' => 'APT-' . $appointment->id,
                'patient_id' => $appointment->patient_id,
                'patient_name' => $appointment->patient ? $appointment->patient->first_name . ' ' . $appointment->patient->last_name : 'N/A',
                'patient_phone' => $appointment->patient ? ($appointment->patient->phone ?? $appointment->patient->mobile ?? 'N/A') : 'N/A',
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'payment_status' => $this->normalizePaymentStatus($paymentStatus),
                'date' => $appointment->appointment_date ?? $appointment->created_at ?? now(),
                'model' => $appointment,
            ];
        })->filter(); // Remove null values
    }

    /**
     * Get Emergency Billing debts
     */
    protected function getEmergencyBillingDebts(array $filters = []): Collection
    {
        $query = EmergencyBilling::with(['patient', 'collectedBy'])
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

        return $query->get()->map(function ($emergencyBilling) {
            $totalAmount = (float)($emergencyBilling->total_amount ?? 0);
            $discount = (float)($emergencyBilling->discount ?? 0);
            $netAmount = max(0, $totalAmount - $discount);
            $paidAmount = (float)($emergencyBilling->amount_paid ?? 0);
            $balance = (float)($emergencyBilling->remaining_balance ?? max(0, $netAmount - $paidAmount));

            // Get services summary
            $servicesSummary = $emergencyBilling->services->pluck('service_name')->join(', ');

            return [
                'id' => $emergencyBilling->id,
                'type' => 'Emergency Billing',
                'service_type' => 'Emergency',
                'reference_id' => 'EMG-' . $emergencyBilling->id,
                'patient_id' => $emergencyBilling->patient_id,
                'patient_name' => $emergencyBilling->patient ? $emergencyBilling->patient->first_name . ' ' . $emergencyBilling->patient->last_name : 'N/A',
                'patient_phone' => $emergencyBilling->patient ? ($emergencyBilling->patient->phone ?? $emergencyBilling->patient->mobile ?? 'N/A') : 'N/A',
                'total_amount' => $netAmount,
                'paid_amount' => $paidAmount,
                'balance' => max(0, $balance),
                'payment_status' => $this->normalizePaymentStatus($emergencyBilling->payment_status),
                'date' => $emergencyBilling->created_at ?? now(),
                'services_summary' => $servicesSummary,
                'model' => $emergencyBilling,
            ];
        });
    }

    /**
     * Get Transplant Appointment debts
     */
    protected function getTransplantAppointmentDebts(array $filters = []): Collection
    {
        $query = TransplantAppointment::with(['patient', 'transplantDoctor'])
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

        return $query->get()->map(function ($appointment) {
            $totalAmount = (float)($appointment->consultation_fee ?? 0);
            $discount = (float)($appointment->discount ?? 0);
            $netAmount = max(0, $totalAmount - $discount);
            $paidAmount = (float)($appointment->amount_paid ?? 0);
            $balance = max(0, $netAmount - $paidAmount);

            if ($balance <= 0.01) {
                return null;
            }

            return [
                'id' => $appointment->id,
                'type' => 'Transplant Appointment',
                'service_type' => 'Appointment for Transplant Hair',
                'reference_id' => 'TAP-' . $appointment->id,
                'patient_id' => $appointment->patient_id,
                'patient_name' => $appointment->patient ? $appointment->patient->first_name . ' ' . $appointment->patient->last_name : 'N/A',
                'patient_phone' => $appointment->patient ? ($appointment->patient->phone ?? $appointment->patient->mobile ?? 'N/A') : 'N/A',
                'total_amount' => $netAmount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'payment_status' => $this->normalizePaymentStatus($appointment->payment_status),
                'date' => $appointment->created_at ?? now(),
                'model' => $appointment,
            ];
        })->filter();
    }

    /**
     * Get Transplant Service Record debts
     */
    protected function getTransplantServiceDebts(array $filters = []): Collection
    {
        $query = TransplantServiceRecord::with(['patient', 'transplantDoctor'])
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

        return $query->get()->map(function ($serviceRecord) {
            $totalAmount = (float)($serviceRecord->total_amount ?? 0);
            $discount = (float)($serviceRecord->discount ?? 0);
            $netAmount = max(0, $totalAmount - $discount);
            $paidAmount = (float)($serviceRecord->amount_paid ?? 0);
            $balance = max(0, $netAmount - $paidAmount);

            if ($balance <= 0.01) {
                return null;
            }

            // Get services summary
            $servicesSummary = $serviceRecord->services->pluck('service_name')->join(', ');

            return [
                'id' => $serviceRecord->id,
                'type' => 'Transplant Service',
                'service_type' => 'Services for Transplant Hair',
                'reference_id' => 'TSR-' . $serviceRecord->id,
                'patient_id' => $serviceRecord->patient_id,
                'patient_name' => $serviceRecord->patient ? $serviceRecord->patient->first_name . ' ' . $serviceRecord->patient->last_name : 'N/A',
                'patient_phone' => $serviceRecord->patient ? ($serviceRecord->patient->phone ?? $serviceRecord->patient->mobile ?? 'N/A') : 'N/A',
                'total_amount' => $netAmount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'payment_status' => $this->normalizePaymentStatus($serviceRecord->payment_status),
                'date' => $serviceRecord->created_at ?? now(),
                'services_summary' => $servicesSummary,
                'model' => $serviceRecord,
            ];
        })->filter();
    }

    /**
     * Debts from posted journal entries (Customer Sale on Account — DR Accounts Receivable).
     */
    protected function getJournalReceivableDebts(array $filters = []): Collection
    {
        $receivableAccountIds = $this->getReceivableAccountIds();
        if ($receivableAccountIds->isEmpty()) {
            return collect();
        }

        $query = JournalEntry::query()
            ->with(['items.account'])
            ->posted()
            ->whereHas('items', function ($q) use ($receivableAccountIds) {
                $q->whereIn('financial_account_id', $receivableAccountIds)
                    ->where('debit', '>', 0)
                    ->where(function ($partnerQ) {
                        $partnerQ->where('partner', 'like', '%(Patient)%')
                            ->orWhere('notes', 'like', '%patient_id%');
                    });
            });

        if (isset($filters['date_from'])) {
            $query->whereDate('accounting_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('accounting_date', '<=', $filters['date_to']);
        }

        if (isset($filters['journal_entry_id'])) {
            $query->where('id', (int) $filters['journal_entry_id']);
        }

        $entries = $query->orderBy('accounting_date')->orderBy('id')->get();

        $debts = $entries->map(function (JournalEntry $entry) use ($receivableAccountIds) {
            $arItem = $entry->items->first(function ($item) use ($receivableAccountIds) {
                return $receivableAccountIds->contains($item->financial_account_id) && (float) $item->debit > 0;
            });

            if (! $arItem) {
                return null;
            }

            $patient = $this->resolvePatientFromJournalItem($arItem);
            $incomeItem = $entry->items->first(function ($item) use ($receivableAccountIds) {
                return (float) $item->credit > 0
                    && $item->account
                    && $item->account->account_category === 'Income';
            });

            $totalAmount = (float) $arItem->debit;
            $incomeName = $incomeItem?->account?->account_name ?? 'Journal Entry';
            $serviceType = $this->mapJournalIncomeToServiceType($incomeName);

            return [
                'id' => $entry->id,
                'type' => 'Journal Entry',
                'service_type' => $serviceType,
                'service_label' => $incomeName,
                'reference_id' => $entry->entry_number,
                'patient_id' => $patient?->id,
                'patient_name' => $patient
                    ? trim($patient->first_name . ' ' . $patient->last_name)
                    : $this->stripPartnerTypeSuffix($arItem->partner),
                'patient_phone' => $patient?->phone ?? 'N/A',
                'total_amount' => $totalAmount,
                'paid_amount' => 0.0,
                'balance' => $totalAmount,
                'payment_status' => 'Unpaid',
                'date' => $entry->accounting_date ?? $entry->created_at ?? now(),
                'model' => $entry,
                'partner_key' => strtolower(trim($this->stripPartnerTypeSuffix($arItem->partner ?? ''))),
            ];
        })->filter()->values();

        $debts = $this->applyJournalReceivablePayments($debts, $receivableAccountIds);

        if (isset($filters['patient_id'])) {
            $debts = $debts->where('patient_id', (int) $filters['patient_id'])->values();
        }

        if (isset($filters['payment_status'])) {
            $debts = $debts->filter(function ($debt) use ($filters) {
                $status = strtolower($filters['payment_status']);
                if ($status === 'unpaid') {
                    return $debt['payment_status'] === 'Unpaid';
                }
                if ($status === 'partial') {
                    return $debt['payment_status'] === 'Partial';
                }

                return true;
            })->values();
        }

        return $debts->filter(function ($debt) use ($filters) {
            if ($filters['include_zero_balance'] ?? false) {
                return true;
            }

            return ($debt['balance'] ?? 0) > 0.009;
        })->values();
    }

    /**
     * Single manual journal invoice (sale on account) with current balance.
     */
    public function findManualJournalInvoiceById(int $journalEntryId): ?array
    {
        return $this->getJournalReceivableDebts([
            'journal_entry_id' => $journalEntryId,
            'include_zero_balance' => true,
        ])->firstWhere('id', $journalEntryId);
    }

    /**
     * Posted manual journal entries (customer sale on account) — for service payment screens.
     */
    public function getManualJournalInvoices(array $filters = []): Collection
    {
        return $this->getJournalReceivableDebts($filters);
    }

    /**
     * Allocate customer payment journal entries (CR Accounts Receivable) against sale debts FIFO.
     */
    protected function applyJournalReceivablePayments(Collection $debts, Collection $receivableAccountIds): Collection
    {
        if ($debts->isEmpty()) {
            return $debts;
        }

        $payments = JournalEntry::query()
            ->with('items')
            ->posted()
            ->whereHas('items', function ($q) use ($receivableAccountIds) {
                $q->whereIn('financial_account_id', $receivableAccountIds)
                    ->where('credit', '>', 0)
                    ->where('partner', 'like', '%(Patient)%');
            })
            ->orderBy('accounting_date')
            ->orderBy('id')
            ->get()
            ->flatMap(function (JournalEntry $entry) use ($receivableAccountIds) {
                return $entry->items
                    ->filter(fn ($item) => $receivableAccountIds->contains($item->financial_account_id) && (float) $item->credit > 0)
                    ->map(fn ($item) => [
                        'amount' => (float) $item->credit,
                        'partner_key' => strtolower(trim($this->stripPartnerTypeSuffix($item->partner ?? ''))),
                        'remaining' => (float) $item->credit,
                    ]);
            })
            ->groupBy('partner_key');

        return $debts->groupBy('partner_key')->flatMap(function ($partnerDebts, $partnerKey) use ($payments) {
            $queue = collect($payments->get($partnerKey, []))->values();
            $paymentIndex = 0;
            $paymentRemaining = $queue[$paymentIndex]['remaining'] ?? 0.0;

            return $partnerDebts->sortBy('date')->values()->map(function ($debt) use (&$queue, &$paymentIndex, &$paymentRemaining) {
                $remaining = (float) $debt['total_amount'];
                $paid = 0.0;

                while ($remaining > 0.009 && $paymentIndex < $queue->count()) {
                    $apply = min($remaining, $paymentRemaining);
                    $paid += $apply;
                    $remaining -= $apply;
                    $paymentRemaining -= $apply;

                    if ($paymentRemaining <= 0.009) {
                        $paymentIndex++;
                        $paymentRemaining = $queue[$paymentIndex]['remaining'] ?? 0.0;
                    }
                }

                $balance = max(0, (float) $debt['total_amount'] - $paid);
                $debt['paid_amount'] = $paid;
                $debt['balance'] = $balance;
                $debt['payment_status'] = $paid <= 0.009
                    ? 'Unpaid'
                    : ($balance > 0.009 ? 'Partial' : 'Paid');

                unset($debt['partner_key']);

                return $debt;
            });
        })->values();
    }

    protected function getReceivableAccountIds(): Collection
    {
        return FinancialAccount::query()
            ->where('status', 'active')
            ->where(function ($q) {
                $q->where('account_type', 'Receivable')
                    ->orWhere('account_name', 'like', '%receivable%');
            })
            ->pluck('id');
    }

    protected function resolvePatientFromJournalItem($item): ?Patient
    {
        if ($item->notes) {
            $meta = json_decode($item->notes, true);
            if (is_array($meta) && ! empty($meta['patient_id'])) {
                return Patient::find($meta['patient_id']);
            }
        }

        $name = $this->stripPartnerTypeSuffix($item->partner ?? '');
        if ($name === '') {
            return null;
        }

        return Patient::query()
            ->whereRaw("LOWER(TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,'')))) = ?", [strtolower($name)])
            ->first();
    }

    protected function stripPartnerTypeSuffix(?string $partner): string
    {
        if (! $partner) {
            return '';
        }

        return trim(preg_replace('/\s*\((Patient|Customer)\)\s*$/i', '', $partner));
    }

    protected function mapJournalIncomeToServiceType(string $incomeName): string
    {
        $map = [
            'Laboratory Income' => 'Lab',
            'Radiology Income' => 'Radiology',
            'Surgery Income' => 'Surgery',
            'Admission Income' => 'Admission',
            'Emergency Income' => 'Emergency',
            'Appointment Income' => 'Appointment',
            'Pharmacy Sales Income' => 'Pharmacy',
            'Appointment Transplant Hair Income' => 'Appointment for Transplant Hair',
            'Services Transplant Hair Income' => 'Services for Transplant Hair',
        ];

        return $map[$incomeName] ?? $incomeName;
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
        
        if (in_array($status, ['unpaid', 'pending payment', 'pending', 'unpaid allowed', 'unpaid_allowed'])) {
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

