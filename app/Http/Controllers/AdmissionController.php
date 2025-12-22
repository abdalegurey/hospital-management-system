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
        
        // Role-based access control
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            $route = $request->route()->getName();
            
            // Only Admin can delete all admissions
            if ($route === 'admissions.delete-all' && $user->role !== 'Admin') {
                abort(403, 'Only Admin can delete all admissions.');
            }
            
            // Only Admin can delete individual admissions
            if ($route === 'admissions.destroy' && $user->role !== 'Admin') {
                abort(403, 'Only Admin can delete admissions.');
            }
            
            return $next($request);
        });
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
        // Only Doctor and Admin can admit patients
        if (!in_array(Auth::user()->role, ['Doctor', 'Admin'])) {
            abort(403, 'Only Doctors and Admins can admit patients.');
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'returned_lab_result_id' => 'nullable|exists:lab_requests,id',
            'returned_radiology_result_id' => 'nullable|exists:radiology_results,id',
            'ward_id' => 'required|exists:wards,id',
            'bed_number' => 'nullable|string|max:50',
            'admission_date' => 'nullable|date',
            'expected_discharge_date' => 'nullable|date|after:admission_date',
            'status' => 'nullable|in:Admitted,Under Observation,Recovering,Ready for Discharge,Discharged,Early Discharge,Transferred',
            'admission_notes' => 'nullable|string',
            'nightly_rate' => 'nullable|numeric|min:0',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ]);

        $validated['admission_date'] = $validated['admission_date'] ?? now();
        $validated['status'] = $validated['status'] ?? 'Admitted';
        $validated['admitted_by'] = Auth::id();
        
        // Get ward to access price per day and check capacity
        $ward = Ward::findOrFail($validated['ward_id']);
        if (!$ward->hasAvailableBeds()) {
            return back()->withErrors(['ward_id' => 'Ward is full. No available beds.'])->withInput();
        }
        
        // Calculate total cost automatically based on ward price per day and duration
        $admissionDate = \Carbon\Carbon::parse($validated['admission_date']);
        $expectedDischargeDate = $validated['expected_discharge_date'] 
            ? \Carbon\Carbon::parse($validated['expected_discharge_date'])
            : $admissionDate->copy()->addDays(1); // Default 1 day if not set
        
        $days = max(1, $admissionDate->diffInDays($expectedDischargeDate));
        $pricePerDay = $ward->price_per_day ?? 5.00; // Default $5 if not set
        
        // Initialize billing fields with auto-calculated values
        $validated['nightly_rate'] = $pricePerDay; // Store ward price per day
        $validated['discount'] = 0;
        $validated['total_amount'] = $days * $pricePerDay; // Auto-calculated: days × price per day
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

        // Increment ward occupancy using model method
        $ward->occupyBed();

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

        $message = 'Patient admitted successfully!';
        if ($admission->returned_lab_result_id) {
            $message .= ' Lab result #' . $admission->returned_lab_result_id . ' status updated to "Served".';
        }
        if ($validated['follow_up_days'] ?? null) {
            $followUpDate = \Carbon\Carbon::parse($admission->admission_date)->addDays($validated['follow_up_days'])->format('M d, Y');
            $message .= " Post-discharge follow-up set for {$followUpDate}.";
        }
        $message .= ' Ward capacity updated automatically.';

        return redirect()->route('admissions.show', $admission)
            ->with('success', '✅ ' . $message);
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
        
        // Load follow-up relationship
        $admission->load('followUp');

        return view('admissions.edit', compact('admission', 'patients', 'doctors', 'wards'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Admission $admission)
    {
        // Only Doctor and Admin can edit admissions
        if (!in_array(Auth::user()->role, ['Doctor', 'Admin'])) {
            abort(403, 'Only Doctors and Admins can edit admissions.');
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'ward_id' => 'required|exists:wards,id',
            'bed_number' => 'nullable|string|max:50',
            'admission_date' => 'required|date',
            'expected_discharge_date' => 'nullable|date|after:admission_date',
            'discharge_date' => 'nullable|date',
            'status' => 'required|in:Admitted,Under Observation,Recovering,Ready for Discharge,Discharged,Early Discharge,Transferred',
            'admission_notes' => 'nullable|string',
            'discharge_notes' => 'nullable|string',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ]);

        $originalWardId = $admission->ward_id;
        $originalStatus = $admission->status;
        $originalAdmissionDate = $admission->admission_date;
        $originalExpectedDischargeDate = $admission->expected_discharge_date;
        $originalDischargeDate = $admission->discharge_date;

        // If status becomes Discharged and discharge_date not set, set now and user
        if ($validated['status'] === 'Discharged' && empty($validated['discharge_date'])) {
            $validated['discharge_date'] = now();
            $validated['discharged_by'] = Auth::id();
        }

        // Get ward to access price per day
        $ward = Ward::findOrFail($validated['ward_id']);
        $pricePerDay = $ward->price_per_day ?? 5.00;

        // Recalculate total cost if dates changed
        $admissionDate = \Carbon\Carbon::parse($validated['admission_date']);
        $dischargeDate = isset($validated['discharge_date']) 
            ? \Carbon\Carbon::parse($validated['discharge_date'])
            : ($validated['expected_discharge_date'] 
                ? \Carbon\Carbon::parse($validated['expected_discharge_date'])
                : null);
        
        // Use discharge date if set, otherwise use expected discharge date, otherwise calculate from admission date
        if ($dischargeDate) {
            $endDate = $dischargeDate;
        } elseif (isset($validated['expected_discharge_date'])) {
            $endDate = \Carbon\Carbon::parse($validated['expected_discharge_date']);
        } else {
            $endDate = $admissionDate->copy()->addDays(1); // Default 1 day
        }
        
        $days = max(1, $admissionDate->diffInDays($endDate));
        $validated['nightly_rate'] = $pricePerDay;
        $validated['total_amount'] = $days * $pricePerDay; // Auto-recalculate: days × price per day

        $admission->update($validated);

        // Adjust ward occupancy if ward changed
        if ($originalWardId !== (int) $admission->ward_id) {
            Ward::where('id', $originalWardId)->decrement('occupied_beds');
            Ward::where('id', $admission->ward_id)->increment('occupied_beds');
        }

        // Handle capacity changes when status changes
        $wasActive = !in_array($originalStatus, ['Discharged', 'Early Discharge', 'Cancelled']);
        $isNowDischarged = in_array($admission->status, ['Discharged', 'Early Discharge']);
        
        if ($wasActive && $isNowDischarged && $admission->ward) {
            $admission->ward->releaseBed();
        } elseif (!$wasActive && !$isNowDischarged && $admission->ward) {
            if (!$admission->ward->occupyBed()) {
                // Rollback if ward is full
                $admission->status = $originalStatus;
                $admission->save();
                return back()->withErrors(['ward_id' => 'Ward is full. Cannot change status.'])->withInput();
            }
        }

        // Handle follow-up update/create
        if (auth()->user()->role === 'Doctor') {
            $followUpService = app(\App\Services\FollowUpService::class);
            
            if ($validated['follow_up_days'] ?? null) {
                // Update or create follow-up
                if ($admission->followUp) {
                    // Update existing follow-up
                    $admission->followUp->update([
                        'follow_up_days' => $validated['follow_up_days'],
                        'instructions' => $validated['follow_up_instructions'] ?? null,
                        'follow_up_date' => \Carbon\Carbon::parse($admission->admission_date)->addDays($validated['follow_up_days']),
                    ]);
                } else {
                    // Create new follow-up
                    $followUpService->createFollowUp(
                        action: $admission,
                        patientId: $admission->patient_id,
                        doctorId: $admission->doctor_id,
                        followUpDays: $validated['follow_up_days'],
                        instructions: $validated['follow_up_instructions'] ?? null,
                        actionDate: \Carbon\Carbon::parse($admission->admission_date)
                    );
                }
            } else {
                // Remove follow-up if days is empty
                if ($admission->followUp) {
                    $admission->followUp->delete();
                }
            }
        }

        $message = 'Admission updated successfully!';
        if (($validated['follow_up_days'] ?? null) && auth()->user()->role === 'Doctor') {
            $followUpDate = \Carbon\Carbon::parse($admission->admission_date)->addDays($validated['follow_up_days'])->format('M d, Y');
            $message .= " Post-discharge follow-up set for {$followUpDate}.";
        }

        return redirect()->route('admissions.show', $admission)
            ->with('success', '✅ ' . $message);
    }

    /**
     * Update admission status (e.g., discharge patient)
     * Nurses and Doctors can update status
     */
    public function updateStatus(Request $request, Admission $admission)
    {
        // Only Nurse, Doctor, and Admin can update status
        if (!in_array(Auth::user()->role, ['Nurse', 'Doctor', 'Admin'])) {
            abort(403, 'Only Nurses, Doctors, and Admins can update admission status.');
        }

        $validated = $request->validate([
            'status' => 'required|in:Admitted,Under Observation,Recovering,Ready for Discharge,Discharged,Early Discharge,Transferred',
            'discharge_notes' => 'nullable|string',
        ]);

        $oldStatus = $admission->status;
        $newStatus = $validated['status'];
        
        // Use model method to handle capacity changes
        if (!$admission->updateStatusWithCapacity($newStatus, Auth::id())) {
            return back()->withErrors(['status' => 'Failed to update status. Ward may be full.'])->withInput();
        }

        $admission->discharge_notes = $validated['discharge_notes'] ?? $admission->discharge_notes;
        
        // Recalculate total cost if status changed to Discharged or Early Discharge
        if (in_array($newStatus, ['Discharged', 'Early Discharge']) && $admission->discharge_date) {
            $admission->updateTotalAmount();
        }
        
        $admission->save();

        // ✅ If patient is being discharged, auto-generate invoice
        if (in_array($newStatus, ['Discharged', 'Early Discharge']) && !in_array($oldStatus, ['Discharged', 'Early Discharge'])) {
            $daysAdmitted = $admission->admission_date->diffInDays(now());
            $this->invoiceService->generateAdmissionInvoice($admission, max($daysAdmitted, 1));
        }

        $message = 'Admission status updated successfully!';
        if ($newStatus === 'Early Discharge') {
            $message .= ' Ward capacity has been freed immediately.';
        }

        return redirect()->route('admissions.show', $admission)
            ->with('success', '✅ ' . $message);
    }

    /**
     * Remove the specified resource from storage.
     * Only Admin can delete admissions
     */
    public function destroy(Admission $admission)
    {
        if (Auth::user()->role !== 'Admin') {
            abort(403, 'Only Admin can delete admissions.');
        }

        // If admission is active, free the bed
        if ($admission->isActive() && $admission->ward) {
            $admission->ward->releaseBed();
        }

        $admission->delete();

        return redirect()->route('admissions.index')
            ->with('success', '✅ Admission deleted successfully!');
    }

    /**
     * Delete ALL admissions (RESET FEATURE - Admin Only)
     */
    public function deleteAll()
    {
        if (Auth::user()->role !== 'Admin') {
            abort(403, 'Only Admin can delete all admissions.');
        }

        DB::beginTransaction();
        try {
            // Free all ward capacities for active admissions first
            $admissions = Admission::whereNotIn('status', ['Discharged', 'Early Discharge', 'Cancelled'])
                ->get();
            
            foreach ($admissions as $admission) {
                if ($admission->ward) {
                    $admission->ward->releaseBed();
                }
            }

            // Delete all admissions
            DB::table('admissions')->delete();

            // Ensure all ward capacities are reset to 0 (safety measure)
            DB::table('wards')->update(['occupied_beds' => 0]);

            DB::commit();

            return redirect()->route('admissions.index')
                ->with('success', '✅ All admissions have been deleted. All ward capacities have been reset to 0.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admissions.index')
                ->with('error', 'Failed to delete all admissions: ' . $e->getMessage());
        }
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
