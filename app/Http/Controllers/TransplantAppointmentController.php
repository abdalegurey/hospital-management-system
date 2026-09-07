<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsManualJournalInvoices;
use App\Models\TransplantAppointment;
use App\Models\Patient;
use App\Models\User;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class TransplantAppointmentController extends Controller
{
    use LoadsManualJournalInvoices;

    /**
     * Compute next daily_number for a doctor/day. Must be called inside an open DB transaction.
     * Uses row locking + unique constraint retry safety.
     */
    private function nextDailyNumber(int $doctorId, string $appointmentDay, ?int $excludeId = null): int
    {
        $q = TransplantAppointment::query()
            ->where('transplant_doctor_id', $doctorId)
            ->where('appointment_day', $appointmentDay);

        if ($excludeId) {
            $q->where('id', '!=', $excludeId);
        }

        // Lock the "highest" row to serialize increments within the same doctor/day when possible.
        $latest = $q->orderByDesc('daily_number')->lockForUpdate()->value('daily_number');
        $max = (int) ($latest ?? 0);

        return $max + 1;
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
     * Backfill: ensure a financial transaction exists for a paid/partial transplant appointment.
     * IMPORTANT: This does NOT change account balances (it only records history).
     */
    private function ensureAppointmentTransactionRecorded(TransplantAppointment $appointment): void
    {
        $amount = (float) ($appointment->amount_paid ?? 0);
        $accountId = $appointment->financial_account_id;

        if ($amount <= 0 || empty($accountId)) {
            return;
        }

        // Check both active and soft-deleted rows (use DB::table to include all)
        $exists = DB::table('financial_transactions')
            ->where('source_type', TransplantAppointment::class)
            ->where('source_id', $appointment->id)
            ->exists();

        if ($exists) {
            return;
        }

        $account = FinancialAccount::find($accountId);
        if (!$account) {
            return;
        }

        $newBalance = (float) ($account->current_balance ?? 0);
        $previousBalance = max(0, $newBalance - $amount);

        // Insert a history row. Use appointment payment_date if available.
        $this->recordFinancialIncomeTransaction([
            'financial_account_id' => $account->id,
            'transaction_type' => 'income',
            'source_type' => TransplantAppointment::class,
            'source_id' => $appointment->id,
            'amount' => $amount,
            'previous_balance' => $previousBalance,
            'new_balance' => $newBalance,
            'payment_method' => $appointment->payment_method,
            'description' => "Transplant appointment #{$appointment->id} payment (backfilled)",
            'notes' => 'Backfilled automatically to preserve transaction history.',
            'patient_id' => $appointment->patient_id,
            'created_by' => (int) ($appointment->payment_received_by ?? $appointment->created_by ?? Auth::id() ?? 1),
            'status' => 'completed',
            'transaction_date' => $appointment->payment_date ?? $appointment->created_at ?? now(),
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'q' => 'nullable|string|max:100', // patient name or phone
            'status' => 'nullable|in:scheduled,in_progress,completed,cancelled',
            'payment_status' => 'nullable|in:Paid,Unpaid,Partial,Cancelled,Free',
            'transplant_doctor_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(function ($q) {
                    $q->where('role', 'transplant_hear_doctor');
                }),
            ],
        ]);
        
        // Data isolation: Transplant doctors only see their own appointments
        $applyFilters = function ($q) use ($validated) {
            // Date range filter (appointment_date)
            if (!empty($validated['date_from'])) {
                $q->whereDate('appointment_date', '>=', $validated['date_from']);
            }
            if (!empty($validated['date_to'])) {
                $q->whereDate('appointment_date', '<=', $validated['date_to']);
            }

            // Appointment status filter
            if (!empty($validated['status'])) {
                $q->where('status', $validated['status']);
            }

            // Payment status filter
            if (!empty($validated['payment_status'])) {
                $q->where('payment_status', $validated['payment_status']);
            }

            // Patient name/phone search
            if (!empty($validated['q'])) {
                $term = trim($validated['q']);
                $q->whereHas('patient', function ($p) use ($term) {
                    $p->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$term}%"])
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            }
        };

        $query = TransplantAppointment::query()
            ->with([
                'patient',
                'transplantDoctor',
                'financialAccount',
                'journalEntry',
                'serviceAccountingLinks.journalEntry',
                'serviceRecords' => function ($q) {
                    $q->select([
                        'id',
                        'transplant_appointment_id',
                        'payment_status',
                        'total_amount',
                        'amount_paid',
                        'remaining_balance',
                        'created_at',
                    ])->orderByDesc('created_at');
                },
            ]);

        if ($user->role === 'transplant_hear_doctor') {
            $query->where('transplant_doctor_id', $user->id);
        } else {
            // Optional filter by transplant doctor (reception/admin/hr)
            if (!empty($validated['transplant_doctor_id'])) {
                $query->where('transplant_doctor_id', (int) $validated['transplant_doctor_id']);
            }
        }

        $applyFilters($query);

        // Summary counts for the CURRENT filtered result set (no pagination)
        $summaryQuery = TransplantAppointment::query();
        if ($user->role === 'transplant_hear_doctor') {
            $summaryQuery->where('transplant_doctor_id', $user->id);
        } else {
            if (!empty($validated['transplant_doctor_id'])) {
                $summaryQuery->where('transplant_doctor_id', (int) $validated['transplant_doctor_id']);
            }
        }
        $applyFilters($summaryQuery);

        $summary = [
            'total' => (int) (clone $summaryQuery)->count(),
            'paid' => (int) (clone $summaryQuery)->where('payment_status', 'Paid')->count(),
            'partial' => (int) (clone $summaryQuery)->where('payment_status', 'Partial')->count(),
            'unpaid' => (int) (clone $summaryQuery)->where('payment_status', 'Unpaid')->count(),
            'free' => (int) (clone $summaryQuery)->where('payment_status', 'Free')->count(),
            'cancelled' => (int) (clone $summaryQuery)->where('payment_status', 'Cancelled')->count(),
            // "Income collected" for the filtered set. (Unpaid/Free will be 0 anyway)
            'total_collected' => (float) (clone $summaryQuery)->sum('amount_paid'),
        ];

        $appointments = $query
            ->orderBy('appointment_date', 'desc')
            ->paginate(15)
            ->appends($request->query());

        // For filter dropdown
        $transplantDoctors = User::where('role', 'transplant_hear_doctor')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $filters = [
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'q' => $validated['q'] ?? null,
            'status' => $validated['status'] ?? null,
            'payment_status' => $validated['payment_status'] ?? null,
            'transplant_doctor_id' => $validated['transplant_doctor_id'] ?? null,
        ];

        $manualJournalInvoices = $this->manualJournalInvoices($request, 'Appointment for Transplant Hair');

        return view('transplant-appointments.index', compact('appointments', 'transplantDoctors', 'filters', 'summary', 'manualJournalInvoices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        // Only Receptionist, Admin, HR_Manager can create appointments
        if (!in_array(Auth::user()->role, ['Receptionist', 'Admin', 'HR_Manager'])) {
            abort(403, 'Only Receptionist, Admin, and HR_Manager can create transplant appointments.');
        }

        $patients = Patient::orderBy('first_name')->get();
        
        // Get all transplant doctors (users with role = transplant_hear_doctor)
        $transplantDoctors = User::where('role', 'transplant_hear_doctor')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $prefillPatientId = $request->query('patient_id');

        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('transplant-appointments.create', compact('patients', 'transplantDoctors', 'prefillPatientId', 'accounts'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Only Receptionist, Admin, HR_Manager can create appointments
        if (!in_array(Auth::user()->role, ['Receptionist', 'Admin', 'HR_Manager'])) {
            abort(403, 'Only Receptionist, Admin, and HR_Manager can create transplant appointments.');
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'transplant_doctor_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($q) {
                    $q->where('role', 'transplant_hear_doctor')
                      ->where('status', 'active');
                }),
            ],
            'appointment_date' => 'required|date|after_or_equal:today',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string',
            'consultation_fee' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0|lte:consultation_fee',
            'payment_status' => 'required|in:Paid,Unpaid,Partial,Cancelled,Free',
            'amount_paid' => 'nullable|numeric|min:0',
            'financial_account_id' => 'nullable|exists:financial_accounts,id',
        ]);

        // Only Admin and HR_Manager can set fees - Receptionist cannot change
        $user = Auth::user();
        $transplantDoctor = User::where('id', $validated['transplant_doctor_id'])
            ->where('role', 'transplant_hear_doctor')
            ->first();
        $doctorFee = (float) ($transplantDoctor->consultation_fee ?? 0);

        if ($user->role === 'Receptionist') {
            // Enforce HR-managed fee for receptionist submissions (prevents client tampering)
            $validated['consultation_fee'] = $doctorFee;
        } else {
            // Auto-default: if fee is left empty/0, use the HR-managed fee
            if (((float) ($validated['consultation_fee'] ?? 0)) <= 0) {
                $validated['consultation_fee'] = $doctorFee;
            }
        }

        $validated['status'] = 'scheduled';
        $validated['created_by'] = Auth::id();

        // Normalize amount_paid based on payment_status (server-side safety net)
        $fee = (float) ($validated['consultation_fee'] ?? 0);
        $discount = (float) ($validated['discount'] ?? 0);
        $netFee = max(0.0, $fee - $discount);
        $amountPaid = (float) ($validated['amount_paid'] ?? 0);
        $status = $validated['payment_status'] ?? 'Unpaid';
        if ($status === 'Free') {
            // Free = no charge (do not create receivable, do not collect payment)
            $validated['consultation_fee'] = 0;
            $validated['discount'] = 0;
            $validated['amount_paid'] = 0;
            $validated['financial_account_id'] = null;
            $validated['payment_method'] = null;
            $validated['payment_date'] = null;
            $validated['payment_received_by'] = null;
            $fee = 0;
            $discount = 0;
            $netFee = 0;
        } elseif ($netFee <= 0.01) {
            // 100% discount -> treat as Free
            $validated['payment_status'] = 'Free';
            $validated['consultation_fee'] = 0;
            $validated['discount'] = 0;
            $validated['amount_paid'] = 0;
            $validated['financial_account_id'] = null;
            $validated['payment_method'] = null;
            $validated['payment_date'] = null;
            $validated['payment_received_by'] = null;
            $fee = 0;
            $discount = 0;
            $netFee = 0;
        } elseif ($status === 'Paid') {
            $validated['amount_paid'] = $netFee;
        } elseif ($status === 'Unpaid' || $status === 'Cancelled') {
            $validated['amount_paid'] = 0;
        } else { // Partial
            $validated['amount_paid'] = max(0, min($netFee, $amountPaid));
            if ($validated['amount_paid'] >= $netFee - 0.01) {
                $validated['payment_status'] = 'Paid';
                $validated['amount_paid'] = $netFee;
            }
        }
        
        if ($validated['payment_status'] === 'Paid' || $validated['payment_status'] === 'Partial') {
            // Validate payment details only when collecting money and net amount > 0
            $request->validate([
                'financial_account_id' => 'required|exists:financial_accounts,id',
                'payment_method' => 'required|in:Cash,Card,Mobile Money,Bank Transfer,Insurance,Check,Online,Other',
            ]);
            $validated['financial_account_id'] = $request->input('financial_account_id');
            $validated['payment_method'] = $request->input('payment_method');

            $validated['payment_date'] = now();
            $validated['payment_received_by'] = Auth::id();
        }

        $validated['appointment_day'] = Carbon::parse($validated['appointment_date'])->toDateString();

        $appointment = null;
        $attempts = 0;
        while ($attempts < 3) {
            try {
                $appointment = DB::transaction(function () use ($validated) {
                    $validated['daily_number'] = $this->nextDailyNumber(
                        (int) $validated['transplant_doctor_id'],
                        (string) $validated['appointment_day']
                    );

                    $appointment = TransplantAppointment::create($validated);

                    // Record initial payment into financial account (if any)
                    $amount = (float) ($validated['amount_paid'] ?? 0);
                    $accountId = $validated['financial_account_id'] ?? null;
                    if ($amount > 0 && $accountId) {
                        $account = FinancialAccount::findOrFail($accountId);
                        $previousBalance = (float) ($account->current_balance ?? 0);
                        $newBalance = $previousBalance + $amount;

                        $account->update(['current_balance' => $newBalance]);

                        $this->recordFinancialIncomeTransaction([
                            'financial_account_id' => $account->id,
                            'transaction_type' => 'income',
                            'source_type' => TransplantAppointment::class,
                            'source_id' => $appointment->id,
                            'amount' => $amount,
                            'previous_balance' => $previousBalance,
                            'new_balance' => $newBalance,
                            'payment_method' => $validated['payment_method'] ?? null,
                            'description' => "Transplant appointment #{$appointment->id} payment",
                            'notes' => "Created by: " . (Auth::user()->name ?? 'system'),
                            'patient_id' => $appointment->patient_id,
                            'created_by' => Auth::id(),
                            'status' => 'completed',
                            'transaction_date' => $validated['payment_date'] ?? now(),
                        ]);

                        app(\App\Services\ServicePaymentAccountingService::class)->recordServicePayment(
                            sourceType: TransplantAppointment::class,
                            sourceId: $appointment->id,
                            cashAccount: $account,
                            grossAmount: (float) ($validated['consultation_fee'] ?? 0),
                            discountAmount: (float) ($validated['discount'] ?? 0),
                            amountPaid: $amount,
                            transactionDate: $validated['payment_date'] ?? now(),
                            descriptionPrefix: 'Transplant Appointment'
                        );
                    } elseif (($validated['payment_status'] ?? '') !== 'Free') {
                        try {
                            app(\App\Services\SalesDiscountAccountingService::class)->recognizeModelOnCreation(
                                $appointment,
                                (float) ($validated['consultation_fee'] ?? 0),
                                (float) ($validated['discount'] ?? 0),
                                $validated['appointment_date'] ?? now(),
                                "Transplant Appointment #{$appointment->id} Revenue"
                            );
                        } catch (\Throwable $e) {
                            \Log::error('Transplant appointment revenue recognition failed: '.$e->getMessage(), [
                                'transplant_appointment_id' => $appointment->id,
                            ]);
                        }
                    }

                    // Safety: ensure a transaction row exists for paid/partial records (no balance changes)
                    $this->ensureAppointmentTransactionRecorded($appointment);

                    return $appointment;
                });
                break;
            } catch (QueryException $e) {
                // Unique constraint collision on (doctor, day, daily_number) — retry
                $sqlState = $e->errorInfo[0] ?? null;
                if ($sqlState === '23000') {
                    $attempts++;
                    continue;
                }
                throw $e;
            }
        }

        if (!$appointment) {
            return back()->with('error', 'Could not allocate a daily queue number. Please try again.')->withInput();
        }

        // TODO: Send notification to transplant doctor

        return redirect()->route('transplant-appointments.show', $appointment)
            ->with('success', '✅ Transplant appointment created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(TransplantAppointment $transplantAppointment)
    {
        $user = Auth::user();
        
        // Data isolation: Transplant doctors can only see their own appointments
        if ($user->role === 'transplant_hear_doctor' && $transplantAppointment->transplant_doctor_id !== $user->id) {
            abort(403, 'You can only view your own appointments.');
        }

        $transplantAppointment->load(['patient', 'transplantDoctor', 'createdBy', 'paymentReceivedBy', 'financialAccount', 'serviceRecords']);

        // Backfill financial transaction history if missing (no balance changes).
        if (in_array($user->role, ['Admin', 'Receptionist', 'HR_Manager'], true)) {
            DB::transaction(function () use ($transplantAppointment) {
                $this->ensureAppointmentTransactionRecorded($transplantAppointment);
            });
        }

        return view('transplant-appointments.show', compact('transplantAppointment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TransplantAppointment $transplantAppointment)
    {
        // Admin/HR_Manager can edit all; Receptionist can edit (without changing fee)
        if (!in_array(Auth::user()->role, ['Admin', 'HR_Manager', 'Receptionist'])) {
            abort(403, 'Only Admin, HR_Manager, and Receptionist can edit transplant appointments.');
        }

        $patients = Patient::orderBy('first_name')->get();
        $transplantDoctors = User::where('role', 'transplant_hear_doctor')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('transplant-appointments.edit', compact('transplantAppointment', 'patients', 'transplantDoctors', 'accounts'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TransplantAppointment $transplantAppointment)
    {
        // Admin/HR_Manager can edit all; Receptionist can edit (without changing fee)
        $user = Auth::user();
        if (!in_array($user->role, ['Admin', 'HR_Manager', 'Receptionist'], true)) {
            abort(403, 'Only Admin, HR_Manager, and Receptionist can edit transplant appointments.');
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'transplant_doctor_id' => 'required|exists:users,id',
            'appointment_date' => 'required|date',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string',
            'consultation_fee' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0|lte:consultation_fee',
            'status' => 'required|in:scheduled,in_progress,completed,cancelled',
            'payment_status' => 'required|in:Paid,Unpaid,Partial,Cancelled,Free',
            'amount_paid' => 'nullable|numeric|min:0',
            'financial_account_id' => 'nullable|exists:financial_accounts,id',
            'payment_method' => 'nullable|in:Cash,Card,Mobile Money,Bank Transfer,Insurance,Check,Online,Other',
        ]);

        // Enforce HR-managed fee for Receptionist
        if ($user->role === 'Receptionist') {
            $transplantDoctor = User::where('id', $validated['transplant_doctor_id'])
                ->where('role', 'transplant_hear_doctor')
                ->first();
            $doctorFee = (float) ($transplantDoctor->consultation_fee ?? 0);
            $validated['consultation_fee'] = $doctorFee;
        }

        // Normalize payment fields if provided
        $hasPaymentUpdate = array_key_exists('payment_status', $validated) || array_key_exists('amount_paid', $validated) || array_key_exists('financial_account_id', $validated);
        $deltaPaid = 0.0;
        $creditAccountId = null;
        $transferFromAccountId = null;
        $transferToAccountId = null;
        $transferAmount = 0.0;

        if ($hasPaymentUpdate) {
            $fee = (float) ($validated['consultation_fee'] ?? $transplantAppointment->consultation_fee ?? 0);
            $discount = (float) ($validated['discount'] ?? $transplantAppointment->discount ?? 0);
            $netFee = max(0.0, $fee - $discount);
            $newStatus = $validated['payment_status'] ?? ($transplantAppointment->payment_status ?? 'Unpaid');
            $newPaid = (float) ($validated['amount_paid'] ?? $transplantAppointment->amount_paid ?? 0);
            $oldPaid = (float) ($transplantAppointment->amount_paid ?? 0);
            $oldAccountId = (int) ($transplantAppointment->financial_account_id ?? 0);
            $newAccountId = (int) ($validated['financial_account_id'] ?? $oldAccountId);

            // Keep consistent rules
            if ($newStatus === 'Free') {
                if ($oldPaid > 0.01) {
                    return back()->with('error', 'Cannot set payment to Free after collecting money. Refund flow is required.')->withInput();
                }
                $validated['consultation_fee'] = 0;
                $validated['discount'] = 0;
                $fee = 0;
                $discount = 0;
                $netFee = 0;
                $newPaid = 0;
                $validated['financial_account_id'] = null;
                $validated['payment_method'] = null;
                $validated['payment_date'] = null;
                $validated['payment_received_by'] = null;
                $newAccountId = 0;
            } elseif ($netFee <= 0.01) {
                // 100% discount -> treat as Free (only if no money collected)
                if ($oldPaid > 0.01) {
                    return back()->with('error', 'Cannot apply 100% discount after collecting money. Refund flow is required.')->withInput();
                }
                $validated['payment_status'] = 'Free';
                $validated['consultation_fee'] = 0;
                $validated['discount'] = 0;
                $fee = 0;
                $discount = 0;
                $netFee = 0;
                $newPaid = 0;
                $validated['financial_account_id'] = null;
                $validated['payment_method'] = null;
                $validated['payment_date'] = null;
                $validated['payment_received_by'] = null;
                $newAccountId = 0;
            } elseif ($newStatus === 'Paid') {
                $newPaid = $netFee;
            } elseif (in_array($newStatus, ['Unpaid', 'Cancelled'], true)) {
                if ($oldPaid > 0) {
                    return back()->with('error', 'Cannot set payment to Unpaid/Cancelled after collecting money. Refund flow is required.')->withInput();
                }
                $newPaid = 0;
            } else { // Partial
                $newPaid = max(0, min($netFee, $newPaid));
                if ($newPaid >= $netFee - 0.01) {
                    $newStatus = 'Paid';
                    $newPaid = $netFee;
                }
            }

            if ($newPaid > $netFee + 0.01) {
                return back()->with('error', 'Paid amount cannot exceed the net fee (after discount).')->withInput();
            }

            if ($netFee < $oldPaid - 0.01) {
                return back()->with('error', 'Discount makes the net fee less than already collected amount. Refund flow is required.')->withInput();
            }

            if ($newPaid < $oldPaid - 0.01) {
                return back()->with('error', 'Reducing paid amount is not supported (refund flow not implemented).')->withInput();
            }

            $deltaPaid = max(0, $newPaid - $oldPaid);
            $creditAccountId = $validated['financial_account_id'] ?? $transplantAppointment->financial_account_id;

            if (($newStatus === 'Paid' || $newStatus === 'Partial') && $deltaPaid > 0 && !$creditAccountId) {
                return back()->withErrors(['financial_account_id' => 'Financial account is required when collecting payment.'])->withInput();
            }
            if (($newStatus === 'Paid' || $newStatus === 'Partial') && $deltaPaid > 0 && empty($validated['payment_method']) && empty($transplantAppointment->payment_method)) {
                return back()->withErrors(['payment_method' => 'Payment method is required when collecting payment.'])->withInput();
            }

            // If appointment is already paid/partial and user changes the financial account without adding new money,
            // we must MOVE the money from old account to new account (otherwise balances become wrong).
            if (in_array($newStatus, ['Paid', 'Partial'], true) && $deltaPaid < 0.01 && $oldPaid > 0.01 && $oldAccountId > 0 && $newAccountId > 0 && $oldAccountId !== $newAccountId) {
                $transferFromAccountId = $oldAccountId;
                $transferToAccountId = $newAccountId;
                $transferAmount = min($oldPaid, $newPaid);
            }

            $validated['payment_status'] = $newStatus;
            $validated['amount_paid'] = $newPaid;
            if ($deltaPaid > 0) {
                $validated['payment_date'] = now();
                $validated['payment_received_by'] = Auth::id();
            }
        }

        $oldDoctorId = (int) ($transplantAppointment->transplant_doctor_id ?? 0);
        $oldDay = $transplantAppointment->appointment_day
            ? Carbon::parse($transplantAppointment->appointment_day)->toDateString()
            : ($transplantAppointment->appointment_date ? Carbon::parse($transplantAppointment->appointment_date)->toDateString() : null);
        $newDoctorId = (int) ($validated['transplant_doctor_id'] ?? $oldDoctorId);
        $newDay = Carbon::parse($validated['appointment_date'])->toDateString();

        // If doctor/day changed, recalc daily_number (do not reorder others)
        $needsDailyNumberRecalc = ($oldDoctorId !== $newDoctorId) || ($oldDay !== $newDay);

        $attempts = 0;
        while ($attempts < 3) {
            try {
                DB::transaction(function () use ($transplantAppointment, $validated, $deltaPaid, $creditAccountId, $user, $transferFromAccountId, $transferToAccountId, $transferAmount, $needsDailyNumberRecalc, $newDoctorId, $newDay) {
                    $validated['appointment_day'] = $newDay;
                    if ($needsDailyNumberRecalc) {
                        $validated['daily_number'] = $this->nextDailyNumber($newDoctorId, $newDay, (int) $transplantAppointment->id);
                    }

                    $transplantAppointment->update($validated);

            // If additional money was collected, credit the account + record transaction
            if ($deltaPaid > 0 && $creditAccountId) {
                $account = FinancialAccount::findOrFail($creditAccountId);
                $previousBalance = (float) ($account->current_balance ?? 0);
                $newBalance = $previousBalance + $deltaPaid;
                $account->update(['current_balance' => $newBalance]);

                $this->recordFinancialIncomeTransaction([
                    'financial_account_id' => $account->id,
                    'transaction_type' => 'income',
                    'source_type' => TransplantAppointment::class,
                    'source_id' => $transplantAppointment->id,
                    'amount' => $deltaPaid,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'payment_method' => $validated['payment_method'] ?? ($transplantAppointment->payment_method ?? null),
                    'description' => "Transplant appointment #{$transplantAppointment->id} payment",
                    'notes' => "Edited by: " . ($user->name ?? 'system'),
                    'patient_id' => $transplantAppointment->patient_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);

                app(\App\Services\ServicePaymentAccountingService::class)->recordServicePayment(
                    sourceType: TransplantAppointment::class,
                    sourceId: $transplantAppointment->id,
                    cashAccount: $account,
                    grossAmount: (float) ($transplantAppointment->consultation_fee ?? 0),
                    discountAmount: (float) ($validated['discount'] ?? $transplantAppointment->discount ?? 0),
                    amountPaid: $deltaPaid,
                    transactionDate: now(),
                    descriptionPrefix: 'Transplant Appointment'
                );
            }

            // Move money between accounts if the financial account was changed for an already-paid/partial appointment
            if ($transferAmount > 0.01 && $transferFromAccountId && $transferToAccountId) {
                $from = FinancialAccount::findOrFail($transferFromAccountId);
                $to = FinancialAccount::findOrFail($transferToAccountId);

                $fromPrev = (float) ($from->current_balance ?? 0);
                $fromNew = $fromPrev - $transferAmount;
                $toPrev = (float) ($to->current_balance ?? 0);
                $toNew = $toPrev + $transferAmount;

                $from->update(['current_balance' => $fromNew]);
                $to->update(['current_balance' => $toNew]);

                $pm = $validated['payment_method'] ?? ($transplantAppointment->payment_method ?? null);

                // Outflow from old account
                $this->recordFinancialIncomeTransaction([
                    'financial_account_id' => $from->id,
                    'transaction_type' => 'transfer_out',
                    'source_type' => TransplantAppointment::class,
                    'source_id' => $transplantAppointment->id,
                    'amount' => $transferAmount,
                    'previous_balance' => $fromPrev,
                    'new_balance' => $fromNew,
                    'payment_method' => $pm,
                    'description' => "Transfer out (account change) for transplant appointment #{$transplantAppointment->id}",
                    'notes' => "Moved payment to account #{$to->id} by: " . ($user->name ?? 'system'),
                    'patient_id' => $transplantAppointment->patient_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);

                // Inflow to new account
                $this->recordFinancialIncomeTransaction([
                    'financial_account_id' => $to->id,
                    'transaction_type' => 'transfer_in',
                    'source_type' => TransplantAppointment::class,
                    'source_id' => $transplantAppointment->id,
                    'amount' => $transferAmount,
                    'previous_balance' => $toPrev,
                    'new_balance' => $toNew,
                    'payment_method' => $pm,
                    'description' => "Transfer in (account change) for transplant appointment #{$transplantAppointment->id}",
                    'notes' => "Moved from account #{$from->id} by: " . ($user->name ?? 'system'),
                    'patient_id' => $transplantAppointment->patient_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);
            }

            // Safety: ensure a transaction row exists for paid/partial records (no balance changes)
            $this->ensureAppointmentTransactionRecorded($transplantAppointment);
                });
                break;
            } catch (QueryException $e) {
                $sqlState = $e->errorInfo[0] ?? null;
                if ($sqlState === '23000') {
                    $attempts++;
                    continue;
                }
                throw $e;
            }
        }

        if ($attempts >= 3) {
            return back()->with('error', 'Could not allocate a daily queue number. Please try again.')->withInput();
        }

        return redirect()->route('transplant-appointments.show', $transplantAppointment)
            ->with('success', '✅ Transplant appointment updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TransplantAppointment $transplantAppointment)
    {
        // Only Admin can delete
        if (Auth::user()->role !== 'Admin') {
            abort(403, 'Only Admin can delete transplant appointments.');
        }

        $transplantAppointment->delete();

        return redirect()->route('transplant-appointments.index')
            ->with('success', '✅ Transplant appointment deleted successfully!');
    }

    /**
     * Update appointment status
     */
    public function updateStatus(Request $request, TransplantAppointment $transplantAppointment)
    {
        $user = Auth::user();
        
        // Only transplant doctor can update status
        if ($user->role !== 'transplant_hear_doctor' || $transplantAppointment->transplant_doctor_id !== $user->id) {
            abort(403, 'Only the assigned transplant doctor can update appointment status.');
        }

        $validated = $request->validate([
            'status' => 'required|in:scheduled,in_progress,completed,cancelled',
        ]);

        $oldStatus = $transplantAppointment->status;
        $newStatus = $validated['status'];

        // Validate status transitions
        if ($oldStatus === 'scheduled' && !in_array($newStatus, ['in_progress', 'cancelled'])) {
            return back()->with('error', 'Invalid status transition from scheduled.');
        }
        if ($oldStatus === 'in_progress' && !in_array($newStatus, ['completed', 'cancelled'])) {
            return back()->with('error', 'Invalid status transition from in_progress.');
        }
        if ($oldStatus === 'completed' || $oldStatus === 'cancelled') {
            return back()->with('error', 'Cannot change status of completed or cancelled appointments.');
        }

        if ($newStatus === 'completed') {
            $transplantAppointment->completed_at = now();
        }

        $transplantAppointment->update($validated);

        return back()->with('success', '✅ Appointment status updated successfully!');
    }

    /**
     * Process payment for appointment
     */
    public function processPayment(Request $request, TransplantAppointment $transplantAppointment)
    {
        // Only Receptionist, Admin can process payments
        $role = strtolower(trim(Auth::user()->role ?? ''));
        if (!in_array($role, ['receptionist', 'admin'], true)) {
            abort(403, 'Only Receptionist and Admin can process payments.');
        }

        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Card,Mobile Money,Bank Transfer,Insurance,Check,Online,Other',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'discount' => 'nullable|numeric|min:0',
        ]);

        $fee = (float) ($transplantAppointment->consultation_fee ?? 0);
        $currentPaid = (float) $transplantAppointment->amount_paid;
        $existingDiscount = (float) ($transplantAppointment->discount ?? 0);
        $newDiscount = array_key_exists('discount', $validated) ? (float)($validated['discount'] ?? 0) : $existingDiscount;
        $newDiscount = max(0.0, $newDiscount);

        if ($newDiscount > $fee + 0.01) {
            return back()->with('error', 'Discount cannot be greater than the consultation fee.');
        }

        $netFee = max(0.0, $fee - $newDiscount);
        if (($transplantAppointment->payment_status ?? '') === 'Free' || $netFee <= 0.01) {
            return back()->with('error', 'This appointment is marked as Free (no payment to collect).');
        }

        // Prevent discount from making net fee lower than already collected (no refund flow here)
        if ($currentPaid > $netFee + 0.01) {
            return back()->with('error', 'Discount is too high because there is already collected payment. Please refund first or lower the discount.');
        }

        $amountPaid = (float)$validated['amount_paid'];
        $totalFee = $netFee;
        $remainingBefore = max(0, $totalFee - $currentPaid);
        $creditedAmount = min($remainingBefore, $amountPaid);
        $newPaid = $currentPaid + $creditedAmount;

        // Determine payment status
        if ($newPaid >= $totalFee - 0.01) {
            $paymentStatus = 'Paid';
        } elseif ($newPaid > 0) {
            $paymentStatus = 'Partial';
        } else {
            $paymentStatus = 'Unpaid';
        }

        DB::transaction(function () use ($validated, $transplantAppointment, $creditedAmount, $newPaid, $paymentStatus, $newDiscount) {
            $transplantAppointment->update([
                'discount' => $newDiscount,
                'amount_paid' => $newPaid,
                'payment_status' => $paymentStatus,
                'payment_method' => $validated['payment_method'],
                'financial_account_id' => $validated['financial_account_id'],
                'payment_date' => now(),
                'payment_received_by' => Auth::id(),
            ]);

            if ($creditedAmount > 0) {
                $account = FinancialAccount::findOrFail($validated['financial_account_id']);
                $previousBalance = (float) ($account->current_balance ?? 0);
                $newBalance = $previousBalance + $creditedAmount;
                $account->update(['current_balance' => $newBalance]);

                $this->recordFinancialIncomeTransaction([
                    'financial_account_id' => $account->id,
                    'transaction_type' => 'income',
                    'source_type' => TransplantAppointment::class,
                    'source_id' => $transplantAppointment->id,
                    'amount' => $creditedAmount,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'payment_method' => $validated['payment_method'],
                    'description' => "Transplant appointment #{$transplantAppointment->id} payment",
                    'notes' => "Processed by: " . (Auth::user()->name ?? 'system'),
                    'patient_id' => $transplantAppointment->patient_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);

                app(\App\Services\ServicePaymentAccountingService::class)->recordServicePayment(
                    sourceType: TransplantAppointment::class,
                    sourceId: $transplantAppointment->id,
                    cashAccount: $account,
                    grossAmount: (float) ($transplantAppointment->consultation_fee ?? 0),
                    discountAmount: (float) $newDiscount,
                    amountPaid: $creditedAmount,
                    transactionDate: now(),
                    descriptionPrefix: 'Transplant Appointment'
                );
            }

            // Safety: ensure a transaction row exists for paid/partial records (no balance changes)
            $this->ensureAppointmentTransactionRecorded($transplantAppointment);
        });

        $msg = '✅ Payment processed successfully!';
        if ($creditedAmount < $amountPaid) {
            $msg .= ' (Amount exceeded remaining balance; only the remaining balance was recorded.)';
        }
        return back()->with('success', $msg);
    }

    /**
     * Generate A5 PDF slip for transplant appointment
     */
    public function generatePdf(TransplantAppointment $transplantAppointment)
    {
        $user = Auth::user();

        // Data isolation: transplant doctors can only print their own appointments
        if ($user->role === 'transplant_hear_doctor' && $transplantAppointment->transplant_doctor_id !== $user->id) {
            abort(403, 'You can only print your own appointments.');
        }

        $transplantAppointment->load(['patient', 'transplantDoctor']);

        $pdf = Pdf::loadView('transplant-appointments.pdf', compact('transplantAppointment'))
            ->setPaper('a5', 'portrait');

        $patientName = trim(($transplantAppointment->patient->first_name ?? '') . '_' . ($transplantAppointment->patient->last_name ?? ''));
        $patientName = $patientName !== '_' ? $patientName : 'Patient';
        $fileName = 'Transplant_Appointment_' . $transplantAppointment->id . '_' . $patientName . '.pdf';

        return $pdf->stream($fileName);
    }
}
