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
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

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
            'returned_radiology_result_id' => 'nullable|exists:radiology_results,id',
            'ward_id' => 'required|exists:wards,id',
            'bed_number' => 'nullable|string|max:50',
            'admission_date' => 'nullable|date',
            'status' => 'nullable|in:Admitted,Under Observation,Recovering,Ready for Discharge,Discharged,Transferred',
            'admission_notes' => 'nullable|string',
            'nightly_rate' => 'nullable|numeric|min:0',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ]);

        $validated['admission_date'] = $validated['admission_date'] ?? now();
        $validated['status'] = $validated['status'] ?? 'Admitted';
        $validated['admitted_by'] = Auth::id();
        
        // Initialize billing fields
        $validated['nightly_rate'] = $validated['nightly_rate'] ?? 10.00; // Default: $10 per night
        $validated['discount'] = 0;
        $validated['total_amount'] = $validated['nightly_rate']; // Initial: 1 night
        $validated['amount_paid'] = 0;
        $validated['payment_status'] = 'Unpaid';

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

        // ✅ Create follow-up if doctor set follow_up_days (OPTIONAL)
        if ($validated['follow_up_days'] ?? null) {
            $followUpService = app(\App\Services\FollowUpService::class);
            $followUpService->createFollowUp(
                action: $admission,
                patientId: $admission->patient_id,
                doctorId: $admission->doctor_id,
                followUpDays: $validated['follow_up_days'],
                instructions: $validated['follow_up_instructions'] ?? null,
                actionDate: \Carbon\Carbon::parse($admission->admission_date)
            );
        }

        $message = 'Patient admitted successfully and ward notified';
        if ($admission->returned_lab_result_id) {
            $message .= '. Lab result #' . $admission->returned_lab_result_id . ' status updated to "Served".';
        }
        if ($validated['follow_up_days'] ?? null) {
            $followUpDate = \Carbon\Carbon::parse($admission->admission_date)->addDays($validated['follow_up_days'])->format('M d, Y');
            $message .= " Post-discharge follow-up set for {$followUpDate}.";
        }

        return redirect()->route('admissions.show', $admission)
            ->with('success', $message);
    }

    /**
     * Display the specified resource.
     */
    public function show(Admission $admission)
    {
        $admission->load(['patient', 'doctor', 'ward', 'admittedBy', 'dischargedBy', 'paymentReceivedBy', 'payments']);
        
        // Calculate billing
        $billingService = app(\App\Services\AdmissionBillingService::class);
        $billing = $billingService->calculateBill($admission);
        
        return view('admissions.show', compact('admission', 'billing'));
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

    /**
     * Show payment collection form
     */
    public function payment(Admission $admission)
    {
        // Always calculate total: nightly_rate × days
        $daysAdmitted = $admission->admission_date->diffInDays($admission->discharge_date ?? now());
        $daysAdmitted = max($daysAdmitted, 1);
        $admission->calculated_total = $daysAdmitted * $admission->nightly_rate;

        // Get active accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->orderBy('account_name')
            ->get();

        return view('admissions.payment', compact('admission', 'accounts'));
    }

    /**
     * Process payment collection
     */
    public function processPayment(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => 'required|string',
            'payment_notes' => 'nullable|string',
            'financial_account_id' => 'required|exists:financial_accounts,id',
        ]);

        // Always calculate: nightly_rate × days
        $daysAdmitted = $admission->admission_date->diffInDays($admission->discharge_date ?? now());
        $daysAdmitted = max($daysAdmitted, 1);
        $totalAmount = $daysAdmitted * $admission->nightly_rate;

        $currentPaid = $admission->amount_paid ?? 0;
        $newTotalPaid = $currentPaid + $validated['amount_paid'];

        // Determine payment status
        if ($newTotalPaid >= $totalAmount) {
            $paymentStatus = 'Paid';
        } elseif ($newTotalPaid > 0) {
            $paymentStatus = 'Partial';
        } else {
            $paymentStatus = 'Unpaid';
        }

        // Get financial account
        $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);

        DB::beginTransaction();
        try {
            $admission->update([
                'total_amount' => $totalAmount,
                'amount_paid' => $newTotalPaid,
                'payment_status' => $paymentStatus,
                'payment_date' => now(),
                'payment_received_by' => auth()->id(),
                'financial_account_id' => $account->id,
            ]);

            // Record financial transaction if payment was made
            if ($validated['amount_paid'] > 0) {
                $transactionService = app(\App\Services\FinancialTransactionService::class);
                $transactionService->recordIncome(
                    account: $account,
                    amount: $validated['amount_paid'],
                    sourceType: 'App\\Models\\Admission',
                    sourceId: $admission->id,
                    patientId: $admission->patient_id,
                    doctorId: $admission->doctor_id,
                    paymentMethod: $validated['payment_method'],
                    description: "Admission #{$admission->id} Payment",
                    notes: $validated['payment_notes'] ?? null
                );
            }

            DB::commit();

            return redirect()->route('admissions.index')
                ->with('success', 'Payment collected successfully! Total paid: $' . number_format($newTotalPaid, 2));
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Export admissions with payment details as PDF
     */
    public function exportPdf(Request $request)
    {
        $admissions = Admission::with(['patient', 'doctor', 'ward'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate payment statistics
        $totalAdmissions = $admissions->count();
        $paidAdmissions = $admissions->where('payment_status', 'Paid')->count();
        $partialAdmissions = $admissions->where('payment_status', 'Partial')->count();
        $unpaidAdmissions = $admissions->where('payment_status', 'Unpaid')->count();
        
        $totalAmount = 0;
        $totalPaid = 0;
        $totalUnpaid = 0;
        
        foreach ($admissions as $admission) {
            $daysAdmitted = $admission->admission_date->diffInDays($admission->discharge_date ?? now());
            $daysAdmitted = max($daysAdmitted, 1);
            $admissionTotal = $daysAdmitted * $admission->nightly_rate;
            $amountPaid = $admission->amount_paid ?? 0;
            $unpaid = $admissionTotal - $amountPaid;
            
            $totalAmount += $admissionTotal;
            $totalPaid += $amountPaid;
            $totalUnpaid += max(0, $unpaid);
        }

        $pdf = Pdf::loadView('admissions.pdf', compact(
            'admissions',
            'totalAdmissions',
            'paidAdmissions',
            'partialAdmissions',
            'unpaidAdmissions',
            'totalAmount',
            'totalPaid',
            'totalUnpaid'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('admissions-payment-report-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Generate PDF for individual admission
     */
    public function generatePdf(Admission $admission)
    {
        $admission->load(['patient', 'doctor', 'ward', 'paymentReceivedBy', 'admittedBy', 'dischargedBy']);
        
        // Calculate admission details
        $daysAdmitted = $admission->admission_date->diffInDays($admission->discharge_date ?? now());
        $daysAdmitted = max($daysAdmitted, 1);
        $totalAmount = $daysAdmitted * $admission->nightly_rate;
        $amountPaid = $admission->amount_paid ?? 0;
        $balance = max(0, $totalAmount - $amountPaid);
        
        // Get payment history if available
        $paymentHistory = DB::table('admission_payments')
            ->where('admission_id', $admission->id)
            ->orderBy('payment_date', 'desc')
            ->get();

        $pdf = Pdf::loadView('admissions.single-pdf', compact(
            'admission',
            'daysAdmitted',
            'totalAmount',
            'amountPaid',
            'balance',
            'paymentHistory'
        ))->setPaper('a4', 'portrait');

        $fileName = 'Admission-' . $admission->id . '-' . $admission->patient->first_name . '-' . $admission->patient->last_name . '-' . date('Y-m-d') . '.pdf';
        
        return $pdf->download($fileName);
    }
}
