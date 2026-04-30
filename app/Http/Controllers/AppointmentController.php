<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Department;
use App\Events\AppointmentScheduled;
use App\Events\AppointmentStarted;
use App\Services\FollowUpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $filters = $request->only(['search', 'status', 'payment_status', 'start_date', 'end_date', 'doctor_id', 'department_id', 'appointment_type']);
        
        if ($user->role === 'Doctor') {
            $query = Appointment::where('doctor_id', $user->doctor->id)
                ->with(['patient', 'doctor', 'department', 'financialAccount']);
        } else {
            $query = Appointment::with(['patient', 'doctor', 'department', 'financialAccount']);
        }

        // Filter by doctor
        if ($filters['doctor_id'] ?? null) {
            $query->where('doctor_id', $filters['doctor_id']);
        }

        // Filter by department
        if ($filters['department_id'] ?? null) {
            $query->whereHas('doctor', function ($q) use ($filters) {
                $q->where('department_id', $filters['department_id']);
            });
        }

        // Filter by appointment type
        if ($filters['appointment_type'] ?? null) {
            $query->where('appointment_type', $filters['appointment_type']);
        }

        if ($filters['search'] ?? null) {
            $searchTerm = trim($filters['search']);
            $query->where(function ($q) use ($searchTerm) {
                // Search by reason
                $q->where('reason', 'like', "%{$searchTerm}%")
                  // Search by global appointment code
                  ->orWhere('global_appointment_code', 'like', "%{$searchTerm}%");
                
                // Check for daily appointment number patterns
                $dailyNumber = null;
                
                // Pattern 1: "daily 2", "daily#2", "daily2", "daily #2"
                if (preg_match('/daily\s*#?\s*(\d+)/i', $searchTerm, $matches)) {
                    $dailyNumber = (int)$matches[1];
                }
                // Pattern 2: Just a number (e.g., "2")
                elseif (is_numeric($searchTerm)) {
                    $dailyNumber = (int)$searchTerm;
                }
                // Pattern 3: Starts with # followed by number (e.g., "#2")
                elseif (preg_match('/^#?\s*(\d+)$/', $searchTerm, $matches)) {
                    $dailyNumber = (int)$matches[1];
                }
                
                // If we found a daily number, search for it
                if ($dailyNumber !== null) {
                    $q->orWhere('daily_appointment_number', $dailyNumber);
                }
                
                // Search by patient name
                $q->orWhereHas('patient', function ($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$searchTerm}%"]);
                  });
            });
        }

        // Filter by status
        if ($filters['status'] ?? null) {
            $query->where('status', $filters['status']);
        }

        // Filter by payment status (supports single value or array for multiple statuses)
        if ($filters['payment_status'] ?? null) {
            $paymentStatus = $filters['payment_status'];
            if (is_array($paymentStatus)) {
                $query->whereIn('payment_status', $paymentStatus);
            } else {
                $query->where('payment_status', $paymentStatus);
            }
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
        
        // Get all departments for filter dropdown
        $departments = Department::orderBy('name')->get();
        
        // Get doctors - filter by department if department_id is selected
        $doctorsQuery = Doctor::with(['department'])
            ->orderBy('first_name')
            ->orderBy('last_name');
        
        // If department filter is selected, only show doctors from that department
        if (!empty($filters['department_id'])) {
            $doctorsQuery->where('department_id', $filters['department_id']);
        }
        
        $doctors = $doctorsQuery->get()
            ->unique('user_id') // Ensure unique by user_id (one user = one doctor)
            ->values(); // Re-index collection
        
        // Build doctors data structure for JavaScript (all doctors grouped by department)
        $doctorsByDepartment = [];
        $allDoctors = Doctor::with(['department'])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->unique('user_id')
            ->values();
        
        foreach ($allDoctors as $doctor) {
            $deptId = (int)$doctor->department_id;
            if (!isset($doctorsByDepartment[$deptId])) {
                $doctorsByDepartment[$deptId] = [];
            }
            $doctorsByDepartment[$deptId][] = [
                'id' => $doctor->id,
                'first_name' => $doctor->first_name,
                'last_name' => $doctor->last_name,
                'department_id' => $deptId,
            ];
        }

        return view('appointments.index', compact('appointments', 'statusOptions', 'filters', 'doctors', 'departments', 'doctorsByDepartment'));
    }

    /**
     * Show the form for creating a new appointment
     */
    public function create(Request $request)
    {
        $patients = Patient::orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        
        // Load departments
        $departments = Department::orderBy('name')->get();
        
        // Build a clean data structure for JavaScript
        // CRITICAL: Each department should ONLY have doctors where department_id exactly matches
        $departmentsData = [];
        
        foreach ($departments as $department) {
            // Get department ID as integer for consistent comparison
            $deptId = (int)$department->id;
            
            // Strict match by department to avoid false positives from dirty values (e.g. "2abc").
            $doctors = Doctor::whereRaw('TRIM(CAST(department_id AS CHAR)) = ?', [(string) $deptId])
                ->select('id', 'user_id', 'department_id', 'first_name', 'last_name', 'consultation_fee')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get();
            
            // CRITICAL: Filter again to ensure department_id matches EXACTLY
            $filteredDoctors = $doctors->filter(function($doctor) use ($deptId) {
                $doctorDeptId = (int)$doctor->department_id;
                return $doctorDeptId === $deptId;
            });
            
            // Deduplicate safely: if user_id is null, use doctor id as unique key
            // so we do not collapse multiple doctors into one entry.
            $uniqueDoctors = $filteredDoctors
                ->unique(function ($doctor) {
                    return $doctor->user_id ? ('user-' . $doctor->user_id) : ('doctor-' . $doctor->id);
                })
                ->values();
            
            // Build clean structure
            $departmentsData[] = [
                'id' => $deptId,
                'name' => $department->name,
                'doctors' => $uniqueDoctors->map(function($doctor) use ($deptId) {
                    $doctorDeptId = (int)$doctor->department_id;
                    
                    // Final validation - skip if doesn't match
                    if ($doctorDeptId !== $deptId) {
                        return null;
                    }
                    
                    return [
                        'id' => $doctor->id,
                        'user_id' => $doctor->user_id,
                        'department_id' => $doctorDeptId,
                        'first_name' => $doctor->first_name,
                        'last_name' => $doctor->last_name,
                        'consultation_fee' => (float)$doctor->consultation_fee,
                    ];
                })->filter()->values()->toArray()
            ];
        }

        $prefillPatientId = $request->query('patient_id');

        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('appointments.create', compact('patients', 'departments', 'departmentsData', 'prefillPatientId', 'accounts'));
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
            'payment_status' => 'required|in:Paid,Unpaid,Partial,Free',
            'amount_paid' => 'nullable|numeric|min:0',
            'consultation_fee' => 'nullable|numeric|min:0',
            'financial_account_id' => 'nullable|exists:financial_accounts,id',
            'override_follow_up' => 'nullable|boolean', // Allow manual override
        ]);

        // Validate financial_account_id and payment_method are required when payment is Paid or Partial
        if (in_array($validated['payment_status'], ['Paid', 'Partial'])) {
            $request->validate([
                'financial_account_id' => 'required|exists:financial_accounts,id',
                'payment_method' => 'required|in:Cash,Card,Mobile Money,Bank Transfer,Insurance,Check,Online,Other',
            ]);
            $validated['financial_account_id'] = $request->input('financial_account_id');
            $validated['payment_method'] = $request->input('payment_method');
        }

        // Handle checkbox values
        $validated['is_emergency'] = $request->has('is_emergency') ? (bool)$request->input('is_emergency') : false;

        $doctor = Doctor::findOrFail($validated['doctor_id']);
        $validated['status'] = 'Scheduled';
        
        // Check for valid follow-up using FollowUpService
        $followUpService = app(FollowUpService::class);
        $followUpInfo = $followUpService->determineAppointmentType(
            $validated['patient_id'],
            $validated['doctor_id']
        );
        
        // Apply follow-up logic unless manually overridden
        if (!$request->input('override_follow_up') && $followUpInfo['type'] === 'follow_up') {
            // This is a valid follow-up - NO CHARGE
            $validated['appointment_type'] = 'follow_up';
            $validated['consultation_fee'] = 0;
            $validated['amount_paid'] = 0;
            $validated['is_free'] = true;
            $validated['payment_status'] = 'Free';
            $validated['parent_appointment_id'] = $followUpInfo['parent_appointment_id'] ?? null;
            
            $appointment = Appointment::create($validated);
            
            // ✅ Mark follow-up as completed
            if ($followUpInfo['follow_up_id'] ?? null) {
                $followUpService->markFollowUpCompleted($followUpInfo['follow_up_id'], $appointment->id);
            }
            
            AppointmentScheduled::dispatch($appointment);
            
            $successMessage = '✅ Follow-up appointment scheduled successfully (No charge - Valid follow-up from ' . ($followUpInfo['action_type'] ?? 'previous action') . ')';
            
            return redirect()->route('appointments.show', $appointment)
                ->with('success', $successMessage);
        }
        
        // Regular appointment logic (with payment)
        $validated['appointment_type'] = 'new_appointment';
        $paymentStatus = $validated['payment_status'];
        $doctorFee = $doctor->consultation_fee ?? 0;
        
        // Set consultation_fee based on payment status
        if ($paymentStatus === 'Free') {
            $validated['consultation_fee'] = 0;
            $validated['amount_paid'] = 0;
            $validated['is_free'] = true;
        } elseif ($paymentStatus === 'Unpaid') {
            // ACCRUAL BASIS: Revenue is recognized when service is provided, not when payment is received
            // For unpaid, consultation_fee should be the doctor's fee (revenue earned)
            // amount_paid = 0 (no payment received yet)
            // The difference (consultation_fee - amount_paid) = Accounts Receivable
            $validated['consultation_fee'] = $doctorFee;
            $validated['amount_paid'] = 0;
            $validated['is_free'] = false;
        } elseif ($paymentStatus === 'Partial') {
            // For partial, consultation_fee should be the doctor's fee
            $validated['consultation_fee'] = $doctorFee;
            $validated['amount_paid'] = $validated['amount_paid'] ?? 0;
            $validated['payment_date'] = now();
            $validated['payment_received_by'] = Auth::id();
            $validated['is_free'] = false;
            // Ensure amount_paid doesn't exceed consultation_fee
            if ($validated['amount_paid'] > $validated['consultation_fee']) {
                $validated['amount_paid'] = $validated['consultation_fee'];
            }
        } else { // Paid
            // For paid, consultation_fee should be the doctor's fee
            $validated['consultation_fee'] = $doctorFee;
            $validated['amount_paid'] = $doctorFee;
            $validated['payment_date'] = now();
            $validated['payment_received_by'] = Auth::id();
            $validated['is_free'] = false;
        }

        DB::beginTransaction();
        try {
            // Set created_by if user is a Receptionist or Admin
            $user = Auth::user();
            if (in_array(strtolower($user->role), ['receptionist', 'admin'])) {
                $validated['created_by'] = $user->id;
            }
            
            $appointment = Appointment::create($validated);
            
            // Revenue recognition (gross) and Sales Discount (contra-revenue)
            $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
            $grossAmount = (float) ($appointment->consultation_fee ?? 0);
            $discountAmount = (float) ($validated['discount'] ?? 0);
            $salesDiscountService->recordRevenueRecognitionIfMissing(
                sourceType: Appointment::class,
                sourceId: $appointment->id,
                grossAmount: $grossAmount,
                discountAmount: $discountAmount,
                transactionDate: $appointment->appointment_date ?? now(),
                description: "Appointment #{$appointment->id} Revenue"
            );

            // Record payment receipt if payment was made
            if (in_array($paymentStatus, ['Paid', 'Partial']) && isset($validated['financial_account_id']) && $validated['amount_paid'] > 0) {
                $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
                $salesDiscountService->recordPaymentReceipt(
                    cashAccount: $account,
                    sourceType: Appointment::class,
                    sourceId: $appointment->id,
                    amount: $validated['amount_paid'],
                    transactionDate: now(),
                    description: "Appointment #{$appointment->id} Payment"
                );
            }
            
            DB::commit();
            
            // Notify assigned doctor via broadcasting (if enabled)
            AppointmentScheduled::dispatch($appointment);
            
            $message = $followUpInfo['type'] === 'follow_up' 
                ? '✅ New appointment scheduled successfully (Follow-up period expired - Fee charged)!' 
                : '✅ Appointment scheduled successfully!';
            
            return redirect()->route('appointments.show', $appointment)
                ->with('success', $message);
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create appointment: ' . $e->getMessage())->withInput();
        }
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
        
        // Get patient's follow-up history
        $patientFollowUps = \App\Models\FollowUp::where('patient_id', $appointment->patient_id)
            ->with(['doctor', 'followupable'])
            ->orderBy('created_at', 'desc')
            ->get();
        
        $statusOptions = array_combine(Appointment::STATUS_OPTIONS, Appointment::STATUS_OPTIONS);
        return view('appointments.show', compact('appointment', 'statusOptions', 'patientFollowUps'));
    }

    /**
     * Show the form for editing an appointment
     */
    public function edit(Appointment $appointment)
    {
        $appointment->load(['patient', 'doctor', 'department']);
        $patients = Patient::orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        
        // Load departments
        $departments = Department::orderBy('name')->get();
        
        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();
        
        // Build a clean data structure for JavaScript
        // CRITICAL: Each department should ONLY have doctors where department_id exactly matches
        $departmentsData = $departments->map(function($department) {
            // Strict match by department to avoid false positives from dirty values (e.g. "2abc").
            $deptId = (int) $department->id;
            $doctors = Doctor::whereRaw('TRIM(CAST(department_id AS CHAR)) = ?', [(string) $deptId])
                ->select('id', 'user_id', 'department_id', 'first_name', 'last_name', 'consultation_fee')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get();
            
            // Triple-check: Filter again to ensure department_id matches EXACTLY (defense in depth)
            $filteredDoctors = $doctors->filter(function($doctor) use ($department) {
                $doctorDeptId = (int)$doctor->department_id;
                $deptId = (int)$department->id;
                $matches = $doctorDeptId === $deptId;
                
                // Log any mismatches for debugging
                if (!$matches) {
                    \Log::warning('Doctor department mismatch', [
                        'doctor_id' => $doctor->id,
                        'doctor_name' => $doctor->first_name . ' ' . $doctor->last_name,
                        'doctor_dept_id' => $doctorDeptId,
                        'expected_dept_id' => $deptId,
                        'department_name' => $department->name,
                    ]);
                }
                
                return $matches;
            });
            
            // Deduplicate safely: if user_id is null, use doctor id as unique key
            // so we do not collapse multiple doctors into one entry.
            $uniqueDoctors = $filteredDoctors
                ->unique(function ($doctor) {
                    return $doctor->user_id ? ('user-' . $doctor->user_id) : ('doctor-' . $doctor->id);
                })
                ->values();
            
            // Return clean structure with only necessary fields
            // CRITICAL: Ensure department_id is cast to integer and validate one more time
            return [
                'id' => (int)$department->id,
                'name' => $department->name,
                'doctors' => $uniqueDoctors->map(function($doctor) use ($department) {
                    $doctorDeptId = (int)$doctor->department_id;
                    $deptId = (int)$department->id;
                    
                    // Final validation - only include if department matches EXACTLY
                    if ($doctorDeptId !== $deptId) {
                        return null; // Skip this doctor - it doesn't belong to this department
                    }
                    
                    return [
                        'id' => $doctor->id,
                        'user_id' => $doctor->user_id,
                        'department_id' => $doctorDeptId, // Ensure it's an integer
                        'first_name' => $doctor->first_name,
                        'last_name' => $doctor->last_name,
                        'consultation_fee' => (float)$doctor->consultation_fee,
                    ];
                })->filter()->values()->toArray() // Filter out nulls and re-index
            ];
        });

        return view('appointments.edit', compact('appointment', 'patients', 'departments', 'departmentsData', 'accounts'));
    }

    /**
     * Return doctors for a specific department (AJAX).
     */
    public function getDoctorsByDepartment($departmentId)
    {
        $department = Department::find($departmentId);
        if (!$department) {
            return response()->json([
                'department_id' => null,
                'doctors' => [],
            ]);
        }

        $deptId = (int) $department->id;

        // Use the same strict/normalized matching used in create/edit form builders.
        // Some rows may contain dirty department_id values (e.g. extra spaces/string casting),
        // so a plain where('department_id', $deptId) can miss valid doctors.
        $doctors = Doctor::whereRaw('TRIM(CAST(department_id AS CHAR)) = ?', [(string) $deptId])
            ->select('id', 'user_id', 'department_id', 'first_name', 'last_name', 'consultation_fee')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->unique(function ($doctor) {
                return $doctor->user_id ? ('user-' . $doctor->user_id) : ('doctor-' . $doctor->id);
            })
            ->values()
            ->map(function ($doctor) use ($deptId) {
                return [
                    'id' => (int) $doctor->id,
                    'user_id' => $doctor->user_id,
                    'department_id' => $deptId,
                    'first_name' => $doctor->first_name,
                    'last_name' => $doctor->last_name,
                    'consultation_fee' => (float) $doctor->consultation_fee,
                ];
            });

        return response()->json([
            'department_id' => $deptId,
            'doctors' => $doctors,
        ]);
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
            'payment_status' => 'required|in:Paid,Unpaid,Partial,Free',
            'amount_paid' => 'nullable|numeric|min:0',
            'consultation_fee' => 'nullable|numeric|min:0',
            'financial_account_id' => 'nullable|exists:financial_accounts,id',
        ]);

        // Validate financial_account_id is required when payment is Paid or Partial
        if (in_array($validated['payment_status'], ['Paid', 'Partial'])) {
            $request->validate([
                'financial_account_id' => 'required|exists:financial_accounts,id',
            ]);
            $validated['financial_account_id'] = $request->input('financial_account_id');
        } else {
            // Clear financial_account_id for Unpaid/Free
            $validated['financial_account_id'] = null;
        }

        // Handle checkbox values
        $validated['is_emergency'] = $request->has('is_emergency') ? (bool)$request->input('is_emergency') : false;

        $doctor = Doctor::findOrFail($validated['doctor_id']);
        if ((int) $doctor->department_id !== (int) $validated['department_id']) {
            return back()
                ->withInput()
                ->withErrors(['doctor_id' => 'Selected doctor does not belong to the selected department.']);
        }
        $paymentStatus = $validated['payment_status'];
        $doctorFee = $doctor->consultation_fee ?? 0;
        
        // Store old payment info for transaction updates
        $oldAccountId = $appointment->financial_account_id;
        $oldAmountPaid = $appointment->amount_paid ?? 0;
        $oldPaymentStatus = $appointment->payment_status;
        
        // Set consultation_fee based on payment status
        if ($paymentStatus === 'Free') {
            $validated['consultation_fee'] = 0;
            $validated['amount_paid'] = 0;
            $validated['is_free'] = true;
            $validated['financial_account_id'] = null; // Clear account for Free
        } elseif ($paymentStatus === 'Unpaid') {
            // For unpaid, consultation_fee should be 0 so it doesn't count in revenue
            $validated['consultation_fee'] = 0;
            $validated['amount_paid'] = 0;
            $validated['is_free'] = false;
            $validated['financial_account_id'] = null; // Clear account for Unpaid
        } elseif ($paymentStatus === 'Partial') {
            // For partial, consultation_fee should be the doctor's fee
            $validated['consultation_fee'] = $doctorFee;
            $validated['amount_paid'] = $validated['amount_paid'] ?? ($appointment->amount_paid ?? 0);
            $validated['is_free'] = false;
            // Ensure amount_paid doesn't exceed consultation_fee
            if ($validated['amount_paid'] > $validated['consultation_fee']) {
                $validated['amount_paid'] = $validated['consultation_fee'];
            }
        } else { // Paid
            // For paid, consultation_fee should be the doctor's fee
            $validated['consultation_fee'] = $doctorFee;
            $validated['amount_paid'] = $doctorFee;
            $validated['payment_date'] = now();
            $validated['payment_received_by'] = Auth::id();
            $validated['is_free'] = false;
        }

        // Update appointment
        $appointment->update($validated);
        
        // Update financial transaction if payment info changed
        if (in_array($paymentStatus, ['Paid', 'Partial']) && $validated['amount_paid'] > 0) {
            $newAccountId = $validated['financial_account_id'] ?? null;
            $newAmountPaid = $validated['amount_paid'] ?? 0;
            
            // Check if we need to update the financial transaction
            $transaction = \App\Models\FinancialTransaction::where('source_type', Appointment::class)
                ->where('source_id', $appointment->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();
            
            // Also check for AccountingTransaction (newer system)
            $accountingTransaction = null;
            if (!$transaction) {
                $accountingTransaction = \App\Models\AccountingTransaction::where('source_type', Appointment::class)
                    ->where('source_id', $appointment->id)
                    ->where(function($query) use ($appointment) {
                        $query->where('description', 'like', '%Payment%')
                              ->orWhere('reference', 'like', '%APPOINTMENT-' . $appointment->id . '%')
                              ->orWhere('reference', 'like', 'RCPT-APPOINTMENT-%');
                    })
                    ->orderBy('created_at', 'desc')
                    ->first();
            }
            
            if ($transaction) {
                // Update existing FinancialTransaction
                $newAccount = $newAccountId ? \App\Models\FinancialAccount::findOrFail($newAccountId) : null;
                $oldAccount = $oldAccountId ? \App\Models\FinancialAccount::find($oldAccountId) : null;
                
                // If account changed or amount changed, update transaction
                if ($oldAccountId != $newAccountId || $oldAmountPaid != $newAmountPaid) {
                    // Reverse old transaction if account changed
                    if ($oldAccount && $oldAmountPaid > 0) {
                        $oldAccount->debit($oldAmountPaid);
                        $oldAccount->save();
                    }
                    
                    // Apply new transaction if new account exists
                    if ($newAccount && $newAmountPaid > 0) {
                        $previousBalance = $newAccount->current_balance;
                        $newAccount->credit($newAmountPaid);
                        $newAccount->save();
                        $newAccount->refresh();
                        
                        $transaction->update([
                            'financial_account_id' => $newAccount->id,
                            'amount' => $newAmountPaid,
                            'previous_balance' => $previousBalance,
                            'new_balance' => $newAccount->current_balance,
                            'notes' => 'Updated via appointment edit',
                        ]);
                    }
                }
            } elseif ($accountingTransaction) {
                // Use PaymentEditService for AccountingTransaction (prevents duplicates)
                $paymentEditService = app(\App\Services\PaymentEditService::class);
                $paymentEditService->editAppointmentPayment(
                    appointment: $appointment,
                    newAmount: $newAmountPaid,
                    paymentMethod: $validated['payment_method'] ?? null,
                    notes: 'Updated via appointment edit',
                    newAccountId: $newAccountId
                );
            } elseif ($newAccountId && $newAmountPaid > 0) {
                // Create new payment receipt ONLY if no existing transaction found
                $newAccount = \App\Models\FinancialAccount::findOrFail($newAccountId);
                $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
                $grossAmount = (float) ($appointment->consultation_fee ?? 0);
                $discountAmount = (float) ($appointment->discount ?? 0);
                $salesDiscountService->recordRevenueRecognitionIfMissing(
                    sourceType: Appointment::class,
                    sourceId: $appointment->id,
                    grossAmount: $grossAmount,
                    discountAmount: $discountAmount,
                    transactionDate: $appointment->appointment_date ?? now(),
                    description: "Appointment #{$appointment->id} Revenue"
                );

                $salesDiscountService->applyDiscountAdjustmentIfNeeded(
                    sourceType: Appointment::class,
                    sourceId: $appointment->id,
                    discountAmount: $discountAmount,
                    transactionDate: $appointment->appointment_date ?? now(),
                    description: "Appointment #{$appointment->id} Discount"
                );

                $salesDiscountService->recordPaymentReceipt(
                    cashAccount: $newAccount,
                    sourceType: Appointment::class,
                    sourceId: $appointment->id,
                    amount: $newAmountPaid,
                    transactionDate: now(),
                    description: "Appointment #{$appointment->id} Payment"
                );
            }
        } elseif (in_array($oldPaymentStatus, ['Paid', 'Partial']) && !in_array($paymentStatus, ['Paid', 'Partial'])) {
            // If payment status changed from Paid/Partial to Unpaid/Free, reverse transaction
            $transaction = \App\Models\FinancialTransaction::where('source_type', Appointment::class)
                ->where('source_id', $appointment->id)
                ->where('transaction_type', 'income')
                ->orderBy('created_at', 'desc')
                ->first();
            
            if ($transaction && $oldAccountId && $oldAmountPaid > 0) {
                $oldAccount = \App\Models\FinancialAccount::find($oldAccountId);
                if ($oldAccount) {
                    $oldAccount->debit($oldAmountPaid);
                    $oldAccount->save();
                }
                // Optionally delete or mark transaction as reversed
                $transaction->update([
                    'notes' => ($transaction->notes ?? '') . ' | Reversed: Payment status changed to ' . $paymentStatus,
                ]);
            }
        }

        return redirect()->route('appointments.show', $appointment)
            ->with('success', '✅ Appointment updated successfully!');
    }

    /**
     * Process payment for an appointment
     */
    public function processPayment(Request $request, Appointment $appointment)
    {
        $user = Auth::user();
        
        // Only receptionists and admins can process payments
        if (!in_array($user->role, ['Receptionist', 'Admin', 'admin'], true)) {
            abort(403, 'Only receptionists can process payments.');
        }

        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0.01',
            'discount' => 'nullable|numeric|min:0',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'payment_method' => 'required|in:Cash,Card,Insurance,Check,Online',
        ]);

        $amountPaid = (float) $validated['amount_paid'];
        $discount = (float) ($validated['discount'] ?? 0);
        $currentPaid = (float) ($appointment->amount_paid ?? 0);
        
        // Get the actual doctor fee (if consultation_fee is 0, get from doctor relationship)
        $actualDoctorFee = (float) ($appointment->consultation_fee ?? 0);
        if ($actualDoctorFee == 0) {
            // Load doctor if not already loaded
            if (!$appointment->relationLoaded('doctor')) {
                $appointment->load('doctor');
            }
            if ($appointment->doctor) {
                $actualDoctorFee = (float) ($appointment->doctor->consultation_fee ?? 0);
            }
        }
        
        // Update consultation_fee to actual doctor fee when payment is processed
        if ($actualDoctorFee > 0 && ($appointment->consultation_fee == 0 || $appointment->payment_status === 'Unpaid')) {
            $appointment->setAttribute('consultation_fee', $actualDoctorFee);
        }
        
        // Validate discount doesn't exceed doctor fee
        if ($discount > $actualDoctorFee) {
            return back()->with('error', 'Discount cannot exceed the doctor fee of $' . number_format($actualDoctorFee, 2));
        }
        
        $totalFee = (float) $appointment->consultation_fee;
        $balanceAfterDiscount = max(0, $totalFee - $discount);
        $newTotalPaid = $currentPaid + $amountPaid;

        // Check if amount exceeds balance after discount
        if ($newTotalPaid > $balanceAfterDiscount) {
            return back()->with('error', 'Payment amount cannot exceed the balance due of $' . number_format($balanceAfterDiscount, 2) . ' (after discount)');
        }

        // Update payment status (considering discount)
        if ($newTotalPaid >= $balanceAfterDiscount) {
            $appointment->payment_status = 'Paid';
            $appointment->setAttribute('amount_paid', $balanceAfterDiscount);
        } elseif ($newTotalPaid > 0) {
            $appointment->payment_status = 'Partial';
            $appointment->setAttribute('amount_paid', $newTotalPaid);
        } else {
            $appointment->payment_status = 'Unpaid';
            $appointment->setAttribute('amount_paid', 0);
            // ACCRUAL BASIS: Keep consultation_fee as doctor's fee (revenue earned)
            // Don't set consultation_fee to 0 - revenue is recognized when service is provided
            // The difference (consultation_fee - amount_paid) = Accounts Receivable
            if ($appointment->consultation_fee == 0) {
                $appointment->setAttribute('consultation_fee', $actualDoctorFee);
            }
        }

        // Get financial account
        $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);

        DB::beginTransaction();
        try {
            $appointment->payment_date = now();
            $appointment->payment_received_by = $user->id;
            $appointment->financial_account_id = $account->id;
            $appointment->payment_method = $validated['payment_method'];
            $appointment->setAttribute('discount', $discount);
            $appointment->save();

            // Record revenue recognition and payment receipt (Sales Discount as contra-revenue)
            $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
            $grossAmount = (float) $appointment->consultation_fee;
            $salesDiscountService->recordRevenueRecognitionIfMissing(
                sourceType: Appointment::class,
                sourceId: $appointment->id,
                grossAmount: $grossAmount,
                discountAmount: $discount,
                transactionDate: $appointment->appointment_date ?? now(),
                description: "Appointment #{$appointment->id} Revenue"
            );

            $salesDiscountService->applyDiscountAdjustmentIfNeeded(
                sourceType: Appointment::class,
                sourceId: $appointment->id,
                discountAmount: $discount,
                transactionDate: $appointment->appointment_date ?? now(),
                description: "Appointment #{$appointment->id} Discount"
            );

            $salesDiscountService->recordPaymentReceipt(
                cashAccount: $account,
                sourceType: Appointment::class,
                sourceId: $appointment->id,
                amount: $amountPaid,
                transactionDate: now(),
                description: "Appointment #{$appointment->id} Payment"
            );

            DB::commit();

            $message = 'Payment of $' . number_format($amountPaid, 2) . ' processed successfully.';
            if ($discount > 0) {
                $message .= ' Discount applied: $' . number_format($discount, 2) . '.';
            }
            if ($appointment->payment_status === 'Paid') {
                $message .= ' Appointment is now fully paid.';
            } elseif ($appointment->payment_status === 'Partial') {
                $remaining = $balanceAfterDiscount - $newTotalPaid;
                $message .= ' Remaining balance: $' . number_format($remaining, 2);
            }

            return back()->with('success', '✅ ' . $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process payment: ' . $e->getMessage());
        }
    }

    /**
     * Update payment status for an appointment
     */
    public function updatePaymentStatus(Request $request, Appointment $appointment)
    {
        $user = Auth::user();
        
        // Only receptionists and admins can update payment status
        if (!in_array($user->role, ['Receptionist', 'Admin', 'admin'], true)) {
            abort(403, 'Only receptionists can update payment status.');
        }

        $validated = $request->validate([
            'payment_status' => 'required|in:Paid,Unpaid,Partial,Free',
        ]);

        // Load doctor relationship if not already loaded
        if (!$appointment->relationLoaded('doctor')) {
            $appointment->load('doctor');
        }

        $paymentStatus = $validated['payment_status'];
        $doctorFee = $appointment->doctor->consultation_fee ?? 0;

        // Update consultation_fee and amount_paid based on payment status
        if ($paymentStatus === 'Free') {
            $appointment->setAttribute('consultation_fee', 0);
            $appointment->setAttribute('amount_paid', 0);
            $appointment->is_free = true;
        } elseif ($paymentStatus === 'Unpaid') {
            // ACCRUAL BASIS: Revenue is recognized when service is provided, not when payment is received
            // For unpaid, consultation_fee should be the doctor's fee (revenue earned)
            // amount_paid = 0 (no payment received yet)
            // The difference (consultation_fee - amount_paid) = Accounts Receivable
            $doctorFee = $appointment->doctor->consultation_fee ?? 0;
            $appointment->setAttribute('consultation_fee', (float) $doctorFee);
            $appointment->setAttribute('amount_paid', 0);
            $appointment->is_free = false;
        } elseif ($paymentStatus === 'Partial') {
            // For partial, consultation_fee should be the doctor's fee
            $appointment->setAttribute('consultation_fee', (float) $doctorFee);
            // Keep existing amount_paid if it exists, otherwise set to half
            if (($appointment->amount_paid ?? 0) == 0) {
                $appointment->setAttribute('amount_paid', ((float) $doctorFee) / 2);
            }
            $appointment->is_free = false;
        } else { // Paid
            // For paid, consultation_fee should be the doctor's fee
            $appointment->setAttribute('consultation_fee', (float) $doctorFee);
            $appointment->setAttribute('amount_paid', (float) $doctorFee);
            $appointment->payment_date = now();
            $appointment->payment_received_by = $user->id;
            $appointment->is_free = false;
        }

        $appointment->payment_status = $paymentStatus;
        $appointment->save();

        return back()->with('success', '✅ Payment status updated to ' . $paymentStatus . ' successfully!');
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

        return back()->with('success', '✅ Appointment status updated to ' . $newStatus . '!');
    }

    /**
     * Set follow-up for an appointment
     */
    public function setFollowUp(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'follow_up_days' => 'required|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ]);

        $followUpService = app(FollowUpService::class);
        
        $followUpService->createFollowUp(
            action: $appointment,
            patientId: (int) $appointment->patient_id,
            doctorId: (int) $appointment->doctor_id,
            followUpDays: (int) $validated['follow_up_days'],
            instructions: $validated['follow_up_instructions'] ?? null
        );

        return back()->with('success', '✅ Follow-up scheduled for ' . $validated['follow_up_days'] . ' days from now!');
    }

    /**
     * Check patient follow-up status (API endpoint for receptionist)
     */
    public function checkFollowUpStatus(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'nullable|exists:doctors,id',
        ]);

        $followUpService = app(FollowUpService::class);
        $status = $followUpService->getFollowUpStatus($validated['patient_id']);

        return response()->json($status);
    }

    /**
     * Delete an appointment
     */
    public function destroy(Appointment $appointment)
    {
        $appointment->delete();
        return redirect()->route('appointments.index')
            ->with('success', '✅ Appointment cancelled successfully!');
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

        // Search by patient name, phone, id, daily number, or global code
        if (!empty($filters['search'])) {
            $term = trim($filters['search']);
            $query->where(function ($q) use ($term) {
                // Search by global appointment code
                $q->where('global_appointment_code', 'like', "%$term%");
                
                // Check for daily appointment number patterns
                $dailyNumber = null;
                
                // Pattern 1: "daily 2", "daily#2", "daily2", "daily #2"
                if (preg_match('/daily\s*#?\s*(\d+)/i', $term, $matches)) {
                    $dailyNumber = (int)$matches[1];
                }
                // Pattern 2: Just a number (e.g., "2")
                elseif (is_numeric($term)) {
                    $dailyNumber = (int)$term;
                }
                // Pattern 3: Starts with # followed by number (e.g., "#2")
                elseif (preg_match('/^#?\s*(\d+)$/', $term, $matches)) {
                    $dailyNumber = (int)$matches[1];
                }
                
                // If we found a daily number, search for it
                if ($dailyNumber !== null) {
                    $q->orWhere('daily_appointment_number', $dailyNumber);
                }
                
                // Search by patient
                $q->orWhereHas('patient', function ($sp) use ($term) {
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
        
        $pdf = Pdf::loadView('appointments.pdf', compact('appointment'))
            ->setPaper('a5', 'portrait');
        
        $fileName = 'Appointment_' . $appointment->id . '_' . $appointment->patient->first_name . '_' . $appointment->patient->last_name . '.pdf';
        
        return $pdf->stream($fileName);
    }

    /**
     * Generate Invoice PDF for appointment
     */
    public function generateInvoicePdf(Appointment $appointment)
    {
        $appointment->load(['patient', 'doctor', 'department', 'paymentReceiver']);
        
        $pdf = Pdf::loadView('appointments.invoice-pdf', compact('appointment'))
            ->setPaper('a4', 'portrait');
        
        $fileName = 'Appointment_Invoice_' . $appointment->id . '_' . $appointment->patient->first_name . '_' . $appointment->patient->last_name . '.pdf';
        
        return $pdf->stream($fileName);
    }

}
