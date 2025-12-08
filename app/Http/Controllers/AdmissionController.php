<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Ward;
use App\Events\AdmissionCreated;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdmissionController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $admissions = Admission::with(['patient', 'doctor', 'ward'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('admissions.index', compact('admissions'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();
        $wards = Ward::where('is_active', true)->orderBy('name')->get();

        $prefill = [
            'patient_id' => $request->get('patient_id'),
            'doctor_id' => $request->get('doctor_id'),
            'returned_lab_result_id' => $request->get('returned_lab_result_id'),
        ];

        return view('admissions.create', compact('patients', 'doctors', 'wards', 'prefill'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'returned_lab_result_id' => 'nullable|exists:lab_requests,id',
            'ward_id' => 'required|exists:wards,id',
            'bed_number' => 'nullable|string|max:50',
            'admission_date' => 'nullable|date',
            'status' => 'nullable|in:Admitted,Under Observation,Recovering,Ready for Discharge,Discharged,Transferred',
            'admission_notes' => 'nullable|string',
        ]);

        $validated['admission_date'] = $validated['admission_date'] ?? now();
        $validated['status'] = $validated['status'] ?? 'Admitted';
        $validated['admitted_by'] = Auth::id();

        $admission = Admission::create($validated);

        // ✅ Automatically mark the lab result as "served" if this admission is linked to a processed lab result
        if ($admission->returned_lab_result_id) {
            $labResult = \App\Models\LabRequest::find($admission->returned_lab_result_id);
            if ($labResult && $labResult->isProcessed()) {
                // The status is automatically "served" now since an admission exists
                // This ensures the lab result will show as "served" in the UI
            }
        }

        // increment ward occupancy
        Ward::where('id', $validated['ward_id'])->increment('occupied_beds');

        // ✅ Dispatch event - Ward Dashboard receives update in real-time
        AdmissionCreated::dispatch($admission);

        $message = 'Patient admitted successfully and ward notified';
        if ($admission->returned_lab_result_id) {
            $message .= '. Lab result #' . $admission->returned_lab_result_id . ' status updated to "Served".';
        }

        return redirect()->route('admissions.show', $admission)
            ->with('success', $message);
    }

    /**
     * Display the specified resource.
     */
    public function show(Admission $admission)
    {
        $admission->load(['patient', 'doctor', 'ward', 'admittedBy', 'dischargedBy']);
        return view('admissions.show', compact('admission'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Admission $admission)
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();
        $wards = Ward::where('is_active', true)->orderBy('name')->get();

        return view('admissions.edit', compact('admission', 'patients', 'doctors', 'wards'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'ward_id' => 'required|exists:wards,id',
            'bed_number' => 'nullable|string|max:50',
            'admission_date' => 'required|date',
            'discharge_date' => 'nullable|date',
            'status' => 'required|in:Admitted,Under Observation,Recovering,Ready for Discharge,Discharged,Transferred',
            'admission_notes' => 'nullable|string',
            'discharge_notes' => 'nullable|string',
        ]);

        $originalWardId = $admission->ward_id;
        $originalStatus = $admission->status;

        // If status becomes Discharged and discharge_date not set, set now and user
        if ($validated['status'] === 'Discharged' && empty($validated['discharge_date'])) {
            $validated['discharge_date'] = now();
            $validated['discharged_by'] = Auth::id();
        }

        $admission->update($validated);

        // Adjust ward occupancy if ward changed
        if ($originalWardId !== (int) $admission->ward_id) {
            Ward::where('id', $originalWardId)->decrement('occupied_beds');
            Ward::where('id', $admission->ward_id)->increment('occupied_beds');
        }

        // If newly discharged and was not discharged before, decrement occupancy
        if ($originalStatus !== 'Discharged' && $admission->status === 'Discharged') {
            Ward::where('id', $admission->ward_id)->decrement('occupied_beds');
        }

        return redirect()->route('admissions.show', $admission)
            ->with('success', 'Admission updated successfully');
    }

    /**
     * Update admission status (e.g., discharge patient)
     */
    public function updateStatus(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'status' => 'required|in:Admitted,Under Observation,Recovering,Ready for Discharge,Discharged,Transferred',
            'discharge_notes' => 'nullable|string',
        ]);

        $oldStatus = $admission->status;
        $admission->update([
            'status' => $validated['status'],
            'discharge_notes' => $validated['discharge_notes'],
        ]);

        // ✅ If patient is being discharged, auto-generate invoice
        if ($validated['status'] === 'Discharged' && $oldStatus !== 'Discharged') {
            $daysAdmitted = $admission->admission_date->diffInDays(now());
            $this->invoiceService->generateAdmissionInvoice($admission, max($daysAdmitted, 1));
            
            // Decrement ward occupancy
            Ward::where('id', $admission->ward_id)->decrement('occupied_beds');
        }

        return redirect()->route('admissions.show', $admission)
            ->with('success', 'Admission status updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Admission $admission)
    {
        // If admission is not discharged, free the bed
        if ($admission->status !== 'Discharged') {
            Ward::where('id', $admission->ward_id)->decrement('occupied_beds');
        }

        $admission->delete();

        return redirect()->route('admissions.index')
            ->with('success', 'Admission deleted successfully');
    }
}
