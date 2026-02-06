<?php

namespace App\Http\Controllers;

use App\Models\TransplantAppointment;
use App\Models\TransplantServiceRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransplantDoctorController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            if (Auth::user()->role !== 'transplant_hear_doctor') {
                abort(403, 'Only Transplant Hair Doctors can access this dashboard.');
            }
            return $next($request);
        });
    }

    /**
     * Transplant Doctor Dashboard
     * Shows ONLY data for the logged-in transplant doctor (data isolation)
     */
    public function dashboard()
    {
        $user = Auth::user();
        $doctorId = $user->id;

        // Get appointments for this doctor only
        $appointments = TransplantAppointment::where('transplant_doctor_id', $doctorId)
            ->with(['patient'])
            ->orderBy('appointment_date', 'desc')
            ->limit(10)
            ->get();

        // Get service records for this doctor only
        $serviceRecords = TransplantServiceRecord::where('transplant_doctor_id', $doctorId)
            ->with(['patient', 'services'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Get patients assigned to this doctor (through appointments)
        $patientIds = TransplantAppointment::where('transplant_doctor_id', $doctorId)
            ->pluck('patient_id')
            ->unique();
        $patients = Patient::whereIn('id', $patientIds)
            ->orderBy('first_name')
            ->get();

        // Statistics
        $stats = [
            'total_appointments' => TransplantAppointment::where('transplant_doctor_id', $doctorId)->count(),
            'scheduled_appointments' => TransplantAppointment::where('transplant_doctor_id', $doctorId)
                ->where('status', 'scheduled')->count(),
            'in_progress_appointments' => TransplantAppointment::where('transplant_doctor_id', $doctorId)
                ->where('status', 'in_progress')->count(),
            'completed_appointments' => TransplantAppointment::where('transplant_doctor_id', $doctorId)
                ->where('status', 'completed')->count(),
            'total_service_records' => TransplantServiceRecord::where('transplant_doctor_id', $doctorId)->count(),
            'total_patients' => $patientIds->count(),
        ];

        return view('transplant-doctor.dashboard', compact('appointments', 'serviceRecords', 'patients', 'stats'));
    }

    /**
     * My Appointments
     */
    public function appointments()
    {
        $user = Auth::user();
        $appointments = TransplantAppointment::where('transplant_doctor_id', $user->id)
            ->with(['patient'])
            ->orderBy('appointment_date', 'desc')
            ->paginate(15);

        return view('transplant-doctor.appointments', compact('appointments'));
    }

    /**
     * My Patients
     */
    public function patients()
    {
        $user = Auth::user();
        $patientIds = TransplantAppointment::where('transplant_doctor_id', $user->id)
            ->pluck('patient_id')
            ->unique();
        $patients = Patient::whereIn('id', $patientIds)
            ->orderBy('first_name')
            ->paginate(15);

        return view('transplant-doctor.patients', compact('patients'));
    }

    /**
     * My Service Records
     */
    public function serviceRecords()
    {
        $user = Auth::user();
        $serviceRecords = TransplantServiceRecord::where('transplant_doctor_id', $user->id)
            ->with(['patient', 'services'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('transplant-doctor.service-records', compact('serviceRecords'));
    }

    /**
     * My Prescriptions (only prescriptions created by this transplant doctor)
     * Note: Since transplant doctors are Users (not Doctors), we need to check if they have prescriptions
     * linked through appointments or other means. For now, this will show empty until system is updated.
     */
    public function prescriptions()
    {
        $user = Auth::user();
        
        // Get prescriptions linked to transplant appointments for this doctor
        $appointmentIds = TransplantAppointment::where('transplant_doctor_id', $user->id)
            ->pluck('id')
            ->toArray();
        
        // Since prescriptions use doctor_id (Doctor model), and transplant doctors don't have Doctor records,
        // we'll need to link through appointments or modify the system
        // For now, return empty collection - this will be updated when prescription creation supports transplant doctors
        $prescriptions = \App\Models\Prescription::whereIn('appointment_id', $appointmentIds)
            ->with(['patient', 'appointment'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('transplant-doctor.prescriptions', compact('prescriptions'));
    }

    /**
     * My Lab Requests (only lab requests created by this transplant doctor)
     * Uses created_by field which links to User
     */
    public function labRequests()
    {
        $user = Auth::user();
        $labRequests = \App\Models\LabRequest::where('created_by', $user->id)
            ->whereNull('receptionist_id') // Only doctor-created requests
            ->with(['patient', 'labResults'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('transplant-doctor.lab-requests', compact('labRequests'));
    }

    /**
     * My Radiology Requests (only radiology requests created by this transplant doctor)
     * Note: Radiology requests use doctor_id (Doctor model), so we'll need to check created_by or modify system
     */
    public function radiologyRequests()
    {
        $user = Auth::user();
        
        // Get radiology requests linked to transplant appointments for this doctor
        $appointmentIds = TransplantAppointment::where('transplant_doctor_id', $user->id)
            ->pluck('id')
            ->toArray();
        
        // For now, filter by appointment_id if available, or check if there's a created_by field
        $radiologyRequests = \App\Models\RadiologyRequest::whereIn('appointment_id', $appointmentIds)
            ->whereNull('receptionist_id') // Only doctor-created requests
            ->with(['patient', 'radiologyResult', 'appointment'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('transplant-doctor.radiology-requests', compact('radiologyRequests'));
    }
}
