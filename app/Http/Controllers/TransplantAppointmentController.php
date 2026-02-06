<?php

namespace App\Http\Controllers;

use App\Models\TransplantAppointment;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TransplantAppointmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user();
        
        // Data isolation: Transplant doctors only see their own appointments
        if ($user->role === 'transplant_hear_doctor') {
            $appointments = TransplantAppointment::where('transplant_doctor_id', $user->id)
                ->with(['patient', 'transplantDoctor'])
                ->orderBy('appointment_date', 'desc')
                ->paginate(15);
        } else {
            // Admin, Receptionist, HR_Manager can see all
            $appointments = TransplantAppointment::with(['patient', 'transplantDoctor'])
                ->orderBy('appointment_date', 'desc')
                ->paginate(15);
        }

        return view('transplant-appointments.index', compact('appointments'));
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
            'payment_status' => 'required|in:Paid,Unpaid,Partial,Cancelled',
            'amount_paid' => 'nullable|numeric|min:0',
            'financial_account_id' => 'nullable|exists:financial_accounts,id',
        ]);

        // Validate financial_account_id is required when payment is Paid or Partial
        if (in_array($validated['payment_status'], ['Paid', 'Partial'])) {
            $request->validate([
                'financial_account_id' => 'required|exists:financial_accounts,id',
                'payment_method' => 'required|in:Cash,Card,Mobile Money,Bank Transfer,Insurance,Check,Online,Other',
            ]);
            $validated['financial_account_id'] = $request->input('financial_account_id');
            $validated['payment_method'] = $request->input('payment_method');
        }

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
        
        if ($validated['payment_status'] === 'Paid' || $validated['payment_status'] === 'Partial') {
            $validated['payment_date'] = now();
            $validated['payment_received_by'] = Auth::id();
        }

        $appointment = TransplantAppointment::create($validated);

        // TODO: Send notification to transplant doctor
        // TODO: Create accounting transaction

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

        return view('transplant-appointments.show', compact('transplantAppointment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TransplantAppointment $transplantAppointment)
    {
        // Only Admin and HR_Manager can edit fees
        if (!in_array(Auth::user()->role, ['Admin', 'HR_Manager'])) {
            abort(403, 'Only Admin and HR_Manager can edit transplant appointments.');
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
        // Only Admin and HR_Manager can edit
        if (!in_array(Auth::user()->role, ['Admin', 'HR_Manager'])) {
            abort(403, 'Only Admin and HR_Manager can edit transplant appointments.');
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'transplant_doctor_id' => 'required|exists:users,id',
            'appointment_date' => 'required|date',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string',
            'consultation_fee' => 'required|numeric|min:0',
            'status' => 'required|in:scheduled,in_progress,completed,cancelled',
        ]);

        $transplantAppointment->update($validated);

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
        if (!in_array(Auth::user()->role, ['Receptionist', 'Admin'])) {
            abort(403, 'Only Receptionist and Admin can process payments.');
        }

        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => 'required|in:Cash,Card,Mobile Money,Bank Transfer,Insurance,Check,Online,Other',
            'financial_account_id' => 'required|exists:financial_accounts,id',
        ]);

        $amountPaid = (float)$validated['amount_paid'];
        $totalFee = (float)$transplantAppointment->consultation_fee;
        $currentPaid = (float)$transplantAppointment->amount_paid;
        $newPaid = $currentPaid + $amountPaid;

        // Determine payment status
        if ($newPaid >= $totalFee - 0.01) {
            $paymentStatus = 'Paid';
        } elseif ($newPaid > 0) {
            $paymentStatus = 'Partial';
        } else {
            $paymentStatus = 'Unpaid';
        }

        $transplantAppointment->update([
            'amount_paid' => $newPaid,
            'payment_status' => $paymentStatus,
            'payment_method' => $validated['payment_method'],
            'financial_account_id' => $validated['financial_account_id'],
            'payment_date' => now(),
            'payment_received_by' => Auth::id(),
        ]);

        // TODO: Create accounting transaction

        return back()->with('success', '✅ Payment processed successfully!');
    }
}
