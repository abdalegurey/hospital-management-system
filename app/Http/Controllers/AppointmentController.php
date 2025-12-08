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
        $filters = $request->only(['search', 'status', 'payment_status', 'start_date', 'end_date']);
        
        if ($user->role === 'Doctor') {
            $query = Appointment::where('doctor_id', $user->doctor->id)
                ->with(['patient', 'doctor', 'department']);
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
                        ->orWhere('last_name', 'like', "%{$searchTerm}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$searchTerm}%"]);
                  });
            });
        }

        // Filter by status
        if ($filters['status'] ?? null) {
            $query->where('status', $filters['status']);
        }

        // Filter by payment status
        if ($filters['payment_status'] ?? null) {
            $query->where('payment_status', $filters['payment_status']);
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
            'payment_status' => 'required|in:Paid,Unpaid,Partial,Free',
            'amount_paid' => 'nullable|numeric|min:0',
            'consultation_fee' => 'nullable|numeric|min:0',
        ]);

        // Handle checkbox values
        $validated['is_emergency'] = $request->has('is_emergency') ? (bool)$request->input('is_emergency') : false;

        $doctor = Doctor::findOrFail($validated['doctor_id']);
        $validated['status'] = 'Scheduled';
        
        $paymentStatus = $validated['payment_status'];
        $doctorFee = $doctor->consultation_fee ?? 0;
        
        // Set consultation_fee based on payment status
        if ($paymentStatus === 'Free') {
            $validated['consultation_fee'] = 0;
            $validated['amount_paid'] = 0;
            $validated['is_free'] = true;
        } elseif ($paymentStatus === 'Unpaid') {
            // For unpaid, consultation_fee should be 0 so it doesn't count in revenue
            $validated['consultation_fee'] = 0;
            $validated['amount_paid'] = 0;
            $validated['is_free'] = false;
        } elseif ($paymentStatus === 'Partial') {
            // For partial, consultation_fee should be the doctor's fee
            $validated['consultation_fee'] = $doctorFee;
            $validated['amount_paid'] = $validated['amount_paid'] ?? 0;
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
            'payment_status' => 'required|in:Paid,Unpaid,Partial,Free',
            'amount_paid' => 'nullable|numeric|min:0',
            'consultation_fee' => 'nullable|numeric|min:0',
        ]);

        // Handle checkbox values
        $validated['is_emergency'] = $request->has('is_emergency') ? (bool)$request->input('is_emergency') : false;

        $doctor = Doctor::findOrFail($validated['doctor_id']);
        $paymentStatus = $validated['payment_status'];
        $doctorFee = $doctor->consultation_fee ?? 0;
        
        // Set consultation_fee based on payment status
        if ($paymentStatus === 'Free') {
            $validated['consultation_fee'] = 0;
            $validated['amount_paid'] = 0;
            $validated['is_free'] = true;
        } elseif ($paymentStatus === 'Unpaid') {
            // For unpaid, consultation_fee should be 0 so it doesn't count in revenue
            $validated['consultation_fee'] = 0;
            $validated['amount_paid'] = 0;
            $validated['is_free'] = false;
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

        $appointment->update($validated);

        return redirect()->route('appointments.show', $appointment)
            ->with('success', 'Appointment updated successfully');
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
        ]);

        $amountPaid = (float) $validated['amount_paid'];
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
            $appointment->consultation_fee = $actualDoctorFee;
        }
        
        $totalFee = (float) $appointment->consultation_fee;
        $newTotalPaid = $currentPaid + $amountPaid;

        // Check if amount exceeds total fee
        if ($newTotalPaid > $totalFee) {
            return back()->with('error', 'Payment amount cannot exceed the total consultation fee of $' . number_format($totalFee, 2));
        }

        // Update payment status
        if ($newTotalPaid >= $totalFee) {
            $appointment->payment_status = 'Paid';
            $appointment->amount_paid = $totalFee;
        } elseif ($newTotalPaid > 0) {
            $appointment->payment_status = 'Partial';
            $appointment->amount_paid = $newTotalPaid;
        } else {
            $appointment->payment_status = 'Unpaid';
            $appointment->amount_paid = 0;
            // Set consultation_fee back to 0 when unpaid
            $appointment->consultation_fee = 0;
        }

        $appointment->payment_date = now();
        $appointment->payment_received_by = $user->id;
        $appointment->save();

        $message = 'Payment of $' . number_format($amountPaid, 2) . ' processed successfully.';
        if ($appointment->payment_status === 'Paid') {
            $message .= ' Appointment is now fully paid.';
        } elseif ($appointment->payment_status === 'Partial') {
            $remaining = $totalFee - $newTotalPaid;
            $message .= ' Remaining balance: $' . number_format($remaining, 2);
        }

        return back()->with('success', $message);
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
            $appointment->consultation_fee = 0;
            $appointment->amount_paid = 0;
            $appointment->is_free = true;
        } elseif ($paymentStatus === 'Unpaid') {
            // For unpaid, consultation_fee should be 0 so it doesn't count in revenue
            $appointment->consultation_fee = 0;
            $appointment->amount_paid = 0;
            $appointment->is_free = false;
        } elseif ($paymentStatus === 'Partial') {
            // For partial, consultation_fee should be the doctor's fee
            $appointment->consultation_fee = $doctorFee;
            // Keep existing amount_paid if it exists, otherwise set to half
            if (($appointment->amount_paid ?? 0) == 0) {
                $appointment->amount_paid = $doctorFee / 2;
            }
            $appointment->is_free = false;
        } else { // Paid
            // For paid, consultation_fee should be the doctor's fee
            $appointment->consultation_fee = $doctorFee;
            $appointment->amount_paid = $doctorFee;
            $appointment->payment_date = now();
            $appointment->payment_received_by = $user->id;
            $appointment->is_free = false;
        }

        $appointment->payment_status = $paymentStatus;
        $appointment->save();

        return back()->with('success', 'Payment status updated to ' . $paymentStatus . ' successfully.');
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
