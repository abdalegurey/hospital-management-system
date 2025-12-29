<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GlobalAppointmentCodeService
{
    /**
     * Generate a unique global appointment code
     * Format: APT-YYYY-NNNNNN (e.g., APT-2025-000123)
     */
    public function generateGlobalCode(): string
    {
        $year = Carbon::now()->year;
        $prefix = "APT-{$year}-";
        
        // Get the last appointment code for this year
        $lastAppointment = Appointment::where('global_appointment_code', 'like', $prefix . '%')
            ->orderBy('global_appointment_code', 'desc')
            ->first();
        
        if ($lastAppointment && $lastAppointment->global_appointment_code) {
            // Extract the number part
            $lastNumber = (int) substr($lastAppointment->global_appointment_code, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        } else {
            // First appointment of the year
            $nextNumber = 1;
        }
        
        // Format with leading zeros (6 digits)
        $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        
        // Ensure uniqueness (handle race conditions)
        while (Appointment::where('global_appointment_code', $code)->exists()) {
            $nextNumber++;
            $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }
        
        return $code;
    }
    
    /**
     * Get the next daily appointment number for a doctor on a specific date
     * Resets daily - first appointment of the day starts from 1
     */
    public function getNextDailyNumber(int $doctorId, Carbon $appointmentDate): int
    {
        $dateStart = $appointmentDate->copy()->startOfDay();
        $dateEnd = $appointmentDate->copy()->endOfDay();
        
        // Get the last daily appointment number for this doctor on this date
        $lastAppointment = Appointment::where('doctor_id', $doctorId)
            ->whereBetween('appointment_date', [$dateStart, $dateEnd])
            ->whereNotNull('daily_appointment_number')
            ->orderBy('daily_appointment_number', 'desc')
            ->first();
        
        if ($lastAppointment && $lastAppointment->daily_appointment_number) {
            return $lastAppointment->daily_appointment_number + 1;
        }
        
        // First appointment of the day for this doctor
        return 1;
    }
    
    /**
     * Generate both daily number and global code for a new appointment
     */
    public function generateForAppointment(int $doctorId, Carbon $appointmentDate): array
    {
        return [
            'daily_appointment_number' => $this->getNextDailyNumber($doctorId, $appointmentDate),
            'global_appointment_code' => $this->generateGlobalCode(),
        ];
    }
    
    /**
     * Generate a unique global code for lab requests (when no appointment)
     * Format: LAB-YYYY-NNNNNN (e.g., LAB-2025-000123)
     */
    public function generateLabRequestCode(): string
    {
        $year = Carbon::now()->year;
        $prefix = "LAB-{$year}-";
        
        // Get the last lab request code for this year
        $lastLabRequest = \App\Models\LabRequest::where('global_appointment_code', 'like', $prefix . '%')
            ->orderBy('global_appointment_code', 'desc')
            ->first();
        
        if ($lastLabRequest && $lastLabRequest->global_appointment_code) {
            // Extract the number part
            $lastNumber = (int) substr($lastLabRequest->global_appointment_code, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        } else {
            // First lab request of the year
            $nextNumber = 1;
        }
        
        // Format with leading zeros (6 digits)
        $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        
        // Ensure uniqueness (handle race conditions)
        while (\App\Models\LabRequest::where('global_appointment_code', $code)->exists()) {
            $nextNumber++;
            $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }
        
        return $code;
    }
    
    /**
     * Generate a unique global code for surgeries (when no appointment)
     * Format: SURG-YYYY-NNNNNN (e.g., SURG-2025-000123)
     */
    public function generateSurgeryCode(): string
    {
        $year = Carbon::now()->year;
        $prefix = "SURG-{$year}-";
        
        // Get the last surgery code for this year
        $lastSurgery = \App\Models\Surgery::where('global_appointment_code', 'like', $prefix . '%')
            ->orderBy('global_appointment_code', 'desc')
            ->first();
        
        if ($lastSurgery && $lastSurgery->global_appointment_code) {
            $lastNumber = (int) substr($lastSurgery->global_appointment_code, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }
        
        $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        
        while (\App\Models\Surgery::where('global_appointment_code', $code)->exists()) {
            $nextNumber++;
            $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }
        
        return $code;
    }
    
    /**
     * Generate a unique global code for radiology requests (when no appointment)
     * Format: RAD-YYYY-NNNNNN (e.g., RAD-2025-000123)
     */
    public function generateRadiologyRequestCode(): string
    {
        $year = Carbon::now()->year;
        $prefix = "RAD-{$year}-";
        
        $lastRadiologyRequest = \App\Models\RadiologyRequest::where('global_appointment_code', 'like', $prefix . '%')
            ->orderBy('global_appointment_code', 'desc')
            ->first();
        
        if ($lastRadiologyRequest && $lastRadiologyRequest->global_appointment_code) {
            $lastNumber = (int) substr($lastRadiologyRequest->global_appointment_code, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }
        
        $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        
        while (\App\Models\RadiologyRequest::where('global_appointment_code', $code)->exists()) {
            $nextNumber++;
            $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }
        
        return $code;
    }
    
    /**
     * Generate a unique global code for prescriptions (when no appointment)
     * Format: PRESC-YYYY-NNNNNN (e.g., PRESC-2025-000123)
     */
    public function generatePrescriptionCode(): string
    {
        $year = Carbon::now()->year;
        $prefix = "PRESC-{$year}-";
        
        $lastPrescription = \App\Models\Prescription::where('global_appointment_code', 'like', $prefix . '%')
            ->orderBy('global_appointment_code', 'desc')
            ->first();
        
        if ($lastPrescription && $lastPrescription->global_appointment_code) {
            $lastNumber = (int) substr($lastPrescription->global_appointment_code, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }
        
        $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        
        while (\App\Models\Prescription::where('global_appointment_code', $code)->exists()) {
            $nextNumber++;
            $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }
        
        return $code;
    }
    
    /**
     * Generate a unique global code for invoices (when no appointment)
     * Format: INV-YYYY-NNNNNN (e.g., INV-2025-000123)
     */
    public function generateInvoiceCode(): string
    {
        $year = Carbon::now()->year;
        $prefix = "INV-{$year}-";
        
        $lastInvoice = \App\Models\Invoice::where('global_appointment_code', 'like', $prefix . '%')
            ->orderBy('global_appointment_code', 'desc')
            ->first();
        
        if ($lastInvoice && $lastInvoice->global_appointment_code) {
            $lastNumber = (int) substr($lastInvoice->global_appointment_code, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }
        
        $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        
        while (\App\Models\Invoice::where('global_appointment_code', $code)->exists()) {
            $nextNumber++;
            $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }
        
        return $code;
    }
    
    /**
     * Generate a unique global code for admissions (when no appointment/lab/radiology)
     * Format: ADM-YYYY-NNNNNN (e.g., ADM-2025-000123)
     */
    public function generateAdmissionCode(): string
    {
        $year = Carbon::now()->year;
        $prefix = "ADM-{$year}-";
        
        $lastAdmission = \App\Models\Admission::where('global_appointment_code', 'like', $prefix . '%')
            ->orderBy('global_appointment_code', 'desc')
            ->first();
        
        if ($lastAdmission && $lastAdmission->global_appointment_code) {
            $lastNumber = (int) substr($lastAdmission->global_appointment_code, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }
        
        $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        
        while (\App\Models\Admission::where('global_appointment_code', $code)->exists()) {
            $nextNumber++;
            $code = $prefix . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
        }
        
        return $code;
    }
}

