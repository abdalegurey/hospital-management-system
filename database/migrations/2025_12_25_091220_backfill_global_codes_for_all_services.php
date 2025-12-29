<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $globalCodeService = app(\App\Services\GlobalAppointmentCodeService::class);
        
        // Backfill Surgeries
        $surgeries = \App\Models\Surgery::whereNull('global_appointment_code')
            ->orWhere('global_appointment_code', '')
            ->get();
        
        foreach ($surgeries as $surgery) {
            if ($surgery->appointment_id) {
                $appointment = \App\Models\Appointment::find($surgery->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $surgery->global_appointment_code = $appointment->global_appointment_code;
                    $surgery->save();
                    continue;
                }
            }
            $surgery->global_appointment_code = $globalCodeService->generateSurgeryCode();
            $surgery->save();
        }
        
        // Backfill Radiology Requests
        $radiologyRequests = \App\Models\RadiologyRequest::whereNull('global_appointment_code')
            ->orWhere('global_appointment_code', '')
            ->get();
        
        foreach ($radiologyRequests as $radiologyRequest) {
            if ($radiologyRequest->appointment_id) {
                $appointment = \App\Models\Appointment::find($radiologyRequest->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $radiologyRequest->global_appointment_code = $appointment->global_appointment_code;
                    $radiologyRequest->save();
                    continue;
                }
            }
            $radiologyRequest->global_appointment_code = $globalCodeService->generateRadiologyRequestCode();
            $radiologyRequest->save();
        }
        
        // Backfill Prescriptions
        $prescriptions = \App\Models\Prescription::whereNull('global_appointment_code')
            ->orWhere('global_appointment_code', '')
            ->get();
        
        foreach ($prescriptions as $prescription) {
            if ($prescription->appointment_id) {
                $appointment = \App\Models\Appointment::find($prescription->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $prescription->global_appointment_code = $appointment->global_appointment_code;
                    $prescription->save();
                    continue;
                }
            }
            $prescription->global_appointment_code = $globalCodeService->generatePrescriptionCode();
            $prescription->save();
        }
        
        // Backfill Invoices
        $invoices = \App\Models\Invoice::whereNull('global_appointment_code')
            ->orWhere('global_appointment_code', '')
            ->get();
        
        foreach ($invoices as $invoice) {
            if ($invoice->appointment_id) {
                $appointment = \App\Models\Appointment::find($invoice->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $invoice->global_appointment_code = $appointment->global_appointment_code;
                    $invoice->save();
                    continue;
                }
            }
            $invoice->global_appointment_code = $globalCodeService->generateInvoiceCode();
            $invoice->save();
        }
        
        // Backfill Admissions
        $admissions = \App\Models\Admission::whereNull('global_appointment_code')
            ->orWhere('global_appointment_code', '')
            ->get();
        
        foreach ($admissions as $admission) {
            // Try from appointment first
            if ($admission->appointment_id) {
                $appointment = \App\Models\Appointment::find($admission->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $admission->global_appointment_code = $appointment->global_appointment_code;
                    $admission->save();
                    continue;
                }
            }
            
            // Try from lab result
            if ($admission->returned_lab_result_id) {
                $labRequest = \App\Models\LabRequest::find($admission->returned_lab_result_id);
                if ($labRequest && $labRequest->global_appointment_code) {
                    $admission->global_appointment_code = $labRequest->global_appointment_code;
                    $admission->save();
                    continue;
                }
            }
            
            // Try from radiology result
            if ($admission->returned_radiology_result_id) {
                $radiologyResult = \App\Models\RadiologyResult::find($admission->returned_radiology_result_id);
                if ($radiologyResult && $radiologyResult->radiologyRequest && $radiologyResult->radiologyRequest->global_appointment_code) {
                    $admission->global_appointment_code = $radiologyResult->radiologyRequest->global_appointment_code;
                    $admission->save();
                    continue;
                }
            }
            
            // Generate admission specific code
            $admission->global_appointment_code = $globalCodeService->generateAdmissionCode();
            $admission->save();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Optionally clear generated codes (service-specific prefixes)
        // \App\Models\Surgery::where('global_appointment_code', 'like', 'SURG-%')
        //     ->update(['global_appointment_code' => null]);
        // Similar for other services...
    }
};
