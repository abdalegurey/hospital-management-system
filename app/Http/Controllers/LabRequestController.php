<?php

namespace App\Http\Controllers;

use App\Models\LabRequest;
use App\Models\LabTestManagement;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Models\LabResult;
use App\Events\LabRequestCreated;
use App\Events\LabRequestPaid;
use App\Events\LabResultUploaded;
use Illuminate\Http\Request;
use PDF;

class LabRequestController extends Controller
{
    /**
     * Display lab requests based on user role
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = LabRequest::with(['patient', 'doctor', 'labResults']);

        // Role-based filtering
        if ($user->role === 'Doctor') {
            $query->where('doctor_id', $user->doctor->id);
        } elseif ($user->role === 'Receptionist') {
            // Receptionist sees Pending Payment requests
            $query->whereIn('status', ['Pending Payment', 'Processing']);
        } elseif ($user->role === 'Lab Technician') {
            // Lab Technician sees only Processing requests
            $query->where('status', 'Processing');
        }

        // Filters
        if ($request->filled('search')) {
            $query->whereHas('patient', function($q) use ($request) {
                $q->where('first_name', 'like', "%{$request->search}%")
                  ->orWhere('last_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('requested_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('requested_at', '<=', $request->to_date);
        }

        $requests = $query->orderBy('requested_at', 'desc')->paginate(15);
        $filters = $request->only(['search', 'status', 'from_date', 'to_date']);

        return view('lab-requests.index', compact('requests', 'filters'));
    }

    /**
     * Show form for doctor to create lab request
     */
    public function create(Request $request)
    {
        if (auth()->user()->role !== 'Doctor' && auth()->user()->role !== 'Admin') {
            abort(403, 'Only doctors can create lab requests');
        }

        $patients = Patient::orderBy('first_name')->get();
        $tests = LabTestManagement::active()->orderBy('category')->orderBy('test_name')->get()->groupBy('category');
        
        $prefill = [
            'patient_id' => $request->get('patient_id'),
            'appointment_id' => $request->get('appointment_id'),
        ];

        return view('lab-requests.create', compact('patients', 'tests', 'prefill'));
    }

    /**
     * Store lab request
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'selected_tests' => 'required|array|min:1',
            'selected_tests.*' => 'exists:lab_tests_management,id',
            'doctor_notes' => 'nullable|string',
        ]);

        // Get doctor ID
        $doctor = auth()->user()->doctor;
        if (!$doctor) {
            return back()->with('error', 'Doctor profile not found');
        }

        // Calculate total
        $tests = LabTestManagement::whereIn('id', $validated['selected_tests'])->get();
        $total = $tests->sum('price');

        $labRequest = LabRequest::create([
            'patient_id' => $validated['patient_id'],
            'doctor_id' => $doctor->id,
            'appointment_id' => $validated['appointment_id'],
            'selected_tests' => $validated['selected_tests'],
            'total_amount' => $total,
            'status' => 'Pending Payment',
            'doctor_notes' => $validated['doctor_notes'],
            'requested_at' => now(),
        ]);

        // Trigger notification to Lab Technicians
        event(new LabRequestCreated($labRequest));

        return redirect()->route('lab-requests.show', $labRequest)
            ->with('success', 'Lab request created successfully! Total: $' . number_format($total, 2));
    }

    /**
     * Display lab request details
     */
    public function show(LabRequest $labRequest)
    {
        $labRequest->load(['patient', 'doctor', 'appointment', 'labResults.labTest', 'labResults.technician']);
        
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

        return view('lab-requests.payment', compact('labRequest'));
    }

