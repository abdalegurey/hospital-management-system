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
        
        // Get all lab requests without global_appointment_code
        $labRequests = \App\Models\LabRequest::whereNull('global_appointment_code')
            ->orWhere('global_appointment_code', '')
            ->get();
        
        foreach ($labRequests as $labRequest) {
            // If it has an appointment, try to get code from appointment first
            if ($labRequest->appointment_id) {
                $appointment = \App\Models\Appointment::find($labRequest->appointment_id);
                if ($appointment && $appointment->global_appointment_code) {
                    $labRequest->global_appointment_code = $appointment->global_appointment_code;
                    $labRequest->save();
                    continue;
                }
            }
            
            // Otherwise, generate a lab request specific code
            $labRequest->global_appointment_code = $globalCodeService->generateLabRequestCode();
            $labRequest->save();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Optionally clear global codes that start with LAB- prefix
        // \App\Models\LabRequest::where('global_appointment_code', 'like', 'LAB-%')
        //     ->update(['global_appointment_code' => null]);
    }
};
