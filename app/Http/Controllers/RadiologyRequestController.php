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
use PDF; // barryvdh/laravel-dompdf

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
        $query = RadiologyRequest::with(['patient', 'doctor', 'radiologyTest.department', 'appointment', 'cancelledBy']);

        // Filter by role
        if ($user->role === 'Doctor') {
            $query->where('doctor_id', $user->doctor->id ?? 0);
        } elseif ($user->role === 'Radiologist') {
            // CRITICAL: Radiologist can ONLY see APPROVED requests (approved = true AND status = 'Approved')
            // Payment status MUST be Paid or Partial (NOT Unpaid)
            $query->where('approved', true)
                  ->where('status', 'Approved') // Must be Approved status
                  ->whereIn('payment_status', ['Paid', 'Partial']) // Only Paid and Partial (NOT Unpaid)
                  ->whereDoesntHave('result'); // Only requests without results yet
        } elseif ($user->role === 'Receptionist') {
            // Receptionist sees Unpaid, Partial, Pending Payment requests
            // AND also shows Approved requests (approved = true)
            $query->where(function($q) {
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment'])
                  ->orWhere('approved', true); // Show approved requests
            });
        }

        // Filter by payment status
        if ($request->has('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        // Filter by request status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Enhanced search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function($patientQuery) use ($search) {
                      $patientQuery->where('first_name', 'like', "%{$search}%")
                                   ->orWhere('last_name', 'like', "%{$search}%")
                                   ->orWhere('phone', 'like', "%{$search}%")
                                   ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHas('doctor', function($doctorQuery) use ($search) {
                      $doctorQuery->where('first_name', 'like', "%{$search}%")
                                  ->orWhere('last_name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('radiologyTest', function($testQuery) use ($search) {
                      $testQuery->where('test_name', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('radiologyTests', function($testQuery) use ($search) {
                      $testQuery->where('test_name', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                  })
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        // Date range filters
        if ($request->filled('from_date')) {
            $query->whereDate('requested_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('requested_at', '<=', $request->to_date);
        }

        // Filter by source (Appointment or Walk-in)
        if ($request->filled('source')) {
            if ($request->source === 'appointment') {
                $query->whereNotNull('appointment_id');
            } elseif ($request->source === 'walk-in') {
                $query->whereNull('appointment_id')->whereNotNull('receptionist_id');
            }
        }

        // Filter by created by (Doctor or Receptionist)
        if ($request->filled('created_by')) {
            if ($request->created_by === 'doctor') {
                $query->whereNotNull('doctor_id');
            } elseif ($request->created_by === 'receptionist') {
                $query->whereNotNull('receptionist_id');
            }
        }

        $requests = $query->orderByDesc('created_at')->paginate(20);

        // Status options for filter dropdown
        $statusOptions = [
            RadiologyRequest::STATUS_REQUESTED => 'Requested',
            RadiologyRequest::STATUS_SCHEDULED => 'Scheduled',
            RadiologyRequest::STATUS_PENDING_PAYMENT => 'Pending Payment',
            RadiologyRequest::STATUS_IN_PROGRESS => 'In Progress',
            RadiologyRequest::STATUS_REPORT_READY => 'Report Ready',
            RadiologyRequest::STATUS_COMPLETED => 'Completed',
            RadiologyRequest::STATUS_CANCELLED => 'Cancelled',
        ];

        return view('radiology.requests.index', [
            'requests' => $requests,
            'filters' => $request->only(['search', 'payment_status', 'status', 'from_date', 'to_date', 'source', 'created_by']),
            'statusOptions' => $statusOptions,
        ]);
    }

    /**
     * Display radiology requests queue for Radiologist
     */
    public function queue(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Radiologist') {
            abort(403, 'Access denied. Only Radiologists can view the radiology queue.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'priority', 'status']);
        
        // CRITICAL: Radiologist can see APPROVED requests (approved = true) 
        // OR requests with payment_status = Paid or Partial (regardless of approval status)
        // Only show requests without results yet
        $query = RadiologyRequest::where(function($q) {
                // Approved requests (approved = true)
                $q->where('approved', true)
                  // OR Paid/Partial requests (regardless of approval)
                  ->orWhereIn('payment_status', ['Paid', 'Partial']);
            })
            ->whereDoesntHave('result')
            ->with([
                'patient',
                'doctor',
                'receptionist',
                'radiologyTest.department',
                'equipment',
                'appointment'
            ])
            ->orderByRaw("FIELD(priority, 'Emergency', 'Urgent', 'Routine')")
            ->orderBy('requested_at', 'desc');

        // Enhanced Search filter - searches patient name (full name), phone, test name, request number, and ID
        if (!empty($filters['search'])) {
            $searchTerm = trim($filters['search']);
            $query->where(function($q) use ($searchTerm) {
                // Search by request number
                $q->where('request_number', 'like', "%{$searchTerm}%")
                  // Search by request ID
                  ->orWhere('id', 'like', "%{$searchTerm}%")
                  // Search by patient - full name (first_name + last_name), first name, last name, or phone
                  ->orWhereHas('patient', function($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%")
                        ->orWhere('phone', 'like', "%{$searchTerm}%")
                        // Search full name (first_name + last_name) - handles "John Doe" searches
                        ->orWhereRaw("CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) LIKE ?", ["%{$searchTerm}%"]);
                  })
                  // Search by radiology test name
                  ->orWhereHas('radiologyTest', function($q) use ($searchTerm) {
                      $q->where('test_name', 'like', "%{$searchTerm}%")
                        ->orWhere('name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Date range filters - filter by requested_at date
        // Validate and swap dates if needed BEFORE applying filters
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;
        
        if (!empty($fromDate) && !empty($toDate) && $fromDate > $toDate) {
            // Swap dates if from_date > to_date
            $temp = $fromDate;
            $fromDate = $toDate;
            $toDate = $temp;
            // Update filters array for display
            $filters['from_date'] = $fromDate;
            $filters['to_date'] = $toDate;
        }
        
        // Apply date filters
        if (!empty($fromDate)) {
            $query->whereDate('requested_at', '>=', $fromDate);
        }
        if (!empty($toDate)) {
            $query->whereDate('requested_at', '<=', $toDate);
        }

        // Priority filter
        if (!empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        // Status filter - Only apply if explicitly set and not 'all'
        // CRITICAL: Don't filter by status by default to ensure ALL Paid/Partial requests appear
        if (!empty($filters['status']) && $filters['status'] !== 'all' && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        $radiologyRequests = $query->paginate(20)->withQueryString();

        return view('radiology.requests.queue', [
            'radiologyRequests' => $radiologyRequests,
            'filters' => $filters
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
        // Group tests by department for better organization in the view
        $tests = RadiologyTest::where('is_active', true)
            ->with('department')
            ->orderBy('test_name')
            ->orderBy('name')
            ->get()
            ->groupBy(function($test) {
                return $test->department ? $test->department->name : 'General';
            });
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
            'radiology_test_id' => 'nullable|exists:radiology_tests,id', // Made nullable for multi-test support
            'radiology_test_ids' => 'required_without:radiology_test_id|array', // Multi-test support
            'radiology_test_ids.*' => 'exists:radiology_tests,id',
            'radiology_equipment_id' => 'nullable|exists:radiology_equipment,id',
            'clinical_history' => 'nullable|string',
            'indication' => 'nullable|string',
            'notes' => 'nullable|string',
            'priority' => 'required|in:Routine,Urgent,Emergency',
            'is_stat' => 'boolean',
            'test_price' => 'nullable|numeric|min:0',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
            'discount' => 'nullable|numeric|min:0',
        ]);

        $user = Auth::user();
        
        // Get selected test IDs (support both single and multi-test)
        $selectedTestIds = !empty($validated['radiology_test_ids']) 
            ? $validated['radiology_test_ids'] 
            : (!empty($validated['radiology_test_id']) ? [$validated['radiology_test_id']] : []);
        
        if (empty($selectedTestIds)) {
            return back()->withErrors(['radiology_test_ids' => 'Please select at least one radiology test.'])->withInput();
        }

        // Get all selected tests
        $selectedTests = RadiologyTest::whereIn('id', $selectedTestIds)->get();
        
        // Calculate total amount from all tests
        $totalAmount = $selectedTests->sum(function($test) {
            return $test->price ?? $test->standard_price ?? 0;
        });
        $discount = $validated['discount'] ?? 0;
        $totalAmount = $totalAmount - $discount;
        
        // For backward compatibility, set first test as radiology_test_id
        $firstTest = $selectedTests->first();
        $testPrice = $firstTest->price ?? $firstTest->standard_price ?? 0;

        // Auto-fill based on role
        if ($user->role === 'Doctor') {
            // Doctor flow: can have appointment_id or not, doctor_id is set
            $validated['doctor_id'] = $user->doctor->id ?? $validated['doctor_id'];
            $validated['payment_status'] = 'Pending Payment'; // Goes to Receptionist for payment
            $validated['status'] = RadiologyRequest::STATUS_REQUESTED; // CRITICAL: Doctor creates → Status = Requested
        } elseif ($user->role === 'Receptionist') {
            // Receptionist flow: FORCE appointment_id = null, doctor_id = null, receptionist_id = user->id (walk-in)
            $validated['receptionist_id'] = $user->id;
            $validated['appointment_id'] = null; // FORCE null for receptionist walk-in requests
            $validated['doctor_id'] = null; // FORCE null for receptionist-created requests
            $validated['payment_status'] = 'Unpaid';
            $validated['status'] = RadiologyRequest::STATUS_REQUESTED; // Receptionist creates → Status = Requested
        }
        
        // Validation: Ensure either appointment_id OR receptionist_id is set (not both null)
        $hasAppointment = !empty($validated['appointment_id']);
        $hasReceptionist = !empty($validated['receptionist_id']);
        $hasDoctor = !empty($validated['doctor_id']);
        
        // Invalid if: no appointment AND no receptionist AND no doctor
        if (!$hasAppointment && !$hasReceptionist && !$hasDoctor) {
            return back()->withErrors(['patient_id' => 'Either appointment_id or receptionist_id must be set.'])->withInput();
        }

        // Handle returned_radiology_result_id if provided (for additional radiology requests)
        if ($request->has('returned_radiology_result_id')) {
            $validated['returned_radiology_result_id'] = $request->get('returned_radiology_result_id');
        }

        // Create radiology request
        // For Receptionist: appointment_id and doctor_id are FORCED to null
        $appointmentId = ($user->role === 'Receptionist') ? null : ($validated['appointment_id'] ?? null);
        $doctorId = ($user->role === 'Receptionist') ? null : ($validated['doctor_id'] ?? null);
        $receptionistId = ($user->role === 'Receptionist') ? $user->id : ($validated['receptionist_id'] ?? null);
        
        $radiologyRequest = RadiologyRequest::create([
            'patient_id' => $validated['patient_id'],
            'appointment_id' => $appointmentId,
            'doctor_id' => $doctorId,
            'receptionist_id' => $receptionistId,
            'radiology_test_id' => $firstTest->id, // For backward compatibility
            'radiology_equipment_id' => $validated['radiology_equipment_id'] ?? null,
            'clinical_history' => $validated['clinical_history'] ?? null,
            'indication' => $validated['indication'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'requested_at' => now(),
            'test_price' => $testPrice,
            'discount' => $discount,
            'total_amount' => $totalAmount,
            'payment_status' => $validated['payment_status'] ?? 'Unpaid',
            'status' => $validated['status'] ?? RadiologyRequest::STATUS_REQUESTED, // Default status is Requested
            'priority' => $validated['priority'],
            'is_stat' => $validated['is_stat'] ?? false,
        ]);

        // Attach all selected tests to the request (multi-test support)
        // First, detach any existing tests to prevent duplicates
        $radiologyRequest->radiologyTests()->detach();
        
        // Then attach only the selected tests
        foreach ($selectedTests as $test) {
            $testPrice = $test->price ?? $test->standard_price ?? 0;
            $radiologyRequest->radiologyTests()->attach($test->id, [
                'test_price' => $testPrice,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Send notification to Receptionist when doctor creates request
        if ($user->role === 'Doctor') {
            $receptionists = \App\Models\User::where('role', 'Receptionist')->get();
            foreach ($receptionists as $receptionist) {
                \App\Models\Notification::createNotification(
                    $receptionist->id,
                    \App\Models\Notification::TYPE_RADIOLOGY_REQUEST_CREATED,
                    'New Radiology Request',
                    "Dr. {$user->doctor->first_name} {$user->doctor->last_name} created a radiology request for patient #{$radiologyRequest->patient_id}",
                    [
                        'radiology_request_id' => $radiologyRequest->id,
                        'patient_id' => $radiologyRequest->patient_id,
                        'doctor_id' => $radiologyRequest->doctor_id,
                        'total_amount' => $totalAmount,
                    ],
                    null,
                    route('radiology.payments.index'),
                    'high'
                );
            }
        }

        // ✅ Create follow-up if doctor set follow_up_days (OPTIONAL)
        if (($validated['follow_up_days'] ?? null) && auth()->user()->role === 'Doctor') {
            $followUpService = app(\App\Services\FollowUpService::class);
            $followUpService->createFollowUp(
                action: $radiologyRequest,
                patientId: $radiologyRequest->patient_id,
                doctorId: $radiologyRequest->doctor_id,
                followUpDays: $validated['follow_up_days'],
                instructions: $validated['follow_up_instructions'] ?? null,
                actionDate: $radiologyRequest->requested_at
            );
            $followUpMessage = " Follow-up to review results set for " . now()->addDays($validated['follow_up_days'])->format('M d, Y') . ".";
        }

        return redirect()->route('radiology.requests.show', $radiologyRequest)
            ->with('success', '✅ Radiology request created successfully with ' . count($selectedTestIds) . ' test(s)' . ($followUpMessage ?? '') . '!');
    }

    /**
     * Display the specified radiology request.
     */
    public function show($request)
    {
        // Handle both route model binding and direct ID
        if ($request instanceof RadiologyRequest) {
            $radiologyRequest = $request;
        } else {
            $radiologyRequest = RadiologyRequest::findOrFail($request);
        }
        
        $radiologyRequest->load([
            'patient', 
            'doctor', 
            'receptionist', 
            'radiologyTest.department', 
            'radiologyTests',
            'equipment', 
            'appointment', 
            'result.radiologist',
            'result.equipment',
            'result.technician',
            'cancelledBy'
        ]);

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
        $allTests = RadiologyTest::where('is_active', true)->with('department')->orderBy('name')->get();
        $equipment = RadiologyEquipment::where('status', 'Operational')->with('department')->get();
        
        // Get appointments for the patient
        $appointments = Appointment::where('patient_id', $radiologyRequest->patient_id)
            ->with(['patient', 'doctor'])
            ->orderBy('appointment_date', 'desc')
            ->get();

        // Group tests by department (like in create method)
        $tests = $allTests->groupBy(function($test) {
            return $test->department ? $test->department->name : 'General';
        });

        // Load existing selected tests and follow-up
        $radiologyRequest->load(['radiologyTests', 'followUp']);
        $selectedTestIds = $radiologyRequest->radiologyTests->pluck('id')->toArray();
        
        // If no multi-tests, use single test for backward compatibility
        if (empty($selectedTestIds) && $radiologyRequest->radiology_test_id) {
            $selectedTestIds = [$radiologyRequest->radiology_test_id];
        }

        return view('radiology.requests.edit', [
            'request' => $radiologyRequest,
            'patients' => $patients,
            'doctors' => $doctors,
            'tests' => $tests,
            'equipment' => $equipment,
            'appointments' => $appointments,
            'selectedTestIds' => $selectedTestIds,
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
            'radiology_test_id' => 'nullable|exists:radiology_tests,id', // Made nullable for multi-test support
            'radiology_test_ids' => 'required_without:radiology_test_id|array', // Multi-test support
            'radiology_test_ids.*' => 'exists:radiology_tests,id',
            'radiology_equipment_id' => 'nullable|exists:radiology_equipment,id',
            'clinical_history' => 'nullable|string',
            'indication' => 'nullable|string',
            'notes' => 'nullable|string',
            'priority' => 'required|in:Routine,Urgent,Emergency',
            'is_stat' => 'boolean',
            'test_price' => 'nullable|numeric|min:0',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
            'discount' => 'nullable|numeric|min:0',
            'status' => 'required|in:Requested,Scheduled,In Progress,Completed,Cancelled,Report Ready',
        ]);

        // Get selected test IDs (support both single and multi-test)
        $selectedTestIds = !empty($validated['radiology_test_ids']) 
            ? $validated['radiology_test_ids'] 
            : (!empty($validated['radiology_test_id']) ? [$validated['radiology_test_id']] : []);
        
        if (empty($selectedTestIds)) {
            return back()->withErrors(['radiology_test_ids' => 'Please select at least one radiology test.'])->withInput();
        }

        // Get all selected tests
        $selectedTests = RadiologyTest::whereIn('id', $selectedTestIds)->get();
        
        // Calculate total amount from all tests
        $totalAmount = $selectedTests->sum(function($test) {
            return $test->price ?? $test->standard_price ?? 0;
        });
        $discount = $validated['discount'] ?? 0;
        $totalAmount = $totalAmount - $discount;
        
        // For backward compatibility, set first test as radiology_test_id
        $firstTest = $selectedTests->first();
        $testPrice = $firstTest->price ?? $firstTest->standard_price ?? 0;

        $radiologyRequest->update([
            'patient_id' => $validated['patient_id'],
            'appointment_id' => $validated['appointment_id'] ?? null,
            'doctor_id' => $validated['doctor_id'] ?? null,
            'radiology_test_id' => $firstTest->id, // For backward compatibility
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

        // Update multi-test attachments
        // First, detach any existing tests
        $radiologyRequest->radiologyTests()->detach();
        
        // Then attach only the selected tests
        foreach ($selectedTests as $test) {
            $testPrice = $test->price ?? $test->standard_price ?? 0;
            $radiologyRequest->radiologyTests()->attach($test->id, [
                'test_price' => $testPrice,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('radiology.requests.show', $radiologyRequest)
            ->with('success', '✅ Radiology request updated successfully!');
    }

    /**
     * Remove the specified radiology request.
     */
    public function destroy(RadiologyRequest $radiologyRequest)
    {
        $radiologyRequest->delete();

        return redirect()->route('radiology.requests.index')
            ->with('success', '✅ Radiology request deleted successfully!');
    }

    /**
     * Generate PDF for radiology request
     * Access: Only Receptionist, Admin, and Accountant can view invoice PDF
     */
    public function generatePdf(RadiologyRequest $radiologyRequest)
    {
        // Access control: Only Receptionist, Admin, and Accountant can view invoice PDF
        $user = auth()->user();
        if (!in_array(strtolower($user->role), ['receptionist', 'admin', 'accountant'])) {
            abort(403, 'Unauthorized access. Only Receptionist, Admin, and Accountant can view this invoice.');
        }

        $radiologyRequest->load([
            'patient', 
            'doctor', 
            'receptionist', 
            'radiologyTest.department',
            'radiologyTests.department', // Load multi-test relationship
            'equipment', 
            'appointment.doctor',
            'paymentReceivedBy',
            'result.radiologist',
            'result.equipment',
            'result.technician',
            'result.images'
        ]);

        $pdf = PDF::loadView('radiology.requests.pdf', compact('radiologyRequest'))
            ->setPaper('a5', 'portrait');

        return $pdf->stream('Radiology_Invoice_' . ($radiologyRequest->request_number ?? $radiologyRequest->id) . '.pdf');
    }

    /**
     * Generate PDF for doctors (without payment information)
     */
    public function generateDoctorPdf(RadiologyRequest $radiologyRequest)
    {
        // Access control: Only Doctors can view this PDF
        $user = auth()->user();
        if (strtolower($user->role) !== 'doctor') {
            abort(403, 'Unauthorized access. Only Doctors can view this document.');
        }

        // Verify the doctor owns this request
        if ($radiologyRequest->doctor_id !== $user->doctor->id ?? null) {
            abort(403, 'Unauthorized access. You can only view your own requests.');
        }

        $radiologyRequest->load([
            'patient', 
            'doctor', 
            'radiologyTest.department',
            'radiologyTests.department', // Load multi-test relationship
            'appointment.doctor'
        ]);

        $pdf = PDF::loadView('radiology.requests.pdf-doctor', compact('radiologyRequest'))
            ->setPaper('a5', 'portrait');

        return $pdf->stream('Radiology_Request_' . ($radiologyRequest->request_number ?? $radiologyRequest->id) . '.pdf');
    }

    /**
     * Generate PDF for radiology result (if available)
     */
    public function generateResultPdf(RadiologyRequest $radiologyRequest)
    {
        $radiologyRequest->load([
            'patient', 
            'doctor', 
            'receptionist', 
            'radiologyTest.department', 
            'equipment', 
            'appointment',
            'result.radiologist',
            'result.equipment',
            'result.technician',
            'result.images',
            'result.report'
        ]);

        if (!$radiologyRequest->result) {
            abort(404, 'Radiology result not available yet');
        }

        $pdf = PDF::loadView('radiology.results.pdf', compact('radiologyRequest'))
            ->setPaper('a5', 'landscape');

        return $pdf->stream('Radiology_Result_' . ($radiologyRequest->request_number ?? $radiologyRequest->id) . '.pdf');
    }

    /**
     * Display radiology payments page (for Receptionist/Admin)
     */
    public function payments(Request $request)
    {
        $user = Auth::user();
        
        // Only Receptionist and Admin can access
        if (!in_array($user->role, ['Receptionist', 'Admin'])) {
            abort(403, 'Access denied. Only Receptionist and Admin can view radiology payments.');
        }

        $query = RadiologyRequest::with(['patient', 'doctor', 'radiologyTest.department', 'radiologyTests', 'receptionist', 'appointment', 'cancelledBy'])
            ->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment']);

        // Filters
        $filters = $request->only(['search', 'from_date', 'to_date', 'payment_status', 'status']);

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function($q) use ($searchTerm) {
                $q->where('request_number', 'like', "%{$searchTerm}%")
                  ->orWhereHas('patient', function($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%")
                        ->orWhere('phone', 'like', "%{$searchTerm}%");
                  })
                  ->orWhereHas('radiologyTest', function($q) use ($searchTerm) {
                      $q->where('test_name', 'like', "%{$searchTerm}%")
                        ->orWhere('name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('requested_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('requested_at', '<=', $filters['to_date']);
        }

        // Payment status filter
        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $radiologyRequests = $query->orderByRaw("FIELD(payment_status, 'Unpaid', 'Pending Payment', 'Partial')")
            ->orderBy('requested_at', 'desc')
            ->paginate(20)->withQueryString();

        // Calculate statistics
        $today = \Carbon\Carbon::today();
        $thisMonth = \Carbon\Carbon::now()->startOfMonth();
        $thisYear = \Carbon\Carbon::now()->startOfYear();

        // Today's revenue
        $todayRevenue = RadiologyRequest::where('payment_status', 'Paid')
            ->whereDate('payment_date', $today)
            ->sum('amount_paid');

        $todayCount = RadiologyRequest::where('payment_status', 'Paid')
            ->whereDate('payment_date', $today)
            ->count();

        // Monthly revenue
        $monthRevenue = RadiologyRequest::where('payment_status', 'Paid')
            ->where(function($q) use ($thisMonth) {
                $q->where('payment_date', '>=', $thisMonth)
                  ->orWhere(function($subQ) use ($thisMonth) {
                      // If payment_date is null, use requested_at for paid requests
                      $subQ->whereNull('payment_date')
                           ->where('payment_status', 'Paid')
                           ->where('requested_at', '>=', $thisMonth);
                  });
            })
            ->sum('amount_paid');

        $monthCount = RadiologyRequest::where('payment_status', 'Paid')
            ->where(function($q) use ($thisMonth) {
                $q->where('payment_date', '>=', $thisMonth)
                  ->orWhere(function($subQ) use ($thisMonth) {
                      $subQ->whereNull('payment_date')
                           ->where('payment_status', 'Paid')
                           ->where('requested_at', '>=', $thisMonth);
                  });
            })
            ->count();

        // Yearly revenue
        $yearRevenue = RadiologyRequest::where('payment_status', 'Paid')
            ->where(function($q) use ($thisYear) {
                $q->where('payment_date', '>=', $thisYear)
                  ->orWhere(function($subQ) use ($thisYear) {
                      $subQ->whereNull('payment_date')
                           ->where('payment_status', 'Paid')
                           ->where('requested_at', '>=', $thisYear);
                  });
            })
            ->sum('amount_paid');

        $yearCount = RadiologyRequest::where('payment_status', 'Paid')
            ->where(function($q) use ($thisYear) {
                $q->where('payment_date', '>=', $thisYear)
                  ->orWhere(function($subQ) use ($thisYear) {
                      $subQ->whereNull('payment_date')
                           ->where('payment_status', 'Paid')
                           ->where('requested_at', '>=', $thisYear);
                  });
            })
            ->count();

        // Filtered revenue
        $filteredRevenue = $radiologyRequests->sum(function($request) {
            return $request->payment_status === 'Paid' ? ($request->amount_paid ?? 0) : 0;
        });

        $filteredCount = $radiologyRequests->where('payment_status', 'Paid')->count();

        // Pending payments
        $pendingCount = RadiologyRequest::whereIn('payment_status', ['Unpaid', 'Pending Payment'])->count();
        $pendingAmount = RadiologyRequest::whereIn('payment_status', ['Unpaid', 'Pending Payment'])
            ->sum('total_amount');

        // Status options for filter dropdown
        $statusOptions = [
            RadiologyRequest::STATUS_REQUESTED => 'Requested',
            RadiologyRequest::STATUS_SCHEDULED => 'Scheduled',
            RadiologyRequest::STATUS_PENDING_PAYMENT => 'Pending Payment',
            RadiologyRequest::STATUS_IN_PROGRESS => 'In Progress',
            RadiologyRequest::STATUS_REPORT_READY => 'Report Ready',
            RadiologyRequest::STATUS_COMPLETED => 'Completed',
            RadiologyRequest::STATUS_CANCELLED => 'Cancelled',
        ];

        return view('radiology.payments.index', compact(
            'radiologyRequests',
            'filters',
            'statusOptions',
            'todayRevenue',
            'todayCount',
            'monthRevenue',
            'monthCount',
            'yearRevenue',
            'yearCount',
            'filteredRevenue',
            'filteredCount',
            'pendingCount',
            'pendingAmount'
        ));
    }

    /**
     * Show payment form for radiology request (Receptionist)
     */
    public function showPayment(RadiologyRequest $radiologyRequest)
    {
        $user = Auth::user();
        
        if (!in_array($user->role, ['Receptionist', 'Admin'])) {
            abort(403, 'Access denied. Only Receptionist and Admin can process payments.');
        }

        if (in_array($radiologyRequest->payment_status, ['Paid'])) {
            return redirect()->back()->with('info', 'This request has already been fully paid.');
        }

        $radiologyRequest->load(['patient', 'doctor', 'radiologyTest', 'appointment', 'approvedBy']);

        // Get active accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('radiology.requests.payment', compact('radiologyRequest', 'accounts'));
    }

    /**
     * Process payment for radiology request (Receptionist)
     */
    public function processPayment(Request $request, RadiologyRequest $radiologyRequest)
    {
        $user = Auth::user();
        
        if (!in_array($user->role, ['Receptionist', 'Admin'])) {
            abort(403, 'Access denied. Only Receptionist and Admin can process payments.');
        }

        // Check if this is for unpaid invoice approval (approve checkbox checked with $0 payment)
        // Receptionist and Admin can approve
        $approveAfterPayment = $request->boolean('approve_after_payment') && in_array($user->role, ['Receptionist', 'Admin']);
        $amountPaidInput = (float)($request->input('amount_paid') ?? 0);
        $isUnpaidInvoiceApproval = $approveAfterPayment && $amountPaidInput === 0;
        
        $validated = $request->validate([
            'payment_status' => 'required|in:Paid,Partial,Unpaid',
            'amount_paid' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:255',
            'payment_notes' => 'nullable|string|max:500',
            'financial_account_id' => $isUnpaidInvoiceApproval ? 'nullable|exists:financial_accounts,id' : 'required|exists:financial_accounts,id',
        ]);

        // Calculate payment status
        $totalAmount = $radiologyRequest->total_amount ?? 0;
        $discount = $validated['discount'] ?? 0;
        $amountAfterDiscount = max(0, $totalAmount - $discount);
        $amountPaid = (float)$validated['amount_paid'];
        
        // CRITICAL: Auto-determine payment status based on amount_paid and amountAfterDiscount
        // This ensures status is correct even if form selection doesn't match actual amount
        if ($validated['payment_status'] === 'Paid' || $amountPaid >= $amountAfterDiscount - 0.01) {
            // Fully paid - set to exact amount after discount
            $amountPaid = $amountAfterDiscount;
            $paymentStatus = 'Paid';
        } elseif ($validated['payment_status'] === 'Partial' || ($amountPaid > 0 && $amountPaid < $amountAfterDiscount)) {
            // Partially paid
            $paymentStatus = 'Partial';
        } else {
            // Unpaid
            $paymentStatus = 'Unpaid';
            $amountPaid = 0;
        }
        
        // Update total_amount to reflect discount
        $newTotalAmount = $amountAfterDiscount;

        // Get financial account - only required if payment is being made (not for unpaid invoice approval)
        $account = null;
        if (!empty($validated['financial_account_id'])) {
            $account = \App\Models\FinancialAccount::where('id', $validated['financial_account_id'])
                ->where('status', 'active')
                ->firstOrFail();
        } elseif ($amountPaid > 0 && !$isUnpaidInvoiceApproval) {
            // If payment is being made but no account selected, this is an error (unless it's unpaid invoice approval)
            return back()->withErrors(['financial_account_id' => 'Account selection is required when processing payment.'])->withInput();
        }
        
        // Update radiology request - Use DB transaction to ensure atomicity
        \DB::transaction(function() use ($radiologyRequest, $paymentStatus, $amountPaid, $discount, $newTotalAmount, $user, $account, $validated, $approveAfterPayment, $isUnpaidInvoiceApproval, $totalAmount) {
            // Check if there's an existing transaction for this request
            $existingTransaction = \App\Models\FinancialTransaction::with('account')
                ->where('source_type', 'App\\Models\\RadiologyRequest')
                ->where('source_id', $radiologyRequest->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();
            
            // Store old values for reversal
            $oldAmountPaid = (float)($radiologyRequest->amount_paid ?? 0);
            
            // If updating payment and there's an existing transaction, reverse it first
            if ($existingTransaction && $oldAmountPaid > 0) {
                // Get the account from the existing transaction (might be different from current)
                $transactionAccount = $existingTransaction->account;
                if ($transactionAccount) {
                    // Reverse the old transaction from the account it was originally recorded in
                    $transactionAccount->refresh();
                    $transactionAccount->debit($oldAmountPaid);
                    $transactionAccount->save();
                }
                
                // Mark the old transaction as reversed
                $existingTransaction->update([
                    'notes' => ($existingTransaction->notes ?? '') . ' | Reversed: Payment updated on ' . now()->format('Y-m-d H:i:s'),
                ]);
            }
            
            // Prepare update data
            $updateData = [
                'payment_status' => $paymentStatus,
                'amount_paid' => $amountPaid,
                'discount' => $discount,
                'total_amount' => $newTotalAmount, // Update total amount after discount
                'payment_date' => in_array($paymentStatus, ['Paid', 'Partial']) ? now() : null,
                'payment_received_by' => in_array($paymentStatus, ['Paid', 'Partial']) ? $user->id : null,
            ];
            
            // Only set financial_account_id if account exists (not required for unpaid invoice approval)
            if ($account) {
                $updateData['financial_account_id'] = $account->id;
            }

            // CRITICAL: Set approval based on checkbox - APPROVAL WORKS FOR UNPAID INVOICES TOO
            if ($approveAfterPayment) {
                // Receptionist wants to approve immediately (can be unpaid invoice)
                // CRITICAL: Status MUST be 'Approved' (not Scheduled) to match requirements
                $updateData['approved'] = true; // Boolean field
                $updateData['approval_status'] = 'Approved'; // Keep enum for backward compatibility
                $updateData['approved_by'] = $user->id;
                $updateData['approved_at'] = now();
                $updateData['status'] = 'Approved'; // STATUS MUST BE 'Approved' per requirements
                
                // Create invoice if not exists (for unpaid invoices tracking)
                if (!$radiologyRequest->invoice_id) {
                    $invoiceService = app(\App\Services\InvoiceService::class);
                    // Use original total amount (before discount) for invoice
                    $invoiceTotalAmount = (float)($totalAmount ?? $radiologyRequest->total_amount ?? 0);
                    $invoiceDiscount = (float)($discount ?? 0);
                    $invoiceFinalAmount = max(0, $invoiceTotalAmount - $invoiceDiscount);
                    $invoiceAmountPaid = (float)($amountPaid ?? 0);
                    $invoiceRemainingBalance = max(0, $invoiceFinalAmount - $invoiceAmountPaid);
                    
                    $invoiceStatus = 'Pending';
                    if (in_array($paymentStatus, ['Paid'])) {
                        $invoiceStatus = 'Paid';
                    } elseif (in_array($paymentStatus, ['Partial'])) {
                        $invoiceStatus = 'Partially Paid';
                    }
                    
                    $invoice = \App\Models\Invoice::create([
                        'patient_id' => $radiologyRequest->patient_id,
                        'invoice_number' => $invoiceService->generateInvoiceNumber(),
                        'total_amount' => $invoiceTotalAmount,
                        'discount' => $invoiceDiscount,
                        'tax' => 0,
                        'final_amount' => $invoiceFinalAmount,
                        'amount_paid' => $invoiceAmountPaid,
                        'remaining_balance' => $invoiceRemainingBalance,
                        'status' => $invoiceStatus,
                        'due_date' => now()->addDays(30),
                        'notes' => 'Radiology Request #' . ($radiologyRequest->request_number ?? $radiologyRequest->id),
                    ]);
                    
                    // Load radiology test relationship if needed
                    if (!$radiologyRequest->relationLoaded('radiologyTest')) {
                        $radiologyRequest->load('radiologyTest');
                    }
                    
                    \App\Models\InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'item_type' => 'Service',
                        'item_name' => 'Radiology: ' . ($radiologyRequest->radiologyTest->test_name ?? $radiologyRequest->radiologyTest->name ?? 'Radiology Test'),
                        'quantity' => 1,
                        'unit_price' => $invoiceTotalAmount,
                        'total_price' => $invoiceTotalAmount,
                    ]);
                    
                    $updateData['invoice_id'] = $invoice->id;
                }
            } else {
                // Not approved yet
                $updateData['approved'] = false;
                $updateData['approval_status'] = 'Pending Approval';
                $updateData['status'] = RadiologyRequest::STATUS_PENDING_PAYMENT;
            }

            // Update the request in a single operation
            $radiologyRequest->update($updateData);
            
            // Record new financial transaction if payment was made (and account is selected)
            // CRITICAL: This MUST succeed or the entire transaction will rollback
            if ($amountPaid > 0 && $account) {
                // Refresh account to get latest balance (in case we reversed from a different account)
                $account->refresh();
                
                // Ensure account is valid and active
                if (!$account || $account->status !== 'active') {
                    throw new \Exception('Selected financial account is not active or does not exist.');
                }
                
                $transactionService = app(\App\Services\FinancialTransactionService::class);
                try {
                    $transactionService->recordIncome(
                        account: $account,
                        amount: $amountPaid,
                        sourceType: 'App\\Models\\RadiologyRequest',
                        sourceId: $radiologyRequest->id,
                        patientId: $radiologyRequest->patient_id,
                        doctorId: $radiologyRequest->doctor_id,
                        paymentMethod: $validated['payment_method'] ?? null,
                        description: "Radiology Request #{$radiologyRequest->id} Payment",
                        notes: trim(($validated['payment_notes'] ?? '') . ($existingTransaction ? ' (Updated)' : ''))
                    );
                } catch (\Exception $e) {
                    // If account update fails, rollback entire transaction
                    throw new \Exception('Failed to update financial account: ' . $e->getMessage());
                }
            }
            // If payment was removed (changed to Unpaid), we already reversed the old transaction above
            
            // Refresh the model to ensure latest data
            $radiologyRequest->refresh();
        });

        // Refresh to get latest status
        $radiologyRequest->refresh();
        
        $message = "Payment processed successfully. ";
        if ($approveAfterPayment) {
            // Request has been approved (works for unpaid invoices too)
            if (in_array($paymentStatus, ['Unpaid', 'Partial'])) {
                $message = "✅ Radiology request approved successfully. The request has been APPROVED for unpaid invoice and is now visible to the Radiologist. The invoice is tracked as patient debt.";
            } else {
                $message = "✅ Radiology request approved successfully. The request is now available for the Radiologist to process.";
            }
        } elseif (in_array($paymentStatus, ['Paid', 'Partial'])) {
            $message .= "The request status is now 'Pending Approval'. Receptionist/Admin can approve it to allow the Radiologist to process the request.";
        } else {
            $message .= "The request remains in the reception queue. You can approve it to send to Radiologist even without payment.";
        }

        // Redirect to show page so Admin/Accountant can approve immediately
        return redirect()->route('radiology.requests.show', $radiologyRequest)
            ->with('success', '✅ ' . $message);
    }

    /**
     * Display radiology request history (for Receptionist/Admin)
     */
    public function history(Request $request)
    {
        $user = Auth::user();
        
        // Only Receptionist and Admin can access
        if (!in_array($user->role, ['Receptionist', 'Admin'])) {
            abort(403, 'Access denied. Only Receptionist and Admin can view radiology request history.');
        }

        // Default to Paid payments only
        $defaultPaymentStatus = $request->input('payment_status', 'Paid');
        
        $query = RadiologyRequest::with(['patient', 'doctor', 'radiologyTest.department', 'receptionist', 'appointment', 'result'])
            ->where('payment_status', $defaultPaymentStatus);

        // Filters
        $filters = $request->only(['search', 'from_date', 'to_date', 'payment_status', 'status']);
        
        // Set default payment_status if not provided
        if (empty($filters['payment_status'])) {
            $filters['payment_status'] = 'Paid';
        }

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function($q) use ($searchTerm) {
                $q->where('request_number', 'like', "%{$searchTerm}%")
                  ->orWhereHas('patient', function($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%")
                        ->orWhere('phone', 'like', "%{$searchTerm}%");
                  })
                  ->orWhereHas('radiologyTest', function($q) use ($searchTerm) {
                      $q->where('test_name', 'like', "%{$searchTerm}%")
                        ->orWhere('name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('requested_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('requested_at', '<=', $filters['to_date']);
        }

        // Payment status filter - allow changing from default Paid
        if (!empty($filters['payment_status']) && $filters['payment_status'] !== 'Paid') {
            $query->where('payment_status', $filters['payment_status']);
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $radiologyRequests = $query->orderBy('requested_at', 'desc')
            ->paginate(20)->withQueryString();

        return view('radiology.requests.history', [
            'radiologyRequests' => $radiologyRequests,
            'filters' => $filters
        ]);
    }

    /**
     * Cancel a radiology request (Receptionist only)
     */
    public function cancel(Request $request, RadiologyRequest $radiologyRequest)
    {
        // Authorization: Only Receptionist can cancel
        if (!in_array(Auth::user()->role, ['Receptionist', 'Admin'])) {
            abort(403, 'Only Receptionists or Admins can cancel radiology requests.');
        }

        // Check if the request can be cancelled based on its status and payment
        if (!$radiologyRequest->canBeCancelled()) {
            return back()->with('error', 'This radiology request cannot be cancelled due to its current status or payment.');
        }

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:1000',
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $radiologyRequest->update([
                'status' => RadiologyRequest::STATUS_CANCELLED,
                'cancellation_reason' => $validated['cancellation_reason'],
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
            ]);

            // Log the status change (if StatusChangeLog model exists)
            if (class_exists(\App\Models\StatusChangeLog::class)) {
                \App\Models\StatusChangeLog::create([
                    'loggable_type' => RadiologyRequest::class,
                    'loggable_id' => $radiologyRequest->id,
                    'user_id' => Auth::id(),
                    'old_status' => $radiologyRequest->getOriginal('status'),
                    'new_status' => RadiologyRequest::STATUS_CANCELLED,
                    'reason' => 'Cancelled by Receptionist: ' . $validated['cancellation_reason'],
                ]);
            }

            \Illuminate\Support\Facades\DB::commit();
            return redirect()->route('radiology.requests.index')
                ->with('success', '✅ Radiology Request #' . $radiologyRequest->id . ' has been cancelled successfully.');

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return back()->with('error', 'Failed to cancel radiology request: ' . $e->getMessage());
        }
    }
}