    /**
     * Process payment with discount (Receptionist)
     */
    public function processPayment(Request $request, LabRequest $labRequest)
    {
        if (auth()->user()->role !== 'Receptionist' && auth()->user()->role !== 'Admin') {
            abort(403);
        }

        $validated = $request->validate([
            'discount' => 'nullable|numeric|min:0|max:' . $labRequest->total_amount,
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string',
            'payment_notes' => 'nullable|string|max:500',
        ]);

        $discount = $validated['discount'] ?? 0;
        $paidAmount = $validated['paid_amount'];
        $expectedAmount = $labRequest->total_amount - $discount;

        // Validate paid amount matches (total - discount)
        if (abs($paidAmount - $expectedAmount) > 0.01) {
            return back()->withErrors(['paid_amount' => 'Paid amount must equal Total Amount - Discount'])->withInput();
        }

        $labRequest->update([
            'discount' => $discount,
            'paid_amount' => $paidAmount,
            'payment_method' => $validated['payment_method'],
            'payment_notes' => $validated['payment_notes'] ?? null,
            'payment_status' => 'Paid',
            'status' => 'Processing',
            'paid_at' => now(),
        ]);

        // Trigger notification to Lab Technicians
        event(new LabRequestPaid($labRequest));
        
        // Also send direct notification to lab technicians
        $this->notifyLabTechnicians($labRequest);

        return redirect()->route('lab-tests.payments.index')
            ->with('success', 'Payment processed successfully! Amount paid: ₹' . number_format($paidAmount, 2));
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
            'status' => 'Processing',
            'paid_at' => now(),
        ]);

        // Trigger notification to Lab Technicians
        event(new LabRequestPaid($labRequest));
        
        // Also send direct notification to lab technicians
        $this->notifyLabTechnicians($labRequest);

        return redirect()->back()->with('success', 'Payment confirmed! Request is now processing and visible to Lab Technician.');
    }

    /**
     * Generate Lab Request PDF
     */
    public function generateRequestPDF(LabRequest $labRequest)
    {
        // Load relationships only (testDetails is accessed via method, not relationship)
        $labRequest->load(['patient', 'doctor']);
        
        $pdf = PDF::loadView('lab-requests.pdf', compact('labRequest'));
        
        return $pdf->stream('Lab_Request_' . $labRequest->id . '.pdf');
    }

    /**
     * Generate Lab Results PDF
     */
    public function generateResultsPDF(LabRequest $labRequest)
    {
        if ($labRequest->status !== 'Completed') {
            return back()->with('error', 'Results are not complete yet.');
        }

        $labRequest->load(['patient', 'doctor', 'labResults.labTest', 'labResults.technician']);
        
        $pdf = PDF::loadView('lab-results.pdf', compact('labRequest'));
        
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
        $query = LabRequest::with(['patient', 'doctor', 'labResults'])
            ->ownedBy($doctorId);

        // Filters
        if ($request->filled('search')) {
            $query->whereHas('patient', function($q) use ($request) {
                $q->where('first_name', 'like', "%{$request->search}%")
                  ->orWhere('last_name', 'like', "%{$request->search}%");
            });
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
        $filters = $request->only(['search', 'payment_status', 'from_date', 'to_date']);

        // Statistics
        $stats = [
            'pending' => LabRequest::ownedBy($doctorId)->where('payment_status', 'Pending')->count(),
            'paid' => LabRequest::ownedBy($doctorId)->where('payment_status', 'Paid')->count(),
            'completed' => LabRequest::ownedBy($doctorId)->where('payment_status', 'Completed')->count(),
            'total_month' => LabRequest::ownedBy($doctorId)->whereMonth('requested_at', now()->month)->count(),
        ];

        return view('lab-requests.my-requests', compact('requests', 'filters', 'stats'));
    }

    /**
     * Show edit form for lab request (doctor only)
     */
    public function edit(LabRequest $labRequest)
    {
        // Use policy authorization
        $this->authorize('update', $labRequest);

        $patients = Patient::orderBy('first_name')->get();
        $tests = LabTestManagement::active()->orderBy('category')->orderBy('test_name')->get()->groupBy('category');
        $labRequest->load(['patient', 'doctor']);

        return view('lab-requests.edit', compact('labRequest', 'patients', 'tests'));
    }

    /**
     * Update lab request (doctor only)
     */
    public function update(Request $request, LabRequest $labRequest)
    {
        // Use policy authorization
        $this->authorize('update', $labRequest);

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'selected_tests' => 'required|array|min:1',
            'selected_tests.*' => 'exists:lab_tests_management,id',
            'doctor_notes' => 'nullable|string',
        ]);

        // Recalculate total
        $tests = LabTestManagement::whereIn('id', $validated['selected_tests'])->get();
        $total = $tests->sum('price');

        $labRequest->update([
            'patient_id' => $validated['patient_id'],
            'selected_tests' => $validated['selected_tests'],
            'total_amount' => $total,
            'doctor_notes' => $validated['doctor_notes'],
        ]);

        return redirect()->route('lab-requests.my-requests')
            ->with('success', 'Lab request updated successfully! New total: $' . number_format($total, 2));
    }

    /**
     * Delete lab request (doctor only)
     */
    public function destroy(LabRequest $labRequest)
    {
        // Use policy authorization
        $this->authorize('delete', $labRequest);

        $requestId = $labRequest->id;
        $labRequest->delete();

        return redirect()->route('lab-requests.my-requests')
            ->with('success', "Lab request #{$requestId} has been deleted successfully.");
    }

    /**
     * View results page for doctor
     */
    public function viewResults(LabRequest $labRequest)
    {
        // Check authorization using policy
        $this->authorize('viewResults', $labRequest);

        $labRequest->load(['patient', 'doctor', 'labResults.labTest', 'labResults.technician']);
        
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

        return redirect()->back()->with('success', 'Lab result recheck requested successfully. Lab Technicians have been notified.');
    }

    /**
     * Helper method to notify lab technicians
     */
    private function notifyLabTechnicians($labRequest)
    {
        $labTechnicians = \App\Models\User::where('role', 'Lab Technician')->get();
        
        $patientName = $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name;
        $doctorName = $labRequest->doctor->first_name . ' ' . $labRequest->doctor->last_name;
        $testNames = collect($labRequest->tests)->pluck('test_name')->join(', ');
        
        foreach ($labTechnicians as $technician) {
            \App\Models\Notification::createNotification(
                userId: $technician->id,
                type: \App\Models\Notification::TYPE_LAB_REQUEST_PAID,
                title: '✅ Lab Test Paid - Ready for Processing',
                message: "Payment confirmed for Lab Request #{$labRequest->id}. Patient: {$patientName}. Tests: {$testNames}",
                data: [
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'patient_name' => $patientName,
                    'doctor_id' => $labRequest->doctor_id,
                    'doctor_name' => $doctorName,
                    'test_names' => $testNames,
                    'total_amount' => $labRequest->total_amount,
                    'paid_at' => now()->format('Y-m-d H:i:s'),
                    'status' => 'Processing',
                ],
                labTestId: null,
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'urgent'
            );
        }
    }
}
