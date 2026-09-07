<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsManualJournalInvoices;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Ward;
use App\Models\Equipment;
use App\Models\AdmissionEquipment;
use App\Events\AdmissionCreated;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Barryvdh\DomPDF\Facade\Pdf;

class AdmissionController extends Controller
{
    use LoadsManualJournalInvoices;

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
            
            // Admin can delete any admission, Doctors can delete their own
            // This is handled in the destroy method itself, so we don't block here
            
            // Only Admin can bulk delete admissions
            if ($route === 'admissions.bulk-delete' && $user->role !== 'Admin') {
                abort(403, 'Only Admin can delete admissions.');
            }
            
            return $next($request);
        });
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Admission::with([
                'patient',
                'doctor',
                'ward',
                'equipmentUsages.equipment',
                'financialAccount',
                'journalEntry',
                'serviceAccountingLinks.journalEntry',
            ]);
        
        // Filter by payment status (supports single value or array for multiple statuses)
        if ($request->filled('payment_status')) {
            $paymentStatus = $request->payment_status;
            if (is_array($paymentStatus)) {
                $query->whereIn('payment_status', $paymentStatus);
            } else {
                $query->where('payment_status', $paymentStatus);
            }
        }
        
        $admissions = $query->orderBy('created_at', 'desc')->paginate(10);

        $manualJournalInvoices = $this->manualJournalInvoices($request, 'Admission');

        return view('admissions.index', compact('admissions', 'manualJournalInvoices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();
        $wards = Ward::where('is_active', true)->orderBy('name')->get();
        $equipmentList = Equipment::where('status', Equipment::STATUS_AVAILABLE)->orderBy('name')->get();
        
        // Get appointment_id from URL parameter FIRST
        $appointmentIdFromUrl = $request->get('appointment_id');
        
        // Get appointments for selection (Scheduled status)
        $appointments = Appointment::with(['patient', 'doctor'])
            ->where('status', 'Scheduled')
            ->orderBy('appointment_date', 'desc')
            ->get();
        
        // If appointment_id is in URL, load the appointment and add it to the list if not already there
        $selectedAppointment = null;
        if ($appointmentIdFromUrl) {
            $selectedAppointment = Appointment::with(['patient', 'doctor'])->find($appointmentIdFromUrl);
            if ($selectedAppointment) {
                // Auto-fill patient_id and doctor_id from appointment if not already set
                if (!$request->get('patient_id')) {
                    $request->merge(['patient_id' => $selectedAppointment->patient_id]);
                }
                if (!$request->get('doctor_id')) {
                    $request->merge(['doctor_id' => $selectedAppointment->doctor_id]);
                }
                
                // Add the appointment to the list if it's not already there (e.g., if status is not "Scheduled")
                if (!$appointments->contains('id', $selectedAppointment->id)) {
                    $appointments->prepend($selectedAppointment);
                }
            }
        }

        $prefill = [
            'patient_id' => $request->get('patient_id'),
            'doctor_id' => $request->get('doctor_id'),
            'appointment_id' => $appointmentIdFromUrl,
            'returned_lab_result_id' => $request->get('returned_lab_result_id'),
            'returned_radiology_result_id' => $request->get('returned_radiology_result_id'), // For admissions from radiology results
        ];

        return view('admissions.create', compact('patients', 'doctors', 'wards', 'equipmentList', 'appointments', 'prefill'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Only clinical doctors and Admin can admit patients
        if (!in_array(Auth::user()->role, ['Doctor', 'transplant_hear_doctor', 'Admin'], true)) {
            abort(403, 'Only Doctors and Admins can admit patients.');
        }

        // For Doctor / transplant doctor role, only admission_date is mandatory (NO discharge date at creation)
        $isDoctor = in_array(Auth::user()->role, ['Doctor', 'transplant_hear_doctor'], true);
        
        $rules = [
            'appointment_id' => ($isDoctor ? 'required' : 'nullable') . '|exists:appointments,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'returned_lab_result_id' => 'nullable|exists:lab_requests,id',
            'returned_radiology_result_id' => 'nullable|exists:radiology_results,id',
            'ward_id' => 'required|exists:wards,id',
            'bed_number' => 'nullable|string|max:50',
            'status' => 'nullable|in:Admitted,Under Observation,Recovering,Ready for Discharge,Discharged,Early Discharge,Transferred',
            'admission_notes' => 'nullable|string',
            'nightly_rate' => 'nullable|numeric|min:0',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
            // Equipment usage (optional)
            'equipment' => 'array',
            'equipment.*.equipment_id' => 'required_with:equipment|exists:equipment,id',
            'equipment.*.usage_type' => 'required_with:equipment|in:per_day,per_hour',
            'equipment.*.quantity' => 'required_with:equipment|integer|min:1',
        ];

        // Add date validation rules based on role
        // Doctor MUST enter admission_date, but MUST NOT enter discharge_date
        if ($isDoctor) {
            $rules['admission_date'] = 'required|date';
            $rules['expected_discharge_date'] = 'nullable|date|after:admission_date'; // Optional for Doctor
            $rules['discharge_date'] = 'prohibited'; // Doctor cannot set discharge date
        } else {
            $rules['admission_date'] = 'nullable|date';
            $rules['expected_discharge_date'] = 'nullable|date|after:admission_date';
            $rules['discharge_date'] = 'nullable|date|after:admission_date';
        }

        $validated = $request->validate($rules, [
            'admission_date.required' => 'The admission date is required for Doctor role.',
            'discharge_date.prohibited' => 'Doctors cannot set discharge date. Only Receptionist can discharge patients.',
            'expected_discharge_date.after' => 'The expected discharge date must be after the admission date.',
        ]);

        // Handle appointment_id - Laravel validation with 'nullable' removes empty strings
        $rawAppointmentId = $request->input('appointment_id');
        if ($rawAppointmentId !== null && $rawAppointmentId !== '' && $rawAppointmentId !== '0') {
            $validated['appointment_id'] = (int) $rawAppointmentId;
            
            // Verify the appointment exists
            $appointment = Appointment::find($validated['appointment_id']);
            if (!$appointment) {
                return back()->withErrors(['appointment_id' => 'Selected appointment does not exist.'])->withInput();
            }
        } else {
            $validated['appointment_id'] = null;
        }

        // Set defaults only if not Doctor (Doctor must provide admission_date)
        if (!$isDoctor) {
            $validated['admission_date'] = $validated['admission_date'] ?? now();
        }
        $validated['status'] = $validated['status'] ?? 'Admitted';
        $validated['admitted_by'] = Auth::id();
        
        // Get ward to access price per day and check capacity
        // Handle returned_radiology_result_id if provided (MANDATORY when from radiology result)
        if ($request->filled('returned_radiology_result_id')) {
            $validated['returned_radiology_result_id'] = $request->get('returned_radiology_result_id');
            // Validate that the radiology result exists
            $radiologyResult = \App\Models\RadiologyResult::find($validated['returned_radiology_result_id']);
            if (!$radiologyResult) {
                return back()->withErrors(['returned_radiology_result_id' => 'Invalid radiology result ID.'])->withInput();
            }
        }

        $ward = Ward::findOrFail($validated['ward_id']);
        if (!$ward->hasAvailableBeds()) {
            return back()->withErrors(['ward_id' => 'Ward is full. No available beds.'])->withInput();
        }
        
        // For initial admission, we don't calculate final billing yet (no discharge date)
        // Billing will be calculated when Receptionist discharges the patient
        $pricePerDay = $ward->price_per_day ?? 5.00; // Default $5 if not set
        
        // Initialize billing fields - final calculation happens on discharge
        $validated['nightly_rate'] = $pricePerDay; // Store ward price per day
        $validated['discount'] = 0;
        $validated['total_amount'] = 0; // Will be calculated on discharge
        $validated['amount_paid'] = 0;
        $validated['payment_status'] = 'Unpaid';

        $admission = Admission::create($validated);

        app(\App\Services\AppointmentStatusService::class)
            ->markInProgressFromConsultation($admission->appointment_id);

        // Handle equipment usages - store them but don't calculate final cost yet
        // Equipment cost will be recalculated based on actual discharge date
        foreach ($request->input('equipment', []) as $row) {
            if (empty($row['equipment_id']) || empty($row['usage_type']) || empty($row['quantity'])) {
                continue;
            }
            $equipment = Equipment::where('id', $row['equipment_id'])
                ->where('status', Equipment::STATUS_AVAILABLE)
                ->first();
            if (!$equipment) {
                continue; // skip non-available or invalid equipment
            }
            // Store equipment assignment - actual cost calculation happens on discharge
            // For now, store with initial quantity (will be recalculated on discharge)
            $quantity = max(1, (int) $row['quantity']);
            $unitPrice = $equipment->rental_price;
            // Temporary cost - will be recalculated on discharge based on actual duration
            $totalCost = $unitPrice * $quantity;

            AdmissionEquipment::create([
                'admission_id' => $admission->id,
                'equipment_id' => $equipment->id,
                'usage_type' => $row['usage_type'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_cost' => $totalCost, // Will be recalculated on discharge
            ]);
        }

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

        // Recognize ward/equipment revenue on admission (accrual — updated on discharge/payment)
        try {
            app(\App\Services\AdmissionBillingService::class)->syncRevenueJournal($admission->fresh(['equipmentUsages.equipment', 'ward']));
        } catch (\Throwable $e) {
            \Log::error('Admission revenue recognition failed: '.$e->getMessage(), [
                'admission_id' => $admission->id,
            ]);
        }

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
        $admission->load(['patient', 'doctor', 'ward', 'admittedBy', 'dischargedBy', 'paymentReceivedBy', 'payments', 'equipmentUsages.equipment']);
        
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
        $equipmentList = Equipment::where('status', Equipment::STATUS_AVAILABLE)->orderBy('name')->get();
        
        // Load follow-up relationship and equipment
        $admission->load(['followUp', 'equipmentUsages.equipment']);

        return view('admissions.edit', compact('admission', 'patients', 'doctors', 'wards', 'equipmentList'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Admission $admission)
    {
        // Doctor, Admin, and Receptionist can edit admissions
        if (!in_array(Auth::user()->role, ['Doctor', 'Admin', 'Receptionist'])) {
            abort(403, 'Only Doctors, Admins, and Receptionists can edit admissions.');
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'ward_id' => 'required|exists:wards,id',
            'bed_number' => 'nullable|string|max:50',
            'admission_date' => 'required|date',
            'expected_discharge_date' => 'nullable|date|after:admission_date',
            'discharge_date' => 'prohibited', // Cannot be set via edit form - only via discharge form
            'status' => 'required|in:Admitted,Under Observation,Recovering,Ready for Discharge,Discharged,Early Discharge,Transferred',
            'admission_notes' => 'nullable|string',
            'discharge_notes' => 'nullable|string',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
            // Equipment usage (optional)
            'equipment' => 'array',
            'equipment.*.equipment_id' => 'required_with:equipment|exists:equipment,id',
            'equipment.*.usage_type' => 'required_with:equipment|in:per_day,per_hour',
            'equipment.*.quantity' => 'required_with:equipment|integer|min:1',
        ], [
            'discharge_date.prohibited' => 'Discharge date cannot be set through edit form. Please use the discharge form to discharge patients.',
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
        $wardTotal = $days * $pricePerDay;
        $validated['nightly_rate'] = $pricePerDay;
        $validated['total_amount'] = $wardTotal; // Base ward cost

        $admission->update($validated);

        // Handle equipment updates
        // Delete existing equipment associations
        AdmissionEquipment::where('admission_id', $admission->id)->delete();

        // Add new equipment associations
        $equipmentTotal = 0;
        foreach ($request->input('equipment', []) as $row) {
            if (empty($row['equipment_id']) || empty($row['usage_type']) || empty($row['quantity'])) {
                continue;
            }
            $equipment = Equipment::where('id', $row['equipment_id'])
                ->where('status', Equipment::STATUS_AVAILABLE)
                ->first();
            if (!$equipment) {
                continue; // skip non-available or invalid equipment
            }
            $quantity = max(1, (int) $row['quantity']);
            $unitPrice = $equipment->rental_price;
            $totalCost = $unitPrice * $quantity;

            AdmissionEquipment::create([
                'admission_id' => $admission->id,
                'equipment_id' => $equipment->id,
                'usage_type' => $row['usage_type'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_cost' => $totalCost,
            ]);

            $equipmentTotal += $totalCost;
        }

        // Update total amount with equipment costs (ward + equipment)
        // Note: Discount is applied separately when calculating final bill via AdmissionBillingService
        $admission->total_amount = $wardTotal + $equipmentTotal;
        $admission->save();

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
     * Show discharge form (Receptionist only)
     */
    public function showDischargeForm(Admission $admission)
    {
        // Only Receptionist and Admin can discharge patients
        if (!Gate::check('is_receptionist') && Auth::user()->role !== 'Admin') {
            abort(403, 'Only Receptionists can discharge patients.');
        }

        // Cannot discharge if already discharged
        if (in_array($admission->status, ['Discharged', 'Early Discharge'])) {
            return redirect()->route('admissions.show', $admission)
                ->with('error', 'Patient is already discharged.');
        }

        $admission->load(['patient', 'doctor', 'ward', 'equipmentUsages.equipment']);
        
        // Prepare equipment data for JavaScript
        $equipmentData = $admission->equipmentUsages->map(function($usage) {
            return [
                'name' => optional($usage->equipment)->name ?? 'N/A',
                'price' => optional($usage->equipment)->rental_price ?? 0,
                'usage_type' => $usage->usage_type,
            ];
        })->values()->toArray();
        
        return view('admissions.discharge', compact('admission', 'equipmentData'));
    }

    /**
     * Process discharge (Receptionist only)
     */
    public function processDischarge(Request $request, Admission $admission)
    {
        // Only Receptionist and Admin can discharge patients
        if (!Gate::check('is_receptionist') && Auth::user()->role !== 'Admin') {
            abort(403, 'Only Receptionists can discharge patients.');
        }

        // Cannot discharge if already discharged
        if (in_array($admission->status, ['Discharged', 'Early Discharge'])) {
            return redirect()->route('admissions.show', $admission)
                ->with('error', 'Patient is already discharged.');
        }

        $validated = $request->validate([
            'discharge_date' => 'required|date|after_or_equal:admission_date',
            'discharge_notes' => 'nullable|string|max:1000',
        ], [
            'discharge_date.required' => 'Discharge date is required.',
            'discharge_date.after_or_equal' => 'Discharge date cannot be before admission date.',
        ]);

        DB::beginTransaction();
        try {
            $admissionDate = \Carbon\Carbon::parse($admission->admission_date);
            $dischargeDate = \Carbon\Carbon::parse($validated['discharge_date']);

            // Calculate total days: discharge_date - admission_date
            // Count actual days stayed: Jan 13 to Jan 15 = 2 days (Jan 13-14, Jan 14-15)
            $start = $admissionDate->copy()->startOfDay();
            $end = $dischargeDate->copy()->startOfDay();
            // diffInDays already gives correct count: Jan 13 to Jan 15 = 2 days
            $totalDays = max(1, $start->diffInDays($end));

            // Get ward price per day
            $ward = $admission->ward;
            $pricePerDay = $ward->price_per_day ?? $admission->nightly_rate ?? 5.00;

            // Calculate ward cost: total_days × ward_price_per_day
            $wardCost = $totalDays * $pricePerDay;

            // Calculate equipment costs based on actual duration
            $equipmentTotal = 0;
            foreach ($admission->equipmentUsages as $usage) {
                $equipment = $usage->equipment;
                if (!$equipment) {
                    continue;
                }

                // Calculate usage duration based on admission → discharge
                if ($usage->usage_type === 'per_day') {
                    // Equipment used per day: multiply price by total days
                    $usageDuration = $totalDays;
                } else {
                    // Equipment used per hour: multiply price by total hours
                    $usageDuration = $totalDays * 24; // Convert days to hours
                }

                // Compute: equipment_cost = equipment_price × usage_duration
                $equipmentCost = $equipment->rental_price * $usageDuration;

                // Update the equipment usage record with actual cost
                $usage->update([
                    'quantity' => $usageDuration,
                    'unit_price' => $equipment->rental_price,
                    'total_cost' => $equipmentCost,
                ]);

                $equipmentTotal += $equipmentCost;
            }

            // Calculate grand total: ward_cost + equipment_cost
            $grandTotal = $wardCost + $equipmentTotal;

            // Update admission
            $admission->discharge_date = $dischargeDate;
            $admission->discharged_by = Auth::id();
            $admission->discharge_notes = $validated['discharge_notes'] ?? null;
            $admission->status = 'Discharged';
            $admission->nightly_rate = $pricePerDay; // Ensure nightly_rate is set
            $admission->total_amount = $grandTotal; // Set final total amount
            $admission->save();

            // Update ward capacity (remaining capacity increases by 1)
            if ($ward) {
                $ward->releaseBed();
            }

            $admission->refresh();
            $admission->load(['equipmentUsages.equipment', 'ward']);
            app(\App\Services\AdmissionBillingService::class)->syncRevenueJournal($admission);

            DB::commit();

            app(\App\Services\AppointmentStatusService::class)
                ->tryMarkCompletedFromConsultation($admission->appointment_id);

            return redirect()->route('admissions.show', $admission)
                ->with('success', 'Patient discharged successfully! Total amount calculated: $' . number_format($grandTotal, 2));

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to discharge patient: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Update admission status (e.g., update status)
     * Nurses and Doctors can update status (but NOT discharge - only Receptionist can discharge)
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
        
        // STRICT: Doctors and Nurses CANNOT discharge patients (only Receptionist can)
        if (in_array($newStatus, ['Discharged', 'Early Discharge']) && !Gate::check('is_receptionist') && Auth::user()->role !== 'Admin') {
            abort(403, 'Only Receptionists can discharge patients. Please contact Receptionist to discharge this patient.');
        }
        
        // Use model method to handle capacity changes
        if (!$admission->updateStatusWithCapacity($newStatus, Auth::id())) {
            return back()->withErrors(['status' => 'Failed to update status. Ward may be full.'])->withInput();
        }

        $admission->discharge_notes = $validated['discharge_notes'] ?? $admission->discharge_notes;
        
        // Recalculate total cost if status changed to Discharged or Early Discharge
        // Note: This should only happen if Receptionist discharged via discharge form
        if (in_array($newStatus, ['Discharged', 'Early Discharge']) && $admission->discharge_date) {
            $admission->updateTotalAmount();
        }
        
        $admission->save();

        // Sync revenue journal when status moves to discharged (non-receptionist path)
        if (in_array($newStatus, ['Discharged', 'Early Discharge']) && !in_array($oldStatus, ['Discharged', 'Early Discharge'])) {
            try {
                app(\App\Services\AdmissionBillingService::class)->syncRevenueJournal($admission->fresh(['equipmentUsages.equipment', 'ward']));
            } catch (\Throwable $e) {
                \Log::error('Admission revenue sync on status change failed: '.$e->getMessage(), [
                    'admission_id' => $admission->id,
                ]);
            }
        }

        // ✅ If patient is being discharged, auto-generate invoice
        if (in_array($newStatus, ['Discharged', 'Early Discharge']) && !in_array($oldStatus, ['Discharged', 'Early Discharge'])) {
            $daysAdmitted = $admission->admission_date->diffInDays(now());
            $this->invoiceService->generateAdmissionInvoice($admission, max($daysAdmitted, 1));
        }

        if (in_array($newStatus, ['Discharged', 'Early Discharge'])) {
            app(\App\Services\AppointmentStatusService::class)
                ->tryMarkCompletedFromConsultation($admission->appointment_id);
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
     * Admin can delete any admission, Doctors can delete their own admissions
     */
    public function destroy(Admission $admission)
    {
        $user = Auth::user();
        
        // Admin can delete any admission
        // Doctors can only delete their own admissions
        if ($user->role !== 'Admin') {
            if ($user->role === 'Doctor' && $user->doctor && $admission->doctor_id === $user->doctor->id) {
                // Doctor can delete their own admission
            } else {
                abort(403, 'You do not have permission to delete this admission.');
            }
        }

        // If admission is active, free the bed
        if ($admission->isActive() && $admission->ward) {
            $admission->ward->releaseBed();
        }

        $admission->delete();

        // Redirect back to doctor's admissions-created page if deletion came from there
        $referer = request()->header('referer');
        if ($referer && str_contains($referer, 'admissions-created')) {
            return redirect()->route('doctor.admissions-created')
                ->with('success', '✅ Admission deleted successfully!');
        }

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
     * Bulk delete selected admissions (Admin Only)
     */
    public function bulkDelete(Request $request)
    {
        if (Auth::user()->role !== 'Admin') {
            abort(403, 'Only Admin can delete admissions.');
        }

        $request->validate([
            'admission_ids' => 'required|array',
            'admission_ids.*' => 'exists:admissions,id',
        ]);

        $admissionIds = $request->input('admission_ids');
        
        DB::beginTransaction();
        try {
            $admissions = Admission::whereIn('id', $admissionIds)->get();
            
            // Free beds for active admissions
            foreach ($admissions as $admission) {
                if ($admission->isActive() && $admission->ward) {
                    $admission->ward->releaseBed();
                }
            }

            // Delete selected admissions
            Admission::whereIn('id', $admissionIds)->delete();

            DB::commit();

            $count = count($admissionIds);
            $message = "✅ {$count} admission(s) deleted successfully!";

            // Redirect back to doctor's admissions-created page if deletion came from there
            $referer = $request->header('referer');
            if ($referer && str_contains($referer, 'admissions-created')) {
                return redirect()->route('doctor.admissions-created')
                    ->with('success', $message);
            }

            return redirect()->route('admissions.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            
            $referer = $request->header('referer');
            if ($referer && str_contains($referer, 'admissions-created')) {
                return redirect()->route('doctor.admissions-created')
                    ->with('error', 'Failed to delete admissions: ' . $e->getMessage());
            }

            return redirect()->route('admissions.index')
                ->with('error', 'Failed to delete admissions: ' . $e->getMessage());
        }
    }

    /**
     * Show payment collection form
     */
    public function payment(Admission $admission)
    {
        // Load all necessary relationships for accurate billing calculation
        $admission->load([
            'equipmentUsages.equipment',
            'ward',
            'patient',
            'doctor'
        ]);
        
        // Refresh admission to ensure we have latest data (especially if just discharged)
        $admission->refresh();
        
        // Use centralized billing service so totals match discharge calculation (ward + equipment)
        $billingService = app(\App\Services\AdmissionBillingService::class);
        $billing = $billingService->calculateBill($admission);

        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('admissions.payment', compact('admission', 'accounts', 'billing'));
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
            'discount' => 'nullable|numeric|min:0',
            'discount_reason' => 'nullable|string|max:500',
        ]);

        // Optionally apply a discount before recalculating totals
        if (!empty($validated['discount']) && $validated['discount'] > 0) {
            $admission->discount += $validated['discount'];
            $admission->save();
        }

        // Use billing service so payments are based on full amount (ward + equipment) minus discount
        $billingService = app(\App\Services\AdmissionBillingService::class);
        $billing = $billingService->calculateBill($admission->fresh());
        $totalAmount = $billing['total_amount'];

        $currentPaid = $admission->amount_paid ?? 0;
        $newTotalPaid = $currentPaid + $validated['amount_paid'];

        // Determine payment status against full total
        if ($newTotalPaid >= $totalAmount - 0.01) {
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

            // Revenue recognition (gross) and Sales Discount (contra-revenue)
            app(\App\Services\AdmissionBillingService::class)->syncRevenueJournal($admission->fresh(['equipmentUsages.equipment', 'ward']));

            // Record payment receipt (Cash/AR)
            if ($validated['amount_paid'] > 0) {
                app(\App\Services\SalesDiscountAccountingService::class)->recordPaymentReceipt(
                    cashAccount: $account,
                    sourceType: \App\Models\Admission::class,
                    sourceId: $admission->id,
                    amount: $validated['amount_paid'],
                    transactionDate: now(),
                    description: "Admission #{$admission->id} Payment"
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
        $admissions = Admission::with(['patient', 'doctor', 'ward', 'equipmentUsages'])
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
        $totalEquipment = 0;
        
        foreach ($admissions as $admission) {
            $daysAdmitted = $admission->admission_date->diffInDays($admission->discharge_date ?? now());
            $daysAdmitted = max($daysAdmitted, 1);

            // Ward-only cost
            $wardTotal = $daysAdmitted * $admission->nightly_rate;

            // Equipment cost for this admission
            $equipmentTotal = $admission->equipmentUsages->sum('total_cost');

            // Grand total for admission (prefer stored total_amount if present)
            $admissionTotal = $admission->total_amount ?? ($wardTotal + $equipmentTotal);

            $amountPaid = $admission->amount_paid ?? 0;
            $unpaid = $admissionTotal - $amountPaid;
            
            $totalAmount += $admissionTotal;
            $totalPaid += $amountPaid;
            $totalUnpaid += max(0, $unpaid);
            $totalEquipment += $equipmentTotal;
        }

        $pdf = Pdf::loadView('admissions.pdf', compact(
            'admissions',
            'totalAdmissions',
            'paidAdmissions',
            'partialAdmissions',
            'unpaidAdmissions',
            'totalAmount',
            'totalPaid',
            'totalUnpaid',
            'totalEquipment'
        ))->setPaper('a4', 'landscape');

        return $pdf->stream('admissions-payment-report-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Generate PDF for individual admission
     */
    public function generatePdf(Admission $admission)
    {
        $admission->load([
            'patient',
            'doctor',
            'ward',
            'paymentReceivedBy',
            'admittedBy',
            'dischargedBy',
            'equipmentUsages.equipment',
            'appointment.doctor',
        ]);
        
        $user = Auth::user();
        $canSeeFinancials = $user && in_array($user->role, ['Admin', 'Receptionist']);

        // Use centralized billing service so PDF matches billing/payment screens
        $billingService = app(\App\Services\AdmissionBillingService::class);
        $billing = $billingService->calculateBill($admission);

        $daysAdmitted   = $billing['nights'];
        $wardSubtotal   = $billing['ward_subtotal'];
        $equipmentTotal = $billing['equipment_total'];
        $discount       = $billing['discount'];
        $totalAmount    = $billing['total_amount'];
        $amountPaid     = $billing['amount_paid'];
        $balance        = $billing['balance'];
        
        // Get payment history if available
        $paymentHistory = DB::table('admission_payments')
            ->where('admission_id', $admission->id)
            ->orderBy('payment_date', 'desc')
            ->get();

        $pdf = Pdf::loadView('admissions.single-pdf', compact(
            'admission',
            'daysAdmitted',
            'wardSubtotal',
            'equipmentTotal',
            'discount',
            'totalAmount',
            'amountPaid',
            'balance',
            'paymentHistory',
            'canSeeFinancials'
        ))->setPaper('a5', 'portrait');

        $fileName = 'Admission-' . $admission->id . '-' . $admission->patient->first_name . '-' . $admission->patient->last_name . '-' . date('Y-m-d') . '.pdf';
        
        return $pdf->stream($fileName);
    }
}
