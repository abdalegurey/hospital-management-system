<?php

namespace App\Http\Controllers;

use App\Models\RadiologyRequest;
use App\Models\RadiologyTest;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Models\RadiologyEquipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RadiologyRequestController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of radiology requests.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = RadiologyRequest::with(['patient', 'doctor', 'radiologyTest.department', 'appointment']);

        // Filter by role
        if ($user->role === 'Doctor') {
            $query->where('doctor_id', $user->doctor->id ?? 0);
        }

        // Filter by payment status
        if ($request->has('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        // Filter by request status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function($q) use ($search) {
                      $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                  });
            });
        }

        $requests = $query->orderByDesc('created_at')->paginate(20);

        return view('radiology.requests.index', [
            'requests' => $requests,
            'filters' => $request->only(['search', 'payment_status', 'status']),
        ]);
    }

    /**
     * Show the form for creating a new radiology request.
     */
    public function create(Request $request)
    {
        $patientId = $request->get('patient_id');
        $appointmentId = $request->get('appointment_id');

        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::where('is_available', true)->orderBy('first_name')->get();
        $tests = RadiologyTest::where('is_active', true)->with('department')->orderBy('name')->get();
        $equipment = RadiologyEquipment::where('status', 'Operational')->with('department')->get();
        $appointments = $patientId 
            ? Appointment::where('patient_id', $patientId)->orderByDesc('appointment_date')->get()
            : collect();

        return view('radiology.requests.create', [
            'patients' => $patients,
            'doctors' => $doctors,
            'tests' => $tests,
            'equipment' => $equipment,
            'appointments' => $appointments,
            'selectedPatientId' => $patientId,
            'selectedAppointmentId' => $appointmentId,
        ]);
    }

    /**
     * Store a newly created radiology request.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'doctor_id' => 'nullable|exists:doctors,id',
            'radiology_test_id' => 'required|exists:radiology_tests,id',
            'radiology_equipment_id' => 'nullable|exists:radiology_equipment,id',
            'clinical_history' => 'nullable|string',
            'indication' => 'nullable|string',
            'notes' => 'nullable|string',
            'priority' => 'required|in:Routine,Urgent,Emergency',
            'is_stat' => 'boolean',
            'test_price' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
        ]);

        $user = Auth::user();
        $test = RadiologyTest::findOrFail($validated['radiology_test_id']);

        // Set prices
        $testPrice = $validated['test_price'] ?? $test->standard_price;
        $discount = $validated['discount'] ?? 0;
        $totalAmount = $testPrice - $discount;

        // Auto-fill based on role
        if ($user->role === 'Doctor') {
            $validated['doctor_id'] = $user->doctor->id ?? $validated['doctor_id'];
            $validated['payment_status'] = 'Pending Payment';
        } elseif ($user->role === 'Receptionist') {
            $validated['receptionist_id'] = $user->id;
            $validated['payment_status'] = 'Unpaid';
        }

        $radiologyRequest = RadiologyRequest::create([
            'patient_id' => $validated['patient_id'],
            'appointment_id' => $validated['appointment_id'] ?? null,
            'doctor_id' => $validated['doctor_id'] ?? null,
            'receptionist_id' => $validated['receptionist_id'] ?? null,
            'radiology_test_id' => $validated['radiology_test_id'],
            'radiology_equipment_id' => $validated['radiology_equipment_id'] ?? null,
            'clinical_history' => $validated['clinical_history'] ?? null,
            'indication' => $validated['indication'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'requested_at' => now(),
            'test_price' => $testPrice,
            'discount' => $discount,
            'total_amount' => $totalAmount,
            'payment_status' => $validated['payment_status'] ?? 'Unpaid',
            'status' => 'Requested',
            'priority' => $validated['priority'],
            'is_stat' => $validated['is_stat'] ?? false,
        ]);

        return redirect()->route('radiology.requests.show', $radiologyRequest)
            ->with('success', 'Radiology request created successfully');
    }

    /**
     * Display the specified radiology request.
     */
    public function show(RadiologyRequest $radiologyRequest)
    {
        $radiologyRequest->load(['patient', 'doctor', 'receptionist', 'radiologyTest.department', 'equipment', 'appointment', 'result']);

        return view('radiology.requests.show', [
            'request' => $radiologyRequest,
        ]);
    }

    /**
     * Show the form for editing the specified radiology request.
     */
    public function edit(RadiologyRequest $radiologyRequest)
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::where('is_available', true)->orderBy('first_name')->get();
        $tests = RadiologyTest::where('is_active', true)->with('department')->orderBy('name')->get();
        $equipment = RadiologyEquipment::where('status', 'Operational')->with('department')->get();

        return view('radiology.requests.edit', [
            'request' => $radiologyRequest,
            'patients' => $patients,
            'doctors' => $doctors,
            'tests' => $tests,
            'equipment' => $equipment,
        ]);
    }

    /**
     * Update the specified radiology request.
     */
    public function update(Request $request, RadiologyRequest $radiologyRequest)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'doctor_id' => 'nullable|exists:doctors,id',
            'radiology_test_id' => 'required|exists:radiology_tests,id',
            'radiology_equipment_id' => 'nullable|exists:radiology_equipment,id',
            'clinical_history' => 'nullable|string',
            'indication' => 'nullable|string',
            'notes' => 'nullable|string',
            'priority' => 'required|in:Routine,Urgent,Emergency',
            'is_stat' => 'boolean',
            'test_price' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'status' => 'required|in:Requested,Scheduled,In Progress,Completed,Cancelled,Report Ready',
        ]);

        $test = RadiologyTest::findOrFail($validated['radiology_test_id']);
        $testPrice = $validated['test_price'] ?? $test->standard_price;
        $discount = $validated['discount'] ?? 0;
        $totalAmount = $testPrice - $discount;

        $radiologyRequest->update([
            'patient_id' => $validated['patient_id'],
            'appointment_id' => $validated['appointment_id'] ?? null,
            'doctor_id' => $validated['doctor_id'] ?? null,
            'radiology_test_id' => $validated['radiology_test_id'],
            'radiology_equipment_id' => $validated['radiology_equipment_id'] ?? null,
            'clinical_history' => $validated['clinical_history'] ?? null,
            'indication' => $validated['indication'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'test_price' => $testPrice,
            'discount' => $discount,
            'total_amount' => $totalAmount,
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'is_stat' => $validated['is_stat'] ?? false,
        ]);

        return redirect()->route('radiology.requests.show', $radiologyRequest)
            ->with('success', 'Radiology request updated successfully');
    }

    /**
     * Remove the specified radiology request.
     */
    public function destroy(RadiologyRequest $radiologyRequest)
    {
        $radiologyRequest->delete();

        return redirect()->route('radiology.requests.index')
            ->with('success', 'Radiology request deleted successfully');
    }
}




