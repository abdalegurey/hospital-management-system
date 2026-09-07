<?php

namespace App\Http\Controllers;

use App\Models\TransplantAppointment;
use App\Models\TransplantServiceRecord;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\LabRequest;
use App\Models\LabTestManagement;
use App\Models\RadiologyRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Services\DoctorProfileService;

class TransplantDoctorController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            if (Auth::user()->role !== 'transplant_hear_doctor') {
                abort(403, 'Only Transplant Hair Doctors can access this dashboard.');
            }

            // Ensure a linked Doctor profile exists so transplant doctors can reuse
            // the existing doctor-based services (prescriptions/lab/radiology).
            app(DoctorProfileService::class)->ensureDoctorProfile(Auth::user());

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
        $doctorId = $this->doctorProfileId($user);

        // Transplant-specific appointments + reception bookings on the linked doctor profile
        $appointments = $this->mergedAppointmentsQuery($user, $doctorId)
            ->take(10)
            ->values();

        // Get service records for this doctor only
        $serviceRecords = TransplantServiceRecord::where('transplant_doctor_id', $user->id)
            ->with(['patient', 'services'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $patientIds = $this->patientIdsForDoctor($user, $doctorId);
        $patients = Patient::whereIn('id', $patientIds)
            ->orderBy('first_name')
            ->get();

        $allAppointments = $this->mergedAppointmentsQuery($user, $doctorId);

        // Statistics
        $stats = [
            'total_appointments' => $allAppointments->count(),
            'scheduled_appointments' => $allAppointments->filter(fn ($apt) => $this->isScheduledStatus($apt->status ?? ''))->count(),
            'in_progress_appointments' => $allAppointments->filter(fn ($apt) => $this->isInProgressStatus($apt->status ?? ''))->count(),
            'completed_appointments' => $allAppointments->filter(fn ($apt) => $this->isCompletedStatus($apt->status ?? ''))->count(),
            'total_service_records' => TransplantServiceRecord::where('transplant_doctor_id', $user->id)->count(),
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
        $appointments = $this->paginateMergedAppointments($user, $this->doctorProfileId($user));

        return view('transplant-doctor.appointments', compact('appointments'));
    }

    /**
     * Choose a consultation service for an appointment (dedicated page).
     */
    public function consultationActions(Request $request)
    {
        $user = Auth::user();
        $doctorProfileId = $this->doctorProfileId($user);
        $source = $request->query('source', 'general');
        $appointmentId = (int) $request->query('appointment_id');

        if ($appointmentId <= 0) {
            abort(404, 'Appointment not found.');
        }

        if ($source === 'transplant') {
            $appointment = TransplantAppointment::with('patient')->findOrFail($appointmentId);
            if ((int) $appointment->transplant_doctor_id !== (int) $user->id) {
                abort(403, 'You can only manage your own appointments.');
            }
            $reference = $appointment->daily_number ? '#'.$appointment->daily_number : ('TX-APT-'.$appointment->id);
            $showRoute = route('transplant-appointments.show', $appointment);
            $actionParams = [
                'patientId' => $appointment->patient_id,
                'doctorId' => $doctorProfileId,
                'transplantAppointmentId' => $appointment->id,
            ];
        } else {
            $appointment = Appointment::with(['patient', 'doctor'])->findOrFail($appointmentId);
            if (! $doctorProfileId || (int) $appointment->doctor_id !== $doctorProfileId) {
                abort(403, 'You can only manage your own appointments.');
            }
            $reference = $appointment->global_appointment_code ?? ('APT-'.$appointment->id);
            $showRoute = route('appointments.show', $appointment);
            $actionParams = [
                'patientId' => $appointment->patient_id,
                'doctorId' => $appointment->doctor_id,
                'appointmentId' => $appointment->id,
            ];
        }

        return view('transplant-doctor.consultation-actions', [
            'appointment' => $appointment,
            'appointmentSource' => $source,
            'reference' => $reference,
            'showRoute' => $showRoute,
            'actionParams' => $actionParams,
        ]);
    }

    /**
     * My Patients
     */
    public function patients()
    {
        $user = Auth::user();
        $doctorId = $this->doctorProfileId($user);
        $patientIds = $this->patientIdsForDoctor($user, $doctorId);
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

        $doctorId = optional($user->doctor)->id;
        $prescriptions = \App\Models\Prescription::where('doctor_id', $doctorId ?: 0)
            ->with(['patient'])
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
        $doctorId = optional($user->doctor)->id;
        $labRequests = \App\Models\LabRequest::where('doctor_id', $doctorId ?: 0)
            ->whereNull('receptionist_id') // Only doctor-created requests
            ->with(['patient', 'labResults'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        // Preload test names for selected_tests to avoid N+1 queries in the view.
        $selectedTestIds = collect($labRequests->items())
            ->pluck('selected_tests')
            ->filter()
            ->flatten()
            ->filter(fn ($id) => !empty($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $testLookup = LabTestManagement::whereIn('id', $selectedTestIds)
            ->get(['id', 'test_name'])
            ->keyBy('id');

        return view('transplant-doctor.lab-requests', compact('labRequests', 'testLookup'));
    }

    /**
     * My Radiology Requests (only radiology requests created by this transplant doctor)
     * Note: Radiology requests use doctor_id (Doctor model), so we'll need to check created_by or modify system
     */
    public function radiologyRequests()
    {
        $user = Auth::user();

        $doctorId = optional($user->doctor)->id;
        $radiologyRequests = \App\Models\RadiologyRequest::where('doctor_id', $doctorId ?: 0)
            ->whereNull('receptionist_id') // Only doctor-created requests
            ->with(['patient', 'result', 'results', 'appointment', 'radiologyTest', 'radiologyTests'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('transplant-doctor.radiology-requests', compact('radiologyRequests'));
    }

    protected function doctorProfileId($user): ?int
    {
        $user->loadMissing('doctor');

        return $user->doctor?->id ? (int) $user->doctor->id : null;
    }

    /**
     * @return \Illuminate\Support\Collection<int, TransplantAppointment|Appointment>
     */
    protected function mergedAppointmentsQuery($user, ?int $doctorProfileId)
    {
        $transplantAppointments = TransplantAppointment::query()
            ->where('transplant_doctor_id', $user->id)
            ->with(['patient'])
            ->get()
            ->each(function (TransplantAppointment $appointment) {
                $appointment->appointment_source = 'transplant';
            });

        $generalAppointments = collect();
        if ($doctorProfileId) {
            $generalAppointments = Appointment::query()
                ->where('doctor_id', $doctorProfileId)
                ->with(['patient', 'doctor'])
                ->get()
                ->each(function (Appointment $appointment) {
                    $appointment->appointment_source = 'general';
                });
        }

        return $transplantAppointments
            ->concat($generalAppointments)
            ->sortByDesc(fn ($appointment) => $appointment->appointment_date)
            ->values();
    }

    protected function paginateMergedAppointments($user, ?int $doctorProfileId, int $perPage = 15): LengthAwarePaginator
    {
        $merged = $this->mergedAppointmentsQuery($user, $doctorProfileId);
        $page = max(1, (int) request()->get('page', 1));
        $offset = ($page - 1) * $perPage;

        return new LengthAwarePaginator(
            $merged->slice($offset, $perPage)->values(),
            $merged->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    protected function patientIdsForDoctor($user, ?int $doctorProfileId)
    {
        $patientIds = TransplantAppointment::query()
            ->where('transplant_doctor_id', $user->id)
            ->pluck('patient_id');

        if ($doctorProfileId) {
            $patientIds = $patientIds->merge(
                Appointment::query()
                    ->where('doctor_id', $doctorProfileId)
                    ->pluck('patient_id')
            );
        }

        return $patientIds->filter()->unique()->values();
    }

    protected function isScheduledStatus(string $status): bool
    {
        return in_array(strtolower($status), ['scheduled', 'pending payment'], true);
    }

    protected function isInProgressStatus(string $status): bool
    {
        return strtolower($status) === 'in progress' || $status === 'in_progress';
    }

    protected function isCompletedStatus(string $status): bool
    {
        return strtolower($status) === 'completed';
    }
}
