<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsManualJournalInvoices;
use App\Models\RadiologyRequest;
use App\Models\RadiologyTest;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Models\TransplantAppointment;
use App\Models\RadiologyEquipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDF; // barryvdh/laravel-dompdf
use App\Services\DoctorProfileService;

class RadiologyRequestController extends Controller
{
    use LoadsManualJournalInvoices;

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
        $query = RadiologyRequest::with(['patient', 'doctor', 'radiologyTest.department', 'radiologyTests.department', 'appointment', 'cancelledBy']);

        // Filter by role
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ($user->role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile($user);
            }
            $query->where('doctor_id', $user->doctor->id ?? 0);
        } elseif ($user->role === 'Radiologist') {
            // CRITICAL: Radiologist can see APPROVED requests (approved = true AND status = 'Approved')
            // OR requests with payment_status = Paid or Partial (regardless of approval)
            // Only show requests without results yet
            $query->where(function($q) {
                // Approved requests (approved = true AND status = 'Approved') - regardless of payment
                $q->where('approved', true)
                  ->where('status', 'Approved')
                  // OR Paid/Partial requests (regardless of approval)
                  ->orWhereIn('payment_status', ['Paid', 'Partial']);
            })
            ->whereDoesntHave('result'); // Only requests without results yet
        } elseif ($user->role === 'Receptionist') {
            // Receptionist sees Unpaid, Partial, Pending Payment requests
            // AND also shows Approved requests (approved = true)
            $query->where(function($q) {
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment'])
                  ->orWhere('approved', true); // Show approved requests
            });
        }

        // Filter by payment status (supports single value or array for multiple statuses)
        if ($request->has('payment_status')) {
            $paymentStatus = $request->payment_status;
            if (is_array($paymentStatus)) {
                $query->whereIn('payment_status', $paymentStatus);
            } else {
                $query->where('payment_status', $paymentStatus);
            }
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
                'radiologyTests.department', // Load multi-test relationship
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
                  })
                  ->orWhereHas('radiologyTests', function($q) use ($searchTerm) {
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
        $transplantAppointmentId = $request->get('transplant_appointment_id');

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

        $transplantAppointments = collect();
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            $user = auth()->user();
            $doctorProfile = app(DoctorProfileService::class)->ensureDoctorProfile($user);
            $doctorProfileId = (int) $doctorProfile->id;

            $transplantAppointments = TransplantAppointment::with(['patient'])
                ->where('transplant_doctor_id', $user->id)
                ->when($patientId, fn ($q) => $q->where('patient_id', $patientId))
                ->orderByDesc('appointment_date')
                ->get();

            $appointments = Appointment::with(['patient', 'doctor'])
                ->where('doctor_id', $doctorProfileId)
                ->when($patientId, fn ($q) => $q->where('patient_id', $patientId))
                ->orderByDesc('appointment_date')
                ->get();

            if ($transplantAppointmentId) {
                $tAppt = TransplantAppointment::with('patient')->find($transplantAppointmentId);
                if ($tAppt) {
                    if ((int) $tAppt->transplant_doctor_id !== (int) $user->id) {
                        abort(403, 'You can only use your own transplant appointments.');
                    }
                    $patientId = $patientId ?: $tAppt->patient_id;
                    if (! $transplantAppointments->contains('id', $tAppt->id)) {
                        $transplantAppointments->prepend($tAppt);
                    }
                }
            }

            if ($appointmentId) {
                $selectedAppointment = Appointment::with(['patient', 'doctor'])->find($appointmentId);
                if ($selectedAppointment) {
                    if ((int) $selectedAppointment->doctor_id !== $doctorProfileId) {
                        abort(403, 'You can only use your own appointments.');
                    }
                    $patientId = $patientId ?: $selectedAppointment->patient_id;
                    if (! $appointments->contains('id', $selectedAppointment->id)) {
                        $appointments->prepend($selectedAppointment);
                    }
                }
            }
        }

        return view('radiology.requests.create', [
            'patients' => $patients,
            'doctors' => $doctors,
            'tests' => $tests,
            'equipment' => $equipment,
            'appointments' => $appointments,
            'transplantAppointments' => $transplantAppointments,
            'selectedPatientId' => $patientId,
            'selectedAppointmentId' => $appointmentId,
            'selectedTransplantAppointmentId' => $transplantAppointmentId,
            'returnedLabResultId' => $request->get('returned_lab_result_id'),
            'returnedRadiologyResultId' => $request->get('returned_radiology_result_id'), // For new radiology requests from radiology results
            'doctorId' => $request->get('doctor_id'),
        ]);
    }

    /**
     * Store a newly created radiology request.
     */
    public function store(Request $request)
    {
        // Prevent duplicate submissions by checking for recent identical requests
        $user = Auth::user();
        if (($user->role ?? '') === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile($user);
        }
        $recentRequest = \App\Models\RadiologyRequest::where('patient_id', $request->patient_id)
            ->where('doctor_id', in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true) ? ($user->doctor->id ?? null) : null)
            ->where('receptionist_id', $user->role === 'Receptionist' ? $user->id : null)
            ->where('appointment_id', $request->appointment_id)
            ->when(($user->role ?? '') === 'transplant_hear_doctor', function ($q) use ($request) {
                $q->where('transplant_appointment_id', $request->input('transplant_appointment_id'));
            })
            ->where('created_at', '>=', now()->subSeconds(5)) // Check last 5 seconds
            ->first();
        
        if ($recentRequest) {
            return redirect()->route('radiology.requests.show', $recentRequest)
                ->with('info', 'Request already created. Redirecting to existing request.');
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'transplant_appointment_id' => 'nullable|exists:transplant_appointments,id',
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
            'returned_radiology_result_id' => 'nullable|exists:radiology_results,id',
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

        // Auto-fill based on role
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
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
        
        // For transplant doctor: if transplant_appointment_id is selected, force patient match and don't use normal appointment_id
        if (($user->role ?? '') === 'transplant_hear_doctor') {
            if (!empty($validated['transplant_appointment_id'])) {
                $tAppt = TransplantAppointment::with('patient')->find($validated['transplant_appointment_id']);
                if (!$tAppt) {
                    return back()->withErrors(['transplant_appointment_id' => 'Selected transplant appointment does not exist.'])->withInput();
                }
                if ((int)$tAppt->transplant_doctor_id !== (int)$user->id) {
                    abort(403, 'You can only use your own transplant appointments.');
                }
                $validated['patient_id'] = $tAppt->patient_id;
                $validated['appointment_id'] = null;
            } else {
                $validated['transplant_appointment_id'] = null;
            }
        } else {
            $validated['transplant_appointment_id'] = null;
        }

        // Validation: Ensure either appointment_id OR transplant_appointment_id OR receptionist_id OR doctor_id is set (not all null)
        $hasAppointment = !empty($validated['appointment_id']) || !empty($validated['transplant_appointment_id']);
        $hasReceptionist = !empty($validated['receptionist_id']);
        $hasDoctor = !empty($validated['doctor_id']);
        
        // Invalid if: no appointment AND no receptionist AND no doctor
        if (!$hasAppointment && !$hasReceptionist && !$hasDoctor) {
            return back()->withErrors(['patient_id' => 'Either appointment_id or receptionist_id must be set.'])->withInput();
        }

        // Handle returned_radiology_result_id if provided (for additional radiology requests)
        if ($request->filled('returned_radiology_result_id')) {
            $validated['returned_radiology_result_id'] = $request->get('returned_radiology_result_id');
        }
        // Handle returned_lab_result_id if provided (for radiology requests created from lab results)
        if ($request->filled('returned_lab_result_id') && \Illuminate\Support\Facades\Schema::hasColumn('radiology_requests', 'returned_lab_result_id')) {
            $validated['returned_lab_result_id'] = $request->get('returned_lab_result_id');
        }

        // Use database transaction to ensure atomicity - prevent duplicate creation
        DB::beginTransaction();
        try {
            // Double-check for duplicate within transaction
            $duplicateCheck = \App\Models\RadiologyRequest::where('patient_id', $validated['patient_id'])
                ->where(function($q) use ($user, $validated) {
                    if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
                        $q->where('doctor_id', $user->doctor->id ?? $validated['doctor_id'] ?? null);
                    } elseif ($user->role === 'Receptionist') {
                        $q->where('receptionist_id', $user->id);
                    }
                })
                ->where('appointment_id', ($user->role === 'Receptionist') ? null : ($validated['appointment_id'] ?? null))
                ->where('created_at', '>=', now()->subSeconds(3)) // Check last 3 seconds
                ->lockForUpdate() // Lock to prevent concurrent creation
                ->first();
            
            if ($duplicateCheck) {
                DB::rollBack();
                return redirect()->route('radiology.requests.show', $duplicateCheck)
                    ->with('info', 'Request already created. Redirecting to existing request.');
            }

            // Create radiology request
            // For Receptionist: appointment_id and doctor_id are FORCED to null
            $appointmentId = ($user->role === 'Receptionist') ? null : ($validated['appointment_id'] ?? null);
            $transplantAppointmentId = ($user->role === 'Receptionist') ? null : ($validated['transplant_appointment_id'] ?? null);
            $doctorId = ($user->role === 'Receptionist') ? null : ($validated['doctor_id'] ?? null);
            $receptionistId = ($user->role === 'Receptionist') ? $user->id : ($validated['receptionist_id'] ?? null);
            
            $radiologyData = [
                'patient_id' => $validated['patient_id'],
                'appointment_id' => $appointmentId,
                'transplant_appointment_id' => $transplantAppointmentId,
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
            ];

            // Add returned_lab_result_id if column exists
            if (\Illuminate\Support\Facades\Schema::hasColumn('radiology_requests', 'returned_lab_result_id')) {
                $radiologyData['returned_lab_result_id'] = $validated['returned_lab_result_id'] ?? null;
            }
            
            // Add returned_radiology_result_id if column exists
            if (\Illuminate\Support\Facades\Schema::hasColumn('radiology_requests', 'returned_radiology_result_id')) {
                $radiologyData['returned_radiology_result_id'] = $validated['returned_radiology_result_id'] ?? null;
            }

            $radiologyRequest = RadiologyRequest::create($radiologyData);

            // Attach all selected tests to the request (multi-test support)
            // Use sync instead of attach to ensure no duplicates
            $testPivotData = [];
            foreach ($selectedTests as $test) {
                $testPrice = $test->price ?? $test->standard_price ?? 0;
                $testPivotData[$test->id] = [
                    'test_price' => $testPrice,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            $radiologyRequest->radiologyTests()->sync($testPivotData);

            try {
                app(\App\Services\SalesDiscountAccountingService::class)->recognizeModelOnCreation(
                    $radiologyRequest,
                    (float) $totalAmount,
                    (float) $discount
                );
            } catch (\Throwable $e) {
                \Log::error('Radiology request revenue recognition failed: '.$e->getMessage(), [
                    'radiology_request_id' => $radiologyRequest->id,
                ]);
            }

            // Send notification to Receptionist when doctor creates request
            if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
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
            $followUpMessage = null;
            if (($validated['follow_up_days'] ?? null) && in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true)) {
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

            DB::commit();

            app(\App\Services\AppointmentStatusService::class)
                ->markInProgressFromConsultation($radiologyRequest->appointment_id);

            return redirect()->route('radiology.requests.show', $radiologyRequest)
                ->with('success', '✅ Radiology request created successfully with ' . count($selectedTestIds) . ' test(s)' . ($followUpMessage ?? '') . '!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to create radiology request: ' . $e->getMessage(), [
                'exception' => $e,
                'user_id' => $user->id,
                'patient_id' => $validated['patient_id'] ?? null,
            ]);
            return back()->with('error', 'Failed to create radiology request: ' . $e->getMessage())->withInput();
        }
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

        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Policy authorization (also enforces ownership for doctor roles)
        $this->authorize('view', $radiologyRequest);
        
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
            'result.images', // Load radiology images
            'cancelledBy',
            'financialTransactions.account', // Load payment history
            'financialAccount'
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
        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Policy authorization
        $this->authorize('update', $radiologyRequest);

        if (!in_array(auth()->user()->role, ['Receptionist', 'Admin', 'Doctor', 'transplant_hear_doctor'], true)) {
            abort(403, 'You do not have permission to edit radiology requests.');
        }

        // Doctor roles can only edit their own requests
        if (in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
            }
            $myDoctorId = optional(auth()->user()->doctor)->id;
            if ($radiologyRequest->doctor_id && $myDoctorId && (int)$radiologyRequest->doctor_id !== (int)$myDoctorId) {
                abort(403, 'You can only edit your own radiology requests.');
            }
        }

        if ($radiologyRequest->status === \App\Models\RadiologyRequest::STATUS_CANCELLED) {
            abort(403, 'Cannot edit cancelled radiology requests.');
        }

        if (in_array($radiologyRequest->payment_status, ['Paid', 'paid'], true)) {
            abort(403, 'Cannot edit radiology requests that have been paid.');
        }

        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::where('is_available', true)->orderBy('first_name')->get();
        $allTests = RadiologyTest::where('is_active', true)->with('department')->orderBy('name')->get();
        $equipment = RadiologyEquipment::where('status', 'Operational')->with('department')->get();
        
        // Get appointments for the patient
        $appointments = Appointment::where('patient_id', $radiologyRequest->patient_id)
            ->with(['patient', 'doctor'])
            ->orderBy('appointment_date', 'desc')
            ->get();

        $transplantAppointments = collect();
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            $transplantAppointments = \App\Models\TransplantAppointment::with(['patient'])
                ->where('transplant_doctor_id', auth()->id())
                ->where('patient_id', $radiologyRequest->patient_id)
                ->orderBy('appointment_date', 'desc')
                ->get();
        }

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
            'transplantAppointments' => $transplantAppointments,
            'selectedTestIds' => $selectedTestIds,
        ]);
    }

    /**
     * Update the specified radiology request.
     */
    public function update(Request $request, RadiologyRequest $radiologyRequest)
    {
        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Policy authorization
        $this->authorize('update', $radiologyRequest);

        if (!in_array(auth()->user()->role, ['Receptionist', 'Admin', 'Doctor', 'transplant_hear_doctor'], true)) {
            abort(403, 'You do not have permission to edit radiology requests.');
        }

        // Doctor roles can only update their own requests
        if (in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
            }
            $myDoctorId = optional(auth()->user()->doctor)->id;
            if ($radiologyRequest->doctor_id && $myDoctorId && (int)$radiologyRequest->doctor_id !== (int)$myDoctorId) {
                abort(403, 'You can only update your own radiology requests.');
            }
        }

        if ($radiologyRequest->status === \App\Models\RadiologyRequest::STATUS_CANCELLED) {
            abort(403, 'Cannot edit cancelled radiology requests.');
        }

        if (in_array($radiologyRequest->payment_status, ['Paid', 'paid'], true)) {
            abort(403, 'Cannot edit radiology requests that have been paid.');
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'transplant_appointment_id' => 'nullable|exists:transplant_appointments,id',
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

        // For transplant doctor: if transplant_appointment_id is selected, force patient match and don't use normal appointment_id
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            if (!empty($validated['transplant_appointment_id'])) {
                $tAppt = \App\Models\TransplantAppointment::with('patient')->find($validated['transplant_appointment_id']);
                if (!$tAppt) {
                    return back()->withErrors(['transplant_appointment_id' => 'Selected transplant appointment does not exist.'])->withInput();
                }
                if ((int)$tAppt->transplant_doctor_id !== (int)auth()->id()) {
                    abort(403, 'You can only use your own transplant appointments.');
                }
                $validated['patient_id'] = (int)$tAppt->patient_id;
                $validated['appointment_id'] = null;
            } else {
                $validated['transplant_appointment_id'] = null;
            }
        } else {
            $validated['transplant_appointment_id'] = null;
        }

        // If normal appointment selected, ensure it belongs to patient
        if (!empty($validated['appointment_id'])) {
            $appt = \App\Models\Appointment::find($validated['appointment_id']);
            if ($appt && (int)$appt->patient_id !== (int)$validated['patient_id']) {
                return back()
                    ->withErrors(['appointment_id' => 'Selected appointment does not belong to the selected patient.'])
                    ->withInput();
            }
        }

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
            'transplant_appointment_id' => $validated['transplant_appointment_id'] ?? null,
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

        // Handle follow-up update/create
        $followUpMessage = null;
        if (in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            $followUpService = app(\App\Services\FollowUpService::class);
            
            if ($validated['follow_up_days'] ?? null) {
                // Update or create follow-up
                $radiologyRequest->load('followUp');
                if ($radiologyRequest->followUp) {
                    // Update existing follow-up
                    $radiologyRequest->followUp->update([
                        'follow_up_days' => $validated['follow_up_days'],
                        'follow_up_instructions' => $validated['follow_up_instructions'] ?? null,
                        'follow_up_date' => $radiologyRequest->requested_at->copy()->addDays($validated['follow_up_days']),
                    ]);
                } else {
                    // Create new follow-up
                    $followUpService->createFollowUp(
                        action: $radiologyRequest,
                        patientId: $radiologyRequest->patient_id,
                        doctorId: $radiologyRequest->doctor_id,
                        followUpDays: $validated['follow_up_days'],
                        instructions: $validated['follow_up_instructions'] ?? null,
                        actionDate: $radiologyRequest->requested_at
                    );
                }
                $followUpDate = $radiologyRequest->requested_at->copy()->addDays($validated['follow_up_days'])->format('M d, Y');
                $followUpMessage = " Follow-up to review results set for {$followUpDate}.";
            } else {
                // Remove follow-up if days is empty
                $radiologyRequest->load('followUp');
                if ($radiologyRequest->followUp) {
                    $radiologyRequest->followUp->delete();
                }
            }
        }

        return redirect()->route('radiology.requests.show', $radiologyRequest)
            ->with('success', '✅ Radiology request updated successfully!' . ($followUpMessage ?? ''));
    }

    /**
     * Remove the specified radiology request.
     */
    public function destroy(RadiologyRequest $radiologyRequest, Request $request)
    {
        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Policy authorization
        $this->authorize('delete', $radiologyRequest);

        $radiologyRequest->delete();

        // Check if redirect_to is provided in the request
        $redirectTo = $request->input('redirect_to');
        if ($redirectTo) {
            return redirect($redirectTo)
                ->with('success', '✅ Radiology request deleted successfully!');
        }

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
        // Access control: Doctors (including transplant hair doctors) can view their own PDF
        $user = auth()->user();

        if (!in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            abort(403, 'Unauthorized access. Only Doctors can view this document.');
        }

        if ($user->role === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile($user);
        }

        // Ownership check
        if ((int)$radiologyRequest->doctor_id !== (int)(optional($user->doctor)->id)) {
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
        $user = auth()->user();

        // Doctors (including transplant hair doctors) can only view their own results
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ($user->role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile($user);
            }
            if ((int)$radiologyRequest->doctor_id !== (int)(optional($user->doctor)->id)) {
                abort(403, 'Unauthorized access. You can only view your own requests.');
            }
        } elseif (!in_array($user->role, ['Admin', 'Receptionist', 'Receptionalist', 'Accountant', 'Radiologist'], true)) {
            abort(403, 'Unauthorized access.');
        }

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

        $query = RadiologyRequest::with(['patient', 'doctor', 'radiologyTest.department', 'radiologyTests', 'receptionist', 'appointment', 'cancelledBy', 'journalEntry', 'serviceAccountingLinks.journalEntry'])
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
        
        // CRITICAL: Auto-fix records where balance is 0 but status is not "Paid"
        foreach ($radiologyRequests as $radiologyRequestItem) {
            $totalAmount = (float)($radiologyRequestItem->total_amount ?? 0);
            $discount = (float)($radiologyRequestItem->discount ?? 0);
            $amountPaid = (float)($radiologyRequestItem->amount_paid ?? 0);
            $amountAfterDiscount = max(0, $totalAmount - $discount);
            $balance = max(0, $amountAfterDiscount - $amountPaid);
            
            // If balance is 0 or very close to 0, but status is not "Paid", fix it
            if ($balance <= 0.01 && $amountPaid > 0 && $radiologyRequestItem->payment_status !== 'Paid') {
                $radiologyRequestItem->update([
                    'payment_status' => 'Paid',
                    'amount_paid' => $amountAfterDiscount, // Ensure exact amount
                ]);
            }
        }

        // Calculate statistics
        $today = \Carbon\Carbon::today();
        $thisMonth = \Carbon\Carbon::now()->startOfMonth();
        $thisYear = \Carbon\Carbon::now()->startOfYear();

        // Today's revenue - Include both Paid and Partial payments
        $todayRevenue = RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
            ->where(function($q) use ($today) {
                $q->whereDate('payment_date', $today)
                  ->orWhere(function($subQ) use ($today) {
                      $subQ->whereNull('payment_date')
                           ->whereIn('payment_status', ['Paid', 'Partial'])
                           ->whereDate('requested_at', $today);
                  });
            })
            ->sum('amount_paid');

        $todayCount = RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
            ->where(function($q) use ($today) {
                $q->whereDate('payment_date', $today)
                  ->orWhere(function($subQ) use ($today) {
                      $subQ->whereNull('payment_date')
                           ->whereIn('payment_status', ['Paid', 'Partial'])
                           ->whereDate('requested_at', $today);
                  });
            })
            ->count();

        // Monthly revenue - Include both Paid and Partial payments
        $monthRevenue = RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
            ->where(function($q) use ($thisMonth) {
                $q->where('payment_date', '>=', $thisMonth)
                  ->orWhere(function($subQ) use ($thisMonth) {
                      // If payment_date is null, use requested_at for paid/partial requests
                      $subQ->whereNull('payment_date')
                           ->whereIn('payment_status', ['Paid', 'Partial'])
                           ->where('requested_at', '>=', $thisMonth);
                  });
            })
            ->sum('amount_paid');

        $monthCount = RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
            ->where(function($q) use ($thisMonth) {
                $q->where('payment_date', '>=', $thisMonth)
                  ->orWhere(function($subQ) use ($thisMonth) {
                      $subQ->whereNull('payment_date')
                           ->whereIn('payment_status', ['Paid', 'Partial'])
                           ->where('requested_at', '>=', $thisMonth);
                  });
            })
            ->count();

        // Yearly revenue - Include both Paid and Partial payments
        $yearRevenue = RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
            ->where(function($q) use ($thisYear) {
                $q->where('payment_date', '>=', $thisYear)
                  ->orWhere(function($subQ) use ($thisYear) {
                      $subQ->whereNull('payment_date')
                           ->whereIn('payment_status', ['Paid', 'Partial'])
                           ->where('requested_at', '>=', $thisYear);
                  });
            })
            ->sum('amount_paid');

        $yearCount = RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
            ->where(function($q) use ($thisYear) {
                $q->where('payment_date', '>=', $thisYear)
                  ->orWhere(function($subQ) use ($thisYear) {
                      $subQ->whereNull('payment_date')
                           ->whereIn('payment_status', ['Paid', 'Partial'])
                           ->where('requested_at', '>=', $thisYear);
                  });
            })
            ->count();

        // Filtered revenue - Include both Paid and Partial payments
        $filteredRevenue = $radiologyRequests->sum(function($request) {
            return in_array($request->payment_status, ['Paid', 'Partial']) ? ($request->amount_paid ?? 0) : 0;
        });

        $filteredCount = $radiologyRequests->whereIn('payment_status', ['Paid', 'Partial'])->count();

        // Pending payments - Calculate based on balance after discount
        $pendingCount = RadiologyRequest::whereIn('payment_status', ['Unpaid', 'Pending Payment', 'Partial'])->count();
        $pendingAmount = RadiologyRequest::whereIn('payment_status', ['Unpaid', 'Pending Payment', 'Partial'])
            ->get()
            ->sum(function($request) {
                $totalAmount = (float)($request->total_amount ?? 0);
                $discount = (float)($request->discount ?? 0);
                $amountPaid = (float)($request->amount_paid ?? 0);
                $amountAfterDiscount = max(0, $totalAmount - $discount);
                return max(0, $amountAfterDiscount - $amountPaid); // Return balance
            });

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

        $manualJournalInvoices = $this->manualJournalInvoices($request, 'Radiology');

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
            'pendingAmount',
            'manualJournalInvoices'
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

        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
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

        // CRITICAL: Calculate payment amounts - MATCHING LAB REQUEST LOGIC
        // Total amount MUST remain the original sum of all selected tests
        $totalAmount = (float)($radiologyRequest->total_amount ?? 0);
        $discount = (float)($validated['discount'] ?? 0);
        $amountAfterDiscount = max(0, $totalAmount - $discount);
        
        // CRITICAL: Form sends NEW payment amount (incremental), NOT total
        // This is the amount being paid in THIS transaction
        $newPaymentAmount = (float)$validated['amount_paid'];
        $existingAmountPaid = (float)($radiologyRequest->amount_paid ?? 0);
        
        // CRITICAL: Calculate remaining balance BEFORE adding new payment
        $remainingBeforePayment = max(0, $amountAfterDiscount - $existingAmountPaid);
        
        // Validate: New payment cannot exceed remaining balance
        if ($newPaymentAmount > $remainingBeforePayment + 0.01) {
            return back()->withErrors([
                'amount_paid' => 'Payment amount ($' . number_format($newPaymentAmount, 2) . ') cannot exceed the remaining balance after discount ($' . number_format($remainingBeforePayment, 2) . ').'
            ])->withInput();
        }
        
        // CRITICAL: Payments MUST be cumulative - add new payment to existing
        $newTotalPaid = $existingAmountPaid + $newPaymentAmount;
        
        // Calculate remaining balance AFTER adding new payment
        $remainingBalance = max(0, $amountAfterDiscount - $newTotalPaid);
        
        // CRITICAL: Determine payment status based on remaining balance
        if ($remainingBalance <= 0.01 && $newTotalPaid > 0) {
            // Fully paid (with small tolerance for rounding)
            $paymentStatus = 'Paid';
            $newTotalPaid = $amountAfterDiscount; // Set to exact amount after discount
            $remainingBalance = 0;
        } elseif ($newTotalPaid > 0 && $newTotalPaid < $amountAfterDiscount - 0.01) {
            // Partially paid
            $paymentStatus = 'Partial';
        } else {
            // Unpaid
            $paymentStatus = 'Unpaid';
            $newTotalPaid = 0;
            $remainingBalance = $amountAfterDiscount;
        }
        
        // CRITICAL: Keep original total_amount - NEVER change it
        // The total_amount remains the original sum of all tests ($35)
        // Discount is stored separately and reduces the effective total

        // Get financial account - only required if payment is being made (not for unpaid invoice approval)
        $account = null;
        if (!empty($validated['financial_account_id'])) {
            $account = \App\Models\FinancialAccount::where('id', $validated['financial_account_id'])
                ->where('status', 'active')
                ->firstOrFail();
        } elseif ($newPaymentAmount > 0 && !$isUnpaidInvoiceApproval) {
            // If payment is being made but no account selected, this is an error (unless it's unpaid invoice approval)
            return back()->withErrors(['financial_account_id' => 'Account selection is required when processing payment.'])->withInput();
        }
        
        // CRITICAL: Use DB transaction to ensure atomicity
        \DB::transaction(function() use ($radiologyRequest, $paymentStatus, $newTotalPaid, $newPaymentAmount, $discount, $totalAmount, $user, $account, $validated, $approveAfterPayment, $isUnpaidInvoiceApproval, $amountAfterDiscount, $remainingBalance, $remainingBeforePayment) {
            
            // Prepare update data for Radiology Request
            $updateData = [
                'payment_status' => $paymentStatus,
                'amount_paid' => $newTotalPaid, // CRITICAL: Cumulative total paid (existing + new)
                'discount' => $discount, // Discount amount stored separately
                'total_amount' => $totalAmount, // CRITICAL: Keep original total amount (NEVER change)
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
                    $invoiceAmountPaid = (float)($newTotalPaid ?? 0);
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

            // Update the Radiology Request record
            $radiologyRequest->update($updateData);
            
            // Revenue recognition (gross) and Sales Discount (contra-revenue)
            $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
            $salesDiscountService->recordRevenueRecognitionIfMissing(
                sourceType: \App\Models\RadiologyRequest::class,
                sourceId: $radiologyRequest->id,
                grossAmount: $totalAmount,
                discountAmount: $discount,
                transactionDate: $radiologyRequest->created_at ?? now(),
                description: "Radiology Request #{$radiologyRequest->id} Revenue"
            );

            // Record payment receipt (Cash/AR)
            if ($newPaymentAmount > 0 && $account) {
                if (!$account || $account->status !== 'active') {
                    throw new \Exception('Selected financial account is not active or does not exist.');
                }

                $transactionAmount = min($newPaymentAmount, $remainingBeforePayment);
                if ($transactionAmount > 0) {
                    $salesDiscountService->recordPaymentReceipt(
                        cashAccount: $account,
                        sourceType: \App\Models\RadiologyRequest::class,
                        sourceId: $radiologyRequest->id,
                        amount: $transactionAmount,
                        transactionDate: now(),
                        description: "Radiology Request #{$radiologyRequest->id} Payment"
                    );
                }
            }
            
            // Refresh the model to ensure latest data
            $radiologyRequest->refresh();
        });

        // Refresh to get latest status
        $radiologyRequest->refresh();

        app(\App\Services\AppointmentStatusService::class)
            ->tryMarkCompletedFromConsultation($radiologyRequest->appointment_id);
        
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
        
        $query = RadiologyRequest::with(['patient', 'doctor', 'radiologyTest.department', 'radiologyTests.department', 'receptionist', 'appointment', 'result', 'financialAccount'])
            ->where('payment_status', $defaultPaymentStatus);

        // Filters
        $filters = $request->only(['search', 'from_date', 'to_date', 'payment_status', 'status', 'doctor_id', 'receptionist_id', 'created_by']);
        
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
                  })
                  ->orWhereHas('radiologyTests', function($q) use ($searchTerm) {
                      $q->where('test_name', 'like', "%{$searchTerm}%")
                        ->orWhere('name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Filter by created by (Doctor or Receptionist)
        if (!empty($filters['created_by'])) {
            if ($filters['created_by'] === 'doctor') {
                $query->whereNotNull('doctor_id');
                // If specific doctor_id is provided, filter by it
                if (!empty($filters['doctor_id'])) {
                    $query->where('doctor_id', $filters['doctor_id']);
                }
            } elseif ($filters['created_by'] === 'receptionist') {
                $query->whereNotNull('receptionist_id');
                // If specific receptionist_id is provided, filter by it
                if (!empty($filters['receptionist_id'])) {
                    $query->where('receptionist_id', $filters['receptionist_id']);
                }
            }
        } elseif (!empty($filters['doctor_id'])) {
            // Backward compatibility - direct doctor filter
            $query->where('doctor_id', $filters['doctor_id']);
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

        // Get all doctors for filter dropdown
        $doctors = \App\Models\Doctor::orderBy('first_name')->orderBy('last_name')->get();
        
        // Get all receptionists for filter dropdown
        $receptionists = \App\Models\User::where('role', 'Receptionist')
            ->orWhere('role', 'receptionist')
            ->orderBy('name')
            ->get();
        
        // Get filtered count
        $filteredCount = $radiologyRequests->total();

        return view('radiology.requests.history', [
            'radiologyRequests' => $radiologyRequests,
            'filters' => $filters,
            'doctors' => $doctors,
            'receptionists' => $receptionists,
            'filteredCount' => $filteredCount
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

        // CRITICAL: Use ServiceCancellationAccountingService to handle all accounting reversals
        // This ensures cancelled services are removed from debts, receivables, and reports
        // The service handles the transaction internally
        try {
            $cancellationService = new \App\Services\ServiceCancellationAccountingService();
            $cancellationService->handleRadiologyRequestCancellation(
                $radiologyRequest,
                $validated['cancellation_reason'],
                Auth::id()
            );

            // Log the status change (if StatusChangeLog model exists)
            // Note: Status already updated by cancellation service
            if (class_exists(\App\Models\StatusChangeLog::class)) {
                \App\Models\StatusChangeLog::create([
                    'loggable_type' => RadiologyRequest::class,
                    'loggable_id' => $radiologyRequest->id,
                    'user_id' => Auth::id(),
                    'old_status' => $radiologyRequest->getOriginal('status') ?? 'Active',
                    'new_status' => RadiologyRequest::STATUS_CANCELLED,
                    'reason' => 'Cancelled by Receptionist: ' . $validated['cancellation_reason'],
                ]);
            }

            return redirect()->route('radiology.requests.index')
                ->with('success', '✅ Radiology Request #' . $radiologyRequest->id . ' has been cancelled successfully.');

        } catch (\Exception $e) {
            return back()->with('error', 'Failed to cancel radiology request: ' . $e->getMessage());
        }
    }

    /**
     * Approve a radiology request
     * Allows Receptionist to approve requests for Radiologist to process
     */
    public function approve(Request $request, RadiologyRequest $radiologyRequest)
    {
        // Only Receptionist and Admin can approve
        if (!in_array(auth()->user()->role, ['Receptionist', 'Admin'])) {
            abort(403, 'Only Receptionists and Admins can approve radiology requests.');
        }

        // Check if already approved
        if ($radiologyRequest->approved) {
            return redirect()->back()
                ->with('info', 'This radiology request is already approved.');
        }

        // Validate that request can be approved
        // Can approve if status is Requested or Pending Payment
        if (!in_array($radiologyRequest->status, [RadiologyRequest::STATUS_REQUESTED, RadiologyRequest::STATUS_PENDING_PAYMENT])) {
            return redirect()->back()
                ->with('error', 'This radiology request cannot be approved in its current status.');
        }

        // Update the request to approved
        $radiologyRequest->update([
            'approved' => true,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'status' => RadiologyRequest::STATUS_APPROVED,
            'approval_notes' => $request->input('approval_notes', 'Approved by ' . auth()->user()->name . ' on ' . now()->format('Y-m-d H:i:s')),
        ]);

        app(\App\Services\AppointmentStatusService::class)
            ->tryMarkCompletedFromConsultation($radiologyRequest->appointment_id);

        // Log the approval
        \Log::info('Radiology Request Approved', [
            'radiology_request_id' => $radiologyRequest->id,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->back()
            ->with('success', 'Radiology request has been approved and is now available for Radiologist to process.');
    }

    /**
     * Serve radiology image file (works even without storage symlink)
     */
    public function serveImage($radiologyImage)
    {
        $image = \App\Models\RadiologyImage::findOrFail($radiologyImage);
        
        // Check if file exists
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($image->image_path)) {
            abort(404, 'Image file not found.');
        }
        
        // Get file path
        $filePath = \Illuminate\Support\Facades\Storage::disk('public')->path($image->image_path);
        
        // Determine content type
        $contentType = $image->file_type ?? mime_content_type($filePath);
        
        // Return file response
        return response()->file($filePath, [
            'Content-Type' => $contentType,
        ]);
    }
}




