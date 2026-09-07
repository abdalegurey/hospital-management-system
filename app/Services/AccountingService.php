<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\FinancialTransaction;
use App\Models\AccountingReport;
use App\Models\JournalEntry;
use App\Services\PatientDebtService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AccountingService
{
    public static function recordInvoiceCreated(Invoice $invoice): void
    {
        FinancialTransaction::create([
            'invoice_id' => $invoice->id,
            'transaction_type' => 'Invoice Created',
            'entry_type' => 'Debit',
            'amount' => $invoice->final_amount,
            'balance_before' => 0,
            'balance_after' => $invoice->final_amount,
            'description' => 'Invoice ' . $invoice->invoice_number . ' created',
            'created_by' => $invoice->created_by ?? auth()->id(),
            'transaction_date' => $invoice->issued_at ?? now(),
        ]);
    }

    public static function recordPayment(Payment $payment): void
    {
        if (!$payment->invoice) {
            return;
        }

        $invoice = $payment->invoice;
        $balanceBefore = $invoice->amount_paid - $payment->amount;
        
        FinancialTransaction::create([
            'invoice_id' => $invoice->id,
            'payment_id' => $payment->id,
            'transaction_type' => 'Payment Received',
            'entry_type' => 'Credit',
            'amount' => $payment->amount,
            'balance_before' => max(0, $balanceBefore),
            'balance_after' => $invoice->amount_paid,
            'description' => 'Payment of ' . number_format((float) ($payment->amount ?? 0), 2) . ' received for Invoice ' . $invoice->invoice_number,
            'notes' => 'Payment Method: ' . $payment->payment_method . ($payment->reference_number ? ' | Reference: ' . $payment->reference_number : ''),
            'created_by' => $payment->processed_by ?? auth()->id(),
            'transaction_date' => $payment->payment_date ?? now(),
        ]);
    }

    public static function generateDailyReport($date = null): array
    {
        $date = $date ? Carbon::parse($date) : today();
        
        // Get income transactions for today
        // NOTE: Transfers (transfer_in/transfer_out) are NOT revenue and must be excluded from revenue reports.
        $incomeTransactions = FinancialTransaction::whereDate('transaction_date', $date)
            ->whereIn('transaction_type', ['income'])
            ->get();
        
        // Get expense transactions for today
        // NOTE: Transfers (transfer_in/transfer_out) are NOT expenses and must be excluded from expense reports.
        $expenseTransactions = FinancialTransaction::whereDate('transaction_date', $date)
            ->whereIn('transaction_type', ['expense'])
            ->get();

        $totalRevenue = $incomeTransactions->sum('amount');
        $totalExpenses = $expenseTransactions->sum('amount');

        // Get all invoice types from the hospital - FOR STATISTICS (date-specific only)
        // Regular invoices
        $invoicesForStats = Invoice::whereDate('created_at', $date)->get();
        
        // Pharmacy invoices - use invoice_date instead of created_at
        $pharmacyInvoicesForStats = \App\Models\PharmacyInvoice::whereDate('invoice_date', $date)->get();
        
        // Payable invoices
        $payableInvoicesForStats = \App\Models\PayableInvoice::whereDate('created_at', $date)->get();
        
        // Hospital services FOR STATISTICS (date-specific only)
        $appointmentsForStats = \App\Models\Appointment::whereDate('appointment_date', $date)->get();
        $labRequestsForStats = \App\Models\LabRequest::whereDate('created_at', $date)
            ->where('total_amount', '>', 0)
            ->get();
        // Include approved Radiology Requests OR partial/unpaid requests for statistics
        $radiologyRequestsForStats = \App\Models\RadiologyRequest::whereDate('created_at', $date)
            ->where('total_amount', '>', 0)
            ->where(function($q) {
                $q->where('approved', true) // Approved requests
                  ->orWhereIn('payment_status', ['Partial', 'Unpaid', 'Pending Payment']); // Partial/Unpaid requests
            })
            ->get();
        // Include surgeries from the date OR unpaid surgeries created on the date
        $surgeriesForStats = \App\Models\Surgery::where(function($q) use ($date) {
                $q->whereDate('surgery_date', $date)
                  ->orWhere(function($subQ) use ($date) {
                      // Include unpaid surgeries created on this date
                      $subQ->whereDate('created_at', $date)
                           ->whereIn('payment_status', ['pending', 'partially_paid']);
                  });
            })
            ->get();
        $admissionsForStats = \App\Models\Admission::whereDate('admission_date', $date)->get();
        $emergencyBillingsForStats = \App\Models\EmergencyBilling::whereDate('payment_date', $date)->get();
        
        // Now get data FOR INVOICE DETAILS (all unpaid/partially paid items regardless of date)
        $invoices = Invoice::whereDate('created_at', $date)
            ->with('patient')
            ->get();
        
        // Pharmacy invoices - use invoice_date instead of created_at
        $pharmacyInvoices = \App\Models\PharmacyInvoice::whereDate('invoice_date', $date)
            ->with('customer', 'financialAccount')
            ->get();
        
        // Payable invoices
        $payableInvoices = \App\Models\PayableInvoice::whereDate('created_at', $date)->get();
        
        // Hospital services - Include appointments from the date OR unpaid appointments created on the date
        // CRITICAL ACCOUNTING RULE: Exclude cancelled unpaid appointments - they should not appear in accounting reports
        // Reason: The service was NOT delivered and NO receivable exists
        $appointments = \App\Models\Appointment::where(function($q) use ($date) {
                $q->whereDate('appointment_date', $date)
                  ->orWhere(function($subQ) use ($date) {
                      // Include unpaid appointments created on this date
                      $subQ->whereDate('created_at', $date)
                           ->whereIn('payment_status', ['Unpaid', 'Partial']);
                  });
            })
            // CRITICAL: Exclude cancelled unpaid appointments from accounting
            ->where(function($q) {
                $q->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
                  ->orWhere(function($subQ) {
                      // Only include cancelled if payment_status is NOT unpaid/partial
                      $subQ->where('status', \App\Models\Appointment::STATUS_CANCELLED)
                           ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                  });
            })
            ->with('patient', 'doctor', 'financialAccount')
            ->get();

        // Transplant Hair - appointments/services (for this date)
        $transplantAppointments = collect();
        $transplantServiceRecords = collect();
        if (\Schema::hasTable('transplant_appointments')) {
            $transplantAppointments = \App\Models\TransplantAppointment::where(function($q) use ($date) {
                    $q->whereDate('appointment_date', $date)
                      ->orWhere(function($subQ) use ($date) {
                          $subQ->whereDate('created_at', $date)
                               ->whereIn('payment_status', ['Unpaid', 'Partial']);
                      });
                })
                ->whereNotIn('payment_status', ['Free', 'Cancelled'])
                ->where(function($q) {
                    $q->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                      ->orWhere(function($subQ) {
                          $subQ->where('status', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                               ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                      });
                })
                ->with('patient', 'financialAccount')
                ->get();
        }
        if (\Schema::hasTable('transplant_service_records')) {
            $transplantServiceRecords = \App\Models\TransplantServiceRecord::whereDate('created_at', $date)
                ->whereNull('deleted_at')
                ->whereNotIn('payment_status', ['Cancelled'])
                ->with('patient', 'financialAccount')
                ->get();
        }
        
        // Include ALL lab requests (for financial reporting)
        // CRITICAL: Exclude cancelled lab requests from accounting reports
        // This ensures unpaid/partially paid requests are included regardless of approval status
        $labRequests = \App\Models\LabRequest::whereDate('created_at', $date)
            ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->with('patient', 'doctor', 'approvedBy', 'financialAccount')
            ->get();
        
        // Show approved Radiology Requests OR partial/unpaid requests (for financial reporting)
        // CRITICAL: Exclude cancelled radiology requests from accounting reports
        $radiologyRequests = \App\Models\RadiologyRequest::whereDate('created_at', $date)
            ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->where(function($q) {
                $q->where('approved', true) // Approved requests
                  ->orWhereIn('payment_status', ['Partial', 'Unpaid', 'Pending Payment']); // Partial/Unpaid requests
            })
            ->with('patient', 'doctor', 'approvedBy', 'financialAccount')
            ->get();
        
        // Include surgeries from the date OR unpaid surgeries created on the date
        // CRITICAL: Exclude cancelled surgeries from accounting reports
        $surgeries = \App\Models\Surgery::where(function($q) use ($date) {
                $q->whereDate('surgery_date', $date)
                  ->orWhere(function($subQ) use ($date) {
                      // Include unpaid surgeries created on this date
                      $subQ->whereDate('created_at', $date)
                           ->whereIn('payment_status', ['pending', 'partially_paid']);
                  });
            })
            ->where('status', '!=', 'Cancelled')
            ->where('status', '!=', 'cancelled')
            ->with('patient', 'doctor', 'financialAccount')
            ->get();
        
        $admissions = \App\Models\Admission::whereDate('admission_date', $date)
            ->with('patient', 'doctor', 'ward', 'financialAccount', 'equipmentUsages.equipment')
            ->get();
        
        $emergencyBillings = \App\Models\EmergencyBilling::whereDate('payment_date', $date)
            ->with('patient', 'collectedBy', 'financialAccount', 'services')
            ->get();
        
        // Combine all invoices FOR STATISTICS (date-specific only)
        $allInvoicesForStats = collect();
        
        // Add regular invoices
        foreach ($invoices as $invoice) {
            $allInvoicesForStats->push([
                'type' => 'Invoice',
                'status' => $invoice->status,
                'id' => $invoice->id,
            ]);
        }
        
        // Add pharmacy invoices
        foreach ($pharmacyInvoices as $invoice) {
            $allInvoicesForStats->push([
                'type' => 'PharmacyInvoice',
                'status' => $invoice->payment_status === 'paid' ? 'Paid' : ($invoice->payment_status === 'partially_paid' ? 'Partially Paid' : 'Unpaid'),
                'id' => $invoice->id,
            ]);
        }
        
        // Add payable invoices — supplier AP, excluded from receivable statistics
        
        // Add appointments
        foreach ($appointments as $appointment) {
            // CRITICAL: Exclude cancelled unpaid/partial appointments - they should not appear in accounting report statistics
            // Reason: The service was NOT delivered and NO receivable exists
            if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLED && in_array($appointment->payment_status ?? 'Unpaid', ['Unpaid', 'Partial'], true)) {
                continue;
            }
            
            // Calculate total amount to check if appointment should be included
            $storedFee = $appointment->consultation_fee ?? 0;
            $paymentStatus = $appointment->payment_status ?? 'Unpaid';
            
            // If unpaid/partial and stored fee is 0, use doctor's consultation fee
            if (in_array($paymentStatus, ['Unpaid', 'Partial']) && $storedFee == 0) {
                if (!$appointment->relationLoaded('doctor')) {
                    $appointment->load('doctor');
                }
                $consultationFee = $appointment->doctor->consultation_fee ?? 0;
            } else {
                $consultationFee = $storedFee;
            }
            
            $discount = $appointment->discount ?? 0;
            $totalAmount = max(0, $consultationFee - $discount);
            
            // Skip appointments with $0.00 total amount - they shouldn't be counted in statistics
            if ($totalAmount <= 0) {
                continue;
            }
            
            $status = 'Unpaid';
            if ($appointment->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($appointment->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'Appointment',
                'status' => $status,
                'id' => $appointment->id,
            ]);
        }

        // Add transplant appointments (statistics)
        foreach ($transplantAppointments as $tx) {
            $totalAmount = max(0, floatval($tx->consultation_fee ?? 0) - floatval($tx->discount ?? 0));
            if ($totalAmount <= 0) {
                continue;
            }

            $status = 'Unpaid';
            if (($tx->payment_status ?? '') === 'Paid') {
                $status = 'Paid';
            } elseif (($tx->payment_status ?? '') === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'Appointment for Transplant Hair',
                'status' => $status,
                'id' => $tx->id,
            ]);
        }

        // Add transplant services (statistics)
        foreach ($transplantServiceRecords as $rec) {
            $totalAmount = floatval($rec->total_amount ?? 0);
            if ($totalAmount <= 0) {
                continue;
            }
            $status = 'Unpaid';
            if (($rec->payment_status ?? '') === 'Paid') {
                $status = 'Paid';
            } elseif (($rec->payment_status ?? '') === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'Services for Transplant Hair',
                'status' => $status,
                'id' => $rec->id,
            ]);
        }
        
        // Add lab requests
        foreach ($labRequests as $labRequest) {
            $status = 'Unpaid';
            if ($labRequest->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($labRequest->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'LabRequest',
                'status' => $status,
                'id' => $labRequest->id,
            ]);
        }
        
        // Add radiology requests
        foreach ($radiologyRequests as $radiologyRequest) {
            $status = 'Unpaid';
            if ($radiologyRequest->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($radiologyRequest->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'RadiologyRequest',
                'status' => $status,
                'id' => $radiologyRequest->id,
            ]);
        }
        
        // Add surgeries
        foreach ($surgeries as $surgery) {
            $status = 'Unpaid';
            if ($surgery->payment_status === 'paid') {
                $status = 'Paid';
            } elseif ($surgery->payment_status === 'partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'Surgery',
                'status' => $status,
                'id' => $surgery->id,
            ]);
        }
        
        // Add admissions
        foreach ($admissions as $admission) {
            $status = 'Unpaid';
            if ($admission->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($admission->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'Admission',
                'status' => $status,
                'id' => $admission->id,
            ]);
        }
        
        // Add emergency billings
        foreach ($emergencyBillingsForStats as $emergencyBilling) {
            $status = 'Unpaid';
            if ($emergencyBilling->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($emergencyBilling->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'EmergencyBilling',
                'status' => $status,
                'id' => $emergencyBilling->id,
            ]);
        }
        
        $payments = Payment::whereDate('payment_date', $date)
            ->where('status', 'Completed')
            ->get();
        
        // Add legacy payments to revenue if any
        $legacyRevenue = $payments->sum('amount');
        $totalRevenue += $legacyRevenue;

        // Calculate outstanding balance from all invoice types
        $outstandingBalance = Invoice::where('status', '!=', 'Paid')->sum('remaining_balance');
        $outstandingBalance += \App\Models\PharmacyInvoice::whereIn('payment_status', ['unpaid', 'partially_paid'])->sum('balance');
        // Payable invoices are accounts PAYABLE — not receivable (excluded from AR)
        // CRITICAL ACCOUNTING RULE: Exclude cancelled unpaid appointments from outstanding balance
        // If status = cancelled AND payment_status = unpaid/partial, then NO receivable exists
        // Reason: The service was NOT delivered and NO receivable exists
        $outstandingBalance += \App\Models\Appointment::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
            ->sum(\DB::raw('GREATEST(0, (COALESCE(consultation_fee, 0) - COALESCE(discount, 0)) - COALESCE(amount_paid, 0))'));
        // Transplant Hair appointments outstanding balance (exclude cancelled unpaid/partial and exclude Free)
        if (\Schema::hasTable('transplant_appointments')) {
            $outstandingBalance += \App\Models\TransplantAppointment::whereIn('payment_status', ['Unpaid', 'Partial'])
                ->where('payment_status', '!=', 'Free')
                ->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                ->sum(\DB::raw('GREATEST(0, (COALESCE(consultation_fee, 0) - COALESCE(discount, 0)) - COALESCE(amount_paid, 0))'));
        }
        // Transplant Hair appointments outstanding balance (exclude cancelled unpaid/partial and exclude Free)
        if (\Schema::hasTable('transplant_appointments')) {
            $outstandingBalance += \App\Models\TransplantAppointment::whereIn('payment_status', ['Unpaid', 'Partial'])
                ->where('payment_status', '!=', 'Free')
                ->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                ->sum(\DB::raw('GREATEST(0, (COALESCE(consultation_fee, 0) - COALESCE(discount, 0)) - COALESCE(amount_paid, 0))'));
        }
        $outstandingBalance += \App\Models\LabRequest::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->sum(\DB::raw('GREATEST(0, (COALESCE(total_amount, 0) - COALESCE(discount, 0)) - COALESCE(paid_amount, 0))'));
        $outstandingBalance += \App\Models\RadiologyRequest::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->sum(\DB::raw('GREATEST(0, (COALESCE(total_amount, 0) - COALESCE(discount, 0)) - COALESCE(amount_paid, 0))'));
        $outstandingBalance += \App\Models\Surgery::whereIn('payment_status', ['pending', 'partial'])->sum(\DB::raw('GREATEST(0, surgery_cost - amount_paid)'));
        $outstandingBalance += \App\Models\Admission::whereIn('payment_status', ['Unpaid', 'Partial'])->sum(\DB::raw('GREATEST(0, total_amount - amount_paid)'));
        $outstandingBalance += \App\Models\EmergencyBilling::whereIn('payment_status', ['Unpaid', 'Partial'])->sum(\DB::raw('GREATEST(0, total_amount - amount_paid)'));
        // Transplant Hair services outstanding balance
        if (\Schema::hasTable('transplant_service_records')) {
            $outstandingBalance += \App\Models\TransplantServiceRecord::whereIn('payment_status', ['Unpaid', 'Partial'])
                ->whereNull('deleted_at')
                ->sum(\DB::raw('GREATEST(0, (COALESCE(total_amount, 0) - COALESCE(amount_paid, 0)))'));
        }
        // Transplant Hair services outstanding balance
        if (\Schema::hasTable('transplant_service_records')) {
            $outstandingBalance += \App\Models\TransplantServiceRecord::whereIn('payment_status', ['Unpaid', 'Partial'])
                ->whereNull('deleted_at')
                ->sum(\DB::raw('GREATEST(0, (COALESCE(total_amount, 0) - COALESCE(amount_paid, 0)))'));
        }

        // Collect detailed invoice information for display
        $invoiceDetails = collect();
        
        // Add regular invoices with details
        foreach ($invoices as $invoice) {
            $invoiceDetails->push([
                'type' => 'Invoice',
                'invoice_number' => $invoice->invoice_number ?? 'INV-' . $invoice->id,
                'invoice_date' => $invoice->created_at->format('Y-m-d'),
                'customer' => $invoice->patient ? ($invoice->patient->first_name . ' ' . $invoice->patient->last_name) : 'N/A',
                'total_amount' => $invoice->final_amount ?? $invoice->total_amount ?? 0,
                'amount_paid' => $invoice->amount_paid ?? 0,
                'remaining_balance' => $invoice->remaining_balance ?? ($invoice->final_amount ?? $invoice->total_amount ?? 0),
                'status' => $invoice->status,
                'id' => $invoice->id,
            ]);
        }
        
        // Add pharmacy invoices with details
        foreach ($pharmacyInvoices as $invoice) {
            $invoiceDetails->push([
                'type' => 'Pharmacy Invoice',
                'invoice_number' => $invoice->invoice_number ?? 'PHARM-' . $invoice->id,
                'invoice_date' => $invoice->invoice_date->format('Y-m-d'),
                'customer' => ($invoice->customer_id && $invoice->customer) ? $invoice->customer->name : ($invoice->customer_name ?? 'N/A'),
                'total_amount' => $invoice->grand_total ?? $invoice->total_amount ?? 0,
                'amount_paid' => $invoice->amount_paid ?? 0,
                'remaining_balance' => $invoice->balance ?? 0,
                'status' => $invoice->payment_status === 'paid' ? 'Paid' : ($invoice->payment_status === 'partially_paid' ? 'Partially Paid' : 'Unpaid'),
                'id' => $invoice->id,
            ]);
        }
        
        // Add payable invoices with details (only unpaid or partially paid)
        foreach ($payableInvoices as $invoice) {
            $status = $invoice->payment_status === 'Paid' ? 'Paid' : ($invoice->payment_status === 'Partial' ? 'Partially Paid' : 'Unpaid');
            if (in_array($status, ['Unpaid', 'Partially Paid'])) {
                $invoiceDetails->push([
                    'type' => 'Payable Invoice',
                    'invoice_number' => $invoice->invoice_number ?? 'PAY-' . $invoice->id,
                    'invoice_date' => $invoice->invoice_date
                        ? Carbon::parse($invoice->invoice_date)->format('Y-m-d')
                        : now()->format('Y-m-d'),
                    'customer' => $invoice->company_supplier_name ?? 'N/A',
                    'total_amount' => $invoice->total_amount ?? 0,
                    'amount_paid' => $invoice->amount_paid ?? 0,
                    'remaining_balance' => $invoice->remaining_balance ?? 0,
                    'status' => $status,
                    'id' => $invoice->id,
                ]);
            }
        }
        
        // Add appointments with details (only unpaid or partially paid)
        foreach ($appointments as $appointment) {
            // CRITICAL ACCOUNTING RULE: Skip cancelled unpaid appointments
            // If status = cancelled AND payment_status = unpaid/partial, then NO receivable exists
            if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLED && 
                in_array($appointment->payment_status, ['Unpaid', 'Partial'])) {
                continue;
            }
            
            // For unpaid appointments, consultation_fee is stored as 0, so use doctor's fee instead
            $storedFee = $appointment->consultation_fee ?? 0;
            $paymentStatus = $appointment->payment_status ?? 'Unpaid';
            
            // If unpaid/partial and stored fee is 0, use doctor's consultation fee
            if (in_array($paymentStatus, ['Unpaid', 'Partial']) && $storedFee == 0) {
                // Ensure doctor relationship is loaded
                if (!$appointment->relationLoaded('doctor')) {
                    $appointment->load('doctor');
                }
                $consultationFee = $appointment->doctor->consultation_fee ?? 0;
            } else {
                // Use stored fee if it exists and > 0
                $consultationFee = $storedFee;
            }
            
            $discount = $appointment->discount ?? 0;
            $totalAmount = max(0, $consultationFee - $discount); // Net amount after discount
            $amountAfterDiscount = $totalAmount; // totalAmount already includes discount
            $amountPaid = $appointment->amount_paid ?? 0;
            $remainingBalance = max(0, $totalAmount - $amountPaid);
            
            // Skip appointments with $0.00 total amount - they have no outstanding balance
            // These are typically free appointments or follow-ups that shouldn't appear in unpaid lists
            if ($totalAmount <= 0) {
                continue;
            }
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Only add if unpaid or partially paid
            if (in_array($status, ['Unpaid', 'Partially Paid'])) {
                $invoiceDetails->push([
                    'type' => 'Appointment',
                    'invoice_number' => 'APT-' . ($appointment->global_appointment_code ?? $appointment->id),
                    'invoice_date' => $appointment->appointment_date->format('Y-m-d'),
                    'customer' => $appointment->patient ? ($appointment->patient->first_name . ' ' . $appointment->patient->last_name) : 'N/A',
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $appointment->id,
                ]);
            }
        }

        // Add transplant appointments with details (only unpaid or partially paid)
        foreach ($transplantAppointments as $tx) {
            $paymentStatus = $tx->payment_status ?? 'Unpaid';
            // CRITICAL: Cancelled/Free transplant appointments should never appear in accounting receivables
            if (in_array($paymentStatus, ['Free', 'Cancelled'], true) || ($tx->status ?? null) === \App\Models\TransplantAppointment::STATUS_CANCELLED) {
                continue;
            }

            // Skip cancelled unpaid/partial (no receivable)
            if (($tx->status ?? null) === \App\Models\TransplantAppointment::STATUS_CANCELLED &&
                in_array($paymentStatus, ['Unpaid', 'Partial'], true)) {
                continue;
            }

            $fee = floatval($tx->consultation_fee ?? 0);
            $discount = floatval($tx->discount ?? 0);
            $totalAmount = max(0, $fee - $discount);
            $amountPaid = floatval($tx->amount_paid ?? 0);
            $remainingBalance = max(0, $totalAmount - $amountPaid);

            if ($totalAmount <= 0) {
                continue;
            }

            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }

            if (in_array($status, ['Unpaid', 'Partially Paid'], true)) {
                $invoiceDetails->push([
                    'type' => 'Appointment for Transplant Hair',
                    'invoice_number' => 'TAP-' . $tx->id,
                    'invoice_date' => $tx->appointment_date ? $tx->appointment_date->format('Y-m-d') : ($tx->created_at ? $tx->created_at->format('Y-m-d') : now()->format('Y-m-d')),
                    'customer' => $tx->patient ? ($tx->patient->first_name . ' ' . $tx->patient->last_name) : 'N/A',
                    'total_amount' => $totalAmount,
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $tx->id,
                ]);
            }
        }

        // Add transplant services with details (only unpaid or partially paid)
        foreach ($transplantServiceRecords as $rec) {
            $totalAmount = floatval($rec->total_amount ?? 0);
            if ($totalAmount <= 0) continue;

            $amountPaid = floatval($rec->amount_paid ?? 0);
            $remainingBalance = max(0, $totalAmount - $amountPaid);
            $paymentStatus = $rec->payment_status ?? 'Unpaid';

            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }

            if (in_array($status, ['Unpaid', 'Partially Paid'], true)) {
                $invoiceDetails->push([
                    'type' => 'Services for Transplant Hair',
                    'invoice_number' => 'TSR-' . $rec->id,
                    'invoice_date' => $rec->created_at ? $rec->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                    'customer' => $rec->patient ? ($rec->patient->first_name . ' ' . $rec->patient->last_name) : 'N/A',
                    'total_amount' => $totalAmount,
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $rec->id,
                ]);
            }
        }
        
        // Add lab requests with details (unpaid, partially paid, or approved)
        foreach ($labRequests as $labRequest) {
            // CRITICAL: Calculate balance correctly including discounts (matches PatientDebtService)
            $totalAmount = (float)($labRequest->total_amount ?? 0);
            
            // If total_amount is 0 but lab request is approved, try to calculate from tests
            // NOTE: tests is an accessor, not a relationship, so we access it directly
            if ($totalAmount <= 0 && ($labRequest->approval_status ?? 'Pending Approval') === 'Approved') {
                // Use the tests accessor (getTestsAttribute) which calls testDetails()
                $tests = $labRequest->tests; // This uses the accessor
                if ($tests && $tests->count() > 0) {
                    $totalAmount = (float)$tests->sum('price');
                }
            }
            
            // CRITICAL: Also calculate from tests if total_amount is 0 and payment_status is Unpaid or NULL
            // This ensures LAB-4 and other unpaid requests with tests are included
            if ($totalAmount <= 0 && ($labRequest->payment_status === null || in_array($labRequest->payment_status, ['Unpaid', 'Partial', 'Pending Payment', 'Unpaid Allowed']))) {
                $tests = $labRequest->tests; // This uses the accessor
                if ($tests && $tests->count() > 0) {
                    $totalAmount = (float)$tests->sum('price');
                }
            }
            
            $discount = (float)($labRequest->discount ?? 0);
            $paidAmount = (float)($labRequest->paid_amount ?? 0);
            
            // Calculate amount after discount
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            // Balance = amount after discount - paid amount
            $remainingBalance = max(0, $amountAfterDiscount - $paidAmount);
            
            // Check payment status first
            $paymentStatus = $labRequest->payment_status ?? 'Unpaid';
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $paidAmount > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $paidAmount > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Include if unpaid, partially paid, or approved (regardless of payment status)
            // CRITICAL: Approved lab requests should be included even if unpaid - they are debts until paid
            $isApproved = ($labRequest->approval_status ?? 'Pending Approval') === 'Approved';
            
            // If approved but unpaid, ensure it's included and status shows as Unpaid
            if ($isApproved && $remainingBalance > 0.01 && $status === 'Paid') {
                // Override status to show as Unpaid if there's actually a balance
                $status = 'Unpaid';
            }
            
            // CRITICAL: Include ALL lab requests that have a balance > 0, regardless of status
            // This ensures all unpaid lab requests appear in the report, including LAB-4
            if ($remainingBalance > 0.01) {
                $invoiceDetails->push([
                    'type' => 'Lab Request',
                    'invoice_number' => 'LAB-' . $labRequest->id,
                    'invoice_date' => $labRequest->created_at->format('Y-m-d'),
                    'customer' => $labRequest->patient ? ($labRequest->patient->first_name . ' ' . $labRequest->patient->last_name) : 'N/A',
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $paidAmount,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'approval_status' => $labRequest->approval_status ?? 'Pending Approval',
                    'approved_by' => $labRequest->approvedBy ? $labRequest->approvedBy->name : 'N/A',
                    'approved_at' => $labRequest->approved_at ? $labRequest->approved_at->format('M d, Y H:i') : 'N/A',
                    'id' => $labRequest->id,
                ]);
            }
        }
        
        // Add radiology requests with details (unpaid, partially paid, or approved)
        foreach ($radiologyRequests as $radiologyRequest) {
            $totalAmount = $radiologyRequest->total_amount ?? 0;
            $discount = (float)($radiologyRequest->discount ?? 0);
            $amountPaid = $radiologyRequest->amount_paid ?? 0;
            
            // Calculate amount after discount
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            // Balance = amount after discount - paid amount
            $remainingBalance = max(0, $amountAfterDiscount - $amountPaid);
            
            // Check payment status first
            $paymentStatus = $radiologyRequest->payment_status ?? 'Unpaid';
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Include if unpaid, partially paid, or approved (regardless of payment status)
            if (in_array($status, ['Unpaid', 'Partially Paid']) || $radiologyRequest->approved) {
                $invoiceDetails->push([
                    'type' => 'Radiology Request',
                    'invoice_number' => $radiologyRequest->request_number ?? 'RAD-' . $radiologyRequest->id,
                    'invoice_date' => $radiologyRequest->created_at->format('Y-m-d'),
                    'customer' => $radiologyRequest->patient ? ($radiologyRequest->patient->first_name . ' ' . $radiologyRequest->patient->last_name) : 'N/A',
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'approved' => $radiologyRequest->approved ?? false,
                    'id' => $radiologyRequest->id,
                ]);
            }
        }
        
        // Add surgeries with details (only unpaid or partially paid)
        foreach ($surgeries as $surgery) {
            $totalAmount = $surgery->surgery_cost ?? 0;
            $discount = (float)($surgery->discount ?? 0);
            $amountPaid = $surgery->amount_paid ?? 0;
            
            // Calculate amount after discount
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            // Balance = amount after discount - paid amount
            $remainingBalance = max(0, $amountAfterDiscount - $amountPaid);
            
            // Check payment status first
            $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
            
            // Skip if total amount is 0 or less AND payment status is paid (free/paid surgeries)
            if ($totalAmount <= 0 && $paymentStatus === 'paid') {
                continue;
            }
            
            // Include items with pending or partial status even if amount is 0
            if ($totalAmount <= 0 && !in_array($paymentStatus, ['pending', 'partial', 'partially_paid'])) {
                continue;
            }
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'paid') {
                $status = 'Paid';
            } elseif (in_array($paymentStatus, ['partial', 'partially_paid'])) {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Only add if unpaid or partially paid
            if (in_array($status, ['Unpaid', 'Partially Paid'])) {
                $invoiceDetails->push([
                    'type' => 'Surgery',
                    'invoice_number' => $surgery->global_appointment_code ?? ('SUR-' . $surgery->id),
                    'invoice_date' => $surgery->surgery_date->format('Y-m-d'),
                    'customer' => $surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'N/A',
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $surgery->id,
                ]);
            }
        }
        
        // Add admissions with details (only unpaid or partially paid)
        foreach ($admissions as $admission) {
            // CRITICAL: Use AdmissionBillingService to calculate real balance (matches PatientDebtService)
            // This ensures accurate calculation including ward charges, equipment costs, and discounts
            try {
                $billingService = app(\App\Services\AdmissionBillingService::class);
                $billing = $billingService->calculateBill($admission);
                $totalAmount = (float)($billing['total_amount'] ?? 0);
                $amountAfterDiscount = $totalAmount; // totalAmount from billing service already includes discount
                $amountPaid = (float)($billing['amount_paid'] ?? 0);
                $remainingBalance = (float)($billing['balance'] ?? max(0, $totalAmount - $amountPaid));
            } catch (\Exception $e) {
                // Fallback to direct calculation if billing service fails
                $totalAmount = (float)($admission->total_amount ?? 0);
                $discount = (float)($admission->discount ?? 0);
                $amountPaid = (float)($admission->amount_paid ?? 0);
                // Apply discount if not already accounted for in total_amount
                $amountAfterDiscount = max(0, $totalAmount - $discount);
                $remainingBalance = max(0, $amountAfterDiscount - $amountPaid);
            }
            
            // Check payment status first
            $paymentStatus = $admission->payment_status ?? 'Unpaid';
            
            // Skip if total amount is 0 or less AND payment status is Paid (free/paid admissions)
            if ($totalAmount <= 0 && $paymentStatus === 'Paid') {
                continue;
            }
            
            // Include items with Unpaid or Partial status even if amount is 0
            if ($totalAmount <= 0 && !in_array($paymentStatus, ['Unpaid', 'Partial'])) {
                continue;
            }
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Only add if unpaid or partially paid
            if (in_array($status, ['Unpaid', 'Partially Paid'])) {
                // Get admission details - ensure relationships are loaded
                if (!$admission->relationLoaded('patient')) {
                    $admission->load('patient');
                }
                if (!$admission->relationLoaded('ward')) {
                    $admission->load('ward');
                }
                if (!$admission->relationLoaded('doctor')) {
                    $admission->load('doctor');
                }
                
                // Build admission number - use admission_number if available, otherwise generate
                $admissionNumber = $admission->admission_number ?? 
                    ($admission->global_appointment_code ?? 
                    ('APT-' . date('Y', strtotime($admission->admission_date ?? $admission->created_at)) . '-' . str_pad($admission->id, 6, '0', STR_PAD_LEFT)));
                
                // Build customer name with more details
                $customerName = $admission->patient ? ($admission->patient->first_name . ' ' . $admission->patient->last_name) : 'N/A';
                $wardInfo = $admission->ward ? (' - Ward: ' . $admission->ward->ward_name) : '';
                $doctorInfo = $admission->doctor ? (' - Dr. ' . ($admission->doctor->first_name . ' ' . $admission->doctor->last_name)) : '';
                
                $invoiceDetails->push([
                    'type' => 'Admission',
                    'invoice_number' => $admissionNumber,
                    'invoice_date' => $admission->admission_date ? $admission->admission_date->format('Y-m-d') : ($admission->created_at->format('Y-m-d')),
                    'customer' => $customerName . $wardInfo . $doctorInfo, // Include ward and doctor in customer field
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $admission->id,
                    // Additional admission-specific fields
                    'admission_number' => $admissionNumber,
                    'ward_name' => $admission->ward ? $admission->ward->ward_name : 'N/A',
                    'doctor_name' => $admission->doctor ? ($admission->doctor->first_name . ' ' . $admission->doctor->last_name) : 'N/A',
                    'admission_date' => $admission->admission_date ? $admission->admission_date->format('M d, Y') : 'N/A',
                ]);
            }
        }
        
        // Real accounts receivable — same source as Patient Debts (includes journal entries on account)
        $accountsReceivable = self::buildAccountsReceivableDetails();
        $invoiceDetails = $accountsReceivable->sortByDesc('invoice_date')->values();
        $outstandingBalance = (float) $accountsReceivable->sum('remaining_balance');
        $arUnpaidCount = $accountsReceivable->where('status', 'Unpaid')->count();
        $arPartialCount = $accountsReceivable->where('status', 'Partially Paid')->count();

        // Collect detailed expense information for display
        $expenseDetails = collect();
        
        // Get expenses from Expense model
        $expenses = \App\Models\Expense::whereDate('expense_date', $date)
            ->with(['expenseType', 'expenseCategory', 'financialAccount', 'createdBy'])
            ->get();
        
        foreach ($expenses as $expense) {
            $expenseDetails->push([
                'type' => 'Expense',
                'expense_number' => $expense->expense_number ?? 'EXP-' . substr($expense->id, 0, 8),
                'expense_date' => $expense->expense_date->format('Y-m-d'),
                'description' => $expense->description ?? 'N/A',
                'expense_type' => $expense->expenseType->expense_name ?? $expense->expense_type ?? 'N/A',
                'category' => $expense->expenseCategory->name ?? 'N/A',
                'vendor' => $expense->vendor_name ?? 'N/A',
                'amount' => $expense->total_amount ?? $expense->amount ?? 0,
                'payment_method' => $expense->payment_method ?? 'N/A',
                'account' => $expense->financialAccount->account_name ?? 'N/A',
                'status' => ucfirst($expense->status ?? 'pending'),
                'created_by' => $expense->createdBy->name ?? 'N/A',
                'id' => $expense->id,
            ]);
        }
        
        // Get expenses from FinancialTransaction (expense type transactions)
        // NOTE: Transfers are NOT expenses.
        $expenseTransactions = FinancialTransaction::whereDate('transaction_date', $date)
            ->whereIn('transaction_type', ['expense'])
            ->with(['account', 'creator'])
            ->get();
        
        foreach ($expenseTransactions as $transaction) {
            // Skip if already included from Expense model
            if ($transaction->source_type === 'App\\Models\\Expense') {
                continue;
            }
            
            $expenseDetails->push([
                'type' => 'Financial Transaction',
                'expense_number' => $transaction->transaction_number ?? 'TXN-' . $transaction->id,
                'expense_date' => $transaction->transaction_date->format('Y-m-d'),
                'description' => $transaction->description ?? 'N/A',
                'expense_type' => self::getExpenseTypeFromSource($transaction->source_type),
                'category' => 'N/A',
                'vendor' => 'N/A',
                'amount' => $transaction->amount ?? 0,
                'payment_method' => $transaction->payment_method ?? 'N/A',
                'account' => $transaction->account->account_name ?? 'N/A',
                'status' => ucfirst($transaction->status ?? 'completed'),
                'created_by' => $transaction->creator->name ?? 'N/A',
                'id' => $transaction->id,
            ]);
        }
        
        // Sort expenses by date (newest first)
        $expenseDetails = $expenseDetails->sortByDesc('expense_date')->values();

        // Collect detailed revenue information for display (for daily report)
        $revenueDetails = collect();
        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $date->copy()->endOfDay();

        $ledgerResult = self::appendLedgerPaymentRevenueDetails($revenueDetails, $dayStart, $dayEnd);
        $revenueDetails = $ledgerResult['details'];
        $ledgerSourceKeys = $ledgerResult['source_keys'];

        // Add income transactions (legacy — skip if already in ledger)
        $incomeTransactions->load(['account', 'creator', 'source', 'patient']);
        foreach ($incomeTransactions as $transaction) {
            if ($transaction->source_type && $transaction->source_id
                && isset($ledgerSourceKeys[self::ledgerSourceKey($transaction->source_type, $transaction->source_id)])) {
                continue;
            }
            $revenueDetails->push([
                'type' => 'Financial Transaction',
                'transaction_number' => $transaction->transaction_number ?? 'TXN-' . $transaction->id,
                'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
                'description' => $transaction->description ?? 'N/A',
                'source_type' => self::getRevenueSourceType($transaction->source_type),
                'customer' => $transaction->patient ? ($transaction->patient->first_name . ' ' . $transaction->patient->last_name) : 'N/A',
                'amount' => $transaction->amount ?? 0,
                'payment_method' => $transaction->payment_method ?? 'N/A',
                'account' => $transaction->account->account_name ?? 'N/A',
                'status' => ucfirst($transaction->status ?? 'completed'),
                'id' => $transaction->id,
            ]);
        }

        $revenueDetails = self::appendPaidServiceRevenueFallbacks(
            $revenueDetails,
            $ledgerSourceKeys,
            $dayStart,
            $dayEnd
        );

        $revenueDetails = self::appendJournalAccrualRevenueDetails($revenueDetails, $dayStart, $dayEnd);
        
        // Add legacy payments
        foreach ($payments as $payment) {
            if ($payment->invoice) {
                $revenueDetails->push([
                    'type' => 'Payment',
                    'transaction_number' => $payment->receipt_number ?? 'PAY-' . $payment->id,
                    'transaction_date' => $payment->payment_date->format('Y-m-d'),
                    'description' => 'Payment for Invoice ' . ($payment->invoice->invoice_number ?? 'N/A'),
                    'source_type' => 'Invoice Payment',
                    'customer' => $payment->invoice->patient ? ($payment->invoice->patient->first_name . ' ' . $payment->invoice->patient->last_name) : 'N/A',
                    'amount' => $payment->amount ?? 0,
                    'payment_method' => $payment->payment_method ?? 'N/A',
                    'account' => 'N/A',
                    'status' => ucfirst($payment->status ?? 'completed'),
                    'id' => $payment->id,
                ]);
            }
        }
        
        // Add paid invoices as revenue
        foreach ($invoices as $invoice) {
            if ($invoice->status === 'Paid' && ($invoice->amount_paid ?? 0) > 0) {
                $revenueDetails->push([
                    'type' => 'Invoice',
                    'transaction_number' => $invoice->invoice_number ?? 'INV-' . $invoice->id,
                    'transaction_date' => $invoice->created_at->format('Y-m-d'),
                    'description' => 'Invoice ' . ($invoice->invoice_number ?? 'N/A'),
                    'source_type' => 'Invoice',
                    'customer' => $invoice->patient ? ($invoice->patient->first_name . ' ' . $invoice->patient->last_name) : 'N/A',
                    'amount' => $invoice->amount_paid ?? ($invoice->final_amount ?? 0),
                    'payment_method' => 'N/A',
                    'account' => 'N/A',
                    'status' => 'Paid',
                    'id' => $invoice->id,
                ]);
            }
        }
        
        // Add paid pharmacy invoices as revenue
        foreach ($pharmacyInvoices as $invoice) {
            if (in_array($invoice->payment_status, ['paid', 'partially_paid']) && ($invoice->amount_paid ?? 0) > 0) {
                $revenueDetails->push([
                    'type' => 'Pharmacy Invoice',
                    'transaction_number' => $invoice->invoice_number ?? 'PHARM-' . $invoice->id,
                    'transaction_date' => $invoice->invoice_date->format('Y-m-d'),
                    'description' => 'Pharmacy Invoice ' . ($invoice->invoice_number ?? 'N/A'),
                    'source_type' => 'Pharmacy Sale',
                    'customer' => ($invoice->customer_id && $invoice->customer) ? $invoice->customer->name : ($invoice->customer_name ?? 'N/A'),
                    'amount' => $invoice->amount_paid ?? 0,
                    'payment_method' => ucfirst(str_replace('_', ' ', $invoice->payment_method ?? 'N/A')),
                    'account' => $invoice->financialAccount ? $invoice->financialAccount->account_name : 'N/A',
                    'status' => ucfirst(str_replace('_', ' ', $invoice->payment_status ?? 'paid')),
                    'id' => $invoice->id,
                ]);
            }
        }

        // Sort revenue by date (newest first)
        $revenueDetails = $revenueDetails->sortByDesc('transaction_date')->values();

        $breakdown = [
            'cash' => $incomeTransactions->where('payment_method', 'Cash')->sum('amount') + $payments->where('payment_method', 'Cash')->sum('amount'),
            'card' => $incomeTransactions->where('payment_method', 'Card')->sum('amount') + $payments->where('payment_method', 'Card')->sum('amount'),
            'bank_transfer' => $incomeTransactions->where('payment_method', 'Bank Transfer')->sum('amount'),
            'mobile_money' => $incomeTransactions->where('payment_method', 'Mobile Money')->sum('amount'),
            'other' => $incomeTransactions->whereNotIn('payment_method', ['Cash', 'Card', 'Bank Transfer', 'Mobile Money'])->sum('amount'),
            'by_source' => $incomeTransactions->groupBy(function ($t) {
                return self::getRevenueSourceType($t->source_type);
            })->map->sum('amount'),
            'invoice_details' => $invoiceDetails->toArray(),
            'expense_details' => $expenseDetails->toArray(),
            'revenue_details' => $revenueDetails->toArray(),
        ];

        return self::finalizeReportRevenue([
            'date' => $date->format('Y-m-d'),
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $totalRevenue - $totalExpenses,
            'total_invoices' => $accountsReceivable->count(),
            'new_invoices' => $allInvoicesForStats->count(),
            'paid_invoices' => $allInvoicesForStats->where('status', 'Paid')->count(),
            'unpaid_invoices' => $arUnpaidCount,
            'partial_invoices' => $arPartialCount,
            'total_payments' => $incomeTransactions->count() + $payments->count(),
            'outstanding_balance' => $outstandingBalance,
            'accounts_receivable' => $outstandingBalance,
            'breakdown' => $breakdown,
        ], $dayStart, $dayEnd);
    }

    public static function generateWeeklyReport($startDate = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : now()->startOfWeek();
        $endDate = $startDate->copy()->endOfWeek();

        return self::generatePeriodReport($startDate, $endDate, 'Weekly');
    }

    public static function generateMonthlyReport($month = null, $year = null): array
    {
        $date = $month && $year ? Carbon::create($year, $month, 1) : now()->startOfMonth();
        $startDate = $date->copy()->startOfMonth();
        $endDate = $date->copy()->endOfMonth();

        return self::generatePeriodReport($startDate, $endDate, 'Monthly');
    }

    public static function generateYearlyReport($year = null): array
    {
        $year = $year ?? now()->year;
        $startDate = Carbon::create($year, 1, 1)->startOfYear();
        $endDate = Carbon::create($year, 12, 31)->endOfYear();

        return self::generatePeriodReport($startDate, $endDate, 'Yearly');
    }

    public static function generatePeriodReport(Carbon $startDate, Carbon $endDate, string $type): array
    {
        // Get income transactions for the period
        // CRITICAL: Exclude transactions from cancelled services
        // NOTE: Transfers (transfer_in/transfer_out) are NOT revenue and must be excluded from revenue reports.
        $incomeTransactions = FinancialTransaction::whereBetween('transaction_date', [$startDate, $endDate])
            ->whereIn('transaction_type', ['income'])
            ->where('status', 'completed')
            ->whereNotExists(function($query) {
                $query->select(\DB::raw(1))
                    ->from('lab_requests')
                    ->whereColumn('lab_requests.id', 'financial_transactions.source_id')
                    ->where('financial_transactions.source_type', 'App\\Models\\LabRequest')
                    ->where('lab_requests.status', \App\Models\LabRequest::STATUS_CANCELLED);
            })
            ->whereNotExists(function($query) {
                $query->select(\DB::raw(1))
                    ->from('radiology_requests')
                    ->whereColumn('radiology_requests.id', 'financial_transactions.source_id')
                    ->where('financial_transactions.source_type', 'App\\Models\\RadiologyRequest')
                    ->where('radiology_requests.status', \App\Models\RadiologyRequest::STATUS_CANCELLED);
            })
            ->whereNotExists(function($query) {
                $query->select(\DB::raw(1))
                    ->from('surgeries')
                    ->whereColumn('surgeries.id', 'financial_transactions.source_id')
                    ->where('financial_transactions.source_type', 'App\\Models\\Surgery')
                    ->whereIn('surgeries.status', ['Cancelled', 'cancelled']);
            })
            ->get();
        
        // Get expense transactions for the period
        // NOTE: Transfers (transfer_in/transfer_out) are NOT expenses and must be excluded from expense reports.
        $expenseTransactions = FinancialTransaction::whereBetween('transaction_date', [$startDate, $endDate])
            ->whereIn('transaction_type', ['expense'])
            ->get();

        $totalRevenue = $incomeTransactions->sum('amount');
        $totalExpenses = $expenseTransactions->sum('amount');

        // Get all invoice types from the hospital - FOR STATISTICS (date-specific only)
        // Regular invoices
        $invoicesForStats = Invoice::whereBetween('created_at', [$startDate, $endDate])
            ->get();
        
        // Pharmacy invoices - use invoice_date instead of created_at
        $pharmacyInvoicesForStats = \App\Models\PharmacyInvoice::whereBetween('invoice_date', [$startDate, $endDate])->get();
        
        // Payable invoices (these are expenses, but count them for completeness)
        $payableInvoicesForStats = \App\Models\PayableInvoice::whereBetween('created_at', [$startDate, $endDate])->get();
        
        // Hospital services FOR STATISTICS (date-specific only)
        $appointmentsForStats = \App\Models\Appointment::whereBetween('appointment_date', [$startDate, $endDate])->get();
        // Transplant Hair services FOR STATISTICS (date-specific only)
        $transplantAppointmentsForStats = collect();
        $transplantServicesForStats = collect();
        if (\Schema::hasTable('transplant_appointments')) {
            $transplantAppointmentsForStats = \App\Models\TransplantAppointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->whereNotIn('payment_status', ['Free', 'Cancelled'])
                ->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                ->get();
        }
        if (\Schema::hasTable('transplant_service_records')) {
            $transplantServicesForStats = \App\Models\TransplantServiceRecord::whereBetween('created_at', [$startDate, $endDate])
                ->whereNull('deleted_at')
                ->whereNotIn('payment_status', ['Cancelled'])
                ->get();
        }
        // CRITICAL: Exclude cancelled lab requests from statistics
        $labRequestsForStats = \App\Models\LabRequest::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->where('total_amount', '>', 0)
            ->get();
        // Include approved Radiology Requests OR partial/unpaid requests for statistics
        // CRITICAL: Exclude cancelled radiology requests from statistics
        $radiologyRequestsForStats = \App\Models\RadiologyRequest::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->where('total_amount', '>', 0)
            ->where(function($q) {
                $q->where('approved', true) // Approved requests
                  ->orWhereIn('payment_status', ['Partial', 'Unpaid', 'Pending Payment']); // Partial/Unpaid requests
            })
            ->get();
        // Include surgeries from the date range OR unpaid surgeries created in the date range
        // CRITICAL: Exclude cancelled surgeries from statistics
        $surgeriesForStats = \App\Models\Surgery::where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('surgery_date', [$startDate, $endDate])
                  ->orWhere(function($subQ) use ($startDate, $endDate) {
                      // Include unpaid surgeries created in this date range
                      $subQ->whereBetween('created_at', [$startDate, $endDate])
                           ->whereIn('payment_status', ['pending', 'partially_paid']);
                  });
            })
            ->where('status', '!=', 'Cancelled')
            ->where('status', '!=', 'cancelled')
            ->get();
        $admissionsForStats = \App\Models\Admission::whereBetween('admission_date', [$startDate, $endDate])->get();
        $emergencyBillingsForStats = \App\Models\EmergencyBilling::whereBetween('payment_date', [$startDate, $endDate])->get();
        
        // Now get data FOR INVOICE DETAILS (date-specific only - matching statistics)
        $invoices = Invoice::whereBetween('created_at', [$startDate, $endDate])
            ->with('patient')
            ->get();
        
        // Pharmacy invoices - use invoice_date instead of created_at
        $pharmacyInvoices = \App\Models\PharmacyInvoice::whereBetween('invoice_date', [$startDate, $endDate])
            ->with('customer', 'financialAccount')
            ->get();
        
        // Payable invoices
        $payableInvoices = \App\Models\PayableInvoice::whereBetween('created_at', [$startDate, $endDate])->get();
        
        // Hospital services - Include items from date range ONLY (matching statistics)
        // CRITICAL ACCOUNTING RULE: Exclude cancelled unpaid appointments - they should not appear in accounting reports
        // Reason: The service was NOT delivered and NO receivable exists
        $appointments = \App\Models\Appointment::whereBetween('appointment_date', [$startDate, $endDate])
            // CRITICAL: Exclude cancelled unpaid appointments from accounting
            ->where(function($q) {
                $q->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
                  ->orWhere(function($subQ) {
                      // Only include cancelled if payment_status is NOT unpaid/partial
                      $subQ->where('status', \App\Models\Appointment::STATUS_CANCELLED)
                           ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                  });
            })
            ->with('patient', 'doctor', 'financialAccount')
            ->get();

        // Transplant Hair - appointments/services (within period)
        $transplantAppointments = collect();
        $transplantServiceRecords = collect();
        if (\Schema::hasTable('transplant_appointments')) {
            $transplantAppointments = \App\Models\TransplantAppointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->whereNotIn('payment_status', ['Free', 'Cancelled'])
                ->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                ->where(function($q) {
                    $q->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                      ->orWhere(function($subQ) {
                          $subQ->where('status', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                               ->whereNotIn('payment_status', ['Unpaid', 'Partial']);
                      });
                })
                ->with('patient', 'financialAccount')
                ->get();
        }
        if (\Schema::hasTable('transplant_service_records')) {
            $transplantServiceRecords = \App\Models\TransplantServiceRecord::whereBetween('created_at', [$startDate, $endDate])
                ->whereNull('deleted_at')
                ->whereNotIn('payment_status', ['Cancelled'])
                ->with('patient', 'financialAccount')
                ->get();
        }
        
        // Include ALL lab requests with total_amount > 0 (for financial reporting)
        // This ensures unpaid/partially paid requests are included regardless of approval status
        // Include ALL lab requests (for financial reporting)
        // CRITICAL: Include approved lab requests even if total_amount is 0 or not set - they are debts until paid
        // CRITICAL: Exclude cancelled lab requests from invoice details
        // CRITICAL: Include unpaid/partial lab requests created BEFORE the period if they're still unpaid
        // This ensures all outstanding debts are shown, not just those created in the period
        // CRITICAL: Include ALL unpaid/partial lab requests regardless of total_amount or approval status
        // The balance will be calculated in the foreach loop from tests if needed
        // CRITICAL: Include ALL unpaid lab requests regardless of creation date
        // This ensures LAB-4 and all other unpaid requests are included
        $labRequests = \App\Models\LabRequest::where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->where(function($q) {
                // Include if unpaid/partial/pending/unpaid allowed OR NULL payment_status
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'Unpaid Allowed'])
                  ->orWhereNull('payment_status')
                  ->orWhere(function($subQ) {
                      // OR if approved with balance
                      $subQ->where('approval_status', 'Approved')
                           ->where(function($balanceQ) {
                               $balanceQ->whereColumn('paid_amount', '<', \DB::raw('(COALESCE(total_amount, 0) - COALESCE(discount, 0))'))
                                        ->orWhere('paid_amount', 0)
                                        ->orWhereNull('paid_amount');
                           });
                  });
            })
            ->where(function($q) {
                // CRITICAL: Include ALL unpaid/partial lab requests regardless of total_amount or approval status
                // This ensures LAB-4 and ALL other unpaid requests are included - the balance will be calculated in the foreach loop
                // Include if:
                // 1. Payment status is unpaid/partial/pending/unpaid allowed OR NULL (defaults to unpaid)
                // 2. OR if approved (even if payment status is paid, if there's a balance it should be included)
                // 3. OR if total_amount > 0 (has a value)
                // 4. OR if payment_status is NULL (treat as unpaid)
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'Unpaid Allowed'])
                  ->orWhereNull('payment_status')
                  ->orWhere(function($subQ) {
                      $subQ->where('approval_status', 'Approved')
                           ->where(function($balanceQ) {
                               // Approved requests with balance
                               $balanceQ->whereColumn('paid_amount', '<', \DB::raw('(COALESCE(total_amount, 0) - COALESCE(discount, 0))'))
                                        ->orWhere('paid_amount', 0)
                                        ->orWhereNull('paid_amount');
                           });
                  })
                  ->orWhere('total_amount', '>', 0);
            })
            ->with('patient', 'doctor', 'approvedBy', 'financialAccount')
            ->get();
        
        // CRITICAL: Include ALL unpaid radiology requests regardless of creation date
        // This ensures RAD-2026-000001, RAD-2026-000004 and all other unpaid requests are included
        $radiologyRequests = \App\Models\RadiologyRequest::where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->where(function($q) {
                // Include if unpaid/partial/pending OR NULL payment_status
                $q->whereIn('payment_status', ['Partial', 'Unpaid', 'Pending Payment', 'pending', 'partially_paid'])
                  ->orWhereNull('payment_status')
                  ->orWhere(function($subQ) {
                      // OR if approved with balance
                      $subQ->where('approved', true)
                           ->where(function($balanceQ) {
                               $balanceQ->whereColumn('amount_paid', '<', \DB::raw('(COALESCE(total_amount, 0) - COALESCE(discount, 0))'))
                                        ->orWhere('amount_paid', 0)
                                        ->orWhereNull('amount_paid');
                           });
                  })
                  ->orWhere('total_amount', '>', 0); // Has a value
            })
            ->with('patient', 'doctor', 'financialAccount')
            ->get();
        
        // Include surgeries from the date range OR unpaid surgeries created in the date range
        // CRITICAL: Exclude cancelled surgeries from invoice details
        // CRITICAL: Include unpaid/partial surgeries created BEFORE the period if they're still unpaid
        $surgeries = \App\Models\Surgery::where('status', '!=', 'Cancelled')
            ->where('status', '!=', 'cancelled')
            ->where(function($q) use ($startDate, $endDate) {
                // Include if surgery date is within the period
                $q->whereBetween('surgery_date', [$startDate, $endDate])
                  // OR if created within the period and unpaid/partial
                  ->orWhere(function($subQ) use ($startDate, $endDate) {
                      $subQ->whereBetween('created_at', [$startDate, $endDate])
                           ->whereIn('payment_status', ['pending', 'partially_paid', 'Pending', 'Partial']);
                  })
                  // OR if created before the period but still unpaid/partial
                  ->orWhere(function($subQ) use ($endDate) {
                      $subQ->where('created_at', '<=', $endDate)
                           ->whereIn('payment_status', ['pending', 'partially_paid', 'Pending', 'Partial'])
                           ->where(function($balanceQ) {
                               // Only include if there's still a balance
                               $balanceQ->whereColumn('amount_paid', '<', \DB::raw('(COALESCE(surgery_cost, 0) - COALESCE(discount, 0))'))
                                        ->orWhere('amount_paid', 0);
                           });
                  });
            })
            ->with('patient', 'doctor', 'financialAccount')
            ->get();
        
        $admissions = \App\Models\Admission::whereBetween('admission_date', [$startDate, $endDate])
            ->with('patient', 'doctor', 'ward', 'financialAccount', 'equipmentUsages.equipment')
            ->get();
        
        $emergencyBillings = \App\Models\EmergencyBilling::whereBetween('payment_date', [$startDate, $endDate])
            ->with('patient', 'collectedBy', 'financialAccount', 'services')
            ->get();
        
        // Legacy payments
        $payments = Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'Completed')
            ->get();
        
        // Add legacy payments to revenue if any
        $legacyRevenue = $payments->sum('amount');
        $totalRevenue += $legacyRevenue;

        // Combine all invoices FOR STATISTICS (date-specific only)
        $allInvoicesForStats = collect();
        
        // Add regular invoices for stats
        foreach ($invoicesForStats as $invoice) {
            $allInvoicesForStats->push([
                'type' => 'Invoice',
                'status' => $invoice->status,
                'id' => $invoice->id,
            ]);
        }
        
        // Add pharmacy invoices for stats
        foreach ($pharmacyInvoicesForStats as $invoice) {
            $allInvoicesForStats->push([
                'type' => 'PharmacyInvoice',
                'status' => $invoice->payment_status === 'paid' ? 'Paid' : ($invoice->payment_status === 'partially_paid' ? 'Partially Paid' : 'Unpaid'),
                'id' => $invoice->id,
            ]);
        }
        
        // Payable invoices are supplier AP — excluded from receivable statistics below
        foreach ($appointmentsForStats as $appointment) {
            // CRITICAL: Exclude cancelled unpaid/partial appointments - they should not appear in accounting report statistics
            // Reason: The service was NOT delivered and NO receivable exists
            if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLED && in_array($appointment->payment_status ?? 'Unpaid', ['Unpaid', 'Partial'], true)) {
                continue;
            }
            
            // Calculate total amount to check if appointment should be included
            $storedFee = $appointment->consultation_fee ?? 0;
            $paymentStatus = $appointment->payment_status ?? 'Unpaid';
            
            // If unpaid/partial and stored fee is 0, use doctor's consultation fee
            if (in_array($paymentStatus, ['Unpaid', 'Partial']) && $storedFee == 0) {
                if (!$appointment->relationLoaded('doctor')) {
                    $appointment->load('doctor');
                }
                $consultationFee = $appointment->doctor->consultation_fee ?? 0;
            } else {
                $consultationFee = $storedFee;
            }
            
            $discount = $appointment->discount ?? 0;
            $totalAmount = max(0, $consultationFee - $discount);
            
            // Skip appointments with $0.00 total amount - they shouldn't be counted in statistics
            if ($totalAmount <= 0) {
                continue;
            }
            
            $status = 'Unpaid';
            if ($appointment->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($appointment->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'Appointment',
                'status' => $status,
                'id' => $appointment->id,
            ]);
        }

        // Add transplant appointments for stats
        foreach ($transplantAppointmentsForStats as $tx) {
            // CRITICAL: Cancelled/Free transplant appointments should never appear in accounting report statistics
            if (in_array(($tx->payment_status ?? ''), ['Free', 'Cancelled'], true) || ($tx->status ?? null) === \App\Models\TransplantAppointment::STATUS_CANCELLED) {
                continue;
            }
            // Exclude cancelled unpaid/partial (no receivable)
            if (($tx->status ?? null) === \App\Models\TransplantAppointment::STATUS_CANCELLED && in_array(($tx->payment_status ?? 'Unpaid'), ['Unpaid', 'Partial'], true)) {
                continue;
            }
            $totalAmount = max(0, floatval($tx->consultation_fee ?? 0) - floatval($tx->discount ?? 0));
            if ($totalAmount <= 0) {
                continue;
            }
            $status = 'Unpaid';
            if (($tx->payment_status ?? '') === 'Paid') $status = 'Paid';
            elseif (($tx->payment_status ?? '') === 'Partial') $status = 'Partially Paid';

            $allInvoicesForStats->push([
                'type' => 'Appointment for Transplant Hair',
                'status' => $status,
                'id' => $tx->id,
            ]);
        }

        // Add transplant services for stats
        foreach ($transplantServicesForStats as $rec) {
            $totalAmount = floatval($rec->total_amount ?? 0);
            if ($totalAmount <= 0) continue;
            $status = 'Unpaid';
            if (($rec->payment_status ?? '') === 'Paid') $status = 'Paid';
            elseif (($rec->payment_status ?? '') === 'Partial') $status = 'Partially Paid';

            $allInvoicesForStats->push([
                'type' => 'Services for Transplant Hair',
                'status' => $status,
                'id' => $rec->id,
            ]);
        }
        
        // Add lab requests for stats
        foreach ($labRequestsForStats as $labRequest) {
            $status = 'Unpaid';
            if ($labRequest->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($labRequest->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'LabRequest',
                'status' => $status,
                'id' => $labRequest->id,
            ]);
        }
        
        // Add radiology requests for stats
        foreach ($radiologyRequestsForStats as $radiologyRequest) {
            $status = 'Unpaid';
            if ($radiologyRequest->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($radiologyRequest->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'RadiologyRequest',
                'status' => $status,
                'id' => $radiologyRequest->id,
            ]);
        }
        
        // Add surgeries for stats
        foreach ($surgeriesForStats as $surgery) {
            $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
            $totalAmount = (float)($surgery->surgery_cost ?? 0);
            $amountPaid = (float)($surgery->amount_paid ?? 0);
            $remainingBalance = max(0, $totalAmount - $amountPaid);
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'paid') {
                $status = 'Paid';
            } elseif (in_array($paymentStatus, ['partial', 'partially_paid'])) {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            $allInvoicesForStats->push([
                'type' => 'Surgery',
                'status' => $status,
                'id' => $surgery->id,
            ]);
        }
        
        // Add admissions for stats
        foreach ($admissionsForStats as $admission) {
            $status = 'Unpaid';
            if ($admission->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($admission->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'Admission',
                'status' => $status,
                'id' => $admission->id,
            ]);
        }
        
        // Add emergency billings for stats
        foreach ($emergencyBillingsForStats as $emergencyBilling) {
            $status = 'Unpaid';
            if ($emergencyBilling->payment_status === 'Paid') {
                $status = 'Paid';
            } elseif ($emergencyBilling->payment_status === 'Partial') {
                $status = 'Partially Paid';
            }
            $allInvoicesForStats->push([
                'type' => 'EmergencyBilling',
                'status' => $status,
                'id' => $emergencyBilling->id,
            ]);
        }
        
        // Calculate outstanding balance from all invoice types
        // CRITICAL: Exclude cancelled services from outstanding balance calculation
        $outstandingBalance = Invoice::where('status', '!=', 'Paid')->sum('remaining_balance');
        $outstandingBalance += \App\Models\PharmacyInvoice::whereIn('payment_status', ['unpaid', 'partially_paid'])->sum('balance');
        // Payable invoices are accounts PAYABLE — not receivable (excluded from AR)
        // CRITICAL ACCOUNTING RULE: Exclude cancelled unpaid appointments from outstanding balance
        // If status = cancelled AND payment_status = unpaid/partial, then NO receivable exists
        // Reason: The service was NOT delivered and NO receivable exists
        $outstandingBalance += \App\Models\Appointment::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->where('status', '!=', \App\Models\Appointment::STATUS_CANCELLED)
            ->sum(\DB::raw('GREATEST(0, (COALESCE(consultation_fee, 0) - COALESCE(discount, 0)) - COALESCE(amount_paid, 0))'));
        // CRITICAL: Exclude cancelled lab requests
        $outstandingBalance += \App\Models\LabRequest::where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'Unpaid Allowed'])
            ->sum(\DB::raw('GREATEST(0, (COALESCE(total_amount, 0) - COALESCE(discount, 0)) - COALESCE(paid_amount, 0))'));
        // CRITICAL: Exclude cancelled radiology requests
        $outstandingBalance += \App\Models\RadiologyRequest::where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'pending', 'partially_paid'])
            ->sum(\DB::raw('GREATEST(0, (COALESCE(total_amount, 0) - COALESCE(discount, 0)) - COALESCE(amount_paid, 0))'));
        // CRITICAL: Exclude cancelled surgeries
        $outstandingBalance += \App\Models\Surgery::where('status', '!=', 'Cancelled')
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['pending', 'partial', 'Pending', 'Partial'])
            ->sum(\DB::raw('GREATEST(0, (COALESCE(surgery_cost, 0) - COALESCE(discount, 0)) - COALESCE(amount_paid, 0))'));
        $outstandingBalance += \App\Models\Admission::whereIn('payment_status', ['Unpaid', 'Partial'])->sum(\DB::raw('GREATEST(0, total_amount - amount_paid)'));
        $outstandingBalance += \App\Models\EmergencyBilling::whereIn('payment_status', ['Unpaid', 'Partial'])->sum(\DB::raw('GREATEST(0, total_amount - amount_paid)'));
        
        $breakdown = [
            'by_day' => $incomeTransactions->groupBy(function ($transaction) {
                return $transaction->transaction_date->format('Y-m-d');
            })->map->sum('amount'),
            'by_method' => $incomeTransactions->groupBy('payment_method')->map->sum('amount'),
            'by_source' => $incomeTransactions->groupBy(function ($t) {
                return self::getRevenueSourceType($t->source_type);
            })->map->sum('amount'),
            'by_status' => [
                'paid' => $allInvoicesForStats->where('status', 'Paid')->count(),
                'unpaid' => $allInvoicesForStats->where('status', 'Unpaid')->count(),
                'partial' => $allInvoicesForStats->where('status', 'Partially Paid')->count(),
            ],
        ];

        // Collect detailed invoice information for display
        $invoiceDetails = collect();
        
        // Add regular invoices with details
        foreach ($invoices as $invoice) {
            $invoiceDetails->push([
                'type' => 'Invoice',
                'invoice_number' => $invoice->invoice_number ?? 'INV-' . $invoice->id,
                'invoice_date' => $invoice->created_at->format('Y-m-d'),
                'customer' => $invoice->patient ? ($invoice->patient->first_name . ' ' . $invoice->patient->last_name) : 'N/A',
                'total_amount' => $invoice->final_amount ?? $invoice->total_amount ?? 0,
                'amount_paid' => $invoice->amount_paid ?? 0,
                'remaining_balance' => $invoice->remaining_balance ?? ($invoice->final_amount ?? $invoice->total_amount ?? 0),
                'status' => $invoice->status,
                'id' => $invoice->id,
            ]);
        }
        
        // Add pharmacy invoices with details
        foreach ($pharmacyInvoices as $invoice) {
            $invoiceDetails->push([
                'type' => 'Pharmacy Invoice',
                'invoice_number' => $invoice->invoice_number ?? 'PHARM-' . $invoice->id,
                'invoice_date' => $invoice->invoice_date->format('Y-m-d'),
                'customer' => ($invoice->customer_id && $invoice->customer) ? $invoice->customer->name : ($invoice->customer_name ?? 'N/A'),
                'total_amount' => $invoice->grand_total ?? $invoice->total_amount ?? 0,
                'amount_paid' => $invoice->amount_paid ?? 0,
                'remaining_balance' => $invoice->balance ?? 0,
                'status' => $invoice->payment_status === 'paid' ? 'Paid' : ($invoice->payment_status === 'partially_paid' ? 'Partially Paid' : 'Unpaid'),
                'id' => $invoice->id,
            ]);
        }
        
        // Add payable invoices with details (only unpaid or partially paid)
        foreach ($payableInvoices as $invoice) {
            $status = $invoice->payment_status === 'Paid' ? 'Paid' : ($invoice->payment_status === 'Partial' ? 'Partially Paid' : 'Unpaid');
            if (in_array($status, ['Unpaid', 'Partially Paid'])) {
                $invoiceDetails->push([
                    'type' => 'Payable Invoice',
                    'invoice_number' => $invoice->invoice_number ?? 'PAY-' . $invoice->id,
                    'invoice_date' => $invoice->invoice_date->format('Y-m-d'),
                    'customer' => $invoice->company_supplier_name ?? 'N/A',
                    'total_amount' => $invoice->total_amount ?? 0,
                    'amount_paid' => $invoice->amount_paid ?? 0,
                    'remaining_balance' => $invoice->remaining_balance ?? 0,
                    'status' => $status,
                    'id' => $invoice->id,
                ]);
            }
        }
        
        // Add appointments with details (only unpaid or partially paid)
        foreach ($appointments as $appointment) {
            // CRITICAL ACCOUNTING RULE: Skip cancelled unpaid appointments
            // If status = cancelled AND payment_status = unpaid/partial, then NO receivable exists
            if ($appointment->status === \App\Models\Appointment::STATUS_CANCELLED && 
                in_array($appointment->payment_status, ['Unpaid', 'Partial'])) {
                continue;
            }
            
            // For unpaid appointments, consultation_fee is stored as 0, so use doctor's fee instead
            $storedFee = $appointment->consultation_fee ?? 0;
            $paymentStatus = $appointment->payment_status ?? 'Unpaid';
            
            // If unpaid/partial and stored fee is 0, use doctor's consultation fee
            if (in_array($paymentStatus, ['Unpaid', 'Partial']) && $storedFee == 0) {
                // Ensure doctor relationship is loaded
                if (!$appointment->relationLoaded('doctor')) {
                    $appointment->load('doctor');
                }
                $consultationFee = $appointment->doctor->consultation_fee ?? 0;
            } else {
                // Use stored fee if it exists and > 0
                $consultationFee = $storedFee;
            }
            
            $discount = $appointment->discount ?? 0;
            $totalAmount = max(0, $consultationFee - $discount); // Net amount after discount
            $amountAfterDiscount = $totalAmount; // totalAmount already includes discount
            $amountPaid = $appointment->amount_paid ?? 0;
            $remainingBalance = max(0, $totalAmount - $amountPaid);
            
            // Skip appointments with $0.00 total amount - they have no outstanding balance
            // These are typically free appointments or follow-ups that shouldn't appear in unpaid lists
            if ($totalAmount <= 0) {
                continue;
            }
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Only add if unpaid or partially paid
            if (in_array($status, ['Unpaid', 'Partially Paid'])) {
                $invoiceDetails->push([
                    'type' => 'Appointment',
                    'invoice_number' => 'APT-' . ($appointment->global_appointment_code ?? $appointment->id),
                    'invoice_date' => $appointment->appointment_date->format('Y-m-d'),
                    'customer' => $appointment->patient ? ($appointment->patient->first_name . ' ' . $appointment->patient->last_name) : 'N/A',
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $appointment->id,
                ]);
            }
        }

        // Add transplant appointments with details (only unpaid or partially paid)
        foreach ($transplantAppointments as $tx) {
            $paymentStatus = $tx->payment_status ?? 'Unpaid';
            // CRITICAL: Cancelled/Free transplant appointments should never appear in accounting receivables
            if (in_array($paymentStatus, ['Free', 'Cancelled'], true) || ($tx->status ?? null) === \App\Models\TransplantAppointment::STATUS_CANCELLED) {
                continue;
            }

            // Skip cancelled unpaid/partial (no receivable)
            if (($tx->status ?? null) === \App\Models\TransplantAppointment::STATUS_CANCELLED &&
                in_array($paymentStatus, ['Unpaid', 'Partial'], true)) {
                continue;
            }

            $fee = floatval($tx->consultation_fee ?? 0);
            $discount = floatval($tx->discount ?? 0);
            $totalAmount = max(0, $fee - $discount);
            $amountPaid = floatval($tx->amount_paid ?? 0);
            $remainingBalance = max(0, $totalAmount - $amountPaid);

            if ($totalAmount <= 0) continue;

            if ($paymentStatus === 'Paid') $status = 'Paid';
            elseif ($paymentStatus === 'Partial') $status = 'Partially Paid';
            elseif ($remainingBalance > 0.01 && $amountPaid > 0) $status = 'Partially Paid';
            else $status = 'Unpaid';

            if (in_array($status, ['Unpaid', 'Partially Paid'], true)) {
                $invoiceDetails->push([
                    'type' => 'Appointment for Transplant Hair',
                    'invoice_number' => 'TAP-' . $tx->id,
                    'invoice_date' => $tx->appointment_date ? $tx->appointment_date->format('Y-m-d') : ($tx->created_at ? $tx->created_at->format('Y-m-d') : now()->format('Y-m-d')),
                    'customer' => $tx->patient ? ($tx->patient->first_name . ' ' . $tx->patient->last_name) : 'N/A',
                    'total_amount' => $totalAmount,
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $tx->id,
                ]);
            }
        }

        // Add transplant services with details (only unpaid or partially paid)
        foreach ($transplantServiceRecords as $rec) {
            $totalAmount = floatval($rec->total_amount ?? 0);
            if ($totalAmount <= 0) continue;

            $amountPaid = floatval($rec->amount_paid ?? 0);
            $remainingBalance = max(0, $totalAmount - $amountPaid);
            $paymentStatus = $rec->payment_status ?? 'Unpaid';

            if ($paymentStatus === 'Paid') $status = 'Paid';
            elseif ($paymentStatus === 'Partial') $status = 'Partially Paid';
            elseif ($remainingBalance > 0.01 && $amountPaid > 0) $status = 'Partially Paid';
            else $status = 'Unpaid';

            if (in_array($status, ['Unpaid', 'Partially Paid'], true)) {
                $invoiceDetails->push([
                    'type' => 'Services for Transplant Hair',
                    'invoice_number' => 'TSR-' . $rec->id,
                    'invoice_date' => $rec->created_at ? $rec->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                    'customer' => $rec->patient ? ($rec->patient->first_name . ' ' . $rec->patient->last_name) : 'N/A',
                    'total_amount' => $totalAmount,
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $rec->id,
                ]);
            }
        }
        
        // Add lab requests with details (unpaid, partially paid, or approved)
        foreach ($labRequests as $labRequest) {
            // CRITICAL: Calculate balance correctly including discounts (matches PatientDebtService)
            $totalAmount = (float)($labRequest->total_amount ?? 0);
            
            // If total_amount is 0 but lab request is approved, try to calculate from tests
            // NOTE: tests is an accessor, not a relationship, so we access it directly
            if ($totalAmount <= 0 && ($labRequest->approval_status ?? 'Pending Approval') === 'Approved') {
                // Use the tests accessor (getTestsAttribute) which calls testDetails()
                $tests = $labRequest->tests; // This uses the accessor
                if ($tests && $tests->count() > 0) {
                    $totalAmount = (float)$tests->sum('price');
                }
            }
            
            // CRITICAL: Also calculate from tests if total_amount is 0 and payment_status is Unpaid or NULL
            // This ensures LAB-4 and other unpaid requests with tests are included
            if ($totalAmount <= 0 && ($labRequest->payment_status === null || in_array($labRequest->payment_status, ['Unpaid', 'Partial', 'Pending Payment', 'Unpaid Allowed']))) {
                $tests = $labRequest->tests; // This uses the accessor
                if ($tests && $tests->count() > 0) {
                    $totalAmount = (float)$tests->sum('price');
                }
            }
            
            $discount = (float)($labRequest->discount ?? 0);
            $paidAmount = (float)($labRequest->paid_amount ?? 0);
            
            // Calculate amount after discount
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            // Balance = amount after discount - paid amount
            $remainingBalance = max(0, $amountAfterDiscount - $paidAmount);
            
            // Check payment status first
            $paymentStatus = $labRequest->payment_status ?? 'Unpaid';
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $paidAmount > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $paidAmount > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Include if unpaid, partially paid, or approved (regardless of payment status)
            // CRITICAL: Approved lab requests should be included even if unpaid - they are debts until paid
            $isApproved = ($labRequest->approval_status ?? 'Pending Approval') === 'Approved';
            
            // If approved but unpaid, ensure it's included and status shows as Unpaid
            if ($isApproved && $remainingBalance > 0.01 && $status === 'Paid') {
                // Override status to show as Unpaid if there's actually a balance
                $status = 'Unpaid';
            }
            
            // CRITICAL: Include ALL lab requests that have a balance > 0, regardless of status
            // This ensures all unpaid lab requests appear in the report, including LAB-4
            if ($remainingBalance > 0.01) {
                $invoiceDetails->push([
                    'type' => 'Lab Request',
                    'invoice_number' => 'LAB-' . $labRequest->id,
                    'invoice_date' => $labRequest->created_at->format('Y-m-d'),
                    'customer' => $labRequest->patient ? ($labRequest->patient->first_name . ' ' . $labRequest->patient->last_name) : 'N/A',
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $paidAmount,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'approval_status' => $labRequest->approval_status ?? 'Pending Approval',
                    'approved_by' => $labRequest->approvedBy ? $labRequest->approvedBy->name : 'N/A',
                    'approved_at' => $labRequest->approved_at ? $labRequest->approved_at->format('M d, Y H:i') : 'N/A',
                    'id' => $labRequest->id,
                ]);
            }
        }
        
        // Add radiology requests with details (unpaid, partially paid, or approved)
        foreach ($radiologyRequests as $radiologyRequest) {
            $totalAmount = $radiologyRequest->total_amount ?? 0;
            $discount = (float)($radiologyRequest->discount ?? 0);
            $amountPaid = $radiologyRequest->amount_paid ?? 0;
            
            // Calculate amount after discount
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            // Balance = amount after discount - paid amount
            $remainingBalance = max(0, $amountAfterDiscount - $amountPaid);
            
            // Check payment status first
            $paymentStatus = $radiologyRequest->payment_status ?? 'Unpaid';
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Include if unpaid, partially paid, or approved (regardless of payment status)
            if (in_array($status, ['Unpaid', 'Partially Paid']) || $radiologyRequest->approved) {
                $invoiceDetails->push([
                    'type' => 'Radiology Request',
                    'invoice_number' => $radiologyRequest->request_number ?? 'RAD-' . $radiologyRequest->id,
                    'invoice_date' => $radiologyRequest->created_at->format('Y-m-d'),
                    'customer' => $radiologyRequest->patient ? ($radiologyRequest->patient->first_name . ' ' . $radiologyRequest->patient->last_name) : 'N/A',
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'approved' => $radiologyRequest->approved ?? false,
                    'id' => $radiologyRequest->id,
                ]);
            }
        }
        
        // Add surgeries with details (only unpaid or partially paid)
        foreach ($surgeries as $surgery) {
            $totalAmount = $surgery->surgery_cost ?? 0;
            $discount = (float)($surgery->discount ?? 0);
            $amountPaid = $surgery->amount_paid ?? 0;
            
            // Calculate amount after discount
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            // Balance = amount after discount - paid amount
            $remainingBalance = max(0, $amountAfterDiscount - $amountPaid);
            
            // Check payment status first
            $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
            
            // Skip if total amount is 0 or less AND payment status is paid (free/paid surgeries)
            if ($totalAmount <= 0 && $paymentStatus === 'paid') {
                continue;
            }
            
            // Include items with pending or partial status even if amount is 0
            if ($totalAmount <= 0 && !in_array($paymentStatus, ['pending', 'partial', 'partially_paid'])) {
                continue;
            }
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'paid') {
                $status = 'Paid';
            } elseif (in_array($paymentStatus, ['partial', 'partially_paid'])) {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Only add if unpaid or partially paid
            if (in_array($status, ['Unpaid', 'Partially Paid'])) {
                $invoiceDetails->push([
                    'type' => 'Surgery',
                    'invoice_number' => $surgery->global_appointment_code ?? ('SUR-' . $surgery->id),
                    'invoice_date' => $surgery->surgery_date->format('Y-m-d'),
                    'customer' => $surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'N/A',
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $surgery->id,
                ]);
            }
        }
        
        // Add admissions with details (only unpaid or partially paid)
        foreach ($admissions as $admission) {
            // CRITICAL: Use AdmissionBillingService to calculate real balance (matches PatientDebtService)
            // This ensures accurate calculation including ward charges, equipment costs, and discounts
            try {
                $billingService = app(\App\Services\AdmissionBillingService::class);
                $billing = $billingService->calculateBill($admission);
                $totalAmount = (float)($billing['total_amount'] ?? 0);
                $amountAfterDiscount = $totalAmount; // totalAmount from billing service already includes discount
                $amountPaid = (float)($billing['amount_paid'] ?? 0);
                $remainingBalance = (float)($billing['balance'] ?? max(0, $totalAmount - $amountPaid));
            } catch (\Exception $e) {
                // Fallback to direct calculation if billing service fails
                $totalAmount = (float)($admission->total_amount ?? 0);
                $discount = (float)($admission->discount ?? 0);
                $amountPaid = (float)($admission->amount_paid ?? 0);
                // Apply discount if not already accounted for in total_amount
                $amountAfterDiscount = max(0, $totalAmount - $discount);
                $remainingBalance = max(0, $amountAfterDiscount - $amountPaid);
            }
            
            // Check payment status first
            $paymentStatus = $admission->payment_status ?? 'Unpaid';
            
            // Skip if total amount is 0 or less AND payment status is Paid (free/paid admissions)
            if ($totalAmount <= 0 && $paymentStatus === 'Paid') {
                continue;
            }
            
            // Include items with Unpaid or Partial status even if amount is 0
            if ($totalAmount <= 0 && !in_array($paymentStatus, ['Unpaid', 'Partial'])) {
                continue;
            }
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Only add if unpaid or partially paid
            if (in_array($status, ['Unpaid', 'Partially Paid'])) {
                // Get admission details - ensure relationships are loaded
                if (!$admission->relationLoaded('patient')) {
                    $admission->load('patient');
                }
                if (!$admission->relationLoaded('ward')) {
                    $admission->load('ward');
                }
                if (!$admission->relationLoaded('doctor')) {
                    $admission->load('doctor');
                }
                
                // Build admission number - use admission_number if available, otherwise generate
                $admissionNumber = $admission->admission_number ?? 
                    ($admission->global_appointment_code ?? 
                    ('APT-' . date('Y', strtotime($admission->admission_date ?? $admission->created_at)) . '-' . str_pad($admission->id, 6, '0', STR_PAD_LEFT)));
                
                // Build customer name with more details
                $customerName = $admission->patient ? ($admission->patient->first_name . ' ' . $admission->patient->last_name) : 'N/A';
                $wardInfo = $admission->ward ? (' - Ward: ' . $admission->ward->ward_name) : '';
                $doctorInfo = $admission->doctor ? (' - Dr. ' . ($admission->doctor->first_name . ' ' . $admission->doctor->last_name)) : '';
                
                $invoiceDetails->push([
                    'type' => 'Admission',
                    'invoice_number' => $admissionNumber,
                    'invoice_date' => $admission->admission_date ? $admission->admission_date->format('Y-m-d') : ($admission->created_at->format('Y-m-d')),
                    'customer' => $customerName . $wardInfo . $doctorInfo, // Include ward and doctor in customer field
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $admission->id,
                    // Additional admission-specific fields
                    'admission_number' => $admissionNumber,
                    'ward_name' => $admission->ward ? $admission->ward->ward_name : 'N/A',
                    'doctor_name' => $admission->doctor ? ($admission->doctor->first_name . ' ' . $admission->doctor->last_name) : 'N/A',
                    'admission_date' => $admission->admission_date ? $admission->admission_date->format('M d, Y') : 'N/A',
                ]);
            }
        }
        
        // Add emergency billings with details (only unpaid or partially paid)
        foreach ($emergencyBillings as $emergencyBilling) {
            $totalAmount = $emergencyBilling->total_amount ?? 0;
            $discount = (float)($emergencyBilling->discount ?? 0);
            $amountPaid = $emergencyBilling->amount_paid ?? 0;
            
            // Calculate amount after discount
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            // Balance = amount after discount - paid amount
            $remainingBalance = max(0, $amountAfterDiscount - $amountPaid);
            
            // Check payment status first
            $paymentStatus = $emergencyBilling->payment_status ?? 'Unpaid';
            
            // Skip if total amount is 0 or less AND payment status is Paid (free/paid emergency billings)
            if ($totalAmount <= 0 && $paymentStatus === 'Paid') {
                continue;
            }
            
            // Include items with Unpaid or Partial status even if amount is 0
            if ($totalAmount <= 0 && !in_array($paymentStatus, ['Unpaid', 'Partial'])) {
                continue;
            }
            
            // Determine status based on payment_status first, then calculate if needed
            if ($paymentStatus === 'Paid') {
                $status = 'Paid';
            } elseif ($paymentStatus === 'Partial') {
                $status = 'Partially Paid';
            } elseif ($remainingBalance <= 0.01 && $amountPaid > 0) {
                $status = 'Paid';
            } elseif ($remainingBalance > 0.01 && $amountPaid > 0) {
                $status = 'Partially Paid';
            } else {
                $status = 'Unpaid';
            }
            
            // Only add if unpaid or partially paid
            if (in_array($status, ['Unpaid', 'Partially Paid'])) {
                $invoiceDetails->push([
                    'type' => 'Emergency Billing',
                    'invoice_number' => 'EMG-' . $emergencyBilling->id,
                    'invoice_date' => $emergencyBilling->payment_date ? $emergencyBilling->payment_date->format('Y-m-d') : $emergencyBilling->created_at->format('Y-m-d'),
                    'customer' => $emergencyBilling->patient ? ($emergencyBilling->patient->first_name . ' ' . $emergencyBilling->patient->last_name) : 'N/A',
                    'total_amount' => $amountAfterDiscount, // Show amount after discount as total
                    'amount_paid' => $amountPaid,
                    'remaining_balance' => $remainingBalance,
                    'status' => $status,
                    'id' => $emergencyBilling->id,
                ]);
            }
        }
        
        // Real accounts receivable — same source as Patient Debts (includes journal entries on account)
        $accountsReceivable = self::buildAccountsReceivableDetails();
        $invoiceDetails = $accountsReceivable->sortByDesc('invoice_date')->values();
        $outstandingBalance = (float) $accountsReceivable->sum('remaining_balance');
        $arUnpaidCount = $accountsReceivable->where('status', 'Unpaid')->count();
        $arPartialCount = $accountsReceivable->where('status', 'Partially Paid')->count();

        // Collect detailed expense information for display
        $expenseDetails = collect();
        
        // Get expenses from Expense model
        $expenses = \App\Models\Expense::whereBetween('expense_date', [$startDate, $endDate])
            ->with(['expenseType', 'expenseCategory', 'financialAccount', 'createdBy'])
            ->get();
        
        foreach ($expenses as $expense) {
            $expenseDetails->push([
                'type' => 'Expense',
                'expense_number' => $expense->expense_number ?? 'EXP-' . substr($expense->id, 0, 8),
                'expense_date' => $expense->expense_date->format('Y-m-d'),
                'description' => $expense->description ?? 'N/A',
                'expense_type' => $expense->expenseType->expense_name ?? $expense->expense_type ?? 'N/A',
                'category' => $expense->expenseCategory->name ?? 'N/A',
                'vendor' => $expense->vendor_name ?? 'N/A',
                'amount' => $expense->total_amount ?? $expense->amount ?? 0,
                'payment_method' => $expense->payment_method ?? 'N/A',
                'account' => $expense->financialAccount->account_name ?? 'N/A',
                'status' => ucfirst($expense->status ?? 'pending'),
                'created_by' => $expense->createdBy->name ?? 'N/A',
                'id' => $expense->id,
            ]);
        }
        
        // Get expenses from FinancialTransaction (expense type transactions)
        $expenseTransactions->load(['account', 'creator']);
        foreach ($expenseTransactions as $transaction) {
            // Skip if already included from Expense model
            if ($transaction->source_type === 'App\\Models\\Expense') {
                continue;
            }
            
            $expenseDetails->push([
                'type' => 'Financial Transaction',
                'expense_number' => $transaction->transaction_number ?? 'TXN-' . $transaction->id,
                'expense_date' => $transaction->transaction_date->format('Y-m-d'),
                'description' => $transaction->description ?? 'N/A',
                'expense_type' => self::getExpenseTypeFromSource($transaction->source_type),
                'category' => 'N/A',
                'vendor' => 'N/A',
                'amount' => $transaction->amount ?? 0,
                'payment_method' => $transaction->payment_method ?? 'N/A',
                'account' => $transaction->account->account_name ?? 'N/A',
                'status' => ucfirst($transaction->status ?? 'completed'),
                'created_by' => $transaction->creator->name ?? 'N/A',
                'id' => $transaction->id,
            ]);
        }
        
        // Sort expenses by date (newest first)
        $expenseDetails = $expenseDetails->sortByDesc('expense_date')->values();

        // Collect detailed revenue information for display
        $revenueDetails = collect();

        // 1) Posted payment receipts (RCPT-*) — appointments, lab, surgery, radiology, admission, transplant, etc.
        $ledgerResult = self::appendLedgerPaymentRevenueDetails($revenueDetails, $startDate, $endDate);
        $revenueDetails = $ledgerResult['details'];
        $ledgerSourceKeys = $ledgerResult['source_keys'];

        // 2) Legacy financial transactions (e.g. walk-in pharmacy) not already in ledger
        $incomeTransactions->load(['account', 'creator', 'source', 'patient']);
        foreach ($incomeTransactions as $transaction) {
            if ($transaction->source_type && $transaction->source_id
                && isset($ledgerSourceKeys[self::ledgerSourceKey($transaction->source_type, $transaction->source_id)])) {
                continue;
            }
            $revenueDetails->push([
                'type' => 'Financial Transaction',
                'transaction_number' => $transaction->transaction_number ?? 'TXN-' . $transaction->id,
                'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
                'description' => $transaction->description ?? 'N/A',
                'source_type' => self::getRevenueSourceType($transaction->source_type),
                'customer' => $transaction->patient
                    ? ($transaction->patient->first_name . ' ' . $transaction->patient->last_name)
                    : 'N/A',
                'amount' => $transaction->amount ?? 0,
                'payment_method' => $transaction->payment_method ?? 'N/A',
                'account' => $transaction->account->account_name ?? 'N/A',
                'status' => ucfirst($transaction->status ?? 'completed'),
                'id' => $transaction->id,
            ]);
        }

        // 3) Paid hospital services without RCPT journals yet (legacy)
        $revenueDetails = self::appendPaidServiceRevenueFallbacks(
            $revenueDetails,
            $ledgerSourceKeys,
            $startDate,
            $endDate
        );

        // 4) Other legacy revenue
        $revenueDetails = self::appendJournalAccrualRevenueDetails($revenueDetails, $startDate, $endDate);

        // 5) Other legacy revenue
        foreach ($payments as $payment) {
            if ($payment->invoice) {
                $revenueDetails->push([
                    'type' => 'Payment',
                    'transaction_number' => $payment->receipt_number ?? 'PAY-' . $payment->id,
                    'transaction_date' => $payment->payment_date->format('Y-m-d'),
                    'description' => 'Payment for Invoice ' . ($payment->invoice->invoice_number ?? 'N/A'),
                    'source_type' => 'Invoice Payment',
                    'customer' => $payment->invoice->patient
                        ? ($payment->invoice->patient->first_name . ' ' . $payment->invoice->patient->last_name)
                        : 'N/A',
                    'amount' => $payment->amount ?? 0,
                    'payment_method' => $payment->payment_method ?? 'N/A',
                    'account' => 'N/A',
                    'status' => ucfirst($payment->status ?? 'completed'),
                    'id' => $payment->id,
                ]);
            }
        }

        foreach ($invoices as $invoice) {
            if ($invoice->status === 'Paid' && ($invoice->amount_paid ?? 0) > 0) {
                $revenueDetails->push([
                    'type' => 'Invoice',
                    'transaction_number' => $invoice->invoice_number ?? 'INV-' . $invoice->id,
                    'transaction_date' => $invoice->created_at->format('Y-m-d'),
                    'description' => 'Invoice ' . ($invoice->invoice_number ?? 'N/A'),
                    'source_type' => 'Invoice',
                    'customer' => $invoice->patient
                        ? ($invoice->patient->first_name . ' ' . $invoice->patient->last_name)
                        : 'N/A',
                    'amount' => $invoice->amount_paid ?? ($invoice->final_amount ?? 0),
                    'payment_method' => 'N/A',
                    'account' => 'N/A',
                    'status' => 'Paid',
                    'id' => $invoice->id,
                ]);
            }
        }

        foreach ($pharmacyInvoices as $invoice) {
            if (in_array($invoice->payment_status, ['paid', 'partially_paid']) && ($invoice->amount_paid ?? 0) > 0) {
                $revenueDetails->push([
                    'type' => 'Pharmacy Invoice',
                    'transaction_number' => $invoice->invoice_number ?? 'PHARM-' . $invoice->id,
                    'transaction_date' => $invoice->invoice_date->format('Y-m-d'),
                    'description' => 'Pharmacy Invoice ' . ($invoice->invoice_number ?? 'N/A'),
                    'source_type' => 'Pharmacy Sale',
                    'customer' => ($invoice->customer_id && $invoice->customer)
                        ? $invoice->customer->name
                        : ($invoice->customer_name ?? 'N/A'),
                    'amount' => $invoice->amount_paid ?? 0,
                    'payment_method' => ucfirst(str_replace('_', ' ', $invoice->payment_method ?? 'N/A')),
                    'account' => $invoice->financialAccount ? $invoice->financialAccount->account_name : 'N/A',
                    'status' => ucfirst(str_replace('_', ' ', $invoice->payment_status ?? 'paid')),
                    'id' => $invoice->id,
                ]);
            }
        }

        // Sort revenue by date (newest first)
        $revenueDetails = $revenueDetails->sortByDesc('transaction_date')->values();

        $breakdown['invoice_details'] = $invoiceDetails->toArray();
        $breakdown['expense_details'] = $expenseDetails->toArray();

        return self::finalizeReportRevenue([
            'period_start' => $startDate->format('Y-m-d'),
            'period_end' => $endDate->format('Y-m-d'),
            'report_type' => $type,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $totalRevenue - $totalExpenses,
            'total_invoices' => $accountsReceivable->count(),
            'paid_invoices' => $allInvoicesForStats->where('status', 'Paid')->count(),
            'unpaid_invoices' => $arUnpaidCount,
            'partial_invoices' => $arPartialCount,
            'outstanding_balance' => $outstandingBalance,
            'accounts_receivable' => $outstandingBalance,
            'total_payments' => $incomeTransactions->count() + $payments->count(),
            'breakdown' => $breakdown,
            'invoice_details' => $invoiceDetails->toArray(),
            'expense_details' => $expenseDetails->toArray(),
        ], $startDate->copy()->startOfDay(), $endDate->copy()->endOfDay());
    }

    public static function validateInvoiceCalculation(Invoice $invoice): array
    {
        $errors = [];
        
        $calculatedSubtotal = $invoice->items->sum('total_price');
        if (abs($calculatedSubtotal - $invoice->total_amount) > 0.01) {
            $errors[] = "Subtotal mismatch: Expected {$calculatedSubtotal}, Got {$invoice->total_amount}";
        }

        $calculatedTotal = $invoice->total_amount - $invoice->discount + $invoice->tax;
        if (abs($calculatedTotal - $invoice->final_amount) > 0.01) {
            $errors[] = "Final amount mismatch: Expected {$calculatedTotal}, Got {$invoice->final_amount}";
        }

        $totalPaid = $invoice->payments()->where('status', 'Completed')->sum('amount');
        if (abs($totalPaid - ($invoice->amount_paid ?? 0)) > 0.01) {
            $errors[] = "Amount paid mismatch: Expected {$totalPaid}, Got " . ($invoice->amount_paid ?? 0);
        }

        $calculatedBalance = $invoice->final_amount - $totalPaid;
        if (abs($calculatedBalance - ($invoice->remaining_balance ?? 0)) > 0.01) {
            $errors[] = "Remaining balance mismatch: Expected {$calculatedBalance}, Got " . ($invoice->remaining_balance ?? 0);
        }

        return $errors;
    }

    /**
     * Get expense type label from source type
     */
    private static function getExpenseTypeFromSource(?string $sourceType): string
    {
        if (!$sourceType) {
            return 'Other';
        }

        $typeMap = [
            'App\\Models\\PayablePayment' => 'Payable Payment',
            'App\\Models\\PayableInvoice' => 'Payable Invoice',
            'App\\Models\\SupplierPayment' => 'Supplier Payment',
            'App\\Models\\Expense' => 'Expense',
        ];

        // Extract class name if full namespace
        $className = class_basename($sourceType);
        
        return $typeMap[$sourceType] ?? str_replace('_', ' ', $className);
    }
    
    /**
     * Get revenue source type label
     */
    private static function getRevenueSourceType(?string $sourceType): string
    {
        if (!$sourceType) {
            return 'Other';
        }

        $typeMap = [
            'App\\Models\\PharmacySale' => 'Pharmacy Sale',
            'App\\Models\\PharmacyInvoice' => 'Pharmacy Invoice',
            'App\\Models\\Appointment' => 'Appointment',
            'App\\Models\\TransplantAppointment' => 'Transplant Appointment',
            'App\\Models\\TransplantServiceRecord' => 'Transplant Services',
            'App\\Models\\LabRequest' => 'Lab Request Payment',
            'App\\Models\\RadiologyRequest' => 'Radiology',
            'App\\Models\\Surgery' => 'Surgery',
            'App\\Models\\Admission' => 'Admission',
            'App\\Models\\EmergencyBilling' => 'Emergency Billing',
            'App\\Models\\Invoice' => 'Invoice',
            'App\\Models\\Payment' => 'Payment',
        ];

        return $typeMap[$sourceType] ?? str_replace('_', ' ', class_basename($sourceType));
    }

    /**
     * Posted payment receipts (RCPT-*) from the ledger — primary source for All Revenue.
     *
     * @return array{details: \Illuminate\Support\Collection, source_keys: array<string, bool>}
     */
    private static function appendLedgerPaymentRevenueDetails(
        \Illuminate\Support\Collection $revenueDetails,
        Carbon $startDate,
        Carbon $endDate
    ): array {
        $sourceKeys = [];

        if (!\Schema::hasTable('accounting_transactions')) {
            return ['details' => $revenueDetails, 'source_keys' => $sourceKeys];
        }

        $voidedOriginalRefs = \App\Models\AccountingTransaction::query()
            ->where('status', 'posted')
            ->where('reference', 'like', 'VOID-RCPT-%')
            ->pluck('reference')
            ->map(fn (string $ref) => substr($ref, 5))
            ->flip()
            ->all();

        $receipts = \App\Models\AccountingTransaction::query()
            ->where('status', 'posted')
            ->where('reference', 'like', 'RCPT-%')
            ->whereBetween('transaction_date', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->with(['lines.account'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        foreach ($receipts as $transaction) {
            $ref = $transaction->reference ?? '';
            if ($ref !== '' && isset($voidedOriginalRefs[$ref])) {
                continue;
            }

            $cashLine = $transaction->lines->first(fn ($line) => (float) ($line->debit ?? 0) > 0.0001);
            if (!$cashLine) {
                continue;
            }

            $amount = (float) $cashLine->debit;
            if ($amount <= 0.0001) {
                continue;
            }

            $sourceKey = ($transaction->source_type ?? '') . '|' . ($transaction->source_id ?? '');
            if ($sourceKey !== '|') {
                $sourceKeys[$sourceKey] = true;
            }

            $typeLabel = self::getRevenueSourceType($transaction->source_type);
            $revenueDetails->push([
                'type' => $typeLabel,
                'transaction_number' => $ref ?: ($transaction->transaction_number ?? 'RCPT-' . $transaction->id),
                'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
                'description' => $transaction->description ?? 'Payment Receipt',
                'source_type' => $typeLabel,
                'customer' => self::resolveRevenueCustomer($transaction->source_type, $transaction->source_id),
                'amount' => $amount,
                'payment_method' => 'N/A',
                'account' => $cashLine->account->account_name ?? 'N/A',
                'status' => 'Paid',
                'id' => $transaction->id,
            ]);
        }

        return ['details' => $revenueDetails, 'source_keys' => $sourceKeys];
    }

    private static function resolveRevenueCustomer(?string $sourceType, $sourceId): string
    {
        if (!$sourceType || !$sourceId || !class_exists($sourceType)) {
            return 'N/A';
        }

        try {
            $source = $sourceType::with('patient')->find($sourceId);
        } catch (\Throwable $e) {
            return 'N/A';
        }

        if (!$source) {
            return 'N/A';
        }

        if (isset($source->patient) && $source->patient) {
            return trim(($source->patient->first_name ?? '') . ' ' . ($source->patient->last_name ?? '')) ?: 'N/A';
        }

        if (!empty($source->customer_name)) {
            return $source->customer_name;
        }

        return 'N/A';
    }

    private static function ledgerSourceKey(?string $sourceType, $sourceId): string
    {
        return ($sourceType ?? '') . '|' . ($sourceId ?? '');
    }

    /**
     * Fallback rows for paid services that have no RCPT journal yet (legacy data).
     */
    private static function appendPaidServiceRevenueFallbacks(
        \Illuminate\Support\Collection $revenueDetails,
        array $ledgerSourceKeys,
        Carbon $startDate,
        Carbon $endDate
    ): \Illuminate\Support\Collection {
        $skip = fn (?string $type, $id) => isset($ledgerSourceKeys[self::ledgerSourceKey($type, $id)]);

        $paidAppointments = \App\Models\Appointment::query()
            ->whereBetween('appointment_date', [$startDate, $endDate])
            ->whereIn('payment_status', ['Paid', 'Partial'])
            ->where('amount_paid', '>', 0)
            ->where('payment_status', '!=', 'Free')
            ->with(['patient', 'financialAccount'])
            ->get();

        foreach ($paidAppointments as $appointment) {
            if ($skip(\App\Models\Appointment::class, $appointment->id)) {
                continue;
            }
            $revenueDetails->push([
                'type' => 'Appointment',
                'transaction_number' => 'APT-' . ($appointment->global_appointment_code ?? $appointment->id),
                'transaction_date' => $appointment->appointment_date->format('Y-m-d'),
                'description' => 'Appointment Consultation',
                'source_type' => 'Appointment',
                'customer' => $appointment->patient
                    ? trim($appointment->patient->first_name . ' ' . $appointment->patient->last_name)
                    : 'N/A',
                'amount' => (float) ($appointment->amount_paid ?? 0),
                'payment_method' => $appointment->payment_method ?? 'N/A',
                'account' => $appointment->financialAccount->account_name ?? 'N/A',
                'status' => $appointment->payment_status,
                'id' => $appointment->id,
            ]);
        }

        $paidLabRequests = \App\Models\LabRequest::query()
            ->where('status', '!=', \App\Models\LabRequest::STATUS_CANCELLED)
            ->whereIn('payment_status', ['Paid', 'Partial'])
            ->where('paid_amount', '>', 0)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('paid_at', [$startDate, $endDate])
                    ->orWhereBetween('payment_date', [$startDate, $endDate]);
            })
            ->with(['patient', 'financialAccount'])
            ->get();

        foreach ($paidLabRequests as $labRequest) {
            if ($skip(\App\Models\LabRequest::class, $labRequest->id)) {
                continue;
            }
            $revenueDetails->push([
                'type' => 'Lab Request',
                'transaction_number' => 'LAB-' . $labRequest->id,
                'transaction_date' => ($labRequest->paid_at ?? $labRequest->payment_date ?? $labRequest->created_at)->format('Y-m-d'),
                'description' => 'Lab Request #' . $labRequest->id . ' Payment',
                'source_type' => 'Lab Request Payment',
                'customer' => $labRequest->patient
                    ? trim($labRequest->patient->first_name . ' ' . $labRequest->patient->last_name)
                    : 'N/A',
                'amount' => (float) ($labRequest->paid_amount ?? 0),
                'payment_method' => $labRequest->payment_method ?? 'N/A',
                'account' => $labRequest->financialAccount->account_name ?? 'N/A',
                'status' => $labRequest->payment_status,
                'id' => $labRequest->id,
            ]);
        }

        $paidSurgeries = \App\Models\Surgery::query()
            ->whereNotIn('status', ['Cancelled', 'cancelled'])
            ->whereIn('payment_status', ['paid', 'Paid', 'partial', 'Partial', 'partially_paid'])
            ->where('amount_paid', '>', 0)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->with(['patient', 'financialAccount'])
            ->get();

        foreach ($paidSurgeries as $surgery) {
            if ($skip(\App\Models\Surgery::class, $surgery->id)) {
                continue;
            }
            $revenueDetails->push([
                'type' => 'Surgery',
                'transaction_number' => 'SUR-' . $surgery->id,
                'transaction_date' => ($surgery->payment_date ?? $surgery->surgery_date)->format('Y-m-d'),
                'description' => 'Surgery #' . $surgery->id . ' Payment',
                'source_type' => 'Surgery',
                'customer' => $surgery->patient
                    ? trim($surgery->patient->first_name . ' ' . $surgery->patient->last_name)
                    : 'N/A',
                'amount' => (float) ($surgery->amount_paid ?? 0),
                'payment_method' => 'N/A',
                'account' => $surgery->financialAccount->account_name ?? 'N/A',
                'status' => ucfirst($surgery->payment_status ?? 'Paid'),
                'id' => $surgery->id,
            ]);
        }

        $paidRadiology = \App\Models\RadiologyRequest::query()
            ->where('status', '!=', \App\Models\RadiologyRequest::STATUS_CANCELLED)
            ->whereIn('payment_status', ['Paid', 'Partial', 'paid', 'partial'])
            ->where('amount_paid', '>', 0)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->with(['patient', 'financialAccount'])
            ->get();

        foreach ($paidRadiology as $radiologyRequest) {
            if ($skip(\App\Models\RadiologyRequest::class, $radiologyRequest->id)) {
                continue;
            }
            $revenueDetails->push([
                'type' => 'Radiology Request',
                'transaction_number' => $radiologyRequest->request_number ?? 'RAD-' . $radiologyRequest->id,
                'transaction_date' => ($radiologyRequest->payment_date ?? $radiologyRequest->created_at)->format('Y-m-d'),
                'description' => 'Radiology Request Payment',
                'source_type' => 'Radiology',
                'customer' => $radiologyRequest->patient
                    ? trim($radiologyRequest->patient->first_name . ' ' . $radiologyRequest->patient->last_name)
                    : 'N/A',
                'amount' => (float) ($radiologyRequest->amount_paid ?? 0),
                'payment_method' => 'N/A',
                'account' => $radiologyRequest->financialAccount->account_name ?? 'N/A',
                'status' => $radiologyRequest->payment_status,
                'id' => $radiologyRequest->id,
            ]);
        }

        $paidAdmissions = \App\Models\Admission::query()
            ->whereIn('payment_status', ['Paid', 'Partial'])
            ->where('amount_paid', '>', 0)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->with(['patient', 'financialAccount'])
            ->get();

        foreach ($paidAdmissions as $admission) {
            if ($skip(\App\Models\Admission::class, $admission->id)) {
                continue;
            }
            $revenueDetails->push([
                'type' => 'Admission',
                'transaction_number' => 'ADM-' . $admission->id,
                'transaction_date' => ($admission->payment_date ?? $admission->admission_date)->format('Y-m-d'),
                'description' => 'Admission #' . $admission->id . ' Payment',
                'source_type' => 'Admission',
                'customer' => $admission->patient
                    ? trim($admission->patient->first_name . ' ' . $admission->patient->last_name)
                    : 'N/A',
                'amount' => (float) ($admission->amount_paid ?? 0),
                'payment_method' => 'N/A',
                'account' => $admission->financialAccount->account_name ?? 'N/A',
                'status' => $admission->payment_status,
                'id' => $admission->id,
            ]);
        }

        $paidEmergency = \App\Models\EmergencyBilling::query()
            ->whereIn('payment_status', ['Paid', 'Partial'])
            ->where('amount_paid', '>', 0)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('payment_date', [$startDate, $endDate])
                    ->orWhereBetween('created_at', [$startDate, $endDate]);
            })
            ->with(['patient', 'financialAccount'])
            ->get();

        foreach ($paidEmergency as $billing) {
            if ($skip(\App\Models\EmergencyBilling::class, $billing->id)) {
                continue;
            }
            $revenueDetails->push([
                'type' => 'Emergency Billing',
                'transaction_number' => 'EMG-' . $billing->id,
                'transaction_date' => ($billing->payment_date ?? $billing->created_at)->format('Y-m-d'),
                'description' => 'Emergency Billing #' . $billing->id . ' Payment',
                'source_type' => 'Emergency Billing',
                'customer' => $billing->patient
                    ? trim($billing->patient->first_name . ' ' . $billing->patient->last_name)
                    : 'N/A',
                'amount' => (float) ($billing->amount_paid ?? 0),
                'payment_method' => 'N/A',
                'account' => $billing->financialAccount->account_name ?? 'N/A',
                'status' => $billing->payment_status,
                'id' => $billing->id,
            ]);
        }

        if (\Schema::hasTable('transplant_appointments')) {
            $paidTxAppointments = \App\Models\TransplantAppointment::query()
                ->whereBetween('appointment_date', [$startDate, $endDate])
                ->where('status', '!=', \App\Models\TransplantAppointment::STATUS_CANCELLED)
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->with(['patient', 'financialAccount'])
                ->get();

            foreach ($paidTxAppointments as $tx) {
                if ($skip(\App\Models\TransplantAppointment::class, $tx->id)) {
                    continue;
                }
                $revenueDetails->push([
                    'type' => 'Transplant Appointment',
                    'transaction_number' => 'TX-APT-' . $tx->id,
                    'transaction_date' => $tx->appointment_date->format('Y-m-d'),
                    'description' => 'Transplant Appointment #' . $tx->id . ' Payment',
                    'source_type' => 'Transplant Appointment',
                    'customer' => $tx->patient
                        ? trim($tx->patient->first_name . ' ' . $tx->patient->last_name)
                        : 'N/A',
                    'amount' => (float) ($tx->amount_paid ?? 0),
                    'payment_method' => 'N/A',
                    'account' => $tx->financialAccount->account_name ?? 'N/A',
                    'status' => $tx->payment_status,
                    'id' => $tx->id,
                ]);
            }
        }

        if (\Schema::hasTable('transplant_service_records')) {
            $paidTxServices = \App\Models\TransplantServiceRecord::query()
                ->whereBetween('created_at', [$startDate, $endDate])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->with(['patient', 'financialAccount'])
                ->get();

            foreach ($paidTxServices as $rec) {
                if ($skip(\App\Models\TransplantServiceRecord::class, $rec->id)) {
                    continue;
                }
                $revenueDetails->push([
                    'type' => 'Transplant Services',
                    'transaction_number' => 'TX-SVC-' . $rec->id,
                    'transaction_date' => $rec->created_at->format('Y-m-d'),
                    'description' => 'Transplant Service #' . $rec->id . ' Payment',
                    'source_type' => 'Transplant Services',
                    'customer' => $rec->patient
                        ? trim($rec->patient->first_name . ' ' . $rec->patient->last_name)
                        : 'N/A',
                    'amount' => (float) ($rec->amount_paid ?? 0),
                    'payment_method' => 'N/A',
                    'account' => $rec->financialAccount->account_name ?? 'N/A',
                    'status' => $rec->payment_status,
                    'id' => $rec->id,
                ]);
            }
        }

        return $revenueDetails;
    }

    /**
     * Accounts receivable rows — mirrors Patient Debts (services + posted journal entries on account).
     */
    public static function buildAccountsReceivableDetails(array $filters = []): Collection
    {
        $debtService = new PatientDebtService();
        $debts = $debtService->getAllDebts($filters);

        return $debts->map(function (array $debt) {
            $status = $debt['payment_status'] ?? 'Unpaid';
            if ($status === 'Partial') {
                $status = 'Partially Paid';
            }

            $balance = (float) ($debt['balance'] ?? 0);
            if ($balance <= 0.01) {
                return null;
            }

            $type = $debt['type'] ?? 'Receivable';
            if ($type === 'Journal Entry') {
                $type = $debt['service_label'] ?? 'Journal Entry (On Account)';
            } elseif (! empty($debt['service_label'])) {
                $type = $debt['service_label'];
            } elseif (! empty($debt['service_type'])) {
                $type = $debt['service_type'];
            }

            $date = $debt['date'] ?? now();
            $dateStr = $date instanceof \Carbon\CarbonInterface
                ? $date->format('Y-m-d')
                : Carbon::parse($date)->format('Y-m-d');

            return [
                'type' => $type,
                'invoice_number' => $debt['reference_id'] ?? 'N/A',
                'invoice_date' => $dateStr,
                'customer' => $debt['patient_name'] ?? 'N/A',
                'total_amount' => (float) ($debt['total_amount'] ?? 0),
                'amount_paid' => (float) ($debt['paid_amount'] ?? 0),
                'remaining_balance' => $balance,
                'status' => $status,
                'id' => $debt['id'],
                'debt_type' => $debt['type'] ?? null,
            ];
        })->filter()->values();
    }

    /**
     * Posted journal entries: Dr AR / Cr Income (customer sale on account) for revenue in period.
     */
    public static function appendJournalAccrualRevenueDetails(
        Collection $revenueDetails,
        Carbon $startDate,
        Carbon $endDate
    ): Collection {
        if (! \Schema::hasTable('journal_entries')) {
            return $revenueDetails;
        }

        $entries = JournalEntry::query()
            ->with(['items.account'])
            ->posted()
            ->whereBetween('accounting_date', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->get();

        foreach ($entries as $entry) {
            $incomeItems = $entry->items->filter(function ($item) {
                return (float) $item->credit > 0
                    && $item->account
                    && $item->account->account_category === 'Income';
            });

            if ($incomeItems->isEmpty()) {
                continue;
            }

            $arItem = $entry->items->first(function ($item) {
                if ((float) $item->debit <= 0 || ! $item->account) {
                    return false;
                }

                return stripos($item->account->account_name, 'receivable') !== false
                    || $item->account->account_type === 'Receivable';
            });

            foreach ($incomeItems as $incomeItem) {
                $revenueDetails->push([
                    'type' => 'Journal Entry',
                    'transaction_number' => $entry->entry_number ?? ('JE-' . $entry->id),
                    'transaction_date' => ($entry->accounting_date ?? $entry->created_at)->format('Y-m-d'),
                    'description' => $incomeItem->label ?? ('On account — ' . ($incomeItem->account->account_name ?? 'Income')),
                    'source_type' => $incomeItem->account->account_name ?? 'Income',
                    'customer' => $arItem?->partner ? trim(preg_replace('/\s*\([^)]*\)\s*$/', '', $arItem->partner)) : 'N/A',
                    'amount' => (float) $incomeItem->credit,
                    'payment_method' => 'On Account',
                    'account' => $incomeItem->account->account_name ?? 'N/A',
                    'status' => 'Accrued',
                    'id' => $entry->id,
                ]);
            }
        }

        return $revenueDetails;
    }

    /**
     * Align report summary revenue with accrual-basis service totals (Income Statement).
     */
    private static function finalizeReportRevenue(array $report, Carbon $startDate, Carbon $endDate): array
    {
        $accrualService = app(AccrualRevenueService::class);
        $summary = $accrualService->summarize($startDate, $endDate);
        $revenueDetails = $accrualService->revenueDetailLines($startDate, $endDate);

        $report['total_revenue'] = $summary['total'];
        $report['cash_collected'] = $summary['cash_collected'];
        $report['net_profit'] = round($summary['total'] - (float) ($report['total_expenses'] ?? 0), 2);
        $report['revenue_details'] = $revenueDetails->toArray();

        $breakdown = is_array($report['breakdown'] ?? null) ? $report['breakdown'] : [];
        $breakdown['by_source'] = $summary['breakdown'];
        $breakdown['cash_collected'] = $summary['cash_collected'];
        $breakdown['revenue_details'] = $revenueDetails->toArray();
        $report['breakdown'] = $breakdown;

        return $report;
    }
}




