<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Department;
use App\Events\AppointmentScheduled;
use App\Events\AppointmentStarted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\StatusChangeLog;

class AppointmentController extends Controller
{
    public function __construct()
    {
        // Granular permissions for each action
        $this->middleware('can:appointment.view')->only(['index', 'show']);
        $this->middleware('can:appointment.create')->only(['create', 'store']);
        $this->middleware('can:appointment.edit')->only(['edit', 'update']);
        $this->middleware('can:appointment.delete')->only(['destroy']);
        $this->middleware('can:appointment.pdf')->only(['generatePdf']);
        $this->middleware('can:appointment.update_status')->only(['updateStatus']);
    }
    /**
     * Display a listing of appointments with search and filtering
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $filters = $request->only(['search', 'status', 'start_date', 'end_date']);
        
        if ($user->role === 'Doctor') {
            $query = Appointment::where('doctor_id', $user->doctor->id)
                ->with(['patient', 'department']);
        } else {
            $query = Appointment::with(['patient', 'doctor', 'department']);
        }

        // Search by patient name or reason
        if ($filters['search'] ?? null) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('reason', 'like', "%{$searchTerm}%")
                  ->orWhereHas('patient', function ($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Filter by status
        if ($filters['status'] ?? null) {
            $query->where('status', $filters['status']);
        }

        // Date range filtering
        if ($filters['start_date'] ?? null) {
            $query->whereDate('appointment_date', '>=', $filters['start_date']);
        }
        if ($filters['end_date'] ?? null) {
            $query->whereDate('appointment_date', '<=', $filters['end_date']);
        }

        $appointments = $query
            ->orderByRaw("CASE WHEN status = ? THEN 0 ELSE 1 END", [Appointment::STATUS_IN_PROGRESS])
            ->orderBy('appointment_date', 'desc')
            ->paginate(10);
        
        $statusOptions = array_combine(Appointment::STATUS_OPTIONS, Appointment::STATUS_OPTIONS);

        return view('appointments.index', compact('appointments', 'statusOptions', 'filters'));
    }

    /**
     * Show the form for creating a new appointment
     */
    public function create(Request $request)
    {
        $patients = Patient::orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        
        $departments = Department::with(['doctors' => function ($query) {
            $query->select('id', 'department_id', 'first_name', 'last_name', 'consultation_fee');
        }])->get();

        $prefillPatientId = $request->query('patient_id');

        return view('appointments.create', compact('patients', 'departments', 'prefillPatientId'));
    }

    /**
     * Store a newly created appointment
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'department_id' => 'required|exists:departments,id',
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string',
            'is_emergency' => 'nullable|boolean',
            'is_free' => 'nullable|boolean',
            'consultation_fee' => 'nullable|numeric|min:0',
        ]);

        // Handle checkbox values - if not present in request, set to false
        $validated['is_emergency'] = $request->has('is_emergency') ? (bool)$request->input('is_emergency') : false;
        $validated['is_free'] = $request->has('is_free') ? (bool)$request->input('is_free') : false;

        $doctor = Doctor::findOrFail($validated['doctor_id']);
        $validated['status'] = 'Scheduled';
        
        if ($validated['is_free']) {
            $validated['consultation_fee'] = 0;
        } elseif (isset($validated['consultation_fee'])) {
            $validated['consultation_fee'] = max(0, $validated['consultation_fee']);
            if ($validated['consultation_fee'] > ($doctor->consultation_fee ?? 0)) {
                $validated['consultation_fee'] = $doctor->consultation_fee ?? 0;
            }
        } else {
            $validated['consultation_fee'] = $doctor->consultation_fee ?? 0;
        }
        
        $appointment = Appointment::create($validated);
        
        // Notify assigned doctor via broadcasting (if enabled)
        AppointmentScheduled::dispatch($appointment);
        
        return redirect()->route('appointments.show', $appointment)
            ->with('success', 'Appointment scheduled successfully');
    }

    /**
     * Display the specified appointment
     */
    public function show(Appointment $appointment)
    {
        $user = Auth::user();
        if ($user->role === 'Doctor') {
            // Prevent doctors from viewing appointments not assigned to them
            if (!$user->doctor || $appointment->doctor_id !== $user->doctor->id) {
                abort(403, 'Unauthorized');
            }
        }
        $appointment->load(['patient', 'doctor', 'department', 'prescriptions', 'labTests', 'surgeries']);
        $statusOptions = array_combine(Appointment::STATUS_OPTIONS, Appointment::STATUS_OPTIONS);
        return view('appointments.show', compact('appointment', 'statusOptions'));
    }

    /**
     * Show the form for editing an appointment
     */
    public function edit(Appointment $appointment)
    {
        $appointment->load(['patient', 'doctor', 'department']);
        $patients = Patient::orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        $departments = Department::with(['doctors' => function ($query) {
            $query->select('id', 'department_id', 'first_name', 'last_name', 'consultation_fee');
        }])->get();

        return view('appointments.edit', compact('appointment', 'patients', 'departments'));
    }

