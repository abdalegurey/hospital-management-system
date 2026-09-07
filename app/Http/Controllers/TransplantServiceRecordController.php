<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsManualJournalInvoices;
use App\Models\FinancialAccount;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\TransplantAppointment;
use App\Models\TransplantService;
use App\Models\TransplantServiceRecord;
use App\Models\AccountingTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\SalesDiscountAccountingService;
use App\Services\DoctorProfileService;

class TransplantServiceRecordController extends Controller
{
    use LoadsManualJournalInvoices;

    protected SalesDiscountAccountingService $salesDiscountService;

    public function __construct()
    {
        $this->middleware('auth');
        $this->salesDiscountService = app(SalesDiscountAccountingService::class);
    }

    /**
     * Insert a financial_transactions row with a generated TXN-YYYY-xxxxxx number.
     * Must be called inside an existing DB transaction (uses row locking).
     */
    private function recordFinancialIncomeTransaction(array $data): void
    {
        $year = date('Y');

        $latestNumber = DB::table('financial_transactions')
            ->whereYear('created_at', $year)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('transaction_number');

        $next = 1;
        if (is_string($latestNumber) && $latestNumber !== '') {
            $suffix = (int) substr($latestNumber, -6);
            $next = max(1, $suffix + 1);
        }

        $transactionNumber = 'TXN-' . $year . '-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        $now = now();

        // financial_transactions.doctor_id is FK to doctors.id in this project.
        // Some modules (like transplant hair) store doctor as users.id, so we must avoid inserting invalid IDs.
        $doctorId = $data['doctor_id'] ?? null;
        if (!empty($doctorId)) {
            $doctorId = (int) $doctorId;
            $isValidDoctorId = false;
            try {
                if (\Schema::hasTable('doctors')) {
                    $isValidDoctorId = DB::table('doctors')->where('id', $doctorId)->exists();
                }
            } catch (\Throwable $e) {
                $isValidDoctorId = false;
            }
            if (!$isValidDoctorId) {
                $doctorId = null;
            }
        } else {
            $doctorId = null;
        }

        DB::table('financial_transactions')->insert([
            'transaction_number' => $transactionNumber,
            'financial_account_id' => $data['financial_account_id'],
            'transaction_type' => $data['transaction_type'] ?? 'income',
            'source_type' => $data['source_type'] ?? null,
            'source_id' => $data['source_id'] ?? null,
            'amount' => $data['amount'],
            'previous_balance' => $data['previous_balance'],
            'new_balance' => $data['new_balance'],
            'payment_method' => $data['payment_method'] ?? null,
            'description' => $data['description'] ?? null,
            'notes' => $data['notes'] ?? null,
            'patient_id' => $data['patient_id'] ?? null,
            'doctor_id' => $doctorId,
            'created_by' => $data['created_by'],
            'approved_by' => $data['approved_by'] ?? null,
            'related_transfer_id' => $data['related_transfer_id'] ?? null,
            'status' => $data['status'] ?? 'completed',
            'transaction_date' => $data['transaction_date'] ?? $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $role = strtolower(trim($user->role ?? ''));

        if (!in_array($role, ['admin', 'receptionist', 'transplant_hear_doctor'], true)) {
            abort(403, 'Unauthorized.');
        }

        // Data consistency fix: Auto-correct records that should be Cancelled
        // If a record has total_amount = 0, amount_paid = 0, and discount = subtotal, it should be Cancelled
        // This fixes records that were incorrectly saved as "Paid" when they should be "Cancelled"
        DB::table('transplant_service_records')
            ->where('payment_status', '!=', 'Cancelled')
            ->whereRaw('COALESCE(total_amount, 0) < 0.01')
            ->whereRaw('COALESCE(amount_paid, 0) < 0.01')
            ->whereRaw('ABS(COALESCE(discount, 0) - COALESCE(subtotal, 0)) < 0.01')
            ->update([
                'payment_status' => 'Cancelled',
                'total_amount' => 0,
                'remaining_balance' => 0,
                'financial_account_id' => null,
                'updated_at' => now(),
            ]);

        $query = TransplantServiceRecord::query()->with(['patient', 'transplantDoctor', 'services', 'financialAccount', 'journalEntry', 'serviceAccountingLinks.journalEntry']);

        if ($role === 'transplant_hear_doctor') {
            $query->where('transplant_doctor_id', $user->id);
        }

        // -------- Filters --------
        $filters = [
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'patient' => $request->input('patient'),
            'service' => $request->input('service'),
            'payment_status' => $request->input('payment_status'),
        ];

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (is_string($filters['patient']) && trim($filters['patient']) !== '') {
            $term = trim($filters['patient']);
            $query->whereHas('patient', function ($q) use ($term) {
                $q->where('first_name', 'like', '%' . $term . '%')
                    ->orWhere('last_name', 'like', '%' . $term . '%')
                    ->orWhere('phone', 'like', '%' . $term . '%');
            });
        }

        if (is_string($filters['service']) && trim($filters['service']) !== '') {
            $term = trim($filters['service']);
            $query->whereHas('services', function ($q) use ($term) {
                $q->where('service_name', 'like', '%' . $term . '%');
            });
        }

        // Optional filtering for payments (e.g. Receptionist sidebar link)
        $paymentStatuses = $filters['payment_status'];
        if (is_string($paymentStatuses) && str_contains($paymentStatuses, ',')) {
            $paymentStatuses = array_filter(array_map('trim', explode(',', $paymentStatuses)));
        }
        if (is_string($paymentStatuses) && $paymentStatuses !== '') {
            $paymentStatuses = [$paymentStatuses];
        }
        if (is_array($paymentStatuses) && count($paymentStatuses) > 0) {
            $query->whereIn('payment_status', $paymentStatuses);
        }

        // Optional filter: show payments for a specific transplant appointment
        if ($request->filled('transplant_appointment_id')) {
            $query->where('transplant_appointment_id', (int) $request->input('transplant_appointment_id'));
        }

        $query->orderByDesc('created_at')->orderByDesc('id');

        // Summary (for filtered results)
        $summaryBase = (clone $query);
        $summaryRows = (clone $summaryBase)
            ->selectRaw("payment_status, COUNT(*) as c, COALESCE(SUM(amount_paid),0) as s")
            ->groupBy('payment_status')
            ->get();

        $summary = [
            'total' => (clone $summaryBase)->count(),
            'paid' => (int) ($summaryRows->firstWhere('payment_status', 'Paid')->c ?? 0),
            'partial' => (int) ($summaryRows->firstWhere('payment_status', 'Partial')->c ?? 0),
            'unpaid' => (int) ($summaryRows->firstWhere('payment_status', 'Unpaid')->c ?? 0),
            'cancelled' => (int) ($summaryRows->firstWhere('payment_status', 'Cancelled')->c ?? 0),
            'total_collected' => (float) ((clone $summaryBase)->sum('amount_paid') ?? 0),
        ];

        $serviceRecords = $query->paginate(15)->appends($request->query());

        $manualJournalInvoices = $this->manualJournalInvoices($request, 'Services for Transplant Hair');

        return view('transplant-service-records.index', compact('serviceRecords', 'filters', 'summary', 'manualJournalInvoices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        $role = strtolower(trim($user->role ?? ''));
        if (!in_array($role, ['transplant_hear_doctor', 'receptionist', 'admin'], true)) {
            abort(403, 'Unauthorized.');
        }

        $patients = Patient::orderBy('first_name')->orderBy('last_name')->get();
        $services = TransplantService::active()->orderBy('service_name')->get();
        $appointments = collect();
        $transplantAppointmentsQuery = TransplantAppointment::with(['patient', 'transplantDoctor'])
            ->orderByDesc('appointment_date');
        if ($role === 'transplant_hear_doctor') {
            $transplantAppointmentsQuery->where('transplant_doctor_id', $user->id);
        }
        if ($request->filled('patient_id')) {
            $transplantAppointmentsQuery->where('patient_id', (int) $request->query('patient_id'));
        }
        $transplantAppointments = $transplantAppointmentsQuery->get();

        $prefillPatientId = $request->query('patient_id');
        $prefillAppointmentId = $request->query('transplant_appointment_id');
        $prefillGeneralAppointmentId = $request->query('appointment_id');
        $doctorProfileId = null;

        if ($role === 'transplant_hear_doctor') {
            $doctorProfileId = (int) app(DoctorProfileService::class)->ensureDoctorProfile($user)->id;
            $appointments = Appointment::with(['patient', 'doctor'])
                ->where('doctor_id', $doctorProfileId)
                ->when($prefillPatientId, fn ($q) => $q->where('patient_id', (int) $prefillPatientId))
                ->orderByDesc('appointment_date')
                ->get();
        }

        if ($prefillAppointmentId) {
            $appointment = TransplantAppointment::with('patient')->findOrFail($prefillAppointmentId);
            if ($role === 'transplant_hear_doctor' && (int) $appointment->transplant_doctor_id !== (int) $user->id) {
                abort(403, 'You can only create service records for your own appointments.');
            }
            $prefillPatientId = $appointment->patient_id;
            if (! $transplantAppointments->contains('id', $appointment->id)) {
                $transplantAppointments->prepend($appointment);
            }
        } elseif ($prefillGeneralAppointmentId && $role === 'transplant_hear_doctor') {
            $generalAppointment = Appointment::with('patient')->find($prefillGeneralAppointmentId);
            if ($generalAppointment) {
                if ((int) $generalAppointment->doctor_id !== $doctorProfileId) {
                    abort(403, 'You can only use your own appointments.');
                }
                $prefillPatientId = $prefillPatientId ?: $generalAppointment->patient_id;
                if (! $appointments->contains('id', $generalAppointment->id)) {
                    $appointments->prepend($generalAppointment);
                }

                $matchingTransplantAppointment = TransplantAppointment::query()
                    ->where('transplant_doctor_id', $user->id)
                    ->where('patient_id', $generalAppointment->patient_id)
                    ->orderByDesc('appointment_date')
                    ->first();

                if ($matchingTransplantAppointment) {
                    $prefillAppointmentId = $matchingTransplantAppointment->id;
                    if (! $transplantAppointments->contains('id', $matchingTransplantAppointment->id)) {
                        $transplantAppointments->prepend($matchingTransplantAppointment);
                    }
                }
            }
        } elseif ($prefillPatientId && ! $prefillAppointmentId && ! $prefillGeneralAppointmentId) {
            $autoAppointmentQuery = TransplantAppointment::query()
                ->where('patient_id', (int) $prefillPatientId)
                ->orderByDesc('appointment_date');

            if ($role === 'transplant_hear_doctor') {
                $autoAppointmentQuery->where('transplant_doctor_id', $user->id);
            }

            $autoAppointment = $autoAppointmentQuery->first();
            if ($autoAppointment) {
                $prefillAppointmentId = $autoAppointment->id;
                if (! $transplantAppointments->contains('id', $autoAppointment->id)) {
                    $transplantAppointments->prepend($autoAppointment);
                }
            } elseif ($role === 'transplant_hear_doctor') {
                $autoGeneralAppointment = Appointment::query()
                    ->where('doctor_id', $doctorProfileId)
                    ->where('patient_id', (int) $prefillPatientId)
                    ->orderByDesc('appointment_date')
                    ->first();

                if ($autoGeneralAppointment) {
                    $prefillGeneralAppointmentId = $autoGeneralAppointment->id;
                    if (! $appointments->contains('id', $autoGeneralAppointment->id)) {
                        $appointments->prepend($autoGeneralAppointment);
                    }
                }
            }
        }

        $appointment = $prefillAppointmentId
            ? TransplantAppointment::with('patient')->find($prefillAppointmentId)
            : null;

        $requiresAppointment = false; // Make appointment optional for all roles
        $backUrl = $role === 'transplant_hear_doctor'
            ? route('transplant-doctor.service-records')
            : route('transplant-service-records.index');

        // Get transplant doctors for direct selection when no appointment is selected
        $transplantDoctors = \App\Models\User::where('role', 'transplant_hear_doctor')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('transplant-service-records.create', compact(
            'patients',
            'services',
            'appointments',
            'transplantAppointments',
            'prefillPatientId',
            'prefillAppointmentId',
            'prefillGeneralAppointmentId',
            'appointment',
            'requiresAppointment',
            'backUrl',
            'transplantDoctors'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $role = strtolower(trim($user->role ?? ''));
        if (!in_array($role, ['transplant_hear_doctor', 'receptionist', 'admin'], true)) {
            abort(403, 'Unauthorized.');
        }

        $validationRules = [
            'patient_id' => 'required|exists:patients,id',
            'transplant_appointment_id' => 'nullable|exists:transplant_appointments,id',
            'transplant_doctor_id' => 'nullable|exists:users,id',
            'services' => 'required|array|min:1',
            'services.*' => 'exists:transplant_services,id',
            'notes' => 'nullable|string|max:2000',
        ];

        $validated = $request->validate($validationRules);

        $doctorId = null;
        if (!empty($validated['transplant_appointment_id'])) {
            $appointment = TransplantAppointment::findOrFail($validated['transplant_appointment_id']);
            if ($role === 'transplant_hear_doctor' && (int)$appointment->transplant_doctor_id !== (int)$user->id) {
                abort(403, 'You can only create service records for your own appointments.');
            }
            // Force patient match for safety
            $validated['patient_id'] = $appointment->patient_id;
            $doctorId = (int) ($appointment->transplant_doctor_id ?? 0);
        } elseif (!empty($validated['transplant_doctor_id'])) {
            // If no appointment but doctor is directly selected
            $selectedDoctor = \App\Models\User::findOrFail($validated['transplant_doctor_id']);
            if (strtolower(trim($selectedDoctor->role ?? '')) !== 'transplant_hear_doctor') {
                return back()->with('error', 'Selected user is not a transplant doctor.')->withInput();
            }
            $doctorId = (int) $validated['transplant_doctor_id'];
        }

        $serviceIds = array_values(array_unique($validated['services']));
        $serviceModels = TransplantService::whereIn('id', $serviceIds)->where('status', 'active')->get();

        if ($serviceModels->count() !== count($serviceIds)) {
            return back()->withErrors(['services' => 'One or more selected services are not active.'])->withInput();
        }

        $subtotal = (float) $serviceModels->sum(fn($s) => (float)($s->price ?? 0));
        // Money is handled by Receptionist/Admin only; transplant doctors should not set discounts.
        $discount = 0.0;
        $total = max(0, $subtotal);

        $record = DB::transaction(function () use ($user, $role, $doctorId, $validated, $serviceModels, $subtotal, $discount, $total) {
            // Determine transplant_doctor_id: use user's ID for transplant doctors, otherwise use selected doctor or null
            $finalDoctorId = null;
            if ($role === 'transplant_hear_doctor') {
                $finalDoctorId = $user->id;
            } elseif (!empty($doctorId)) {
                $finalDoctorId = $doctorId;
            } elseif (!empty($validated['transplant_doctor_id'])) {
                $finalDoctorId = (int) $validated['transplant_doctor_id'];
            }
            // If still null, allow it (optional for Receptionist/Admin)
            
            $record = TransplantServiceRecord::create([
                'patient_id' => $validated['patient_id'],
                'transplant_doctor_id' => $finalDoctorId,
                'transplant_appointment_id' => $validated['transplant_appointment_id'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $total,
                'amount_paid' => 0,
                'remaining_balance' => $total,
                'payment_status' => 'Unpaid',
                'notes' => $validated['notes'] ?? null,
            ]);

            $pivot = [];
            foreach ($serviceModels as $service) {
                $pivot[$service->id] = [
                    'service_price' => (float)($service->price ?? 0),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            $record->services()->sync($pivot);

            return $record;
        });

        try {
            app(\App\Services\SalesDiscountAccountingService::class)->recognizeModelOnCreation($record);
        } catch (\Throwable $e) {
            \Log::error('Transplant service record revenue recognition failed: '.$e->getMessage(), [
                'transplant_service_record_id' => $record->id,
            ]);
        }

        return redirect()->route('transplant-service-records.show', $record)
            ->with('success', '✅ Transplant service record created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(TransplantServiceRecord $transplantServiceRecord)
    {
        $user = Auth::user();
        $role = strtolower(trim($user->role ?? ''));
        if (!in_array($role, ['admin', 'receptionist', 'transplant_hear_doctor'], true)) {
            abort(403, 'Unauthorized.');
        }
        if ($role === 'transplant_hear_doctor' && (int)$transplantServiceRecord->transplant_doctor_id !== (int)$user->id) {
            abort(403, 'You can only view your own service records.');
        }

        $transplantServiceRecord->load(['patient', 'transplantDoctor', 'services', 'financialAccount', 'collectedBy', 'transplantAppointment']);

        $accounts = FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('transplant-service-records.show', compact('transplantServiceRecord', 'accounts'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TransplantServiceRecord $transplantServiceRecord)
    {
        $user = Auth::user();
        $role = strtolower(trim($user->role ?? ''));
        if (!in_array($role, ['receptionist', 'admin', 'transplant_hear_doctor'], true)) {
            abort(403, 'Unauthorized.');
        }
        
        // Transplant doctors can only edit their own records
        if ($role === 'transplant_hear_doctor' && (int)$transplantServiceRecord->transplant_doctor_id !== (int)$user->id) {
            abort(403, 'You can only edit your own service records.');
        }

        $transplantServiceRecord->load(['patient', 'transplantDoctor', 'services', 'financialAccount', 'transplantAppointment']);

        $accounts = FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        $services = TransplantService::active()->orderBy('service_name')->get();

        return view('transplant-service-records.edit', compact('transplantServiceRecord', 'accounts', 'services'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TransplantServiceRecord $transplantServiceRecord)
    {
        $user = Auth::user();
        $role = strtolower(trim($user->role ?? ''));
        if (!in_array($role, ['receptionist', 'admin', 'transplant_hear_doctor'], true)) {
            abort(403, 'Unauthorized.');
        }
        
        // Transplant doctors can only edit their own records
        if ($role === 'transplant_hear_doctor' && (int)$transplantServiceRecord->transplant_doctor_id !== (int)$user->id) {
            abort(403, 'You can only edit your own service records.');
        }

        $paymentStatus = strtolower(trim($transplantServiceRecord->payment_status ?? 'unpaid'));
        $canEditServices = in_array($paymentStatus, ['unpaid', 'cancelled'], true);
        $oldPaid = (float) ($transplantServiceRecord->amount_paid ?? 0);
        $isTransplantDoctor = ($role === 'transplant_hear_doctor');

        $validationRules = [
            'notes' => 'nullable|string|max:2000',
            'payment_status' => 'nullable|in:Unpaid,Cancelled',
        ];
        
        // Only allow discount and financial_account_id for Receptionist/Admin
        if (!$isTransplantDoctor) {
            $validationRules['discount'] = 'nullable|numeric|min:0';
            $validationRules['financial_account_id'] = 'nullable|exists:financial_accounts,id';
        }

        // Only require services if they can be edited AND are being submitted
        if ($canEditServices) {
            $validationRules['services'] = 'required|array|min:1';
            $validationRules['services.*'] = 'exists:transplant_services,id';
        }

        $validated = $request->validate($validationRules);

        // If services can be edited and were provided, recalculate subtotal
        $subtotal = (float) ($transplantServiceRecord->subtotal ?? 0);
        if ($canEditServices && isset($validated['services']) && !empty($validated['services'])) {
            $serviceIds = array_values(array_unique($validated['services']));
            $serviceModels = TransplantService::whereIn('id', $serviceIds)->where('status', 'active')->get();
            
            if ($serviceModels->count() !== count($serviceIds)) {
                return back()->withErrors(['services' => 'One or more selected services are not active.'])->withInput();
            }

            // Recalculate subtotal from selected services
            $subtotal = $serviceModels->sum('price');
        }
        $oldDiscount = (float) ($transplantServiceRecord->discount ?? 0);
        // Transplant doctors cannot modify discount - keep existing value
        if ($isTransplantDoctor) {
            $newDiscount = $oldDiscount;
        } else {
            $newDiscount = array_key_exists('discount', $validated) ? (float)($validated['discount'] ?? 0) : $oldDiscount;
            $newDiscount = max(0.0, $newDiscount);
        }

        // Only validate discount for non-transplant doctors
        if (!$isTransplantDoctor && $newDiscount > $subtotal + 0.01) {
            return back()->with('error', 'Discount cannot be greater than the subtotal.')->withInput();
        }

        $newTotal = max(0.0, $subtotal - $newDiscount);

        // If discount increases after collection, auto-adjust any overpaid amount as refund.
        $overpaidAmount = max(0.0, $oldPaid - $newTotal);
        $effectivePaid = max(0.0, $oldPaid - $overpaidAmount);

        // If services were changed and there's already payment, prevent it (shouldn't happen due to canEditServices check, but double-check)
        if ($canEditServices && !empty($validated['services']) && $oldPaid > 0.01) {
            return back()->with('error', 'Cannot change services when payment has already been collected.')->withInput();
        }

        $oldAccountId = (int) ($transplantServiceRecord->financial_account_id ?? 0);
        // Transplant doctors cannot modify financial account - keep existing value
        if ($isTransplantDoctor) {
            $newAccountId = $oldAccountId;
        } else {
            $newAccountId = (int) (($validated['financial_account_id'] ?? $oldAccountId) ?: 0);
        }

        // If there is already money collected, we must have an account selected (only for non-transplant doctors).
        if (!$isTransplantDoctor && $oldPaid > 0.01 && $newAccountId <= 0) {
            return back()->withErrors(['financial_account_id' => 'Financial account is required because this record already has payment collected.'])->withInput();
        }

        // Check if user wants to set status to Cancelled (only allowed when unpaid)
        // Allow cancellation if amount_paid is 0, regardless of current status (handles data inconsistencies)
        $requestedStatus = $validated['payment_status'] ?? null;
        $currentStatus = strtolower(trim($transplantServiceRecord->payment_status ?? 'unpaid'));
        $requestedStatusLower = $requestedStatus ? strtolower(trim($requestedStatus)) : '';
        
        // Allow cancellation if: user selected Cancelled AND no payment collected
        $isCancelling = ($requestedStatusLower === 'cancelled' && $oldPaid < 0.01);
        // Also preserve cancelled status if already cancelled and no payment
        $isAlreadyCancelled = ($currentStatus === 'cancelled' && $oldPaid < 0.01);
        
        // PRIORITY: Cancellation check must happen FIRST and prevent any recalculation
        if ($isCancelling || $isAlreadyCancelled) {
            // Allow cancellation only if no payment has been collected
            $status = 'Cancelled';
            $newTotal = 0; // Set total to 0 for cancelled records
            $newDiscount = $subtotal; // Discount equals subtotal to make total 0
            $remaining = 0; // Cancelled records have no balance
            // Force these values to ensure cancellation is properly saved
        } else {
            // Normal status calculation (only if NOT cancelled)
            $remaining = max(0.0, $newTotal - $effectivePaid);
            $status = 'Unpaid';
            // Only set to Paid if there's actually a total amount > 0 and payment covers it
            // IMPORTANT: Don't set to Paid if total is 0 (which happens when cancelled)
            // Also check: if total is 0 and paid is 0, it should be Unpaid, not Paid
            if ($newTotal > 0.01 && $effectivePaid >= $newTotal - 0.01) {
                $status = 'Paid';
            } elseif ($effectivePaid > 0.01 && $newTotal > 0.01) {
                $status = 'Partial';
            } elseif ($newTotal < 0.01 && $effectivePaid < 0.01) {
                // If both total and paid are 0, it should be Unpaid (not Paid)
                $status = 'Unpaid';
            } else {
                $status = 'Unpaid';
            }
        }

        $transferAmount = 0.0;
        if ($oldPaid > 0.01 && $oldAccountId > 0 && $newAccountId > 0 && $oldAccountId !== $newAccountId) {
            $transferAmount = $effectivePaid; // move only effective kept amount after discount adjustment
        }

        DB::transaction(function () use ($transplantServiceRecord, $validated, $newDiscount, $newTotal, $remaining, $status, $newAccountId, $oldAccountId, $transferAmount, $canEditServices, $subtotal, $oldPaid, $overpaidAmount, $effectivePaid) {
            // Ensure status is explicitly set and not recalculated
            $finalStatus = $status; // Use the status determined above
            
            // Data consistency: If total is 0 and paid is 0, it cannot be "Paid"
            if ($newTotal < 0.01 && $oldPaid < 0.01 && strtolower(trim($finalStatus)) === 'paid') {
                // This should be Unpaid or Cancelled, not Paid
                // Check if user requested Cancelled
                $requestedStatus = $validated['payment_status'] ?? null;
                if ($requestedStatus && strtolower(trim($requestedStatus)) === 'cancelled') {
                    $finalStatus = 'Cancelled';
                } else {
                    $finalStatus = 'Unpaid';
                }
            }
            
            $transplantServiceRecord->update([
                'subtotal' => $subtotal,
                'discount' => $newDiscount,
                'total_amount' => $newTotal,
                'amount_paid' => $effectivePaid,
                'remaining_balance' => $remaining,
                'payment_status' => $finalStatus, // Use final status
                'notes' => $validated['notes'] ?? $transplantServiceRecord->notes,
                'financial_account_id' => ($finalStatus === 'Cancelled' || $newAccountId <= 0) ? null : $newAccountId, // Clear account if cancelled
            ]);

            if ($overpaidAmount > 0.01 && $oldAccountId > 0) {
                /** @var FinancialAccount $refundAccount */
                $refundAccount = FinancialAccount::where('id', $oldAccountId)->lockForUpdate()->firstOrFail();
                $refundPrev = (float) ($refundAccount->current_balance ?? 0);
                $refundNew = $refundPrev - $overpaidAmount;
                $refundAccount->update(['current_balance' => $refundNew]);

                $this->recordFinancialIncomeTransaction([
                    'financial_account_id' => $refundAccount->id,
                    'transaction_type' => 'refund',
                    'source_type' => TransplantServiceRecord::class,
                    'source_id' => $transplantServiceRecord->id,
                    'amount' => $overpaidAmount,
                    'previous_balance' => $refundPrev,
                    'new_balance' => $refundNew,
                    'description' => "Discount refund adjustment for service record #{$transplantServiceRecord->id}",
                    'notes' => "Auto-adjusted due to discount update by: " . (Auth::user()->name ?? 'system'),
                    'patient_id' => $transplantServiceRecord->patient_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);
            }

            // Sync services if they can be edited
            if ($canEditServices && !empty($validated['services'])) {
                $serviceIds = array_values(array_unique($validated['services']));
                $serviceModels = TransplantService::whereIn('id', $serviceIds)->where('status', 'active')->get();
                
                $pivot = [];
                foreach ($serviceModels as $service) {
                    $pivot[$service->id] = [
                        'service_price' => $service->price, // Use 'service_price' to match the migration column name
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                $transplantServiceRecord->services()->sync($pivot);
            }

            // If account changed for already collected money, transfer between accounts (balances + transaction history)
            if ($transferAmount > 0.01 && $oldAccountId > 0 && $newAccountId > 0) {
                $fromId = $oldAccountId;
                $toId = $newAccountId;

                // Lock in consistent order to reduce deadlocks
                $firstId = min($fromId, $toId);
                $secondId = max($fromId, $toId);

                /** @var FinancialAccount $first */
                $first = FinancialAccount::where('id', $firstId)->lockForUpdate()->firstOrFail();
                /** @var FinancialAccount $second */
                $second = FinancialAccount::where('id', $secondId)->lockForUpdate()->firstOrFail();

                $from = ($fromId === $first->id) ? $first : $second;
                $to = ($toId === $first->id) ? $first : $second;

                $fromPrev = (float) ($from->current_balance ?? 0);
                $fromNew = $fromPrev - $transferAmount;
                $toPrev = (float) ($to->current_balance ?? 0);
                $toNew = $toPrev + $transferAmount;

                $from->update(['current_balance' => $fromNew]);
                $to->update(['current_balance' => $toNew]);

                // Outflow from old account
                $this->recordFinancialIncomeTransaction([
                    'financial_account_id' => $from->id,
                    'transaction_type' => 'transfer_out',
                    'source_type' => TransplantServiceRecord::class,
                    'source_id' => $transplantServiceRecord->id,
                    'amount' => $transferAmount,
                    'previous_balance' => $fromPrev,
                    'new_balance' => $fromNew,
                    'description' => "Transfer out (account change) for service record #{$transplantServiceRecord->id}",
                    'notes' => "Moved payment to account #{$to->id} by: " . (Auth::user()->name ?? 'system'),
                    'patient_id' => $transplantServiceRecord->patient_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);

                // Inflow to new account
                $this->recordFinancialIncomeTransaction([
                    'financial_account_id' => $to->id,
                    'transaction_type' => 'transfer_in',
                    'source_type' => TransplantServiceRecord::class,
                    'source_id' => $transplantServiceRecord->id,
                    'amount' => $transferAmount,
                    'previous_balance' => $toPrev,
                    'new_balance' => $toNew,
                    'description' => "Transfer in (account change) for service record #{$transplantServiceRecord->id}",
                    'notes' => "Moved from account #{$from->id} by: " . (Auth::user()->name ?? 'system'),
                    'patient_id' => $transplantServiceRecord->patient_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);
            }
        });

        // Keep income statement / balance sheet discount and revenue aligned after edits.
        $this->salesDiscountService->recordRevenueRecognitionIfMissing(
            sourceType: TransplantServiceRecord::class,
            sourceId: $transplantServiceRecord->id,
            grossAmount: (float) $subtotal,
            discountAmount: (float) $newDiscount,
            transactionDate: $transplantServiceRecord->created_at ?? now(),
            description: "Transplant Service Record #{$transplantServiceRecord->id} Revenue"
        );
        $this->salesDiscountService->syncRevenueRecognitionToCurrentDiscount(
            sourceType: TransplantServiceRecord::class,
            sourceId: $transplantServiceRecord->id,
            grossAmount: (float) $subtotal,
            discountAmount: (float) $newDiscount
        );
        $this->ensureReceiptAccountingMatchesPaidAmount($transplantServiceRecord, $newAccountId > 0 ? $newAccountId : $oldAccountId);

        return redirect()->route('transplant-service-records.show', $transplantServiceRecord)
            ->with('success', '✅ Service record updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    /**
     * Collect/record payment (Receptionist/Admin).
     */
    public function processPayment(Request $request, TransplantServiceRecord $transplantServiceRecord)
    {
        $role = strtolower(trim(Auth::user()->role ?? ''));
        if (!in_array($role, ['receptionist', 'admin'], true)) {
            abort(403, 'Only Receptionist and Admin can process payments.');
        }

        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0.01',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'discount' => 'nullable|numeric|min:0',
        ]);

        $amount = (float) $validated['amount_paid'];
        $subtotal = (float) ($transplantServiceRecord->subtotal ?? 0);
        $currentPaid = (float) ($transplantServiceRecord->amount_paid ?? 0);

        $existingDiscount = (float) ($transplantServiceRecord->discount ?? 0);
        $newDiscount = array_key_exists('discount', $validated) ? (float)($validated['discount'] ?? 0) : $existingDiscount;
        $newDiscount = max(0.0, $newDiscount);

        if ($newDiscount > $subtotal + 0.01) {
            return back()->with('error', 'Discount cannot be greater than the subtotal.');
        }

        $newTotal = max(0.0, $subtotal - $newDiscount);

        // Prevent discount from making total less than already collected (no refund flow here)
        if ($currentPaid > $newTotal + 0.01) {
            return back()->with('error', 'Discount is too high because there is already collected payment. Please refund first or lower the discount.');
        }

        $remainingBefore = max(0.0, $newTotal - $currentPaid);
        if ($remainingBefore <= 0.01) {
            return back()->with('error', 'No remaining balance to collect for this service record.');
        }

        $creditedAmount = min($remainingBefore, $amount);
        $newPaid = $currentPaid + $creditedAmount;
        $remaining = max(0.0, $newTotal - $newPaid);

        $status = 'Unpaid';
        if ($newPaid >= $newTotal - 0.01) {
            $status = 'Paid';
        } elseif ($newPaid > 0) {
            $status = 'Partial';
        }

        DB::transaction(function () use ($validated, $transplantServiceRecord, $creditedAmount, $newPaid, $remaining, $status, $newDiscount, $newTotal) {
            $transplantServiceRecord->update([
                'discount' => $newDiscount,
                'total_amount' => $newTotal,
                'amount_paid' => $newPaid,
                'remaining_balance' => $remaining,
                'payment_status' => $status,
                'financial_account_id' => $validated['financial_account_id'],
                'payment_date' => now(),
                'collected_by' => Auth::id(),
            ]);

            if ($creditedAmount > 0) {
                /** @var FinancialAccount $account */
                $account = FinancialAccount::where('id', $validated['financial_account_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $previousBalance = (float) ($account->current_balance ?? 0);
                $newBalance = $previousBalance + $creditedAmount;
                $account->update(['current_balance' => $newBalance]);

                $this->recordFinancialIncomeTransaction([
                    'financial_account_id' => $account->id,
                    'transaction_type' => 'income',
                    'source_type' => TransplantServiceRecord::class,
                    'source_id' => $transplantServiceRecord->id,
                    'amount' => $creditedAmount,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'description' => "Transplant services record #{$transplantServiceRecord->id} payment",
                    'notes' => "Processed by: " . (Auth::user()->name ?? 'system'),
                    'patient_id' => $transplantServiceRecord->patient_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);
            }
        });

        // Keep discount accounting in sync when receptionist adjusts discount during payment collection.
        $this->salesDiscountService->recordRevenueRecognitionIfMissing(
            sourceType: TransplantServiceRecord::class,
            sourceId: $transplantServiceRecord->id,
            grossAmount: (float) ($transplantServiceRecord->subtotal ?? 0),
            discountAmount: (float) $newDiscount,
            transactionDate: $transplantServiceRecord->created_at ?? now(),
            description: "Transplant Service Record #{$transplantServiceRecord->id} Revenue"
        );
        $this->salesDiscountService->syncRevenueRecognitionToCurrentDiscount(
            sourceType: TransplantServiceRecord::class,
            sourceId: $transplantServiceRecord->id,
            grossAmount: (float) ($transplantServiceRecord->subtotal ?? 0),
            discountAmount: (float) $newDiscount
        );
        $this->ensureReceiptAccountingMatchesPaidAmount($transplantServiceRecord, (int) ($validated['financial_account_id'] ?? 0));

        $msg = '✅ Payment recorded successfully!';
        if ($creditedAmount < $amount) {
            $msg .= ' (Amount exceeded remaining balance; only the remaining balance was recorded.)';
        }
        return back()->with('success', $msg);
    }

    private function ensureReceiptAccountingMatchesPaidAmount(TransplantServiceRecord $record, int $fallbackAccountId = 0): void
    {
        $desiredPaid = max(0.0, (float) ($record->amount_paid ?? 0));
        if ($desiredPaid <= 0.0001) {
            return;
        }

        $accountId = (int) ($record->financial_account_id ?? 0);
        if ($accountId <= 0) {
            $accountId = $fallbackAccountId;
        }
        if ($accountId <= 0) {
            return;
        }

        $account = FinancialAccount::find($accountId);
        if (! $account) {
            return;
        }

        $this->salesDiscountService->syncPaymentReceiptToPaidAmount(
            cashAccount: $account,
            sourceType: TransplantServiceRecord::class,
            sourceId: $record->id,
            desiredPaid: $desiredPaid,
            transactionDate: now(),
            description: "Transplant Service Record #{$record->id} Payment"
        );
    }
}
