<?php

namespace App\Http\Controllers;

use App\Models\FinancialAccount;
use App\Models\Patient;
use App\Models\TransplantAppointment;
use App\Models\TransplantService;
use App\Models\TransplantServiceRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransplantServiceRecordController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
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
            'doctor_id' => $data['doctor_id'] ?? null,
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

        $query = TransplantServiceRecord::with(['patient', 'transplantDoctor', 'services']);

        if ($role === 'transplant_hear_doctor') {
            $query->where('transplant_doctor_id', $user->id);
        }

        // Optional filtering for payments (e.g. Receptionist sidebar link)
        $paymentStatuses = $request->input('payment_status');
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

        $serviceRecords = $query->orderByDesc('created_at')->paginate(15);

        return view('transplant-service-records.index', compact('serviceRecords'));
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

        $appointment = null;
        if ($prefillAppointmentId) {
            $appointment = TransplantAppointment::with('patient')->findOrFail($prefillAppointmentId);
            if ($role === 'transplant_hear_doctor' && (int)$appointment->transplant_doctor_id !== (int)$user->id) {
                abort(403, 'You can only create service records for your own appointments.');
            }
            $prefillPatientId = $appointment->patient_id;
        }

        $requiresAppointment = in_array($role, ['receptionist', 'admin'], true);
        $backUrl = $role === 'transplant_hear_doctor'
            ? route('transplant-doctor.service-records')
            : route('transplant-service-records.index');

        return view('transplant-service-records.create', compact(
            'patients',
            'services',
            'transplantAppointments',
            'prefillPatientId',
            'prefillAppointmentId',
            'appointment',
            'requiresAppointment',
            'backUrl'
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

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'transplant_appointment_id' => in_array($role, ['receptionist', 'admin'], true)
                ? 'required|exists:transplant_appointments,id'
                : 'nullable|exists:transplant_appointments,id',
            'services' => 'required|array|min:1',
            'services.*' => 'exists:transplant_services,id',
            'notes' => 'nullable|string|max:2000',
        ]);

        $doctorId = null;
        if (!empty($validated['transplant_appointment_id'])) {
            $appointment = TransplantAppointment::findOrFail($validated['transplant_appointment_id']);
            if ($role === 'transplant_hear_doctor' && (int)$appointment->transplant_doctor_id !== (int)$user->id) {
                abort(403, 'You can only create service records for your own appointments.');
            }
            // Force patient match for safety
            $validated['patient_id'] = $appointment->patient_id;
            $doctorId = (int) ($appointment->transplant_doctor_id ?? 0);
        }

        if (in_array($role, ['receptionist', 'admin'], true) && empty($doctorId)) {
            return back()->with('error', 'Please select a valid transplant appointment (required).')->withInput();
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
            $record = TransplantServiceRecord::create([
                'patient_id' => $validated['patient_id'],
                'transplant_doctor_id' => $role === 'transplant_hear_doctor' ? $user->id : $doctorId,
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
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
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
                    'doctor_id' => $transplantServiceRecord->transplant_doctor_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);
            }
        });

        $msg = '✅ Payment recorded successfully!';
        if ($creditedAmount < $amount) {
            $msg .= ' (Amount exceeded remaining balance; only the remaining balance was recorded.)';
        }
        return back()->with('success', $msg);
    }
}
