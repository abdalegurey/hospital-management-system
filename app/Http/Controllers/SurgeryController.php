<?php

namespace App\Http\Controllers;

use App\Models\Surgery;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\SurgeryFile;
use App\Events\SurgeryScheduled;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class SurgeryController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    /**
     * Display all surgeries
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'start_date', 'end_date']);

        // Normalize search term (trim extra spaces/tabs)
        $search = isset($filters['search'])
            ? trim(preg_replace('/\s+/', ' ', $filters['search']))
            : null;

        $surgeries = Surgery::with(['patient', 'doctor', 'appointment', 'cancelledBy'])
            ->when($search, function ($query) use ($search) {
                $query->where('surgery_type', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($q) use ($search) {
                        $q->where('first_name', 'like', "%{$search}%")
                          ->orWhere('last_name', 'like', "%{$search}%")
                          ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$search}%");
                    });
            })
            ->when($filters['status'] ?? null, function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when($filters['start_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('scheduled_date', '>=', $filters['start_date']);
            })
            ->when($filters['end_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('scheduled_date', '<=', $filters['end_date']);
            })
            ->orderBy('scheduled_date', 'desc')
            ->paginate(15);

        $statusOptions = Surgery::getStatusOptions();

        return view('surgeries.index', compact('surgeries', 'statusOptions', 'filters'));
    }

    /**
     * Show form to schedule surgery
     */
    public function create(Request $request)
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();
        
        // Get appointment_id from URL parameter FIRST
        $appointmentIdFromUrl = $request->get('appointment_id');
        $returnedLabResultId = $request->get('returned_lab_result_id');
        $returnedRadiologyResultId = $request->get('returned_radiology_result_id');

        // If no appointment_id in URL, try to get it from returned lab result
        if (!$appointmentIdFromUrl && $returnedLabResultId) {
            $returnedLabRequest = \App\Models\LabRequest::find($returnedLabResultId);
            if ($returnedLabRequest && $returnedLabRequest->appointment_id) {
                $appointmentIdFromUrl = $returnedLabRequest->appointment_id;
                $request->merge(['appointment_id' => $appointmentIdFromUrl]);
                if (!$request->get('patient_id')) {
                    $request->merge(['patient_id' => $returnedLabRequest->patient_id]);
                }
                if (!$request->get('doctor_id') && $returnedLabRequest->doctor_id) {
                    $request->merge(['doctor_id' => $returnedLabRequest->doctor_id]);
                }
            }
        }

        // If no appointment_id yet, try to get it from returned radiology result
        if (!$appointmentIdFromUrl && $returnedRadiologyResultId) {
            $returnedRadiologyResult = \App\Models\RadiologyResult::with('request')->find($returnedRadiologyResultId);
            if ($returnedRadiologyResult && $returnedRadiologyResult->request && $returnedRadiologyResult->request->appointment_id) {
                $appointmentIdFromUrl = $returnedRadiologyResult->request->appointment_id;
                $request->merge(['appointment_id' => $appointmentIdFromUrl]);
                if (!$request->get('patient_id')) {
                    $request->merge(['patient_id' => $returnedRadiologyResult->request->patient_id]);
                }
                if (!$request->get('doctor_id') && $returnedRadiologyResult->request->doctor_id) {
                    $request->merge(['doctor_id' => $returnedRadiologyResult->request->doctor_id]);
                }
            }
        }
        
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
            'returned_lab_result_id' => $returnedLabResultId,
            'returned_radiology_result_id' => $request->get('returned_radiology_result_id'), // For surgeries from radiology results
        ];

        return view('surgeries.create', compact('patients', 'doctors', 'appointments', 'prefill'));
    }

    /**
     * Store new surgery
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $isDoctor = in_array($user->role, ['Doctor', 'transplant_hear_doctor'], true);
        
        $validated = $request->validate([
            'appointment_id' => ($isDoctor ? 'required' : 'nullable') . '|exists:appointments,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'returned_lab_result_id' => 'nullable|exists:lab_requests,id',
            'returned_radiology_result_id' => 'nullable|exists:radiology_results,id', // For surgeries from radiology results
            'surgery_type' => 'required|string|max:255',
            'surgery_description' => 'nullable|string',
            'description' => 'nullable|string', // Keep for backward compatibility
            'surgery_cost' => 'nullable|numeric|min:0.01',
            'price' => 'nullable|numeric|min:0.01', // Accept price for backward compatibility
            'surgery_date' => 'nullable|date',
            'scheduled_time' => 'nullable|date_format:H:i',
            'scheduled_date' => 'nullable|date',
            'estimated_duration' => 'nullable|integer|min:15',
            'operation_room' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ]);

        // Map price to surgery_cost if price is provided
        if (isset($validated['price']) && !isset($validated['surgery_cost'])) {
            $validated['surgery_cost'] = $validated['price'];
        }
        // Ensure surgery_cost is set (required)
        if (!isset($validated['surgery_cost']) || $validated['surgery_cost'] <= 0) {
            return back()->withErrors(['price' => 'Surgery cost is required and must be greater than 0.'])->withInput();
        }

        // Map description to surgery_description if description is provided
        if (isset($validated['description']) && !isset($validated['surgery_description'])) {
            $validated['surgery_description'] = $validated['description'];
        }

        // Remove price from validated (we use surgery_cost in database)
        unset($validated['price']);

        // CRITICAL: Default status must be "Pending Payment" for new requests
        $validated['status'] = 'Pending Payment';
        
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

        // Handle returned_radiology_result_id if provided (MANDATORY when from radiology result)
        if ($request->filled('returned_radiology_result_id')) {
            $validated['returned_radiology_result_id'] = $request->get('returned_radiology_result_id');
            // Validate that the radiology result exists
            $radiologyResult = \App\Models\RadiologyResult::find($validated['returned_radiology_result_id']);
            if (!$radiologyResult) {
                return back()->withErrors(['returned_radiology_result_id' => 'Invalid radiology result ID.'])->withInput();
            }
        }

        $surgery = Surgery::create($validated);

        app(\App\Services\AppointmentStatusService::class)
            ->markInProgressFromConsultation($surgery->appointment_id);

        try {
            app(\App\Services\SalesDiscountAccountingService::class)->recognizeModelOnCreation(
                $surgery,
                (float) $surgery->surgery_cost,
                (float) ($surgery->discount ?? 0)
            );
        } catch (\Throwable $e) {
            \Log::error('Surgery revenue recognition failed: '.$e->getMessage(), [
                'surgery_id' => $surgery->id,
            ]);
        }

        // ✅ Automatically mark the lab result as "served" if this surgery is linked to a processed lab result
        if ($surgery->returned_lab_result_id) {
            $labResult = \App\Models\LabRequest::find($surgery->returned_lab_result_id);
            if ($labResult && $labResult->isProcessed()) {
                // The status is automatically "served" now since a surgery exists
                // This ensures the lab result will show as "served" in the UI
            }
        }

        // ✅ Dispatch event - This will trigger listener to notify receptionist about payment
        SurgeryScheduled::dispatch($surgery);

        // ✅ Create follow-up if doctor set follow_up_days (OPTIONAL)
        if ($validated['follow_up_days'] ?? null) {
            $followUpService = app(\App\Services\FollowUpService::class);
            $followUpService->createFollowUp(
                action: $surgery,
                patientId: $surgery->patient_id,
                doctorId: $surgery->doctor_id,
                followUpDays: $validated['follow_up_days'],
                instructions: $validated['follow_up_instructions'] ?? null,
                actionDate: $surgery->surgery_date ?? $surgery->created_at
            );
        }

        $message = 'Surgery scheduled and sent to surgery department';
        if ($surgery->returned_lab_result_id) {
            $message .= '. Lab result #' . $surgery->returned_lab_result_id . ' status updated to "Served".';
        }
        if ($validated['follow_up_days'] ?? null) {
            $followUpDate = ($surgery->surgery_date ?? now())->copy()->addDays($validated['follow_up_days'])->format('M d, Y');
            $message .= " Post-surgery follow-up set for {$followUpDate}.";
        }

        return redirect()->route('surgeries.show', $surgery)
            ->with('success', '✅ ' . $message);
    }

    /**
     * Display surgery details
     */
    public function show(Surgery $surgery)
    {
        $surgery->load(['patient', 'doctor', 'appointment', 'files', 'voiceNotes', 'cancelledBy']);
        return view('surgeries.show', compact('surgery'));
    }

    /**
     * Show form to edit surgery
     */
    public function edit(Surgery $surgery)
    {
        $surgery->load(['patient', 'doctor', 'followUp']);
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();

        return view('surgeries.edit', compact('surgery', 'patients', 'doctors'));
    }

    /**
     * Update surgery
     */
    public function update(Request $request, Surgery $surgery)
    {
        $validated = $request->validate([
            'surgery_type' => 'required|string|max:255',
            'surgery_description' => 'nullable|string',
            'description' => 'nullable|string', // Keep for backward compatibility
            'surgery_cost' => 'nullable|numeric|min:0.01',
            'price' => 'nullable|numeric|min:0.01', // Accept price for backward compatibility
            'surgery_date' => 'nullable|date',
            'scheduled_time' => 'nullable|date_format:H:i',
            'scheduled_date' => 'nullable|date',
            'estimated_duration' => 'nullable|integer|min:15',
            'operation_room' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'follow_up_days' => 'nullable|integer|min:1|max:365',
            'follow_up_instructions' => 'nullable|string|max:1000',
        ]);

        // Map price to surgery_cost if price is provided
        if (isset($validated['price']) && !isset($validated['surgery_cost'])) {
            $validated['surgery_cost'] = $validated['price'];
        }

        // Map description to surgery_description if description is provided
        if (isset($validated['description']) && !isset($validated['surgery_description'])) {
            $validated['surgery_description'] = $validated['description'];
        }

        // Remove price from validated (we use surgery_cost in database)
        unset($validated['price']);

        $surgery->update($validated);

        // Handle follow-up update/create
        if (auth()->user()->role === 'Doctor') {
            $followUpService = app(\App\Services\FollowUpService::class);
            
            if ($validated['follow_up_days'] ?? null) {
                $surgeryDate = $surgery->surgery_date ?? now();
                // Update or create follow-up
                if ($surgery->followUp) {
                    // Update existing follow-up
                    $surgery->followUp->update([
                        'follow_up_days' => $validated['follow_up_days'],
                        'instructions' => $validated['follow_up_instructions'] ?? null,
                        'follow_up_date' => \Carbon\Carbon::parse($surgeryDate)->addDays($validated['follow_up_days']),
                    ]);
                } else {
                    // Create new follow-up
                    $followUpService->createFollowUp(
                        action: $surgery,
                        patientId: $surgery->patient_id,
                        doctorId: $surgery->doctor_id,
                        followUpDays: $validated['follow_up_days'],
                        instructions: $validated['follow_up_instructions'] ?? null,
                        actionDate: \Carbon\Carbon::parse($surgeryDate)
                    );
                }
            } else {
                // Remove follow-up if days is empty
                if ($surgery->followUp) {
                    $surgery->followUp->delete();
                }
            }
        }

        $message = 'Surgery updated successfully!';
        if (($validated['follow_up_days'] ?? null) && auth()->user()->role === 'Doctor') {
            $surgeryDate = $surgery->surgery_date ?? now();
            $followUpDate = \Carbon\Carbon::parse($surgeryDate)->addDays($validated['follow_up_days'])->format('M d, Y');
            $message .= " Post-surgery follow-up set for {$followUpDate}.";
        }

        return redirect()->route('surgeries.show', $surgery)
            ->with('success', '✅ ' . $message);
    }

    /**
     * Confirm payment (Receptionist action)
     */
    public function confirmPayment(Surgery $surgery)
    {
        // Only Receptionist and Admin can confirm payments
        if (!in_array(auth()->user()->role, ['Receptionist', 'Admin', 'admin'])) {
            abort(403, 'Only Receptionists can confirm payments.');
        }

        $surgery->update(['status' => 'completed']);
        app(\App\Services\AppointmentStatusService::class)
            ->tryMarkCompletedFromConsultation($surgery->appointment_id);
        // notify doctor
        \App\Services\NotificationService::notifyDoctorSurgeryPaid($surgery);
        // optionally create invoice item
        $this->invoiceService->generateSurgeryInvoice($surgery);
        return redirect()->route('surgeries.show', $surgery)->with('success', '✅ Payment confirmed. Surgery marked as completed!');
    }

    /**
     * Download PDF summary
     */
    public function pdf(Surgery $surgery)
    {
        $surgery->load(['patient', 'doctor', 'paymentReceivedBy', 'appointment.doctor']);
        $pdf = \PDF::loadView('surgeries.pdf', compact('surgery'))->setPaper('a4', 'portrait');
        return $pdf->stream('surgery-' . $surgery->id . '-receipt.pdf');
    }

    /**
     * Generate Invoice PDF for Surgery
     */
    public function generateInvoicePDF(Surgery $surgery)
    {
        $surgery->load(['patient', 'doctor', 'paymentReceivedBy', 'appointment.doctor']);
        
        $pdf = \PDF::loadView('surgeries.invoice-pdf', compact('surgery'))
            ->setPaper('a4', 'portrait');
        
        return $pdf->stream('Surgery_Invoice_' . $surgery->id . '.pdf');
    }

    /**
     * Display Invoice View for Printing
     */
    public function viewInvoice(Surgery $surgery)
    {
        $surgery->load(['patient', 'doctor', 'paymentReceivedBy', 'receptionist', 'appointment.doctor']);
        
        return view('surgeries.invoice-print', compact('surgery'));
    }

    /**
     * Display Receptionist-Specific Surgery Invoice for Printing
     */
    public function viewReceptionistInvoice(Surgery $surgery)
    {
        // Access control: Only Receptionist, Admin, and Doctor can view
        $user = auth()->user();
        if (!in_array(strtolower($user->role), ['receptionist', 'admin', 'doctor'])) {
            abort(403, 'Unauthorized access. Only Receptionist, Admin, and Doctor can view this document.');
        }
        
        $surgery->load(['patient', 'doctor', 'receptionist', 'paymentReceivedBy', 'appointment.doctor']);
        
        return view('surgeries.receptionist-invoice-print', compact('surgery'));
    }

    /**
     * Generate Receptionist Invoice PDF
     */
    public function generateReceptionistInvoicePDF(Surgery $surgery)
    {
        // Access control: Only Receptionist, Admin, and Doctor can view
        $user = auth()->user();
        if (!in_array(strtolower($user->role), ['receptionist', 'admin', 'doctor'])) {
            abort(403, 'Unauthorized access. Only Receptionist, Admin, and Doctor can view this document.');
        }
        
        // Increase execution time limit for PDF generation
        set_time_limit(300); // 5 minutes
        
        $surgery->load(['patient', 'doctor', 'receptionist', 'paymentReceivedBy', 'appointment.doctor']);
        
        try {
            $pdf = Pdf::loadView('surgeries.receptionist-invoice-print', compact('surgery'))
                ->setPaper('a5', 'portrait')
                ->setOption('enable-local-file-access', true)
                ->setOption('isRemoteEnabled', true);
            
            return $pdf->stream('Receptionist_Invoice_Surgery_' . $surgery->id . '.pdf');
        } catch (\Exception $e) {
            \Log::error('PDF Generation Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to generate PDF: ' . $e->getMessage());
        }
    }

    /**
     * Display Surgery Consent/Details Form (NO PAYMENT) for Printing
     */
    public function viewReceptionistConsentForm(Surgery $surgery)
    {
        // Access control: Only Receptionist, Admin, and Doctor can view
        $user = auth()->user();
        if (!in_array(strtolower($user->role), ['receptionist', 'admin', 'doctor'])) {
            abort(403, 'Unauthorized access. Only Receptionist, Admin, and Doctor can view this document.');
        }
        
        $surgery->load(['patient', 'doctor', 'receptionist', 'appointment.doctor']);
        
        return view('surgeries.receptionist-consent-form', compact('surgery'));
    }

    /**
     * Display Surgery Letter for Printing
     */
    public function viewLetter(Surgery $surgery)
    {
        $surgery->load(['patient', 'doctor', 'receptionist', 'paymentReceivedBy', 'appointment.doctor']);
        
        return view('surgeries.letter-print', compact('surgery'));
    }

    /**
     * Display Patient-Specific Surgery Letter for Printing
     */
    public function viewPatientLetter(Surgery $surgery)
    {
        $surgery->load(['patient', 'doctor', 'receptionist', 'paymentReceivedBy', 'appointment.doctor']);
        
        return view('surgeries.patient-letter-print', compact('surgery'));
    }

    /**
     * Generate Patient Letter PDF with Signatures
     */
    public function generatePatientLetterPDF(Surgery $surgery)
    {
        // Increase execution time limit for PDF generation
        set_time_limit(300); // 5 minutes
        
        $surgery->load(['patient', 'doctor', 'receptionist', 'paymentReceivedBy', 'appointment.doctor']);
        
        try {
            $pdf = Pdf::loadView('surgeries.patient-letter-print', compact('surgery'))
                ->setPaper('a4', 'portrait')
                ->setOption('enable-local-file-access', true)
                ->setOption('isRemoteEnabled', true);
            
            return $pdf->stream('Patient_Letter_Surgery_' . $surgery->id . '.pdf');
        } catch (\Exception $e) {
            \Log::error('PDF Generation Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to generate PDF: ' . $e->getMessage());
        }
    }

    /**
     * Update surgery status
     */
    public function updateStatus(Request $request, Surgery $surgery)
    {
        $validated = $request->validate([
            'status' => 'required|in:Scheduled,In Progress,Completed,Cancelled',
        ]);

        $oldStatus = $surgery->status;
        $surgery->update(['status' => $validated['status']]);

        // ✅ If surgery completed, auto-generate invoice
        if ($validated['status'] === 'Completed' && $oldStatus !== 'Completed') {
            $this->invoiceService->generateSurgeryInvoice($surgery);
        }

        return redirect()->route('surgeries.show', $surgery)
            ->with('success', '✅ Surgery status updated successfully!');
    }

    /**
     * Upload surgery file/report
     */
    public function uploadFile(Request $request, Surgery $surgery)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'file_type' => 'required|in:report,image,video,document',
            'description' => 'nullable|string',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('surgeries', 'public');

            SurgeryFile::create([
                'surgery_id' => $surgery->id,
                'file_type' => $validated['file_type'],
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'description' => $validated['description'],
                'uploaded_by' => Auth::id(),
            ]);
        }

        return back()->with('success', '✅ Surgery file uploaded successfully!');
    }

    /**
     * Delete surgery file
     */
    public function deleteFile(SurgeryFile $file)
    {
        Storage::disk('public')->delete($file->file_path);
        $file->delete();

        return back()->with('success', '✅ Surgery file deleted successfully!');
    }

    /**
     * Delete surgery
     */
    /**
     * Cancel a surgery request (Receptionist only)
     */
    public function cancel(Request $request, Surgery $surgery)
    {
        // Only Receptionist can cancel
        if (Auth::user()->role !== 'Receptionist') {
            abort(403, 'Only Receptionist can cancel surgery requests.');
        }

        // Validate cancellation rules
        if (!$surgery->canBeCancelled()) {
            return back()->with('error', 'This surgery cannot be cancelled. It may have been paid, is in progress, or already completed.');
        }

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:1000',
        ]);

        // CRITICAL: Use ServiceCancellationAccountingService to handle all accounting reversals
        // This ensures cancelled services are removed from debts, receivables, and reports
        $cancellationService = new \App\Services\ServiceCancellationAccountingService();
        $cancellationService->handleSurgeryCancellation(
            $surgery,
            $validated['cancellation_reason'],
            Auth::id()
        );

        // Log cancellation
        \Illuminate\Support\Facades\Log::info('Surgery Request Cancelled', [
            'request_id' => $surgery->id,
            'request_type' => 'Surgery Request',
            'cancelled_by' => Auth::user()->name . ' (ID: ' . Auth::id() . ')',
            'cancellation_reason' => $validated['cancellation_reason'],
            'cancelled_at' => now()->toDateTimeString(),
            'patient_id' => $surgery->patient_id,
            'doctor_id' => $surgery->doctor_id,
        ]);

        return redirect()->route('surgeries.index')
            ->with('success', '✅ Surgery request #' . $surgery->id . ' has been cancelled successfully.');
    }

    public function destroy(Surgery $surgery)
    {
        $surgery->delete();
        return redirect()->route('surgeries.index')
            ->with('success', '✅ Surgery deleted successfully!');
    }
}
