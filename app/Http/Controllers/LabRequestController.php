<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsManualJournalInvoices;
use App\Models\LabRequest;
use App\Models\LabTestManagement;
use App\Models\Patient;
use App\Models\LabResult;
use App\Models\StatusChangeLog;
use App\Models\TransplantAppointment;
use App\Events\LabRequestCreated;
use App\Events\LabRequestPaid;
use App\Events\LabResultUploaded;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\DoctorProfileService;

class LabRequestController extends Controller
{
    use LoadsManualJournalInvoices;

    public function __construct()
    {
        $this->middleware('can:lab_request.update_status')->only('updateStatus');
        
        // Block HR_Manager from accessing lab requests
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user && $user->role === 'HR_Manager') {
                abort(403, 'Access denied. HR Managers do not have permission to access lab requests.');
            }
            return $next($request);
        });
    }

    /**
     * Display lab requests based on user role
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        
        // Explicitly block HR_Manager
        if ($user->role === 'HR_Manager') {
            abort(403, 'Access denied. HR Managers do not have permission to access lab requests.');
        }
        
        $query = LabRequest::query();

        $normalizedPaymentStatusExpr = "LOWER(TRIM(payment_status))";

        // Role-based filtering
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            $user->loadMissing('doctor');
            $doctorId = $user->doctor?->id;
            if (! $doctorId && $user->role === 'transplant_hear_doctor') {
                $doctorId = app(DoctorProfileService::class)->ensureDoctorProfile($user)->id;
            }
            if ($doctorId) {
                $query->where('doctor_id', $doctorId);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif (in_array($user->role, ['Lab Technician', 'Lab_Technician'], true)) {
            // Lab Technicians can see Paid, Partial, and Unpaid Allowed requests
            // BUT only those where lab results have NOT been submitted yet
            $query->whereIn(DB::raw($normalizedPaymentStatusExpr), ['paid', 'partial', 'unpaid allowed'])
                  ->where(function($q) {
                      // Exclude requests where results have been processed
                      $q->where(function($subQ) {
                          $subQ->where('lab_status', '!=', 'processed')
                               ->orWhereNull('lab_status');
                      });
                  })
                  ->whereDoesntHave('labResults'); // Exclude requests with lab results entered
        } elseif (in_array($user->role, ['Receptionist', 'Admin'], true)) {
            // Receptionist and Admin: Show Unpaid, Partial, Unpaid Allowed, Pending Payment
            // AND also show Approved requests (approval_status = 'Approved')
            $query->where(function($q) {
                $q->whereIn(DB::raw("LOWER(TRIM(payment_status))"), ['unpaid', 'partial', 'unpaid allowed', 'pending payment'])
                  ->orWhere('approval_status', 'Approved');
            });
        }

        // Filters - Enhanced search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                // Search patient name, phone, email
                $q->whereHas('patient', function($patientQuery) use ($search) {
                    $patientQuery->where('first_name', 'like', "%{$search}%")
                                 ->orWhere('last_name', 'like', "%{$search}%")
                                 ->orWhere('phone', 'like', "%{$search}%")
                                 ->orWhere('email', 'like', "%{$search}%");
                })
                // Search doctor name
                ->orWhereHas('doctor', function($doctorQuery) use ($search) {
                    $doctorQuery->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                })
                // Search receptionist name
                ->orWhereHas('receptionist', function($receptionistQuery) use ($search) {
                    $receptionistQuery->where('name', 'like', "%{$search}%");
                })
                // Search test names via testDetails relationship
                ->orWhereHas('testDetails', function($testQuery) use ($search) {
                    $testQuery->where('test_name', 'like', "%{$search}%");
                })
                // Search custom test name
                ->orWhere('custom_test_name', 'like', "%{$search}%")
                // Search request ID
                ->orWhere('id', 'like', "%{$search}%");
            });
        }

        // Status filter – strict: show ONLY the selected status
        // This avoids impossible combinations like "Cancelled" with non‑cancelled rows
        if ($request->filled('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        // Payment status filter
        // Filter by payment status (supports single value or array for multiple statuses)
        if ($request->filled('payment_status') && $request->payment_status !== '') {
            $paymentStatus = $request->payment_status;
            if (is_array($paymentStatus)) {
                $normalizedStatuses = collect($paymentStatus)
                    ->map(fn ($s) => strtolower(trim((string) $s)))
                    ->filter()
                    ->values()
                    ->all();
                if (!empty($normalizedStatuses)) {
                    $query->whereIn(DB::raw($normalizedPaymentStatusExpr), $normalizedStatuses);
                }
            } else {
                $query->where(DB::raw($normalizedPaymentStatusExpr), strtolower(trim((string) $paymentStatus)));
            }
        }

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
        // Business Logic: Doctor-created requests have doctor_id NOT NULL and receptionist_id IS NULL
        // Receptionist-created requests have receptionist_id NOT NULL and doctor_id IS NULL
        if ($request->filled('created_by')) {
            if ($request->created_by === 'doctor') {
                // Show doctor-created requests (be tolerant of legacy rows where receptionist_id may also exist)
                $query->whereNotNull('doctor_id');
                // If specific doctor_id is provided, filter by it
                if ($request->filled('doctor_id')) {
                    $query->where('doctor_id', $request->doctor_id);
                }
            } elseif ($request->created_by === 'receptionist') {
                // Show receptionist-created requests (be tolerant of legacy rows where doctor_id may also exist)
                $query->whereNotNull('receptionist_id');
                // If specific receptionist_id is provided, filter by it
                if ($request->filled('receptionist_id')) {
                    $query->where('receptionist_id', $request->receptionist_id);
                }
            }
        }

        $query->with([
            'patient:id,first_name,last_name,phone,email',
            'doctor:id,first_name,last_name,specialization',
            'receptionist:id,name',
            'cancelledBy:id,name',
            'journalEntry:id,entry_number',
            'serviceAccountingLinks' => fn ($q) => $q->select('id', 'source_type', 'source_id', 'link_type', 'journal_entry_id', 'accounting_transaction_id')
                ->with(['journalEntry:id,entry_number']),
        ]);

        $requests = $query->orderByDesc('requested_at')->paginate(15)->appends($request->query());
        $this->preloadLabRequestTests($requests);

        $filters = $request->only(['search', 'status', 'payment_status', 'from_date', 'to_date', 'source', 'created_by', 'doctor_id', 'receptionist_id']);
        // Standardized status options
        $statusOptions = [
            LabRequest::STATUS_SCHEDULED => 'Scheduled',
            LabRequest::STATUS_PENDING_PAYMENT => 'Pending Payment',
            LabRequest::STATUS_IN_PROGRESS => 'In Progress',
            LabRequest::STATUS_COMPLETED => 'Completed',
            LabRequest::STATUS_CANCELLED => 'Cancelled',
        ];

        $doctors = Cache::remember('lab_requests.filter_doctors', 300, fn () => \App\Models\Doctor::query()
            ->select('id', 'first_name', 'last_name')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get());

        $receptionists = Cache::remember('lab_requests.filter_receptionists', 300, fn () => \App\Models\User::query()
            ->select('id', 'name')
            ->whereIn('role', ['Receptionist', 'receptionist'])
            ->orderBy('name')
            ->get());

        $manualJournalInvoices = collect();
        if (in_array($user->role, ['Receptionist', 'Admin', 'Accountant'], true)) {
            $invoiceFilters = app(\App\Services\ManualJournalInvoiceService::class)->filtersFromRequest($request);
            $cacheKey = 'lab_requests.manual_journal_invoices.' . md5(json_encode($invoiceFilters));
            $manualJournalInvoices = Cache::remember($cacheKey, 120, fn () => $this->manualJournalInvoices($request, 'Lab'));
        }

        return view('lab-requests.index', compact('requests', 'filters', 'statusOptions', 'doctors', 'receptionists', 'manualJournalInvoices'));
    }

    /**
     * Batch-load lab test names for paginated requests (avoids N+1 via tests accessor).
     */
    protected function preloadLabRequestTests($requests): void
    {
        $items = $requests instanceof \Illuminate\Pagination\AbstractPaginator
            ? $requests->items()
            : (is_iterable($requests) ? iterator_to_array($requests) : []);

        if ($items === []) {
            return;
        }

        $testIds = collect($items)
            ->flatMap(fn (LabRequest $request) => is_array($request->selected_tests) ? $request->selected_tests : [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        $testsById = $testIds->isEmpty()
            ? collect()
            : LabTestManagement::query()
                ->select('id', 'test_name', 'price')
                ->whereIn('id', $testIds)
                ->get()
                ->keyBy('id');

        foreach ($items as $request) {
            $ids = is_array($request->selected_tests) ? $request->selected_tests : [];
            $tests = collect($ids)
                ->map(fn ($id) => $testsById->get((int) $id))
                ->filter()
                ->values();

            if ($tests->isEmpty() && $request->custom_test_name) {
                $tests = collect([
                    (object) [
                        'test_name' => $request->custom_test_name,
                        'price' => $request->total_amount,
                    ],
                ]);
            }

            $request->setPreloadedTests($tests);
        }
    }

    /**
     * Show form for doctor to create lab request
     */
    public function create(Request $request)
    {
        $user = auth()->user();

        if (!$user->can('lab.requests.create')) {
            abort(403, 'You do not have permission to create lab requests.');
        }

        if (($user->role ?? '') === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile($user);
        }

        $patients = Patient::orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name']);

        $tests = LabTestManagement::active()
            ->orderBy('category')
            ->orderBy('test_name')
            ->get()
            ->groupBy('category');

        $doctors = \App\Models\Doctor::orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'specialization']);
        
        $appointments = collect();
        $transplantAppointments = collect();

        // Get appointment_id from URL parameter FIRST (normal appointments)
        $appointmentIdFromUrl = $request->get('appointment_id');

        // Get transplant_appointment_id from URL parameter (transplant appointments)
        $transplantAppointmentIdFromUrl = $request->get('transplant_appointment_id');

        if (($user->role ?? '') === 'transplant_hear_doctor') {
            $doctorProfile = app(DoctorProfileService::class)->ensureDoctorProfile($user);
            $doctorProfileId = (int) $doctorProfile->id;

            // Transplant doctors: reception bookings + transplant appointments
            $transplantAppointments = TransplantAppointment::with(['patient'])
                ->where('transplant_doctor_id', $user->id)
                ->orderBy('appointment_date', 'desc')
                ->get();

            $appointments = \App\Models\Appointment::with(['patient', 'doctor'])
                ->where('doctor_id', $doctorProfileId)
                ->orderBy('appointment_date', 'desc')
                ->get();

            if ($transplantAppointmentIdFromUrl) {
                $selectedTransplantAppointment = TransplantAppointment::with(['patient'])->find($transplantAppointmentIdFromUrl);
                if ($selectedTransplantAppointment) {
                    if ((int) $selectedTransplantAppointment->transplant_doctor_id !== (int) $user->id) {
                        abort(403, 'You can only use your own transplant appointments.');
                    }

                    // Auto-fill patient_id from transplant appointment if not already set
                    if (! $request->get('patient_id')) {
                        $request->merge(['patient_id' => $selectedTransplantAppointment->patient_id]);
                    }

                    if (! $transplantAppointments->contains('id', $selectedTransplantAppointment->id)) {
                        $transplantAppointments->prepend($selectedTransplantAppointment);
                    }
                }
            }

            if ($appointmentIdFromUrl) {
                $selectedAppointment = \App\Models\Appointment::with(['patient', 'doctor'])->find($appointmentIdFromUrl);
                if ($selectedAppointment) {
                    if ((int) $selectedAppointment->doctor_id !== $doctorProfileId) {
                        abort(403, 'You can only use your own appointments.');
                    }

                    if (! $request->get('patient_id')) {
                        $request->merge(['patient_id' => $selectedAppointment->patient_id]);
                    }

                    if (! $appointments->contains('id', $selectedAppointment->id)) {
                        $appointments->prepend($selectedAppointment);
                    }
                }
            }
        } else {
            // Non-transplant flows: keep existing appointment list
            $appointments = \App\Models\Appointment::with(['patient', 'doctor'])
                ->where('status', 'Scheduled')
                ->orderBy('appointment_date', 'desc')
                ->get();

            // If appointment_id is in URL, load the appointment and add it to the list if not already there
            if ($appointmentIdFromUrl) {
                $selectedAppointment = \App\Models\Appointment::with(['patient', 'doctor'])->find($appointmentIdFromUrl);
                if ($selectedAppointment) {
                    // Auto-fill patient_id from appointment if not already set
                    if (!$request->get('patient_id')) {
                        $request->merge(['patient_id' => $selectedAppointment->patient_id]);
                    }

                    // Add the appointment to the list if it's not already there (e.g., if status is not "Scheduled")
                    if (!$appointments->contains('id', $selectedAppointment->id)) {
                        $appointments->prepend($selectedAppointment);
                    }
                }
            }
        }
        
        $prefill = [
            'patient_id' => $request->get('patient_id'),
            'appointment_id' => $appointmentIdFromUrl,
            'transplant_appointment_id' => $transplantAppointmentIdFromUrl,
            'returned_lab_result_id' => $request->get('returned_lab_result_id'),
            'returned_radiology_result_id' => $request->get('returned_radiology_result_id'), // For lab requests from radiology results
        ];

        return view('lab-requests.create', [
            'patients' => $patients,
            'tests' => $tests,
            'doctors' => $doctors,
            'appointments' => $appointments,
            'transplantAppointments' => $transplantAppointments,
            'prefill' => $prefill,
            'userRole' => $user->role,
        ]);
    }

    /**
     * Store lab request
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        if (!$user->can('lab.requests.create')) {
            abort(403);
        }

        $role = $user->role;
        $isDoctor = in_array($role, ['Doctor', 'transplant_hear_doctor'], true);
        $isReceptionist = $role === 'Receptionist';

        $rules = [
            // Doctors (including transplant hair doctors) can create WITH or WITHOUT appointment
            'appointment_id' => 'nullable|exists:appointments,id',
            'transplant_appointment_id' => 'nullable|exists:transplant_appointments,id',
            'patient_id' => 'required|exists:patients,id',
            'returned_lab_result_id' => 'nullable|exists:lab_requests,id',
            'returned_radiology_result_id' => 'nullable|exists:radiology_results,id', // For lab requests from radiology results
            'selected_tests' => 'nullable|array',
            'selected_tests.*' => 'exists:lab_tests_management,id',
            'custom_test_name' => 'nullable|string|max:255',
            'total_amount' => 'nullable|numeric|min:0',
            'doctor_notes' => 'nullable|string',
            'request_description' => 'nullable|string|max:1000',
            'doctor_id' => 'nullable|exists:doctors,id',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ];

        if ($isReceptionist) {
            $rules['mark_paid'] = 'nullable|boolean';
            $rules['paid_amount'] = 'nullable|numeric|min:0';
            $rules['payment_method'] = 'nullable|string|max:100';
            $rules['payment_notes'] = 'nullable|string|max:500';
        }

        $validated = $request->validate($rules);
        if (!isset($validated['returned_lab_result_id']) && $request->filled('returned_lab_result_id')) {
            $validated['returned_lab_result_id'] = $request->get('returned_lab_result_id');
        }
        // Handle returned_radiology_result_id (MANDATORY when coming from radiology result)
        if ($request->filled('returned_radiology_result_id')) {
            $validated['returned_radiology_result_id'] = $request->get('returned_radiology_result_id');
            // Validate that the radiology result exists
            $radiologyResult = \App\Models\RadiologyResult::find($validated['returned_radiology_result_id']);
            if (!$radiologyResult) {
                return back()->withErrors(['returned_radiology_result_id' => 'Invalid radiology result ID.'])->withInput();
            }
        }

        // CRITICAL FIX: Laravel validation with 'nullable' removes empty strings from $validated
        // We need to manually add appointment_id back if it exists in the request
        $rawAppointmentId = $request->input('appointment_id');
        $rawTransplantAppointmentId = $request->input('transplant_appointment_id');
        
        // Debug: Log what we're working with BEFORE processing
        \Log::info('LabRequest Store - appointment_id handling BEFORE', [
            'raw_input' => $rawAppointmentId,
            'raw_input_type' => gettype($rawAppointmentId),
            'has_in_request' => $request->has('appointment_id'),
            'all_request_data' => $request->all(),
        ]);
        
        if ($rawAppointmentId !== null && $rawAppointmentId !== '' && $rawAppointmentId !== '0') {
            // Valid appointment_id was provided - convert to integer
            $validated['appointment_id'] = (int) $rawAppointmentId;
            
            // Verify the appointment exists
            $appointment = \App\Models\Appointment::find($validated['appointment_id']);
            if (!$appointment) {
                \Log::warning('LabRequest Store - Appointment not found', ['appointment_id' => $validated['appointment_id']]);
                return back()->withErrors(['appointment_id' => 'Selected appointment does not exist.'])->withInput();
            }
        } else {
            // Empty string or not provided means "-- No Appointment --" was selected
            $validated['appointment_id'] = null;
        }

        // Transplant appointment handling (only for transplant hair doctors)
        if (($role ?? '') === 'transplant_hear_doctor') {
            if ($rawTransplantAppointmentId !== null && $rawTransplantAppointmentId !== '' && $rawTransplantAppointmentId !== '0') {
                $validated['transplant_appointment_id'] = (int) $rawTransplantAppointmentId;
                $tAppt = TransplantAppointment::with('patient')->find($validated['transplant_appointment_id']);
                if (!$tAppt) {
                    return back()->withErrors(['transplant_appointment_id' => 'Selected transplant appointment does not exist.'])->withInput();
                }
                if ((int)$tAppt->transplant_doctor_id !== (int)$user->id) {
                    abort(403, 'You can only use your own transplant appointments.');
                }

                // If a transplant appointment is selected, force patient match and keep normal appointment_id null
                $validated['patient_id'] = $tAppt->patient_id;
                $validated['appointment_id'] = null;
            } else {
                $validated['transplant_appointment_id'] = null;
            }

            // Safety: do not allow mixing both appointment types
            if (!empty($validated['appointment_id']) && !empty($validated['transplant_appointment_id'])) {
                return back()->withErrors(['appointment_id' => 'Select either a normal appointment or a transplant appointment (not both).'])->withInput();
            }
        } else {
            // Non-transplant roles must not submit transplant_appointment_id
            $validated['transplant_appointment_id'] = null;
        }

        // Debug: Log what we're working with AFTER processing
        \Log::info('LabRequest Store - appointment_id handling AFTER', [
            'raw_input' => $rawAppointmentId,
            'validated_value' => $validated['appointment_id'] ?? 'NOT SET',
            'validated_type' => isset($validated['appointment_id']) ? gettype($validated['appointment_id']) : 'not set',
        ]);

        $hasSelectedTests = !empty($validated['selected_tests']);
        $hasCustomTest = !empty($validated['custom_test_name']);

        // Allow both predefined tests and custom test name
        if (!$hasSelectedTests && !$hasCustomTest) {
            return back()
                ->withErrors(['selected_tests' => 'Select at least one predefined test or provide a custom test name.'])
                ->withInput();
        }

        $selectedTestIds = $hasSelectedTests ? $validated['selected_tests'] : [];
        $marksPaid = $isReceptionist && $request->boolean('mark_paid');

        // Business Logic: Only one of doctor_id or receptionist_id should be filled
        // When doctor creates: doctor_id filled, receptionist_id = NULL
        // When receptionist creates: receptionist_id filled, doctor_id = NULL
        $doctorId = null;
        $receptionistId = null;
        
        if ($isDoctor) {
            // Ensure transplant hair doctors have a linked Doctor profile
            if ($role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile($user);
            }
            // When doctor creates: set doctor_id, receptionist_id = NULL
            // Doctor can create with or without appointment
            $doctorId = optional($user->doctor)->id;
            if (!$doctorId) {
                return back()->withErrors(['patient_id' => 'Doctor profile not found.'])->withInput();
            }
            $receptionistId = null; // Explicitly set to null
            // appointment_id can remain as is (nullable)
        } elseif ($isReceptionist) {
            // When receptionist creates: FORCE appointment_id = NULL, doctor_id = NULL, receptionist_id = user->id
            // Receptionist creates walk-in requests (no appointment)
            $receptionistId = $user->id;
            $doctorId = null; // Explicitly set to null for receptionist-created requests
            $validated['appointment_id'] = null; // FORCE null for receptionist walk-in requests
            // Note: doctor_name can still be stored separately for approval cases, but doctor_id remains null
        }
        
        // Validation: Ensure either appointment_id OR receptionist_id is set (not both null)
        // This allows: Doctor with appointment, Doctor without appointment, Receptionist without appointment
        $hasAppointment = !empty($validated['appointment_id']) || !empty($validated['transplant_appointment_id']);
        $hasReceptionist = !empty($receptionistId);
        $hasDoctor = !empty($doctorId);
        
        // Invalid if: no appointment AND no receptionist AND no doctor
        if (!$hasAppointment && !$hasReceptionist && !$hasDoctor) {
            return back()->withErrors(['patient_id' => 'Either appointment_id or receptionist_id must be set.'])->withInput();
        }
        
        // Validation: Ensure only one of doctor_id or receptionist_id is filled
        if ($doctorId && $receptionistId) {
            return back()->withErrors(['doctor_id' => 'Only one of doctor_id or receptionist_id can be set.'])->withInput();
        }

        $labRequest = DB::transaction(function () use ($request, $validated, $selectedTestIds, $hasSelectedTests, $hasCustomTest, $marksPaid, $user, $doctorId, $receptionistId, $isDoctor, $isReceptionist) {
            $selectedIds = array_values($selectedTestIds);
            $tests = collect();
            $customTestName = null;
            $totalAmount = 0;

            // Process predefined tests if any
            if ($hasSelectedTests) {
                $predefinedTests = LabTestManagement::whereIn('id', $selectedIds)->get();
                $tests = $tests->merge($predefinedTests);
                $totalAmount += $predefinedTests->sum('price');
            }

            // Process custom test if provided (can be in addition to predefined tests)
            if ($hasCustomTest) {
                $customTest = LabTestManagement::create([
                    'test_name' => $validated['custom_test_name'],
                    'category' => 'Custom',
                    'description' => 'Custom lab test created on ' . now()->toDayDateTimeString(),
                    'price' => $validated['total_amount'] ?? 0,
                    'is_active' => false,
                ]);
                $tests->push($customTest);
                $totalAmount += $customTest->price;
                $selectedIds[] = $customTest->id;
                $customTestName = $customTest->test_name;
            }

            if ($isReceptionist && isset($validated['total_amount']) && $validated['total_amount'] > 0) {
                $totalAmount = $validated['total_amount'];
            }

            if ($isDoctor && $totalAmount <= 0) {
                throw ValidationException::withMessages([
                    'selected_tests' => 'The selected tests must have a price greater than zero.',
                ]);
            }

            if ($totalAmount <= 0) {
                throw ValidationException::withMessages([
                    'total_amount' => 'The total amount must be greater than zero.',
                ]);
            }

            $paymentStatus = 'Unpaid';
            $status = 'Pending Payment';
            $paidAmount = 0;
            $paymentMethod = null;
            $paymentDate = null;
            $paidAt = null;
            $paymentReceivedBy = null;

            if ($isDoctor) {
                $paymentStatus = 'Pending Payment';
            } elseif ($marksPaid) {
                $paymentStatus = 'Paid';
                $status = LabRequest::STATUS_IN_PROGRESS;
                $paidAmount = $validated['paid_amount'] ?? $totalAmount;
                if ($paidAmount <= 0) {
                    throw ValidationException::withMessages([
                        'paid_amount' => 'Amount paid must be greater than zero when marking as paid.',
                    ]);
                }
                $paymentMethod = $validated['payment_method'] ?? 'Cash';
                $paymentDate = now();
                $paidAt = now();
                $paymentReceivedBy = $user->id;
            }

            // Get doctor name if doctor_id is provided (for doctor-created requests)
            // OR if approval_status is Approved (for receptionist-created requests with doctor approval)
            $doctorName = null;
            if ($doctorId) {
                $doctor = \App\Models\Doctor::find($doctorId);
                $doctorName = $doctor ? ($doctor->first_name . ' ' . $doctor->last_name) : null;
            } elseif ($isReceptionist && isset($validated['doctor_id']) && $validated['doctor_id']) {
                // For receptionist-created requests with approval, store doctor_name but keep doctor_id = null
                $doctor = \App\Models\Doctor::find($validated['doctor_id']);
                $doctorName = $doctor ? ($doctor->first_name . ' ' . $doctor->last_name) : null;
            }

            // Receptionist information
            $receptionistName = $isReceptionist ? $user->name : null;

            // Approval status - default to Pending since approval section is removed
            $approvalStatus = LabRequest::APPROVAL_PENDING;
            $submittedAt = $isReceptionist ? now() : null;
            $approvedAt = null;
            $approvedBy = null;

            // Get appointment_id from validated (we already handled it above)
            // For Receptionist: appointment_id is FORCED to null (walk-in)
            // For Doctor: appointment_id can be null or set
            $appointmentId = $isReceptionist ? null : ($validated['appointment_id'] ?? null);
            $transplantAppointmentId = $isReceptionist ? null : ($validated['transplant_appointment_id'] ?? null);

            // Debug: Log what we're about to save
            \Log::info('LabRequest Store - Saving appointment links', [
                'appointment_id' => $appointmentId,
                'transplant_appointment_id' => $transplantAppointmentId,
                'is_receptionist' => $isReceptionist,
                'validated_value' => $validated['appointment_id'] ?? 'not set',
            ]);

            $labRequestData = [
                'appointment_id' => $appointmentId,
                'transplant_appointment_id' => $transplantAppointmentId,
                'patient_id' => $validated['patient_id'],
                'doctor_id' => $doctorId,
                'receptionist_id' => $receptionistId,
                'created_by' => $user->id,
                'returned_lab_result_id' => $request->input('returned_lab_result_id')
                    ?? ($validated['returned_lab_result_id'] ?? null),
                'returned_radiology_result_id' => $request->input('returned_radiology_result_id')
                    ?? ($validated['returned_radiology_result_id'] ?? null), // MANDATORY when from radiology result
                'selected_tests' => $selectedIds,
                'custom_test_name' => $customTestName,
                'total_amount' => $totalAmount,
                'discount' => 0,
                'paid_amount' => $paidAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod,
                'payment_notes' => $marksPaid ? ($validated['payment_notes'] ?? null) : null,
                'status' => $status,
                'approval_status' => $approvalStatus,
                'receptionist_name' => $receptionistName,
                'doctor_name' => $doctorName,
                'doctor_role' => $doctorName ? 'Doctor' : null,
                'request_description' => $validated['request_description'] ?? null,
                'result_status' => 'Pending',
                'doctor_notes' => $validated['doctor_notes'] ?? null,
                'requested_at' => now(),
                'submitted_at' => $submittedAt,
                'approved_at' => $approvedAt,
                'approved_by' => $approvedBy,
                'paid_at' => $paidAt,
                'payment_date' => $paymentDate,
                'payment_received_by' => $paymentReceivedBy,
            ];

            $labRequest = LabRequest::create($labRequestData);
            
            // Debug: Log what was actually saved
            \Log::info('LabRequest Store - Created lab request', [
                'lab_request_id' => $labRequest->id,
                'appointment_id_saved' => $labRequest->appointment_id,
            ]);

            return $labRequest;
        });

        try {
            app(\App\Services\SalesDiscountAccountingService::class)->recognizeModelOnCreation($labRequest);
        } catch (\Throwable $e) {
            \Log::error('Lab request revenue recognition failed: '.$e->getMessage(), [
                'lab_request_id' => $labRequest->id,
            ]);
        }

        app(\App\Services\AppointmentStatusService::class)
            ->markInProgressFromConsultation($labRequest->appointment_id);

        if (in_array($labRequest->payment_status, ['Paid', 'Partial', 'Unpaid Allowed'], true)
            || $labRequest->approval_status === LabRequest::APPROVAL_APPROVED) {
            app(\App\Services\AppointmentStatusService::class)
                ->tryMarkCompletedFromConsultation($labRequest->appointment_id);
        }

        // ✅ Automatically mark the parent lab result as "served" if this is an additional lab request
        if ($labRequest->returned_lab_result_id) {
            $parentLabResult = LabRequest::find($labRequest->returned_lab_result_id);
            if ($parentLabResult && $parentLabResult->isProcessed()) {
                // The status is automatically "served" now since an additional lab request exists
                // This ensures the parent lab result will show as "served" in the UI
            }
        }

        // ✅ Create follow-up if doctor set follow_up_days (OPTIONAL)
        if ($isDoctor && $validated['follow_up_days'] ?? null) {
            $followUpService = app(\App\Services\FollowUpService::class);
            $followUpService->createFollowUp(
                action: $labRequest,
                patientId: $labRequest->patient_id,
                doctorId: $doctorId,
                followUpDays: $validated['follow_up_days'],
                instructions: $validated['follow_up_instructions'] ?? null,
                actionDate: $labRequest->requested_at
            );
        }

        if ($isDoctor) {
            event(new LabRequestCreated($labRequest));
            $message = 'Lab request created successfully! The request has been sent to reception for payment processing. Request ID: #' . $labRequest->id;
            if ($labRequest->returned_lab_result_id) {
                $message .= '. Parent lab result #' . $labRequest->returned_lab_result_id . ' status updated to "Served".';
            }
            if ($validated['follow_up_days'] ?? null) {
                $followUpDate = now()->addDays($validated['follow_up_days'])->format('M d, Y');
                $message .= " Follow-up set for {$followUpDate}.";
            }
        } elseif ($marksPaid) {
            // Event listener will handle notification to Lab Technicians
            event(new LabRequestPaid($labRequest));
            $message = 'Lab request created successfully! Payment confirmed. Lab technicians have been notified. Request ID: #' . $labRequest->id;
        } else {
            $message = 'Lab request created successfully! Awaiting payment confirmation. Request ID: #' . $labRequest->id;
        }

        return redirect()->route('lab-requests.show', $labRequest)
            ->with('success', '✅ ' . $message);
    }

    /**
     * Display lab request details
     */
    public function show(LabRequest $labRequest)
    {
        // Check if user is Doctor - enforce permission
        $user = auth()->user();
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ($user->role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile($user);
            }
            // Only doctors can view returned lab results
            // Additional check: doctor should own this request or be assigned to it
            if ($labRequest->doctor_id && $labRequest->doctor_id !== $user->doctor->id) {
                abort(403, 'You do not have permission to view this lab request.');
            }
        } elseif (in_array($user->role, ['Receptionist', 'Lab Technician'])) {
            // Receptionists and Lab Technicians cannot access returned lab results workflow
            // They have their own workflows
        }

        $labRequest->load([
            'receptionist',
            'patient',
            'doctor',
            'labResults.labTest',
            'labResults.technician',
            'creator',
            'paymentReceiver',
            'labTechnician',
            'cancelledBy',
        ]);
        
        return view('lab-requests.show', compact('labRequest'));
    }

    /**
     * Show payment form (Receptionist)
     */
    public function showPaymentForm(LabRequest $labRequest)
    {
        if (auth()->user()->role !== 'Receptionist' && auth()->user()->role !== 'Admin') {
            abort(403);
        }

        if ($labRequest->payment_status === 'Paid') {
            return redirect()->back()->with('info', 'This request has already been paid.');
        }

        // Get only Bank and Cash accounts for payment
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('lab-requests.payment', compact('labRequest', 'accounts'));
    }

    /**
     * Process payment with discount (Receptionist) - Supports partial payments
     */
    public function processPayment(Request $request, LabRequest $labRequest)
    {
        if (auth()->user()->role !== 'Receptionist' && auth()->user()->role !== 'Admin') {
            abort(403);
        }

        $validated = $request->validate([
            'discount' => 'nullable|numeric|min:0|max:' . $labRequest->total_amount,
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string',
            'payment_notes' => 'nullable|string|max:500',
            'allow_service_without_payment' => 'nullable|boolean',
            'financial_account_id' => 'nullable|exists:financial_accounts,id',
        ]);
        
        // Payment method and account are required only if there's actual payment
        $allowServiceWithoutPayment = $request->boolean('allow_service_without_payment');
        $paidAmount = $validated['paid_amount'] ?? 0;
        
        if ($paidAmount > 0) {
            if (empty($validated['payment_method'])) {
                return back()->withErrors(['payment_method' => 'Payment method is required when payment amount is greater than 0.'])->withInput();
            }
            if (empty($validated['financial_account_id'])) {
                return back()->withErrors(['financial_account_id' => 'Account selection is required when payment amount is greater than 0.'])->withInput();
            }
        }

        $discount = $validated['discount'] ?? 0;

        return DB::transaction(function () use ($request, $labRequest, $validated, $allowServiceWithoutPayment, $discount) {
            $labRequest = LabRequest::lockForUpdate()->findOrFail($labRequest->id);

            $paidAmount = $validated['paid_amount'];
            $amountAfterDiscount = $labRequest->total_amount - $discount;
            $existingPaidAmount = $labRequest->paid_amount ?? 0;
            $newPaidAmount = $existingPaidAmount + $paidAmount;
            $remainingBalance = $amountAfterDiscount - $newPaidAmount;

            if ($paidAmount < 0) {
                return back()->withErrors(['paid_amount' => 'Paid amount cannot be negative.'])->withInput();
            }

            if ($paidAmount > $amountAfterDiscount + 0.01) {
                return back()->withErrors([
                    'paid_amount' => 'Paid amount ($' . number_format($paidAmount, 2) . ') cannot exceed the amount after discount ($' . number_format($amountAfterDiscount, 2) . '). Please enter a maximum of $' . number_format($amountAfterDiscount, 2) . '.',
                ])->withInput();
            }

        // Determine payment status
        $paymentStatus = 'Unpaid';
        $approvedUnpaid = false;
        
        if ($newPaidAmount >= $amountAfterDiscount - 0.01) {
            // Fully paid (with small tolerance for rounding)
            $paymentStatus = 'Paid';
            $newPaidAmount = $amountAfterDiscount; // Set to exact amount
            $remainingBalance = 0;
            $approvedUnpaid = false;
        } elseif ($newPaidAmount > 0) {
            // Partially paid
            $paymentStatus = 'Partial';
            $approvedUnpaid = false;
        } elseif ($allowServiceWithoutPayment && $newPaidAmount < 0.01) {
            // Unpaid but approved by receptionist - this becomes debt
            $paymentStatus = 'Unpaid Allowed';
            $approvedUnpaid = true;
            $newPaidAmount = 0; // Ensure paid_amount is 0 for unpaid allowed
            $remainingBalance = $amountAfterDiscount; // Full balance remains
        } else {
            // Regular unpaid - not approved
            $paymentStatus = 'Unpaid';
            $approvedUnpaid = false;
        }

        // Get financial account (only if payment was made)
        $account = null;
        if ($newPaidAmount > 0 && !empty($validated['financial_account_id'])) {
            $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
        }
        
        // Update lab request
        // CRITICAL: When payment is made, automatically change status to "In Progress"
        $newStatus = $labRequest->status;
        if ($newPaidAmount > 0 && in_array($paymentStatus, ['Paid', 'Partial'])) {
            // Only change to In Progress if currently Pending Payment or Scheduled
            if (in_array($labRequest->status, [LabRequest::STATUS_PENDING_PAYMENT, LabRequest::STATUS_SCHEDULED])) {
                $newStatus = LabRequest::STATUS_IN_PROGRESS;
            }
        }

        // CRITICAL: Set approval_status to "Pending Approval" when payment is recorded
        $approvalStatus = null;
        if (in_array($paymentStatus, ['Paid', 'Partial'])) {
            $approvalStatus = 'Pending Approval';
        }

        $updateData = [
            'discount' => $discount,
            'paid_amount' => $newPaidAmount,
            'payment_method' => $validated['payment_method'] ?? null,
            'payment_notes' => $validated['payment_notes'] ?? null,
            'status' => $newStatus, // Auto-update status to In Progress when payment is made
            'payment_status' => $paymentStatus,
            'approved_unpaid' => $approvedUnpaid,
            'receptionist_id' => $labRequest->receptionist_id ?: auth()->id(),
            'payment_received_by' => $newPaidAmount > 0 ? auth()->id() : null,
            'financial_account_id' => $account ? $account->id : null,
        ];

        // CRITICAL: Set approval_status based on payment and checkbox
        $approveAfterPayment = $request->boolean('approve_after_payment') && in_array(auth()->user()->role, ['Admin', 'Accountant']);
        
        if (in_array($paymentStatus, ['Paid', 'Partial'])) {
            if ($approveAfterPayment) {
                $updateData['approval_status'] = 'Approved';
                $updateData['approved_by'] = auth()->id();
                $updateData['approved_at'] = now();
                // Status can remain as In Progress since it's already set above
            } else {
                $updateData['approval_status'] = 'Pending Approval';
            }
        }

        // Only set payment dates if there's actual payment
        if ($newPaidAmount > 0) {
            $updateData['paid_at'] = now();
            $updateData['payment_date'] = now();
        } else {
            // Clear payment dates for unpaid cases
            $updateData['paid_at'] = null;
            $updateData['payment_date'] = null;
        }

        // Update status to In Progress if fully paid OR unpaid but approved
        if ($paymentStatus === 'Paid' || $paymentStatus === 'Unpaid Allowed') {
            $updateData['status'] = LabRequest::STATUS_IN_PROGRESS;
            $updateData['result_status'] = 'Processing';
        } elseif ($paymentStatus === 'Partial') {
            // For partial payments, also allow processing
            $updateData['status'] = LabRequest::STATUS_IN_PROGRESS;
            $updateData['result_status'] = 'Processing';
        }

        // Record revenue recognition and payment receipt (Sales Discount as contra-revenue)
        $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
        $grossAmount = (float) ($labRequest->total_amount ?? 0);
        $salesDiscountService->recordRevenueRecognitionIfMissing(
            sourceType: LabRequest::class,
            sourceId: $labRequest->id,
            grossAmount: $grossAmount,
            discountAmount: $discount ?? 0,
            transactionDate: $labRequest->created_at ?? now(),
            description: "Lab Request #{$labRequest->id} Revenue"
        );

        if ($paidAmount > 0 && $account) {
            $transactionAmount = min($paidAmount, $amountAfterDiscount);
            $salesDiscountService->recordPaymentReceipt(
                cashAccount: $account,
                sourceType: LabRequest::class,
                sourceId: $labRequest->id,
                amount: $transactionAmount,
                transactionDate: now(),
                description: "Lab Request #{$labRequest->id} Payment"
            );
        }

        $labRequest->update($updateData);

        // Trigger notification to Lab Technicians if paid, partial, or unpaid_allowed
        // Event listener will handle notification creation
        if (in_array($paymentStatus, ['Paid', 'Partial', 'Unpaid Allowed'])) {
            // Refresh the model to ensure payment_status is updated
            $labRequest->refresh();
            
            // Event listener will handle notification to Lab Technicians
            event(new LabRequestPaid($labRequest));
            
            // Log for debugging
            \Log::info('LabRequestPaid event dispatched from processPayment', [
                'lab_request_id' => $labRequest->id,
                'payment_status' => $labRequest->payment_status,
                'paid_amount' => $labRequest->paid_amount,
            ]);
        }

        $labRequest->refresh();
        app(\App\Services\AppointmentStatusService::class)
            ->tryMarkCompletedFromConsultation($labRequest->appointment_id);

        // Generate appropriate success message
        $approveAfterPayment = $request->boolean('approve_after_payment') && in_array(auth()->user()->role, ['Admin', 'Accountant']);
        
        if ($paymentStatus === 'Paid') {
            $message = 'Payment processed successfully! Amount paid: $' . number_format($paidAmount, 2);
            if ($approveAfterPayment) {
                $message .= ' Request has been approved and is available for Lab Technician.';
            } else {
                $message .= ' Request is pending approval.';
            }
        } elseif ($paymentStatus === 'Partial') {
            $message = 'Partial payment recorded. Paid: $' . number_format($paidAmount, 2) . ', Remaining: $' . number_format($remainingBalance, 2);
            if ($approveAfterPayment) {
                $message .= ' Request has been approved and Lab Technician can proceed.';
            } else {
                $message .= ' Request is pending approval.';
            }
        } elseif ($paymentStatus === 'Unpaid Allowed') {
            $message = 'Service approved without payment. Lab Technician has been notified to proceed.';
        } else {
            $message = 'Payment status updated to Unpaid. Service not approved.';
        }

        return redirect()->route('lab-tests.payments.index')
            ->with('success', '✅ ' . $message);
        });
    }

    /**
     * Quick mark as paid (no discount)
     */
    public function markAsPaid(LabRequest $labRequest)
    {
        if (auth()->user()->role !== 'Receptionist' && auth()->user()->role !== 'Admin') {
            abort(403);
        }

        $labRequest->update([
            'paid_amount' => $labRequest->total_amount,
            'payment_status' => 'Paid',
            'status' => LabRequest::STATUS_IN_PROGRESS,
            'result_status' => 'Processing',
            'paid_at' => now(),
            'payment_date' => now(),
            'receptionist_id' => $labRequest->receptionist_id ?: auth()->id(),
            'payment_received_by' => auth()->id(),
        ]);

        // Refresh the model to ensure payment_status is updated
        $labRequest->refresh();

        // Event listener will handle notification to Lab Technicians
        event(new LabRequestPaid($labRequest));
        
        // Log for debugging
        \Log::info('LabRequestPaid event dispatched', [
            'lab_request_id' => $labRequest->id,
            'payment_status' => $labRequest->payment_status,
            'paid_amount' => $labRequest->paid_amount,
        ]);

        return redirect()->back()->with('success', '✅ Payment confirmed! Request is now processing and visible to Lab Technician.');
    }

    /**
     * Update the workflow status of a lab request (Receptionist/Admin only)
     */
    public function updateStatus(Request $request, LabRequest $labRequest)
    {
        $this->authorize('updateStatus', $labRequest);

        $validated = $request->validate([
            'status' => ['required', Rule::in(LabRequest::STATUS_OPTIONS)],
        ]);

        $newStatus = $validated['status'];
        $currentStatus = $labRequest->status;

        if ($newStatus === $currentStatus) {
            return back()->with('info', 'Lab request is already marked as ' . $newStatus . '.');
        }

        // Prepare update data
        $updateData = ['status' => $newStatus];

        // If status is being changed to Cancelled, set cancellation fields
        if ($newStatus === LabRequest::STATUS_CANCELLED && $currentStatus !== LabRequest::STATUS_CANCELLED) {
            $updateData['cancelled_by'] = Auth::id();
            $updateData['cancelled_at'] = now();
            // Only set cancellation_reason if not already set (preserve existing reason)
            if (empty($labRequest->cancellation_reason)) {
                $updateData['cancellation_reason'] = 'Cancelled via status update by ' . Auth::user()->name;
            }
        }

        $labRequest->update($updateData);

        StatusChangeLog::create([
            'receptionist_id' => Auth::id(),
            'appointment_id' => null,
            'lab_request_id' => $labRequest->id,
            'new_status' => $newStatus,
        ]);

        return back()->with('success', '✅ Lab request status updated to ' . $newStatus . '!');
    }

    /**
     * Update approval status of a lab request
     */
    public function updateApprovalStatus(Request $request, LabRequest $labRequest)
    {
        $user = auth()->user();
        
        // Only Admin or Doctor can approve/reject requests
        if (!in_array($user->role, ['Admin', 'Doctor'])) {
            abort(403, 'You do not have permission to update approval status.');
        }

        $validated = $request->validate([
            'approval_status' => ['required', Rule::in(LabRequest::APPROVAL_STATUS_OPTIONS)],
            'doctor_id' => 'required_if:approval_status,Approved|exists:doctors,id',
        ]);

        $newApprovalStatus = $validated['approval_status'];
        $doctorId = $validated['doctor_id'] ?? null;

        // If status is Approved, doctor_id is required
        if ($newApprovalStatus === LabRequest::APPROVAL_APPROVED && !$doctorId) {
            return back()->withErrors(['doctor_id' => 'Doctor is required when approving a request.'])->withInput();
        }

        // Get doctor name
        $doctorName = null;
        if ($doctorId) {
            $doctor = \App\Models\Doctor::find($doctorId);
            $doctorName = $doctor ? ($doctor->first_name . ' ' . $doctor->last_name) : null;
        }

        // Business Logic: If receptionist_id is filled, doctor_id must remain null
        // Only update doctor_name for display purposes, not doctor_id
        $updateData = [
            'approval_status' => $newApprovalStatus,
            'approved_at' => ($newApprovalStatus === LabRequest::APPROVAL_APPROVED) ? now() : null,
            'approved_by' => ($newApprovalStatus === LabRequest::APPROVAL_APPROVED) ? $user->id : null,
        ];

        if ($newApprovalStatus === LabRequest::APPROVAL_APPROVED && $doctorId) {
            // Only update doctor_name, NOT doctor_id (to maintain business rule)
            // If this is a receptionist-created request, doctor_id must remain null
            if ($labRequest->receptionist_id) {
                // Receptionist-created: only update doctor_name, keep doctor_id as null
                $updateData['doctor_name'] = $doctorName;
                $updateData['doctor_role'] = 'Doctor';
            } else {
                // Doctor-created: can update doctor_id if needed
                $updateData['doctor_id'] = $doctorId;
                $updateData['doctor_name'] = $doctorName;
                $updateData['doctor_role'] = 'Doctor';
            }
        }

        $labRequest->update($updateData);

        app(\App\Services\AppointmentStatusService::class)
            ->tryMarkCompletedFromConsultation($labRequest->appointment_id);

        $statusMessage = match($newApprovalStatus) {
            LabRequest::APPROVAL_APPROVED => 'Lab request has been approved and assigned to doctor.',
            LabRequest::APPROVAL_REJECTED => 'Lab request has been rejected.',
            default => 'Lab request approval status updated.',
        };

        return back()->with('success', $statusMessage);
    }

    /**
     * Generate Lab Request PDF
     */
    public function generateRequestPDF(LabRequest $labRequest)
    {
        $user = auth()->user();

        // Access control:
        // - Admin/Receptionist/Accountant can view any request PDF
        // - Doctor/transplant hair doctor can only view their own request PDFs
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ($user->role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile($user);
            }
            $myDoctorId = optional($user->doctor)->id;
            if (!$myDoctorId || (int)$labRequest->doctor_id !== (int)$myDoctorId) {
                abort(403, 'Unauthorized access. You can only view your own lab requests.');
            }
        } elseif (!in_array(strtolower((string)$user->role), ['admin', 'receptionist', 'receptionalist', 'accountant'], true)) {
            abort(403, 'Unauthorized access to lab request PDF.');
        }

        // Load all necessary relationships for lab request data
        $labRequest->load(['patient', 'doctor', 'receptionist', 'paymentReceiver', 'appointment.doctor']);
        
        $pdf = Pdf::loadView('lab-requests.pdf', compact('labRequest'))
            ->setPaper('a5', 'portrait');
        
        $fileName = 'Lab_Request_' . $labRequest->id . '.pdf';
        
        // Check if download parameter is set for forced download
        if (request()->has('download')) {
            return $pdf->download($fileName);
        }
        
        // Check if print parameter is set for direct printing
        if (request()->has('print')) {
            $pdf->setOption('enable-javascript', true)
                ->setOption('javascript-delay', 1000);
        }
        
        // Default: stream (view in browser PDF viewer)
        return $pdf->stream($fileName);
    }

    /**
     * Display Complete Lab Request View for Printing (with results)
     */
    public function viewCompletePDF(LabRequest $labRequest)
    {
        $labRequest->load(['patient', 'doctor', 'receptionist', 'paymentReceiver', 'labResults.labTest', 'labResults.technician', 'appointment.doctor']);
        
        return view('lab-requests.pdf-complete-print', compact('labRequest'));
    }

    /**
     * Generate Served Details PDF for Lab Request
     */
    public function generateServedDetailsPDF(LabRequest $labRequest)
    {
        // Increase execution time for PDF generation (set before any heavy operations)
        set_time_limit(120);
        
        // Load relationships with additional details
        $labRequest->load([
            'patient',
            'doctor',
            'prescriptions.doctor',
            'prescriptions.medicines',
            'surgeries.doctor',
            'admissions.doctor',
            'admissions.ward',
            'additionalLabRequests',
            'additionalLabRequests.tests'
        ]);
        
        $pdf = Pdf::loadView('lab-requests.pdf-served-details', compact('labRequest'))
            ->setPaper('a5', 'landscape')
            ->setOption('enable-local-file-access', true)
            ->setOption('isRemoteEnabled', false);
        
        return $pdf->stream('Lab_Served_Details_' . $labRequest->id . '.pdf');
    }

    /**
     * Generate Invoice PDF for Lab Request
     */
    public function generateInvoicePDF(LabRequest $labRequest)
    {
        $labRequest->load(['patient', 'doctor', 'receptionist', 'paymentReceiver']);
        
        $pdf = PDF::loadView('lab-requests.invoice-pdf', compact('labRequest'))
            ->setPaper('a5', 'portrait');
        
        return $pdf->stream('Lab_Invoice_' . $labRequest->id . '.pdf');
    }

    /**
     * Display Invoice View for Printing
     */
    public function viewInvoice(LabRequest $labRequest)
    {
        $labRequest->load(['patient', 'doctor', 'receptionist', 'paymentReceiver', 'appointment.doctor']);
        
        return view('lab-requests.invoice-print', compact('labRequest'));
    }

    /**
     * Generate Lab Results PDF
     */
    public function generateResultsPDF(LabRequest $labRequest)
    {
        $user = auth()->user();

        // Access control:
        // - Admin/Receptionist/Accountant/Lab Technician can view completed results PDFs
        // - Doctor/transplant hair doctor can only view their own results PDFs
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ($user->role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile($user);
            }
            $myDoctorId = optional($user->doctor)->id;
            if (!$myDoctorId || (int)$labRequest->doctor_id !== (int)$myDoctorId) {
                abort(403, 'Unauthorized access. You can only view your own lab results.');
            }
        } elseif (!in_array($user->role, ['Admin', 'Receptionist', 'Receptionalist', 'Accountant', 'Lab Technician', 'Lab_Technician'], true)) {
            abort(403, 'Unauthorized access to lab results PDF.');
        }

        if ($labRequest->status !== 'Completed') {
            return back()->with('error', 'Results are not complete yet.');
        }

        $labRequest->load(['patient', 'doctor', 'receptionist', 'creator', 'labResults.labTest', 'labResults.technician']);
        
        $pdf = PDF::loadView('lab-results.pdf', compact('labRequest'))
            ->setPaper('a5', 'portrait');
        
        return $pdf->stream('Lab_Results_' . $labRequest->id . '.pdf');
    }

    /**
     * Doctor's Lab Requests page - showing only their own requests
     */
    public function myRequests(Request $request)
    {
        // Only doctors can access this
        if (auth()->user()->role !== 'Doctor' || !auth()->user()->doctor) {
            abort(403, 'Only doctors can access this page');
        }

        $doctorId = auth()->user()->doctor->id;
        $query = LabRequest::with(['patient', 'doctor', 'labResults', 'cancelledBy', 'statusChangeLogs.receptionist'])
            ->ownedBy($doctorId);

        // Filters
        if ($request->filled('search')) {
            $query->whereHas('patient', function($q) use ($request) {
                $q->where('first_name', 'like', "%{$request->search}%")
                  ->orWhere('last_name', 'like', "%{$request->search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('requested_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('requested_at', '<=', $request->to_date);
        }

        $requests = $query->orderBy('requested_at', 'desc')->paginate(15);
        $filters = $request->only(['search', 'status', 'payment_status', 'from_date', 'to_date']);

        // Status options for filter dropdown
        $statusOptions = [
            LabRequest::STATUS_SCHEDULED => 'Scheduled',
            LabRequest::STATUS_PENDING_PAYMENT => 'Pending Payment',
            LabRequest::STATUS_IN_PROGRESS => 'In Progress',
            LabRequest::STATUS_COMPLETED => 'Completed',
            LabRequest::STATUS_CANCELLED => 'Cancelled',
        ];

        // Statistics - Exclude cancelled requests from active counts
        $stats = [
            'pending' => LabRequest::ownedBy($doctorId)
                ->where('status', LabRequest::STATUS_PENDING_PAYMENT)
                ->count(),
            'unpaid' => LabRequest::ownedBy($doctorId)
                ->where('payment_status', 'Unpaid')
                ->where('status', '!=', LabRequest::STATUS_CANCELLED)
                ->count(),
            'paid' => LabRequest::ownedBy($doctorId)
                ->where('payment_status', 'Paid')
                ->where('status', '!=', LabRequest::STATUS_CANCELLED)
                ->count(),
            'completed' => LabRequest::ownedBy($doctorId)
                ->where('status', LabRequest::STATUS_COMPLETED)
                ->count(),
            'total_month' => LabRequest::ownedBy($doctorId)
                ->whereMonth('requested_at', now()->month)
                ->count(),
            'cancelled' => LabRequest::ownedBy($doctorId)
                ->where('status', LabRequest::STATUS_CANCELLED)
                ->count(),
        ];

        return view('lab-requests.my-requests', compact('requests', 'filters', 'stats', 'statusOptions'));
    }

    /**
     * Show edit form for lab request (doctor only)
     */
    public function edit(LabRequest $labRequest)
    {
        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Use policy authorization
        $this->authorize('update', $labRequest);

        $patients = Patient::orderBy('first_name')->get();
        $tests = LabTestManagement::active()->orderBy('category')->orderBy('test_name')->get()->groupBy('category');
        $labRequest->load(['patient', 'doctor', 'followUp']);

        $appointments = \App\Models\Appointment::with(['doctor'])
            ->where('patient_id', $labRequest->patient_id)
            ->orderBy('appointment_date', 'desc')
            ->get();

        $transplantAppointments = collect();
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            $transplantAppointments = TransplantAppointment::with(['patient'])
                ->where('transplant_doctor_id', auth()->id())
                ->orderBy('appointment_date', 'desc')
                ->get();
        }

        return view('lab-requests.edit', compact('labRequest', 'patients', 'tests', 'appointments', 'transplantAppointments'));
    }

    /**
     * Update lab request (doctor only)
     */
    public function update(Request $request, LabRequest $labRequest)
    {
        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Use policy authorization
        $this->authorize('update', $labRequest);

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'transplant_appointment_id' => 'nullable|exists:transplant_appointments,id',
            'selected_tests' => 'required|array|min:1',
            'selected_tests.*' => 'exists:lab_tests_management,id',
            'doctor_notes' => 'nullable|string',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ]);

        // If transplant appointment selected, ensure it belongs to this transplant doctor and sync patient_id
        if (!empty($validated['transplant_appointment_id'])) {
            $txAppt = TransplantAppointment::with(['patient'])
                ->find($validated['transplant_appointment_id']);
            if (!$txAppt) {
                return back()->withErrors(['transplant_appointment_id' => 'Selected transplant appointment not found.'])->withInput();
            }
            if ((auth()->user()->role ?? '') === 'transplant_hear_doctor' && (int)$txAppt->transplant_doctor_id !== (int)auth()->id()) {
                abort(403, 'You can only use your own transplant appointments.');
            }
            $validated['patient_id'] = (int)$txAppt->patient_id;
            // Avoid mixing normal + transplant appointments
            $validated['appointment_id'] = null;
        }

        // If normal appointment selected, ensure it belongs to the selected patient
        if (!empty($validated['appointment_id'])) {
            $appt = \App\Models\Appointment::find($validated['appointment_id']);
            if ($appt && (int)$appt->patient_id !== (int)$validated['patient_id']) {
                return back()
                    ->withErrors(['appointment_id' => 'Selected appointment does not belong to the selected patient.'])
                    ->withInput();
            }
        }

        // Recalculate total
        $tests = LabTestManagement::whereIn('id', $validated['selected_tests'])->get();
        $total = $tests->sum('price');

        $labRequest->update([
            'patient_id' => $validated['patient_id'],
            'appointment_id' => $validated['appointment_id'] ?? null,
            'transplant_appointment_id' => $validated['transplant_appointment_id'] ?? null,
            'selected_tests' => $validated['selected_tests'],
            'total_amount' => $total,
            'doctor_notes' => $validated['doctor_notes'],
        ]);

        // Handle follow-up update/create
        if (in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            $followUpService = app(\App\Services\FollowUpService::class);
            
            if ($validated['follow_up_days'] ?? null) {
                // Update or create follow-up
                if ($labRequest->followUp) {
                    // Update existing follow-up
                    $labRequest->followUp->update([
                        'follow_up_days' => $validated['follow_up_days'],
                        'instructions' => $validated['follow_up_instructions'] ?? null,
                        'follow_up_date' => $labRequest->requested_at->copy()->addDays($validated['follow_up_days']),
                    ]);
                } else {
                    // Create new follow-up
                    $followUpService->createFollowUp(
                        action: $labRequest,
                        patientId: $labRequest->patient_id,
                        doctorId: $labRequest->doctor_id,
                        followUpDays: $validated['follow_up_days'],
                        instructions: $validated['follow_up_instructions'] ?? null,
                        actionDate: $labRequest->requested_at
                    );
                }
            } else {
                // Remove follow-up if days is empty
                if ($labRequest->followUp) {
                    $labRequest->followUp->delete();
                }
            }
        }

        $message = 'Lab request updated successfully! New total: $' . number_format($total, 2);
        if (($validated['follow_up_days'] ?? null) && in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            $followUpDate = $labRequest->requested_at->copy()->addDays($validated['follow_up_days'])->format('M d, Y');
            $message .= " Follow-up to review results set for {$followUpDate}.";
        }

        if (auth()->user()->role === 'Doctor' && $labRequest->returned_lab_result_id) {
            return redirect()->route('doctor.additional-labs')
                ->with('success', '✅ ' . $message);
        }
        if (auth()->user()->role === 'Doctor') {
            return redirect()->route('lab-requests.my-requests')
                ->with('success', '✅ ' . $message);
        }
        if (auth()->user()->role === 'transplant_hear_doctor') {
            return redirect()->route('transplant-doctor.lab-requests')
                ->with('success', '✅ ' . $message);
        }

        return redirect()->route('lab-requests.index')
            ->with('success', '✅ ' . $message);
    }

    /**
     * Delete lab request (doctor only)
     */
    public function destroy(LabRequest $labRequest, Request $request)
    {
        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Use policy authorization
        $this->authorize('delete', $labRequest);

        $requestId = $labRequest->id;
        $labRequest->delete();

        // Check if redirect_to is provided in the request
        $redirectTo = $request->input('redirect_to');
        if ($redirectTo) {
            return redirect($redirectTo)
                ->with('success', "✅ Lab request #{$requestId} has been deleted successfully!");
        }

        return redirect()->route('lab-requests.my-requests')
            ->with('success', "✅ Lab request #{$requestId} has been deleted successfully!");
    }

    /**
     * View results page for doctor
     */
    public function viewResults(LabRequest $labRequest)
    {
        $user = auth()->user();
        $hasSpatieRoles = method_exists($user, 'hasRole');
        $isLabTech = in_array($user->role, ['Lab Technician', 'Lab_Technician'], true)
            || ($hasSpatieRoles && ($user->hasRole('Lab Technician') || $user->hasRole('Lab_Technician')));
        $isAdmin = in_array($user->role, ['Admin', 'admin'], true)
            || ($hasSpatieRoles && $user->hasRole('Admin'));

        // Allow Lab Technicians/Admins directly; others still go through policy checks.
        if (!($isLabTech || $isAdmin)) {
            $this->authorize('viewResults', $labRequest);
        }

        $labRequest->load(['patient', 'doctor', 'labTechnician', 'labResults.labTest', 'labResults.technician']);
        
        return view('lab-requests.view-results', compact('labRequest'));
    }

    /**
     * Request recheck of lab results (Doctor only)
     */
    public function requestRecheck(Request $request, LabRequest $labRequest)
    {
        // Only doctors can request recheck
        if (auth()->user()->role !== 'Doctor' && auth()->user()->role !== 'Admin') {
            abort(403, 'Only doctors can request lab result rechecks');
        }

        // Check if this is the doctor who created the request
        if (auth()->user()->role === 'Doctor' && $labRequest->doctor_id !== auth()->user()->doctor->id) {
            abort(403, 'You can only request recheck for your own lab requests');
        }

        // Validate request
        $validated = $request->validate([
            'recheck_notes' => 'required|string|max:1000',
        ]);

        // Update lab request
        $labRequest->update([
            'recheck_status' => 'requested',
            'recheck_notes' => $validated['recheck_notes'],
            'recheck_requested_at' => now(),
            'status' => 'Recheck Requested',
        ]);

        // Trigger notification to Lab Technicians
        event(new \App\Events\LabResultRecheck(
            $labRequest,
            auth()->user()->doctor->id,
            $validated['recheck_notes']
        ));

        return redirect()->back()->with('success', '✅ Lab result recheck requested successfully. Lab Technicians have been notified.');
    }

    /**
     * Helper method to notify lab technicians
     */
    private function notifyLabTechnicians($labRequest)
    {
        $labTechnicians = \App\Models\User::where('role', 'Lab Technician')->get();

        $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ');

        foreach ($labTechnicians as $technician) {
            \App\Models\Notification::createNotification(
                userId: $technician->id,
                type: \App\Models\Notification::TYPE_LAB_REQUEST_PAID,
                title: '✅ Paid Lab Request Ready',
                message: "Paid lab request for {$patientName} is ready for processing." . ($testNames ? " Tests: {$testNames}." : ''),
                data: [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'patient_name' => $patientName,
                    'total_amount' => $labRequest->total_amount,
                    'payment_status' => $labRequest->payment_status,
                    'paid_at' => optional($labRequest->payment_date)->format('Y-m-d H:i:s'),
                ],
                labTestId: null,
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'urgent'
            );
        }
    }

    /**
     * Display all lab test payment history (Paid, Unpaid, Partial)
     */
    public function paymentsHistory(Request $request)
    {
        $user = auth()->user();
        $filters = $request->only(['search', 'payment_status', 'payment_method', 'from_date', 'to_date', 'doctor_id', 'receptionist_id', 'filter_type']);
        
        // Only Admin, Accountant, Receptionist, Doctor can access
        if (in_array($user->role, ['Lab Technician', 'Lab_Technician', 'Technician'], true)) {
            abort(403, 'Access denied. Lab technicians are not allowed to view payment history.');
        }
        if (!in_array($user->role, ['Admin', 'Accountant', 'Receptionist', 'Doctor'], true)) {
            abort(403, 'Access denied.');
        }

        $query = LabRequest::with([
            'patient' => fn ($q) => $q->withTrashed(),
            'doctor',
            'receptionist',
            'paymentReceiver',
            'financialAccount',
            'serviceAccountingLinks.accountingTransaction',
        ]);

        // Role-based filtering
        if ($user->role === 'Doctor') {
            $query->where('doctor_id', optional($user->doctor)->id);
        }

        // Filters
        if ($request->filled('search')) {
            $query->whereHas('patient', function ($q) use ($request) {
                $q->withTrashed()
                    ->where(function ($nameQ) use ($request) {
                        $nameQ->where('first_name', 'like', "%{$request->search}%")
                            ->orWhere('last_name', 'like', "%{$request->search}%");
                    });
            });
        }

        // Filter by doctor or receptionist based on filter_type
        // Business Logic: Doctor-created requests have doctor_id NOT NULL and receptionist_id IS NULL
        // Receptionist-created requests have receptionist_id NOT NULL and doctor_id IS NULL
        if ($request->filled('filter_type')) {
            if ($request->filter_type === 'doctor') {
                // Show only doctor-created requests (doctor_id NOT NULL, receptionist_id IS NULL)
                $query->whereNotNull('doctor_id')->whereNull('receptionist_id');
                // If specific doctor_id is provided, filter by it
                if ($request->filled('doctor_id')) {
                    $query->where('doctor_id', $request->doctor_id);
                }
            } elseif ($request->filter_type === 'receptionist') {
                // Show only receptionist-created requests (receptionist_id NOT NULL, doctor_id IS NULL)
                $query->whereNotNull('receptionist_id')->whereNull('doctor_id');
                // If specific receptionist_id is provided, filter by it
                if ($request->filled('receptionist_id')) {
                    $query->where('receptionist_id', $request->receptionist_id);
                }
            }
        } elseif ($request->filled('doctor_id')) {
            // Backward compatibility - show doctor-created requests for this doctor
            $query->where('doctor_id', $request->doctor_id)->whereNull('receptionist_id');
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('from_date')) {
            $query->where(function($q) use ($request) {
                $q->whereDate('payment_date', '>=', $request->from_date)
                  ->orWhereDate('requested_at', '>=', $request->from_date);
            });
        }

        if ($request->filled('to_date')) {
            $query->where(function($q) use ($request) {
                $q->whereDate('payment_date', '<=', $request->to_date)
                  ->orWhereDate('requested_at', '<=', $request->to_date);
            });
        }

        $requests = $query->orderBy('payment_date', 'desc')
            ->orderBy('requested_at', 'desc')
            ->paginate(15);

        // Calculate statistics
        $totalPaid = LabRequest::where('paid_amount', '>', 0)->sum('paid_amount');
        
        // Calculate filtered total - need to execute query to get sum
        $totalPaidFilteredQuery = LabRequest::where(function($q) {
                $q->where('paid_amount', '>', 0)
                  ->orWhereNotNull('payment_date');
            });
        
        if ($user->role === 'Doctor') {
            $totalPaidFilteredQuery->where('doctor_id', optional($user->doctor)->id);
        }
        
        if ($request->filled('search')) {
            $totalPaidFilteredQuery->whereHas('patient', function ($q) use ($request) {
                $q->withTrashed()
                    ->where(function ($nameQ) use ($request) {
                        $nameQ->where('first_name', 'like', "%{$request->search}%")
                            ->orWhere('last_name', 'like', "%{$request->search}%");
                    });
            });
        }
        
        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'Paid') {
                $totalPaidFilteredQuery->where('payment_status', 'Paid');
            } elseif ($request->payment_status === 'Partial') {
                $totalPaidFilteredQuery->where('payment_status', 'Partial');
            } elseif ($request->payment_status === 'Unpaid') {
                $totalPaidFilteredQuery->where('payment_status', 'Unpaid');
            }
        }
        
        // Apply doctor or receptionist filter to filtered total
        // Business Logic: Doctor-created requests have doctor_id NOT NULL and receptionist_id IS NULL
        // Receptionist-created requests have receptionist_id NOT NULL and doctor_id IS NULL
        if ($request->filled('filter_type')) {
            if ($request->filter_type === 'doctor') {
                // Show only doctor-created requests (doctor_id NOT NULL, receptionist_id IS NULL)
                $totalPaidFilteredQuery->whereNotNull('doctor_id')->whereNull('receptionist_id');
                // If specific doctor_id is provided, filter by it
                if ($request->filled('doctor_id')) {
                    $totalPaidFilteredQuery->where('doctor_id', $request->doctor_id);
                }
            } elseif ($request->filter_type === 'receptionist') {
                // Show only receptionist-created requests (receptionist_id NOT NULL, doctor_id IS NULL)
                $totalPaidFilteredQuery->whereNotNull('receptionist_id')->whereNull('doctor_id');
                // If specific receptionist_id is provided, filter by it
                if ($request->filled('receptionist_id')) {
                    $totalPaidFilteredQuery->where('receptionist_id', $request->receptionist_id);
                }
            }
        } elseif ($request->filled('doctor_id')) {
            // Backward compatibility - show doctor-created requests for this doctor
            $totalPaidFilteredQuery->where('doctor_id', $request->doctor_id)->whereNull('receptionist_id');
        }
        
        if ($request->filled('payment_method')) {
            $totalPaidFilteredQuery->where('payment_method', $request->payment_method);
        }
        
        if ($request->filled('from_date')) {
            $totalPaidFilteredQuery->whereDate('payment_date', '>=', $request->from_date);
        }
        
        if ($request->filled('to_date')) {
            $totalPaidFilteredQuery->whereDate('payment_date', '<=', $request->to_date);
        }
        
        $totalPaidFiltered = $totalPaidFilteredQuery->sum('paid_amount');

        // Get all doctors for filter dropdown
        $doctors = \App\Models\Doctor::orderBy('first_name')->orderBy('last_name')->get();
        
        // Get all receptionists for filter dropdown
        $receptionists = \App\Models\User::where('role', 'Receptionist')
            ->orWhere('role', 'receptionist')
            ->orderBy('name')
            ->get();
        
        // Get filtered count
        $filteredCount = $requests->total();

        return view('lab-requests.payments-history', compact('requests', 'filters', 'totalPaid', 'totalPaidFiltered', 'doctors', 'receptionists', 'filteredCount'));
    }

    /**
     * Cancel a lab request (Receptionist only)
     */
    public function cancel(Request $request, LabRequest $labRequest)
    {
        // Only Receptionist can cancel
        if (Auth::user()->role !== 'Receptionist') {
            abort(403, 'Only Receptionist can cancel lab requests.');
        }

        // Validate cancellation rules
        if (!$labRequest->canBeCancelled()) {
            return back()->with('error', 'This request cannot be cancelled. It may have been paid, is in progress, or already completed.');
        }

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:1000',
        ]);

        // CRITICAL: Use ServiceCancellationAccountingService to handle all accounting reversals
        // This ensures cancelled services are removed from debts, receivables, and reports
        $cancellationService = new \App\Services\ServiceCancellationAccountingService();
        $cancellationService->handleLabRequestCancellation(
            $labRequest,
            $validated['cancellation_reason'],
            Auth::id()
        );

        // Log cancellation
        \Illuminate\Support\Facades\Log::info('Lab Request Cancelled', [
            'request_id' => $labRequest->id,
            'request_type' => 'Lab Request',
            'cancelled_by' => Auth::user()->name . ' (ID: ' . Auth::id() . ')',
            'cancellation_reason' => $validated['cancellation_reason'],
            'cancelled_at' => now()->toDateTimeString(),
            'patient_id' => $labRequest->patient_id,
            'doctor_id' => $labRequest->doctor_id,
        ]);

        // Log status change
        StatusChangeLog::create([
            'lab_request_id' => $labRequest->id,
            'old_status' => $labRequest->getOriginal('status'),
            'new_status' => LabRequest::STATUS_CANCELLED,
            'changed_by' => Auth::id(),
            'notes' => 'Cancelled by Receptionist. Reason: ' . $validated['cancellation_reason'],
        ]);

        return redirect()->route('lab-requests.index')
            ->with('success', '✅ Lab request #' . $labRequest->id . ' has been cancelled successfully.');
    }
}
