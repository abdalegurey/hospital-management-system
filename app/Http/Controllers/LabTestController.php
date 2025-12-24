<?php

namespace App\Http\Controllers;

use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Events\LabTestRequested;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;

class LabTestController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
        // Doctors create requests; Lab Technicians/Admin manage them
        $this->middleware('can:is_doctor')->only(['create', 'store']);
        // Protect mutating actions for lab technicians/admin
        $this->middleware('can:manage_lab')->only(['edit', 'update', 'updateStatus', 'uploadResult', 'destroy']);
    }

    /**
     * Display all lab tests
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'start_date', 'end_date']);
        $query = LabTest::with(['patient', 'doctor', 'appointment'])
            ->when($filters['search'] ?? null, function ($query) use ($filters) {
                $query->where('test_name', 'like', "%{$filters['search']}%")
                    ->orWhereHas('patient', function ($q) use ($filters) {
                        $q->where('first_name', 'like', "%{$filters['search']}%")
                          ->orWhere('last_name', 'like', "%{$filters['search']}%");
                    });
            })
            ->when($filters['status'] ?? null, function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when($filters['start_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('requested_at', '>=', $filters['start_date']);
            })
            ->when($filters['end_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('requested_at', '<=', $filters['end_date']);
            });

        // Role scoping with payment enforcement
        $user = auth()->user();
        $columnRole = $user->role;
        $hasSpatieRole = method_exists($user, 'hasRole');
        $isDoctor = $columnRole === 'Doctor' || ($hasSpatieRole && $user->hasRole('Doctor'));
        $isLabTech = in_array($columnRole, ['Lab Technician', 'Lab_Technician'], true) || ($hasSpatieRole && $user->hasRole('Lab_Technician'));
        $isAdmin = in_array($columnRole, ['Admin', 'admin'], true) || ($hasSpatieRole && $user->hasRole('Admin'));

        if ($isDoctor) {
            // Doctors see only their own requests
            if (!$user->doctor) {
                abort(403);
            }
            $query->where('doctor_id', $user->doctor->id);
        } elseif ($isLabTech) {
            // Lab Technicians ONLY see PAID tests (payment enforcement)
            $query->where('payment_status', 'Paid');
        } elseif (!$isAdmin) {
            // Only Admin, Doctor, Lab Technician can access
            abort(403);
        }
        // Admin sees all tests regardless of payment status

        $tests = $query->orderBy('requested_at', 'desc')->paginate(15);

        $statusOptions = LabTest::getStatusOptions();

        return view('lab-tests.index', compact('tests', 'statusOptions', 'filters'));
    }

    /**
     * Create lab test request
     */
    public function create(Request $request)
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();
        $appointments = Appointment::with(['patient', 'doctor'])
            ->orderBy('appointment_date', 'desc')
            ->get();

        // Get all lab tests grouped by category
        $testsByCategory = \App\Models\LabTestCategory::getTestsByCategory();

        $prefill = [
            'appointment_id' => $request->get('appointment_id'),
            'patient_id' => $request->get('patient_id'),
            'doctor_id' => $request->get('doctor_id'),
        ];

        return view('lab-tests.create', compact('patients', 'doctors', 'appointments', 'testsByCategory', 'prefill'));
    }

    /**
     * Store lab test request
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'appointment_id' => 'required|exists:appointments,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'test_ids' => 'required|array|min:1',
            'test_ids.*' => 'required|exists:lab_test_categories,id',
            'test_description' => 'nullable|string',
        ]);

        // Create ONE lab test request with multiple test items
        $labTest = LabTest::create([
            'appointment_id' => $validated['appointment_id'],
            'patient_id' => $validated['patient_id'],
            'doctor_id' => $validated['doctor_id'],
            'test_name' => 'Multiple Tests', // Will show list in details
            'test_description' => $validated['test_description'] ?? null,
            'status' => 'Requested',
            'payment_status' => 'Pending',
            'requested_at' => now(),
        ]);

        // Attach selected tests
        $totalFee = 0;
        foreach ($validated['test_ids'] as $testId) {
            $testCategory = \App\Models\LabTestCategory::find($testId);
            if ($testCategory) {
                \App\Models\LabTestRequestItem::create([
                    'lab_test_id' => $labTest->id,
                    'lab_test_category_id' => $testCategory->id,
                    'test_price' => $testCategory->default_price,
                    'result_status' => 'Pending',
                ]);
                $totalFee += $testCategory->default_price;
            }
        }

        // Update total test fee
        $labTest->update(['test_fee' => $totalFee]);

        // ✅ Dispatch event - Lab Dashboard receives update in real-time
        LabTestRequested::dispatch($labTest);

        // ✅ Auto-generate invoice for lab test
        $this->invoiceService->generateLabTestInvoice($labTest);

        // 🔔 Notify receptionist about new lab request
        \App\Services\NotificationService::notifyReceptionistLabRequest($labTest);

        return redirect()->route('lab-tests.index')
            ->with('success', 'Lab test request submitted successfully! Total: $' . number_format($totalFee, 2));
    }

    /**
     * Display lab test details
     */
    public function show(LabTest $labTest)
    {
        // Authorization: only assigned doctor, lab technician, or admin can view
        $user = auth()->user();
        if ($user->role === 'Doctor') {
            if (!$user->doctor || $user->doctor->id !== (int) $labTest->doctor_id) {
                abort(403);
            }
            // PAYMENT ENFORCEMENT: Doctor can only view test details if payment is completed
            // If unpaid, hide results
            if ($labTest->payment_status !== 'Paid' && $labTest->results) {
                $labTest->results = null; // Hide results from doctor if unpaid
                $labTest->result_file = null;
                $labTest->result_notes = null;
            }
        } elseif ($user->role === 'Lab Technician') {
            // Lab technician can only view paid tests
            if ($labTest->payment_status !== 'Paid') {
                abort(403, 'This test has not been paid. Please contact reception for payment processing.');
            }
        }
        // Admin can see everything regardless of payment status

        $labTest->load(['patient', 'doctor', 'appointment', 'voiceNotes', 'technicianUser']);
        return view('lab-tests.show', compact('labTest'));
    }

    /**
     * Edit lab test
     */
    public function edit(LabTest $labTest)
    {
        $labTest->load(['patient', 'doctor']);
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();

        return view('lab-tests.edit', compact('labTest', 'patients', 'doctors'));
    }

    /**
     * Update lab test
     */
    public function update(Request $request, LabTest $labTest)
    {
        $validated = $request->validate([
            'test_name' => 'required|string|max:255',
            'test_description' => 'nullable|string',
        ]);

        $labTest->update($validated);

        return redirect()->route('lab-tests.show', $labTest)
            ->with('success', 'Lab test updated successfully');
    }

    /**
     * Update lab test status
     */
    public function updateStatus(Request $request, LabTest $labTest)
    {
        // PAYMENT ENFORCEMENT: Lab technicians can only process PAID tests
        if (auth()->user()->role === 'Lab Technician' && $labTest->payment_status !== 'Paid') {
            return back()->with('error', 'This test cannot be processed. Payment has not been received. Please contact reception.');
        }

        $validated = $request->validate([
            'status' => 'required|in:Requested,In Progress,Completed,Cancelled',
            'results' => 'nullable|string',
            'result_notes' => 'nullable|string',
            'result_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,txt|max:10240',
        ]);

        $updates = [];

        // Optional file upload
        if ($request->hasFile('result_file')) {
            if ($labTest->result_file) {
                Storage::disk('public')->delete($labTest->result_file);
            }
            $updates['result_file'] = $request->file('result_file')->store('lab-results', 'public');
        }

        if (array_key_exists('results', $validated)) {
            $updates['results'] = $validated['results'];
        }
        if (array_key_exists('result_notes', $validated) && Schema::hasColumn('lab_tests', 'result_notes')) {
            $updates['result_notes'] = $validated['result_notes'];
        }

        $updates['status'] = $validated['status'];
        if ($validated['status'] === 'Completed') {
            $updates['completed_at'] = now();
            if (Schema::hasColumn('lab_tests', 'technician_user_id')) {
                $updates['technician_user_id'] = auth()->id();
            }
        } else {
            $updates['completed_at'] = null;
        }

        $labTest->update($updates);

        if ($labTest->status === 'Completed') {
            \App\Events\LabTestCompleted::dispatch($labTest);
            // 🔔 Notify doctor that lab results are ready
            \App\Services\NotificationService::notifyDoctorLabResultReady($labTest);
        }

        return back()->with('success', 'Lab test status updated');
    }

    /**
     * Upload lab test result file
     */
    public function uploadResult(Request $request, LabTest $labTest)
    {
        // PAYMENT ENFORCEMENT: Lab technicians can only submit results for PAID tests
        if (auth()->user()->role === 'Lab Technician' && $labTest->payment_status !== 'Paid') {
            return back()->with('error', 'Results cannot be submitted. Payment has not been received. Please contact reception.');
        }

        $validated = $request->validate([
            'result_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,txt|max:10240',
            'results' => 'nullable|string',
            'result_notes' => 'nullable|string',
        ]);

        if (!$request->hasFile('result_file') && empty($validated['results'])) {
            return back()->withErrors(['results' => 'Please provide a result summary or upload a result file.']);
        }

        $updates = [];
        if ($request->hasFile('result_file')) {
            if ($labTest->result_file) {
                Storage::disk('public')->delete($labTest->result_file);
            }
            $updates['result_file'] = $request->file('result_file')->store('lab-results', 'public');
        }
        if (!empty($validated['results'])) {
            $updates['results'] = $validated['results'];
        }
        if (!empty($validated['result_notes']) && Schema::hasColumn('lab_tests', 'result_notes')) {
            $updates['result_notes'] = $validated['result_notes'];
        }
        $updates['status'] = 'Completed';
        $updates['completed_at'] = now();
        if (Schema::hasColumn('lab_tests', 'technician_user_id')) {
            $updates['technician_user_id'] = auth()->id();
        }

        $labTest->update($updates);
        \App\Events\LabTestCompleted::dispatch($labTest);
        
        // 🔔 Notify doctor that lab results are ready
        \App\Services\NotificationService::notifyDoctorLabResultReady($labTest);

        return back()->with('success', 'Lab test results submitted successfully');
    }

    /**
     * Delete lab test
     */
    public function destroy(LabTest $labTest)
    {
        if ($labTest->result_file) {
            Storage::disk('public')->delete($labTest->result_file);
        }

        $labTest->delete();
        return redirect()->route('lab-tests.index')
            ->with('success', 'Lab test deleted successfully');
    }

    /**
     * Download/stream the stored result file without needing a public symlink
     */
    public function downloadResult(LabTest $labTest)
    {
        if (!$labTest->result_file) {
            abort(404);
        }
        $disk = Storage::disk('public');
        if (!$disk->exists($labTest->result_file)) {
            abort(404);
        }
        // Let the browser handle (download or inline depending on type)
        return response()->file($disk->path($labTest->result_file));
    }

    /**
     * Generate Lab Request Sheet PDF
     */
    public function generateRequestPdf(LabTest $labTest)
    {
        $labTest->load(['patient', 'doctor', 'appointment', 'requestItems.testCategory']);
        
        $pdf = \PDF::loadView('lab-tests.request-pdf', compact('labTest'))
            ->setPaper('a5', 'portrait');
        return $pdf->stream('Lab_Request_' . $labTest->id . '.pdf');
    }

    /**
     * Generate Lab Result Report PDF
     */
    public function generateResultPdf(LabTest $labTest)
    {
        // Only show results if paid
        if (auth()->user()->role === 'Doctor' && $labTest->payment_status !== 'Paid') {
            abort(403, 'Payment required to view results');
        }

        $labTest->load(['patient', 'doctor', 'appointment', 'requestItems.testCategory', 'technicianUser']);
        
        $pdf = \PDF::loadView('lab-tests.result-pdf', compact('labTest'))
            ->setPaper('a5', 'portrait');
        return $pdf->stream('Lab_Result_' . $labTest->id . '.pdf');
    }
}

