<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Medicine;
use App\Events\PrescriptionCreated;
use App\Services\InvoiceService;
use App\Services\DoctorProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrescriptionController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
        // Doctors + transplant hair doctors can create prescriptions
        $this->middleware(function ($request, $next) {
            $role = auth()->user()->role ?? '';
            if (!in_array($role, ['Doctor', 'transplant_hear_doctor'], true)) {
                abort(403, 'Unauthorized.');
            }
            // Ensure transplant doctors have a linked Doctor profile (required by prescriptions.doctor_id FK)
            if ($role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
            }
            return $next($request);
        })->only(['create', 'store']);
        // Doctors, Pharmacists, and Admin can view prescriptions
        // Edit and delete are controlled by PrescriptionPolicy
        // Pharmacists can mark dispensed
        $this->middleware('can:manage_pharmacy')->only(['markDispensed']);
    }

    /**
     * Display a listing of prescriptions with search and filters
     */
    public function index(Request $request)
    {
        // Allow doctors, pharmacists, and admin to view prescriptions
        if (!in_array(Auth::user()->role, ['Admin', 'Doctor', 'Pharmacist', 'transplant_hear_doctor'], true)) {
            abort(403, 'Unauthorized access to prescriptions.');
        }

        $filters = $request->only(['search', 'status', 'start_date', 'end_date', 'sort_by', 'sort_direction']);
        
        $prescriptions = Prescription::search($filters, ['diagnosis', 'notes'])
            ->with(['patient', 'doctor'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Transplant hair doctor can only view their own prescriptions (by doctor_id)
        if (Auth::user()->role === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(Auth::user());
            $doctorId = optional(Auth::user()->doctor)->id;
            $prescriptions = Prescription::search($filters, ['diagnosis', 'notes'])
                ->where('doctor_id', $doctorId ?: 0)
                ->with(['patient', 'doctor'])
                ->orderBy('created_at', 'desc')
                ->paginate(10);
        }

        $statusOptions = Prescription::getStatusOptions();

        return view('prescriptions.index', compact('prescriptions', 'statusOptions', 'filters'));
    }

    /**
     * Show the form for creating a new prescription
     */
    public function create(Request $request)
    {
        if (Auth::user()->role === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(Auth::user());
        }
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();
        $medicines = Medicine::orderBy('name')->get();
        $typeOfMedicines = \App\Models\TypeOfMedicine::active()->orderBy('type_name')->get();

        $transplantAppointments = collect();
        if (Auth::user()->role === 'transplant_hear_doctor') {
            $transplantAppointments = \App\Models\TransplantAppointment::with(['patient'])
                ->where('transplant_doctor_id', Auth::id())
                ->orderBy('appointment_date', 'desc')
                ->get();
        }

        $prefill = [
            'appointment_id' => $request->get('appointment_id'),
            'transplant_appointment_id' => $request->get('transplant_appointment_id'),
            'patient_id' => $request->get('patient_id'),
            'doctor_id' => $request->get('doctor_id'),
            'returned_lab_result_id' => $request->get('returned_lab_result_id'),
            'returned_radiology_result_id' => $request->get('returned_radiology_result_id'), // For prescriptions from radiology results
        ];

        return view('prescriptions.create', compact('patients', 'doctors', 'medicines', 'typeOfMedicines', 'prefill', 'transplantAppointments'));
    }

    /**
     * Store a newly created prescription
     */
    public function store(Request $request)
    {
        if (Auth::user()->role === 'transplant_hear_doctor') {
            app(DoctorProfileService::class)->ensureDoctorProfile(Auth::user());
        }
        $validated = $request->validate([
            'appointment_id' => 'nullable|exists:appointments,id',
            'transplant_appointment_id' => 'nullable|exists:transplant_appointments,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'returned_lab_result_id' => 'nullable|exists:lab_requests,id',
            'returned_radiology_result_id' => 'nullable|exists:radiology_results,id', // For prescriptions from radiology results
            'diagnosis' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'medicines' => 'required|array|min:1',
            'medicines.*.name' => 'required|string|max:255',
            'medicines.*.type_of_medicine_id' => 'required|exists:type_of_medicines,id',
            'medicines.*.dosage' => 'required|string|max:100',
            'medicines.*.quantity' => 'required|integer|min:1',
            'medicines.*.frequency' => 'required|string|max:100',
            'medicines.*.instructions' => 'nullable|string',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ]);

        // If transplant appointment selected, ensure it belongs to this transplant doctor and sync patient_id
        if (!empty($validated['transplant_appointment_id'])) {
            $txAppt = \App\Models\TransplantAppointment::find($validated['transplant_appointment_id']);
            if (!$txAppt) {
                return back()->withErrors(['transplant_appointment_id' => 'Selected transplant appointment not found.'])->withInput();
            }
            if ((Auth::user()->role ?? '') === 'transplant_hear_doctor' && (int)$txAppt->transplant_doctor_id !== (int)Auth::id()) {
                abort(403, 'You can only use your own transplant appointments.');
            }
            $validated['patient_id'] = (int)$txAppt->patient_id;
            // Avoid mixing normal + transplant appointments
            $validated['appointment_id'] = null;
        }

        // Ensure normal appointment (if provided) belongs to the selected patient
        if (!empty($validated['appointment_id'])) {
            $appointment = \App\Models\Appointment::find($validated['appointment_id']);
            if ($appointment && (int)$appointment->patient_id !== (int)$validated['patient_id']) {
                return back()
                    ->withErrors(['appointment_id' => 'Selected appointment does not belong to the selected patient.'])
                    ->withInput();
            }
        }

        // Store medicines as JSON array with type_of_medicine_id
        $medicinesData = array_map(function($medicine) {
            $typeOfMedicine = \App\Models\TypeOfMedicine::find($medicine['type_of_medicine_id']);
            return [
                'name' => $medicine['name'],
                'type_of_medicine_id' => $medicine['type_of_medicine_id'],
                'type_name' => $typeOfMedicine ? $typeOfMedicine->type_name : 'N/A',
                'quantity' => $medicine['quantity'],
                'dosage' => $medicine['dosage'],
                'frequency' => $medicine['frequency'],
                'instructions' => $medicine['instructions'] ?? null,
            ];
        }, $validated['medicines']);

        // Handle returned_radiology_result_id if provided (MANDATORY when from radiology result)
        if ($request->filled('returned_radiology_result_id')) {
            $validated['returned_radiology_result_id'] = $request->get('returned_radiology_result_id');
            // Validate that the radiology result exists
            $radiologyResult = \App\Models\RadiologyResult::find($validated['returned_radiology_result_id']);
            if (!$radiologyResult) {
                return back()->withErrors(['returned_radiology_result_id' => 'Invalid radiology result ID.'])->withInput();
            }
        }

        $prescription = Prescription::create([
            'appointment_id' => $validated['appointment_id'] ?? null,
            'transplant_appointment_id' => $validated['transplant_appointment_id'] ?? null,
            'patient_id' => $validated['patient_id'],
            'doctor_id' => $validated['doctor_id'],
            'returned_lab_result_id' => $validated['returned_lab_result_id'] ?? null,
            'returned_radiology_result_id' => $validated['returned_radiology_result_id'] ?? null, // MANDATORY when from radiology result
            'diagnosis' => $validated['diagnosis'],
            'medicines_data' => $medicinesData,
            'notes' => $validated['notes'],
            'status' => 'Pending',
        ]);

        // ✅ Automatically mark the lab result as "served" if this prescription is linked to a processed lab result
        if ($prescription->returned_lab_result_id) {
            $labResult = \App\Models\LabRequest::find($prescription->returned_lab_result_id);
            if ($labResult && $labResult->isProcessed()) {
                // The status is automatically "served" now since a prescription exists
                // This ensures the lab result will show as "served" in the UI
            }
        }

        // ✅ Dispatch event - Pharmacy Dashboard receives update in real-time
        event(new PrescriptionCreated($prescription));

        // ✅ Create follow-up if doctor set follow_up_days (OPTIONAL)
        if ($validated['follow_up_days'] ?? null) {
            $followUpService = app(\App\Services\FollowUpService::class);
            $followUpService->createFollowUp(
                action: $prescription,
                patientId: $prescription->patient_id,
                doctorId: $prescription->doctor_id,
                followUpDays: $validated['follow_up_days'],
                instructions: $validated['follow_up_instructions'] ?? null,
                actionDate: $prescription->created_at
            );
        }

        $message = '✅ Prescription created successfully! Data entry completed. The prescription has been sent to pharmacy.';
        if ($prescription->returned_lab_result_id) {
            $message .= ' This prescription is linked to lab result #' . $prescription->returned_lab_result_id . '. Lab result status updated to "Served".';
        }
        if ($validated['follow_up_days'] ?? null) {
            $followUpDate = now()->addDays($validated['follow_up_days'])->format('M d, Y');
            $message .= " Follow-up set for {$followUpDate}.";
        }

        return redirect()->route('prescriptions.show', $prescription)
            ->with('success', $message);
    }

    /**
     * Display a specific prescription
     */
    public function show(Prescription $prescription)
    {
        // Allow doctors, pharmacists, and admin to view prescriptions
        if (!in_array(Auth::user()->role, ['Admin', 'Doctor', 'Pharmacist', 'transplant_hear_doctor'], true)) {
            abort(403, 'Unauthorized access to prescription details.');
        }

        // Ownership check for doctor roles
        if (in_array(Auth::user()->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            // Ensure transplant doctor has Doctor profile
            if (Auth::user()->role === 'transplant_hear_doctor') {
                app(DoctorProfileService::class)->ensureDoctorProfile(Auth::user());
            }
            $myDoctorId = optional(Auth::user()->doctor)->id;
            if ($prescription->doctor_id && $myDoctorId && (int)$prescription->doctor_id !== (int)$myDoctorId) {
                abort(403, 'You can only view your own prescriptions.');
            }
        }

        $prescription->load(['patient', 'doctor', 'medicines']);
        return view('prescriptions.show', compact('prescription'));
    }

    /**
     * Show the form for editing a prescription
     */
    public function edit(Prescription $prescription)
    {
        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(\App\Services\DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Use policy authorization
        $this->authorize('update', $prescription);

        $prescription->load(['patient', 'doctor', 'followUp']);
        $patients = Patient::orderBy('first_name')->get();
        $typeOfMedicines = \App\Models\TypeOfMedicine::active()->orderBy('type_name')->get();
        $appointments = \App\Models\Appointment::with(['doctor'])
            ->where('patient_id', $prescription->patient_id)
            ->orderBy('appointment_date', 'desc')
            ->get();

        $transplantAppointments = collect();
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            $transplantAppointments = \App\Models\TransplantAppointment::with(['patient'])
                ->where('transplant_doctor_id', auth()->id())
                ->where('patient_id', $prescription->patient_id)
                ->orderBy('appointment_date', 'desc')
                ->get();
        }

        return view('prescriptions.edit', compact('prescription', 'patients', 'typeOfMedicines', 'appointments', 'transplantAppointments'));
    }

    /**
     * Update a prescription
     */
    public function update(Request $request, Prescription $prescription)
    {
        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(\App\Services\DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Use policy authorization
        $this->authorize('update', $prescription);

        $validated = $request->validate([
            'appointment_id' => 'nullable|exists:appointments,id',
            'transplant_appointment_id' => 'nullable|exists:transplant_appointments,id',
            'patient_id' => 'required|exists:patients,id',
            'diagnosis' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'medicines' => 'required|array|min:1',
            'medicines.*.name' => 'required|string|max:255',
            'medicines.*.type_of_medicine_id' => 'required|exists:type_of_medicines,id',
            'medicines.*.dosage' => 'required|string|max:100',
            'medicines.*.quantity' => 'required|integer|min:1',
            'medicines.*.frequency' => 'required|string|max:100',
            'medicines.*.instructions' => 'nullable|string',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ]);

        // If transplant appointment selected, ensure it belongs to this transplant doctor and sync patient_id
        if (!empty($validated['transplant_appointment_id'])) {
            $txAppt = \App\Models\TransplantAppointment::find($validated['transplant_appointment_id']);
            if (!$txAppt) {
                return back()->withErrors(['transplant_appointment_id' => 'Selected transplant appointment not found.'])->withInput();
            }
            if ((auth()->user()->role ?? '') === 'transplant_hear_doctor' && (int)$txAppt->transplant_doctor_id !== (int)auth()->id()) {
                abort(403, 'You can only use your own transplant appointments.');
            }
            $validated['patient_id'] = (int)$txAppt->patient_id;
            // Avoid mixing normal + transplant appointments
            $validated['appointment_id'] = null;
        }

        // Ensure appointment (if provided) belongs to the selected patient
        if (!empty($validated['appointment_id'])) {
            $appointment = \App\Models\Appointment::find($validated['appointment_id']);
            if ($appointment && (int)$appointment->patient_id !== (int)$validated['patient_id']) {
                return back()
                    ->withErrors(['appointment_id' => 'Selected appointment does not belong to the selected patient.'])
                    ->withInput();
            }
        }

        // Store medicines as JSON array with type_of_medicine_id
        $medicinesData = array_map(function($medicine) {
            $typeOfMedicine = \App\Models\TypeOfMedicine::find($medicine['type_of_medicine_id']);
            return [
                'name' => $medicine['name'],
                'type_of_medicine_id' => $medicine['type_of_medicine_id'],
                'type_name' => $typeOfMedicine ? $typeOfMedicine->type_name : 'N/A',
                'quantity' => $medicine['quantity'],
                'dosage' => $medicine['dosage'],
                'frequency' => $medicine['frequency'],
                'instructions' => $medicine['instructions'] ?? null,
            ];
        }, $validated['medicines']);

        $prescription->update([
            'appointment_id' => $validated['appointment_id'] ?? null,
            'transplant_appointment_id' => $validated['transplant_appointment_id'] ?? null,
            'patient_id' => $validated['patient_id'],
            'diagnosis' => $validated['diagnosis'],
            'medicines_data' => $medicinesData,
            'notes' => $validated['notes'],
        ]);

        // Handle follow-up update/create
        if (in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            $followUpService = app(\App\Services\FollowUpService::class);
            
            if ($validated['follow_up_days'] ?? null) {
                // Update or create follow-up
                if ($prescription->followUp) {
                    // Update existing follow-up
                    $prescription->followUp->update([
                        'follow_up_days' => $validated['follow_up_days'],
                        'instructions' => $validated['follow_up_instructions'] ?? null,
                        'follow_up_date' => $prescription->created_at->copy()->addDays($validated['follow_up_days']),
                    ]);
                } else {
                    // Create new follow-up
                    $followUpService->createFollowUp(
                        action: $prescription,
                        patientId: $prescription->patient_id,
                        doctorId: $prescription->doctor_id,
                        followUpDays: $validated['follow_up_days'],
                        instructions: $validated['follow_up_instructions'] ?? null,
                        actionDate: $prescription->created_at
                    );
                }
            } else {
                // Remove follow-up if days is empty
                if ($prescription->followUp) {
                    $prescription->followUp->delete();
                }
            }
        }

        // Dispatch event to notify pharmacist of prescription update
        event(new \App\Events\PrescriptionUpdated($prescription));

        $message = 'Prescription updated successfully! The pharmacist will see the changes.';
        if (($validated['follow_up_days'] ?? null) && in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            $followUpDate = $prescription->created_at->copy()->addDays($validated['follow_up_days'])->format('M d, Y');
            $message .= " Follow-up set for {$followUpDate}.";
        }

        return redirect()->route('prescriptions.show', $prescription)
            ->with('success', '✅ ' . $message);
    }

    /**
     * Mark prescription as dispensed
     */
    public function markDispensed(Request $request, Prescription $prescription)
    {
        $validated = $request->validate([
            'medicines' => 'required|array',
            'medicines.*.id' => 'required|exists:medicines,id',
            'medicines.*.quantity_dispensed' => 'required|integer|min:0',
        ]);

        $allDispensed = true;

        foreach ($validated['medicines'] as $medicine) {
            $prescriptionMedicine = $prescription->medicines()
                ->where('medicine_id', $medicine['id'])
                ->first();

            if ($prescriptionMedicine) {
                $quantityDispensed = $medicine['quantity_dispensed'];
                $quantityOrdered = $prescriptionMedicine->pivot->quantity;

                // Update pivot status
                if ($quantityDispensed >= $quantityOrdered) {
                    $prescription->medicines()->updateExistingPivot(
                        $medicine['id'],
                        ['status' => 'Dispensed']
                    );
                    // Reduce stock
                    Medicine::find($medicine['id'])->decrement('stock_quantity', $quantityDispensed);
                } else {
                    $prescription->medicines()->updateExistingPivot(
                        $medicine['id'],
                        ['status' => 'Partial']
                    );
                    $allDispensed = false;
                    // Reduce stock by dispensed amount
                    Medicine::find($medicine['id'])->decrement('stock_quantity', $quantityDispensed);
                }
            }
        }

        $prescription->update([
            'status' => $allDispensed ? 'Dispensed' : 'Partial'
        ]);

        return redirect()->route('prescriptions.show', $prescription)
            ->with('success', '✅ Prescription marked as dispensed successfully!');
    }

    /**
     * Remove a prescription
     */
    public function destroy(Prescription $prescription)
    {
        // Ensure transplant hair doctors have a linked Doctor profile before policy checks
        if ((auth()->user()->role ?? '') === 'transplant_hear_doctor') {
            app(\App\Services\DoctorProfileService::class)->ensureDoctorProfile(auth()->user());
        }

        // Use policy authorization
        $this->authorize('delete', $prescription);

        // Store prescription ID for message
        $prescriptionId = $prescription->id;

        $prescription->medicines()->detach();
        $prescription->delete();

        return redirect()->route('prescriptions.index')
            ->with('success', "✅ Prescription #{$prescriptionId} has been deleted successfully!");
    }

    /**
     * Generate PDF for prescription
     */
    public function generatePDF(Prescription $prescription)
    {
        $user = auth()->user();

        // Access control:
        // - Admin/Pharmacist can view any prescription PDF
        // - Doctor/transplant hair doctor can only view their own prescription PDFs
        if (in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true)) {
            if ($user->role === 'transplant_hear_doctor') {
                app(\App\Services\DoctorProfileService::class)->ensureDoctorProfile($user);
            }
            $myDoctorId = optional($user->doctor)->id;
            if (!$myDoctorId || (int)$prescription->doctor_id !== (int)$myDoctorId) {
                abort(403, 'Unauthorized access. You can only view your own prescriptions.');
            }
        } elseif (!in_array($user->role, ['Admin', 'Pharmacist'], true)) {
            abort(403, 'Unauthorized access to prescription PDF.');
        }

        $prescription->load(['patient', 'doctor', 'completedBy', 'appointment.doctor']);
        
        $pdf = \PDF::loadView('prescriptions.pdf', compact('prescription'))
            ->setPaper('a5', 'portrait');
        
        $filename = 'prescription-' . $prescription->id . '-' . $prescription->created_at->format('Y-m-d') . '.pdf';
        return $pdf->stream($filename);
    }
}