    /**
     * Update an appointment
     */
    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'department_id' => 'required|exists:departments,id',
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string',
            'is_emergency' => 'nullable|boolean',
            'is_free' => 'nullable|boolean',
            'consultation_fee' => 'nullable|numeric|min:0',
        ]);

        // Handle checkbox values - if not present in request, set to false
        $validated['is_emergency'] = $request->has('is_emergency') ? (bool)$request->input('is_emergency') : false;
        $validated['is_free'] = $request->has('is_free') ? (bool)$request->input('is_free') : false;

        $doctor = Doctor::findOrFail($validated['doctor_id']);
        
        if ($validated['is_free']) {
            $validated['consultation_fee'] = 0;
        } elseif (isset($validated['consultation_fee'])) {
            $validated['consultation_fee'] = max(0, $validated['consultation_fee']);
            if ($validated['consultation_fee'] > ($doctor->consultation_fee ?? 0)) {
                $validated['consultation_fee'] = $doctor->consultation_fee ?? 0;
            }
        } else {
            $validated['consultation_fee'] = $doctor->consultation_fee ?? 0;
        }

        $appointment->update($validated);

        return redirect()->route('appointments.show', $appointment)
            ->with('success', 'Appointment updated successfully');
    }

    /**
     * Update appointment status
     */
    public function updateStatus(Request $request, Appointment $appointment)
    {
        $this->authorize('updateStatus', $appointment);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Appointment::STATUS_OPTIONS)],
        ]);

        $newStatus = $validated['status'];
        $previousStatus = $appointment->status;

        if ($newStatus === $previousStatus) {
            return back()->with('info', 'Appointment status already set to ' . $newStatus . '.');
        }

        $appointment->status = $newStatus;
        $appointment->completed_at = $newStatus === Appointment::STATUS_COMPLETED ? now() : null;
        $appointment->save();

        StatusChangeLog::create([
            'receptionist_id' => Auth::id(),
            'appointment_id' => $appointment->id,
            'lab_request_id' => null,
            'new_status' => $newStatus,
        ]);

        if ($previousStatus !== Appointment::STATUS_IN_PROGRESS && $newStatus === Appointment::STATUS_IN_PROGRESS) {
            AppointmentStarted::dispatch($appointment);
        }

        return back()->with('success', 'Appointment status updated to ' . $newStatus . '.');
    }

    /**
     * Delete an appointment
     */
    public function destroy(Appointment $appointment)
    {
        $appointment->delete();
        return redirect()->route('appointments.index')
            ->with('success', 'Appointment cancelled successfully');
    }

    /**
     * Doctor: list my appointments with filters and search
     */
    public function myAppointments(Request $request)
    {
        $user = Auth::user();
        if (!$user->doctor) {
            abort(403, 'Unauthorized');
        }

        $filters = $request->only(['date_range', 'status', 'search']);

        $query = Appointment::where('doctor_id', $user->doctor->id)
            ->with(['patient', 'department'])
            ->orderByRaw("CASE WHEN status = ? THEN 0 ELSE 1 END", [Appointment::STATUS_IN_PROGRESS])
            ->orderBy('appointment_date', 'asc');

        // Date filters: today | week | month
        if (!empty($filters['date_range'])) {
            $now = now();
            if ($filters['date_range'] === 'today') {
                $query->whereDate('appointment_date', $now->toDateString());
            } elseif ($filters['date_range'] === 'week') {
                $query->whereBetween('appointment_date', [$now->startOfWeek(), $now->endOfWeek()]);
            } elseif ($filters['date_range'] === 'month') {
                $query->whereBetween('appointment_date', [$now->startOfMonth(), $now->endOfMonth()]);
            }
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Search by patient name, phone, or id
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $query->where(function ($q) use ($term) {
                $q->whereHas('patient', function ($sp) use ($term) {
                    $sp->where('first_name', 'like', "%$term%")
                       ->orWhere('last_name', 'like', "%$term%")
                       ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%$term%"])
                       ->orWhere('phone', 'like', "%$term%")
                       ->orWhere('email', 'like', "%$term%")
                       ->orWhere('id', $term);
                });
            });
        }

        $appointments = $query->paginate(12);

        $statusOptions = array_combine(Appointment::STATUS_OPTIONS, Appointment::STATUS_OPTIONS);

        return view('doctor.appointments', compact('appointments', 'filters', 'statusOptions'));
    }

    /**
     * Generate PDF for appointment details
     */
    public function generatePdf(Appointment $appointment)
    {
        $appointment->load(['patient', 'doctor', 'department', 'prescriptions', 'labTests', 'surgeries']);
        
        $pdf = Pdf::loadView('appointments.pdf', compact('appointment'));
        
        $fileName = 'Appointment_' . $appointment->id . '_' . $appointment->patient->first_name . '_' . $appointment->patient->last_name . '.pdf';
        
        return $pdf->download($fileName);
    }
}
