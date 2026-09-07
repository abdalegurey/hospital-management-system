<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\Admission;
use App\Models\Prescription;
use App\Models\Invoice;
use App\Models\EmergencyBilling;
use App\Models\PharmacyInvoice;
use App\Models\LabTestManagement;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class PatientController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:patients.view-any')->only(['index', 'show']);
        $this->middleware('can:patients.manage')->only(['create', 'store', 'edit', 'update', 'destroy', 'generatePdf']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'start_date', 'end_date']);

        $patientsQuery = Patient::query()
            ->select([
                'id',
                'first_name',
                'last_name',
                'age',
                'date_of_birth',
                'gender',
                'address',
                'phone',
                'created_at',
            ])
            ->keyword($filters['search'] ?? null)
            ->filterDateRange($filters['start_date'] ?? null, $filters['end_date'] ?? null)
            ->orderByDesc('created_at');

        $patients = $patientsQuery->paginate(15)->appends($request->query());

        $patientsWithServiceRecords = Auth::user()->can('patients.manage')
            ? Patient::idsWithLinkedServices($patients->pluck('id'))
            : [];

        return view('patients.index', [
            'patients' => $patients,
            'filters' => $filters,
            'totalPatients' => $patients->total(),
            'patientsWithServiceRecords' => $patientsWithServiceRecords,
        ]);
    }

    public function create()
    {
        return view('patients.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:0|max:130',
            'gender' => 'required|string|in:Male,Female,Other,male,female,other',
            'address' => 'required|string|max:500',
            'phone_number' => 'nullable|string|max:20',
        ]);

        $patient = Patient::create($this->mapPatientPayload($validated));

        return redirect()->route('patients.show', $patient)
            ->with('success', '✅ Patient registered successfully!');
    }

    public function show(Patient $patient)
    {
        $patient->load([
            'appointments.doctor',
            'prescriptions.doctor',
            'labRequests.doctor',
            'radiologyRequests.doctor',
            'surgeries.doctor',
            'admissions.doctor',
            'emergencyBillings',
            'transplantAppointments.transplantDoctor',
            'transplantServiceRecords.transplantDoctor',
        ]);

        return view('patients.show', [
            'patient' => $patient,
        ]);
    }

    /**
     * Unified Patient Services View
     * Shows ALL services ever provided to a patient, regardless of service type
     * Access: Receptionist, Admin, Doctor, Accountant
     */
    public function unifiedServices(Patient $patient, Request $request)
    {
        $user = Auth::user();
        
        // Access control
        if (!in_array($user->role, ['Receptionist', 'Admin', 'Doctor', 'Accountant'])) {
            abort(403, 'You do not have permission to view patient services.');
        }

        // Get filters
        $serviceTypeFilter = $request->get('service_type', 'all');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        // Initialize services collection
        $allServices = collect();

        // 1. Emergency Billings
        $emergencyBillings = EmergencyBilling::with(['services', 'collectedBy', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $emergencyBillings->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $emergencyBillings->whereDate('created_at', '<=', $dateTo);
        }
        $emergencyBillings = $emergencyBillings->get();
        
        foreach ($emergencyBillings as $eb) {
            if ($eb->services && $eb->services->count() > 0) {
                $linesUnitSum = $eb->services->sum(fn ($service) => (float) ($service->pivot->service_price ?? $service->price ?? 0));
                $parentTotal = (float) ($eb->total_amount ?? $linesUnitSum);
                $parentDiscount = (float) ($eb->discount ?? 0);
                $parentPaid = (float) ($eb->amount_paid ?? 0);

                foreach ($eb->services as $service) {
                    $unitPrice = (float) ($service->pivot->service_price ?? $service->price ?? 0);
                    $amounts = $this->proportionalLineAmounts($unitPrice, $linesUnitSum, $parentTotal, $parentDiscount, $parentPaid);

                    $allServices->push([
                        'type' => 'Emergency',
                        'service_name' => $service->service_name ?? 'Emergency Service',
                        'date' => $eb->created_at,
                        'amount' => $unitPrice,
                        'total_amount' => $amounts['total_amount'],
                        'discount' => $amounts['discount'],
                        'paid_amount' => $amounts['paid_amount'],
                        'payment_status' => $eb->payment_status ?? 'Unpaid',
                        'reference_id' => 'EMG-' . $eb->id,
                        'reference' => $eb,
                    ]);
                }
            } else {
                // If no services, show the emergency billing as a single entry
                $allServices->push([
                    'type' => 'Emergency',
                    'service_name' => 'Emergency Service',
                    'date' => $eb->created_at,
                    'amount' => $eb->total_amount ?? 0,
                    'total_amount' => $eb->total_amount ?? 0,
                    'discount' => $eb->discount ?? 0,
                    'paid_amount' => $eb->amount_paid ?? 0,
                    'payment_status' => $eb->payment_status ?? 'Unpaid',
                    'reference_id' => 'EMG-' . $eb->id,
                    'reference' => $eb,
                ]);
            }
        }

        // 2. Pharmacy Invoices (Medicines)
        $pharmacyInvoices = PharmacyInvoice::with(['sales', 'pharmacist', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $pharmacyInvoices->whereDate('invoice_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $pharmacyInvoices->whereDate('invoice_date', '<=', $dateTo);
        }
        $pharmacyInvoices = $pharmacyInvoices->get();
        
        foreach ($pharmacyInvoices as $pi) {
            $items = $pi->items ?? [];
            if (empty($items) && $pi->sales && $pi->sales->count() > 0) {
                foreach ($pi->sales as $sale) {
                    $allServices->push([
                        'type' => 'Pharmacy',
                        'service_name' => $sale->medicine_name ?? 'Medicine',
                        'date' => $pi->invoice_date ?? $pi->created_at,
                        'amount' => $sale->unit_price ?? 0,
                        'quantity' => $sale->quantity ?? 1,
                        'total_amount' => $sale->total_amount ?? ($sale->unit_price ?? 0) * ($sale->quantity ?? 1),
                        'discount' => 0,
                        'paid_amount' => $pi->amount_paid,
                        'payment_status' => $pi->payment_status,
                        'reference_id' => $pi->invoice_number ?? 'PHARM-' . $pi->id,
                        'reference' => $pi,
                    ]);
                }
            } else {
                foreach ($items as $item) {
                    $allServices->push([
                        'type' => 'Pharmacy',
                        'service_name' => $item['medicine_name'] ?? $item['item_name'] ?? 'Medicine',
                        'date' => $pi->invoice_date ?? $pi->created_at,
                        'amount' => $item['unit_price'] ?? 0,
                        'quantity' => $item['quantity'] ?? 1,
                        'total_amount' => $item['total'] ?? ($item['unit_price'] ?? 0) * ($item['quantity'] ?? 1),
                        'discount' => 0,
                        'paid_amount' => $pi->amount_paid,
                        'payment_status' => $pi->payment_status,
                        'reference_id' => $pi->invoice_number ?? 'PHARM-' . $pi->id,
                        'reference' => $pi,
                    ]);
                }
            }
        }

        // 3. Lab Requests
        $labRequests = LabRequest::with(['doctor', 'paymentReceiver', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $labRequests->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $labRequests->whereDate('created_at', '<=', $dateTo);
        }
        $labRequests = $labRequests->get();
        
        foreach ($labRequests as $lr) {
            $testDetails = $lr->testDetails ?? collect();
            if ($testDetails->isEmpty() && $lr->selected_tests) {
                $testDetails = LabTestManagement::whereIn('id', $lr->selected_tests)->get();
            }
            
            // If no test details but has custom_test_name, create a single entry
            if ($testDetails->isEmpty() && $lr->custom_test_name) {
                $testDetails = collect([
                    (object) [
                        'test_name' => $lr->custom_test_name,
                        'price' => $lr->total_amount ?? 0,
                    ],
                ]);
            }
            
            // If still no test details, show the lab request as a single entry
            if ($testDetails->isEmpty()) {
                $allServices->push([
                    'type' => 'Lab',
                    'service_name' => 'Lab Request',
                    'date' => $lr->created_at,
                    'amount' => $lr->total_amount ?? 0,
                    'total_amount' => $lr->total_amount ?? 0,
                    'discount' => $lr->discount ?? 0,
                    'paid_amount' => $lr->paid_amount ?? 0,
                    'payment_status' => $lr->payment_status ?? 'Unpaid',
                    'reference_id' => 'LAB-' . $lr->id,
                    'reference' => $lr,
                ]);
            } else {
                $linesUnitSum = $testDetails->sum(fn ($test) => (float) ($test->price ?? 0));
                $parentTotal = (float) ($lr->total_amount ?? $linesUnitSum);
                $parentDiscount = (float) ($lr->discount ?? 0);
                $parentPaid = (float) ($lr->paid_amount ?? 0);

                foreach ($testDetails as $test) {
                    $unitPrice = (float) ($test->price ?? 0);
                    $amounts = $this->proportionalLineAmounts($unitPrice, $linesUnitSum, $parentTotal, $parentDiscount, $parentPaid);

                    $allServices->push([
                        'type' => 'Lab',
                        'service_name' => $test->test_name ?? 'Lab Test',
                        'date' => $lr->created_at,
                        'amount' => $unitPrice,
                        'total_amount' => $amounts['total_amount'],
                        'discount' => $amounts['discount'],
                        'paid_amount' => $amounts['paid_amount'],
                        'payment_status' => $lr->payment_status ?? 'Unpaid',
                        'reference_id' => 'LAB-' . $lr->id,
                        'reference' => $lr,
                    ]);
                }
            }
        }

        // 4. Radiology Requests
        $radiologyRequests = RadiologyRequest::with(['radiologyTests', 'radiologyTest', 'doctor', 'paymentReceivedBy', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $radiologyRequests->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $radiologyRequests->whereDate('created_at', '<=', $dateTo);
        }
        $radiologyRequests = $radiologyRequests->get();
        
        foreach ($radiologyRequests as $rr) {
            $tests = $rr->radiologyTests ?? collect();
            if ($tests->isEmpty() && $rr->radiologyTest) {
                $tests = collect([$rr->radiologyTest]);
            }
            
            // If no tests, show the radiology request as a single entry
            if ($tests->isEmpty()) {
                $allServices->push([
                    'type' => 'Radiology',
                    'service_name' => 'Radiology Request',
                    'date' => $rr->created_at,
                    'amount' => $rr->total_amount ?? 0,
                    'total_amount' => $rr->total_amount ?? 0,
                    'discount' => $rr->discount ?? 0,
                    'paid_amount' => $rr->amount_paid ?? 0,
                    'payment_status' => $rr->payment_status ?? 'Unpaid',
                    'reference_id' => $rr->request_number ?? 'RAD-' . $rr->id,
                    'reference' => $rr,
                ]);
            } else {
                $linesUnitSum = $tests->sum(fn ($test) => (float) ($test->pivot->test_price ?? $test->price ?? $rr->test_price ?? 0));
                $parentTotal = (float) ($rr->total_amount ?? $linesUnitSum);
                $parentDiscount = (float) ($rr->discount ?? 0);
                $parentPaid = (float) ($rr->amount_paid ?? 0);

                foreach ($tests as $test) {
                    $unitPrice = (float) ($test->pivot->test_price ?? $test->price ?? $rr->test_price ?? 0);
                    $amounts = $this->proportionalLineAmounts($unitPrice, $linesUnitSum, $parentTotal, $parentDiscount, $parentPaid);

                    $allServices->push([
                        'type' => 'Radiology',
                        'service_name' => $test->test_name ?? $test->name ?? 'Radiology Test',
                        'date' => $rr->created_at,
                        'amount' => $unitPrice,
                        'total_amount' => $amounts['total_amount'],
                        'discount' => $amounts['discount'],
                        'paid_amount' => $amounts['paid_amount'],
                        'payment_status' => $rr->payment_status ?? 'Unpaid',
                        'reference_id' => $rr->request_number ?? 'RAD-' . $rr->id,
                        'reference' => $rr,
                    ]);
                }
            }
        }

        // 5. Surgeries
        $surgeries = Surgery::with(['doctor', 'paymentReceivedBy', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $surgeries->where(function($q) use ($dateFrom) {
                $q->whereDate('surgery_date', '>=', $dateFrom)
                  ->orWhereDate('created_at', '>=', $dateFrom);
            });
        }
        if ($dateTo) {
            $surgeries->where(function($q) use ($dateTo) {
                $q->whereDate('surgery_date', '<=', $dateTo)
                  ->orWhereDate('created_at', '<=', $dateTo);
            });
        }
        $surgeries = $surgeries->get();
        
        foreach ($surgeries as $surgery) {
            $allServices->push([
                'type' => 'Surgery',
                'service_name' => $surgery->surgery_type ?? 'Surgery',
                'date' => $surgery->surgery_date ?? $surgery->created_at,
                'amount' => $surgery->surgery_cost ?? $surgery->price ?? 0,
                'total_amount' => ($surgery->surgery_cost ?? $surgery->price ?? 0) - ($surgery->discount ?? 0),
                'discount' => $surgery->discount ?? 0,
                'paid_amount' => $surgery->amount_paid ?? 0,
                'payment_status' => $surgery->payment_status ?? 'pending',
                'reference_id' => 'SURG-' . $surgery->id,
                'reference' => $surgery,
            ]);
        }

        // 6. Admissions
        $admissions = Admission::with(['ward', 'doctor', 'paymentReceivedBy', 'financialAccount', 'equipmentUsages'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $admissions->whereDate('admission_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $admissions->whereDate('admission_date', '<=', $dateTo);
        }
        $admissions = $admissions->get();
        
        // Use AdmissionBillingService to calculate accurate billing amounts
        $billingService = app(\App\Services\AdmissionBillingService::class);
        
        foreach ($admissions as $admission) {
            $billing = $billingService->calculateBill($admission);
            
            $allServices->push([
                'type' => 'Admission',
                'service_name' => ($admission->ward ? $admission->ward->ward_name : 'Ward') . ' - ' . ($admission->bed_number ?? 'Bed'),
                'date' => $admission->admission_date ?? $admission->created_at,
                'amount' => $billing['ward_subtotal'] + $billing['equipment_total'], // Subtotal before discount
                'total_amount' => $billing['total_amount'], // Total after discount
                'discount' => $billing['discount'],
                'paid_amount' => $billing['amount_paid'],
                'payment_status' => $billing['payment_status'],
                'reference_id' => 'ADM-' . $admission->id,
                'reference' => $admission,
            ]);
        }

        // 7. Appointments
        $appointments = Appointment::with(['doctor', 'paymentReceiver', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $appointments->whereDate('appointment_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $appointments->whereDate('appointment_date', '<=', $dateTo);
        }
        $appointments = $appointments->get();
        
        foreach ($appointments as $appointment) {
            // Skip free appointments
            if ($appointment->is_free || ($appointment->consultation_fee ?? 0) <= 0) {
                continue;
            }
            
            $allServices->push([
                'type' => 'Appointment',
                'service_name' => 'Consultation' . ($appointment->appointment_type === 'follow_up' ? ' (Follow-up)' : ''),
                'date' => $appointment->appointment_date ?? $appointment->created_at,
                'amount' => $appointment->consultation_fee ?? 0,
                'total_amount' => $appointment->consultation_fee ?? 0,
                'discount' => 0,
                'paid_amount' => $appointment->amount_paid ?? 0,
                'payment_status' => $appointment->payment_status ?? 'Unpaid',
                'reference_id' => $appointment->global_appointment_code ?? 'APT-' . $appointment->id,
                'reference' => $appointment,
            ]);
        }

        // 8. Prescriptions
        $prescriptions = Prescription::with(['doctor', 'pharmacyInvoice', 'medicines'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $prescriptions->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $prescriptions->whereDate('created_at', '<=', $dateTo);
        }
        $prescriptions = $prescriptions->get();
        
        foreach ($prescriptions as $prescription) {
            // Get medicines from prescription
            $medicinesData = $prescription->medicines_data ?? [];
            $pharmacyInvoice = $prescription->pharmacyInvoice;
            
            // Calculate total amount from pharmacy invoice if exists, otherwise from medicines
            $totalAmount = 0;
            if ($pharmacyInvoice) {
                $totalAmount = $pharmacyInvoice->grand_total ?? $pharmacyInvoice->total_amount ?? 0;
            } else {
                // Calculate from medicines_data if available
                foreach ($medicinesData as $medicine) {
                    $medicineModel = \App\Models\Medicine::where('name', $medicine['name'] ?? '')->first();
                    $price = $medicineModel->unit_price ?? 0;
                    $quantity = $medicine['quantity'] ?? 1;
                    $totalAmount += $price * $quantity;
                }
            }
            
            // If prescription has medicines, show each medicine as a separate entry
            if (!empty($medicinesData)) {
                foreach ($medicinesData as $medicine) {
                    $medicineModel = \App\Models\Medicine::where('name', $medicine['name'] ?? '')->first();
                    $unitPrice = $medicineModel->unit_price ?? 0;
                    $quantity = $medicine['quantity'] ?? 1;
                    $itemTotal = $unitPrice * $quantity;
                    
                    // Calculate proportional discount and paid amount per item
                    $proportionalDiscount = 0;
                    $proportionalPaid = 0;
                    if ($pharmacyInvoice && $totalAmount > 0) {
                        $proportionalDiscount = ($itemTotal / $totalAmount) * ($pharmacyInvoice->discount ?? 0);
                        $proportionalPaid = ($itemTotal / $totalAmount) * ($pharmacyInvoice->amount_paid ?? 0);
                    }
                    
                    $allServices->push([
                        'type' => 'Prescription',
                        'service_name' => ($medicine['name'] ?? 'Medicine') . ' (' . ($medicine['dosage'] ?? 'N/A') . ')',
                        'date' => $prescription->created_at,
                        'amount' => $unitPrice,
                        'quantity' => $quantity,
                        'total_amount' => $itemTotal - $proportionalDiscount,
                        'discount' => $proportionalDiscount,
                        'paid_amount' => $proportionalPaid,
                        'payment_status' => $pharmacyInvoice ? ($pharmacyInvoice->payment_status ?? 'unpaid') : 'Pending',
                        'reference_id' => 'PRES-' . $prescription->id,
                        'reference' => $prescription,
                    ]);
                }
            } else {
                // If no medicines data, show prescription as a single entry
                $allServices->push([
                    'type' => 'Prescription',
                    'service_name' => 'Prescription' . ($prescription->diagnosis ? ' - ' . substr($prescription->diagnosis, 0, 30) : ''),
                    'date' => $prescription->created_at,
                    'amount' => $totalAmount,
                    'total_amount' => $totalAmount - ($pharmacyInvoice ? ($pharmacyInvoice->discount ?? 0) : 0),
                    'discount' => $pharmacyInvoice ? ($pharmacyInvoice->discount ?? 0) : 0,
                    'paid_amount' => $pharmacyInvoice ? ($pharmacyInvoice->amount_paid ?? 0) : 0,
                    'payment_status' => $pharmacyInvoice ? ($pharmacyInvoice->payment_status ?? 'unpaid') : 'Pending',
                    'reference_id' => 'PRES-' . $prescription->id,
                    'reference' => $prescription,
                ]);
            }
        }

        // Apply service type filter
        if ($serviceTypeFilter !== 'all') {
            $allServices = $allServices->filter(function ($service) use ($serviceTypeFilter) {
                return strtolower($service['type']) === strtolower($serviceTypeFilter);
            });
        }

        // Sort by date (newest first)
        $allServices = $allServices->sortByDesc('date')->values();

        return view('patients.unified-services', compact('patient', 'allServices', 'serviceTypeFilter', 'dateFrom', 'dateTo'));
    }

    /**
     * Generate PDF for unified patient services
     */
    public function generateUnifiedServicesPdf(Patient $patient, Request $request)
    {
        $user = Auth::user();
        
        // Access control
        if (!in_array($user->role, ['Receptionist', 'Admin', 'Doctor', 'Accountant'])) {
            abort(403, 'You do not have permission to view patient services.');
        }

        // Get filters (same as unifiedServices method)
        $serviceTypeFilter = $request->get('service_type', 'all');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        // Initialize services collection
        $allServices = collect();

        // 1. Emergency Billings
        $emergencyBillings = EmergencyBilling::with(['services', 'collectedBy', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $emergencyBillings->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $emergencyBillings->whereDate('created_at', '<=', $dateTo);
        }
        $emergencyBillings = $emergencyBillings->get();
        
        foreach ($emergencyBillings as $eb) {
            if ($eb->services && $eb->services->count() > 0) {
                $linesUnitSum = $eb->services->sum(fn ($service) => (float) ($service->pivot->service_price ?? $service->price ?? 0));
                $parentTotal = (float) ($eb->total_amount ?? $linesUnitSum);
                $parentDiscount = (float) ($eb->discount ?? 0);
                $parentPaid = (float) ($eb->amount_paid ?? 0);

                foreach ($eb->services as $service) {
                    $unitPrice = (float) ($service->pivot->service_price ?? $service->price ?? 0);
                    $amounts = $this->proportionalLineAmounts($unitPrice, $linesUnitSum, $parentTotal, $parentDiscount, $parentPaid);

                    $allServices->push([
                        'type' => 'Emergency',
                        'service_name' => $service->service_name ?? 'Emergency Service',
                        'date' => $eb->created_at,
                        'amount' => $unitPrice,
                        'total_amount' => $amounts['total_amount'],
                        'discount' => $amounts['discount'],
                        'paid_amount' => $amounts['paid_amount'],
                        'payment_status' => $eb->payment_status ?? 'Unpaid',
                        'reference_id' => 'EMG-' . $eb->id,
                        'reference' => $eb,
                    ]);
                }
            } else {
                $allServices->push([
                    'type' => 'Emergency',
                    'service_name' => 'Emergency Service',
                    'date' => $eb->created_at,
                    'amount' => $eb->total_amount ?? 0,
                    'total_amount' => $eb->total_amount ?? 0,
                    'discount' => $eb->discount ?? 0,
                    'paid_amount' => $eb->amount_paid ?? 0,
                    'payment_status' => $eb->payment_status ?? 'Unpaid',
                    'reference_id' => 'EMG-' . $eb->id,
                    'reference' => $eb,
                ]);
            }
        }

        // 2. Pharmacy Invoices
        $pharmacyInvoices = PharmacyInvoice::with(['sales', 'pharmacist', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $pharmacyInvoices->whereDate('invoice_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $pharmacyInvoices->whereDate('invoice_date', '<=', $dateTo);
        }
        $pharmacyInvoices = $pharmacyInvoices->get();
        
        foreach ($pharmacyInvoices as $pi) {
            $items = $pi->items ?? [];
            if (empty($items) && $pi->sales && $pi->sales->count() > 0) {
                foreach ($pi->sales as $sale) {
                    $allServices->push([
                        'type' => 'Pharmacy',
                        'service_name' => $sale->medicine_name ?? 'Medicine',
                        'date' => $pi->invoice_date ?? $pi->created_at,
                        'amount' => $sale->unit_price ?? 0,
                        'quantity' => $sale->quantity ?? 1,
                        'total_amount' => $sale->total_amount ?? ($sale->unit_price ?? 0) * ($sale->quantity ?? 1),
                        'discount' => 0,
                        'paid_amount' => $pi->amount_paid,
                        'payment_status' => $pi->payment_status,
                        'reference_id' => $pi->invoice_number ?? 'PHARM-' . $pi->id,
                        'reference' => $pi,
                    ]);
                }
            } else {
                foreach ($items as $item) {
                    $allServices->push([
                        'type' => 'Pharmacy',
                        'service_name' => $item['medicine_name'] ?? $item['item_name'] ?? 'Medicine',
                        'date' => $pi->invoice_date ?? $pi->created_at,
                        'amount' => $item['unit_price'] ?? 0,
                        'quantity' => $item['quantity'] ?? 1,
                        'total_amount' => $item['total'] ?? ($item['unit_price'] ?? 0) * ($item['quantity'] ?? 1),
                        'discount' => 0,
                        'paid_amount' => $pi->amount_paid,
                        'payment_status' => $pi->payment_status,
                        'reference_id' => $pi->invoice_number ?? 'PHARM-' . $pi->id,
                        'reference' => $pi,
                    ]);
                }
            }
        }

        // 3. Lab Requests
        $labRequests = LabRequest::with(['doctor', 'paymentReceiver', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $labRequests->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $labRequests->whereDate('created_at', '<=', $dateTo);
        }
        $labRequests = $labRequests->get();
        
        foreach ($labRequests as $lr) {
            $testDetails = $lr->testDetails ?? collect();
            if ($testDetails->isEmpty() && $lr->selected_tests) {
                $testDetails = LabTestManagement::whereIn('id', $lr->selected_tests)->get();
            }
            
            if ($testDetails->isEmpty() && $lr->custom_test_name) {
                $testDetails = collect([
                    (object) [
                        'test_name' => $lr->custom_test_name,
                        'price' => $lr->total_amount ?? 0,
                    ],
                ]);
            }
            
            if ($testDetails->isEmpty()) {
                $allServices->push([
                    'type' => 'Lab',
                    'service_name' => 'Lab Request',
                    'date' => $lr->created_at,
                    'amount' => $lr->total_amount ?? 0,
                    'total_amount' => $lr->total_amount ?? 0,
                    'discount' => $lr->discount ?? 0,
                    'paid_amount' => $lr->paid_amount ?? 0,
                    'payment_status' => $lr->payment_status ?? 'Unpaid',
                    'reference_id' => 'LAB-' . $lr->id,
                    'reference' => $lr,
                ]);
            } else {
                $linesUnitSum = $testDetails->sum(fn ($test) => (float) ($test->price ?? 0));
                $parentTotal = (float) ($lr->total_amount ?? $linesUnitSum);
                $parentDiscount = (float) ($lr->discount ?? 0);
                $parentPaid = (float) ($lr->paid_amount ?? 0);

                foreach ($testDetails as $test) {
                    $unitPrice = (float) ($test->price ?? 0);
                    $amounts = $this->proportionalLineAmounts($unitPrice, $linesUnitSum, $parentTotal, $parentDiscount, $parentPaid);

                    $allServices->push([
                        'type' => 'Lab',
                        'service_name' => $test->test_name ?? 'Lab Test',
                        'date' => $lr->created_at,
                        'amount' => $unitPrice,
                        'total_amount' => $amounts['total_amount'],
                        'discount' => $amounts['discount'],
                        'paid_amount' => $amounts['paid_amount'],
                        'payment_status' => $lr->payment_status ?? 'Unpaid',
                        'reference_id' => 'LAB-' . $lr->id,
                        'reference' => $lr,
                    ]);
                }
            }
        }

        // 4. Radiology Requests
        $radiologyRequests = RadiologyRequest::with(['radiologyTests', 'radiologyTest', 'doctor', 'paymentReceivedBy', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $radiologyRequests->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $radiologyRequests->whereDate('created_at', '<=', $dateTo);
        }
        $radiologyRequests = $radiologyRequests->get();
        
        foreach ($radiologyRequests as $rr) {
            $tests = $rr->radiologyTests ?? collect();
            if ($tests->isEmpty() && $rr->radiologyTest) {
                $tests = collect([$rr->radiologyTest]);
            }
            
            if ($tests->isEmpty()) {
                $allServices->push([
                    'type' => 'Radiology',
                    'service_name' => 'Radiology Request',
                    'date' => $rr->created_at,
                    'amount' => $rr->total_amount ?? 0,
                    'total_amount' => $rr->total_amount ?? 0,
                    'discount' => $rr->discount ?? 0,
                    'paid_amount' => $rr->amount_paid ?? 0,
                    'payment_status' => $rr->payment_status ?? 'Unpaid',
                    'reference_id' => $rr->request_number ?? 'RAD-' . $rr->id,
                    'reference' => $rr,
                ]);
            } else {
                $linesUnitSum = $tests->sum(fn ($test) => (float) ($test->pivot->test_price ?? $test->price ?? $rr->test_price ?? 0));
                $parentTotal = (float) ($rr->total_amount ?? $linesUnitSum);
                $parentDiscount = (float) ($rr->discount ?? 0);
                $parentPaid = (float) ($rr->amount_paid ?? 0);

                foreach ($tests as $test) {
                    $unitPrice = (float) ($test->pivot->test_price ?? $test->price ?? $rr->test_price ?? 0);
                    $amounts = $this->proportionalLineAmounts($unitPrice, $linesUnitSum, $parentTotal, $parentDiscount, $parentPaid);

                    $allServices->push([
                        'type' => 'Radiology',
                        'service_name' => $test->test_name ?? $test->name ?? 'Radiology Test',
                        'date' => $rr->created_at,
                        'amount' => $unitPrice,
                        'total_amount' => $amounts['total_amount'],
                        'discount' => $amounts['discount'],
                        'paid_amount' => $amounts['paid_amount'],
                        'payment_status' => $rr->payment_status ?? 'Unpaid',
                        'reference_id' => $rr->request_number ?? 'RAD-' . $rr->id,
                        'reference' => $rr,
                    ]);
                }
            }
        }

        // 5. Surgeries
        $surgeries = Surgery::with(['doctor', 'paymentReceivedBy', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $surgeries->where(function($q) use ($dateFrom) {
                $q->whereDate('surgery_date', '>=', $dateFrom)
                  ->orWhereDate('created_at', '>=', $dateFrom);
            });
        }
        if ($dateTo) {
            $surgeries->where(function($q) use ($dateTo) {
                $q->whereDate('surgery_date', '<=', $dateTo)
                  ->orWhereDate('created_at', '<=', $dateTo);
            });
        }
        $surgeries = $surgeries->get();
        
        foreach ($surgeries as $surgery) {
            $allServices->push([
                'type' => 'Surgery',
                'service_name' => $surgery->surgery_type ?? 'Surgery',
                'date' => $surgery->surgery_date ?? $surgery->created_at,
                'amount' => $surgery->surgery_cost ?? $surgery->price ?? 0,
                'total_amount' => ($surgery->surgery_cost ?? $surgery->price ?? 0) - ($surgery->discount ?? 0),
                'discount' => $surgery->discount ?? 0,
                'paid_amount' => $surgery->amount_paid ?? 0,
                'payment_status' => $surgery->payment_status ?? 'pending',
                'reference_id' => 'SURG-' . $surgery->id,
                'reference' => $surgery,
            ]);
        }

        // 6. Admissions
        $admissions = Admission::with(['ward', 'doctor', 'paymentReceivedBy', 'financialAccount', 'equipmentUsages'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $admissions->whereDate('admission_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $admissions->whereDate('admission_date', '<=', $dateTo);
        }
        $admissions = $admissions->get();
        
        // Use AdmissionBillingService to calculate accurate billing amounts
        $billingService = app(\App\Services\AdmissionBillingService::class);
        
        foreach ($admissions as $admission) {
            $billing = $billingService->calculateBill($admission);
            
            $allServices->push([
                'type' => 'Admission',
                'service_name' => ($admission->ward ? $admission->ward->ward_name : 'Ward') . ' - ' . ($admission->bed_number ?? 'Bed'),
                'date' => $admission->admission_date ?? $admission->created_at,
                'amount' => $billing['ward_subtotal'] + $billing['equipment_total'], // Subtotal before discount
                'total_amount' => $billing['total_amount'], // Total after discount
                'discount' => $billing['discount'],
                'paid_amount' => $billing['amount_paid'],
                'payment_status' => $billing['payment_status'],
                'reference_id' => 'ADM-' . $admission->id,
                'reference' => $admission,
            ]);
        }

        // 7. Appointments
        $appointments = Appointment::with(['doctor', 'paymentReceiver', 'financialAccount'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $appointments->whereDate('appointment_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $appointments->whereDate('appointment_date', '<=', $dateTo);
        }
        $appointments = $appointments->get();
        
        foreach ($appointments as $appointment) {
            if ($appointment->is_free || ($appointment->consultation_fee ?? 0) <= 0) {
                continue;
            }
            
            $allServices->push([
                'type' => 'Appointment',
                'service_name' => 'Consultation' . ($appointment->appointment_type === 'follow_up' ? ' (Follow-up)' : ''),
                'date' => $appointment->appointment_date ?? $appointment->created_at,
                'amount' => $appointment->consultation_fee ?? 0,
                'total_amount' => $appointment->consultation_fee ?? 0,
                'discount' => 0,
                'paid_amount' => $appointment->amount_paid ?? 0,
                'payment_status' => $appointment->payment_status ?? 'Unpaid',
                'reference_id' => $appointment->global_appointment_code ?? 'APT-' . $appointment->id,
                'reference' => $appointment,
            ]);
        }

        // 8. Prescriptions
        $prescriptions = Prescription::with(['doctor', 'pharmacyInvoice', 'medicines'])
            ->where('patient_id', $patient->id);
        if ($dateFrom) {
            $prescriptions->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $prescriptions->whereDate('created_at', '<=', $dateTo);
        }
        $prescriptions = $prescriptions->get();
        
        foreach ($prescriptions as $prescription) {
            // Get medicines from prescription
            $medicinesData = $prescription->medicines_data ?? [];
            $pharmacyInvoice = $prescription->pharmacyInvoice;
            
            // Calculate total amount from pharmacy invoice if exists, otherwise from medicines
            $totalAmount = 0;
            if ($pharmacyInvoice) {
                $totalAmount = $pharmacyInvoice->grand_total ?? $pharmacyInvoice->total_amount ?? 0;
            } else {
                // Calculate from medicines_data if available
                foreach ($medicinesData as $medicine) {
                    $medicineModel = \App\Models\Medicine::where('name', $medicine['name'] ?? '')->first();
                    $price = $medicineModel->unit_price ?? 0;
                    $quantity = $medicine['quantity'] ?? 1;
                    $totalAmount += $price * $quantity;
                }
            }
            
            // If prescription has medicines, show each medicine as a separate entry
            if (!empty($medicinesData)) {
                foreach ($medicinesData as $medicine) {
                    $medicineModel = \App\Models\Medicine::where('name', $medicine['name'] ?? '')->first();
                    $unitPrice = $medicineModel->unit_price ?? 0;
                    $quantity = $medicine['quantity'] ?? 1;
                    $itemTotal = $unitPrice * $quantity;
                    
                    // Calculate proportional discount and paid amount per item
                    $proportionalDiscount = 0;
                    $proportionalPaid = 0;
                    if ($pharmacyInvoice && $totalAmount > 0) {
                        $proportionalDiscount = ($itemTotal / $totalAmount) * ($pharmacyInvoice->discount ?? 0);
                        $proportionalPaid = ($itemTotal / $totalAmount) * ($pharmacyInvoice->amount_paid ?? 0);
                    }
                    
                    $allServices->push([
                        'type' => 'Prescription',
                        'service_name' => ($medicine['name'] ?? 'Medicine') . ' (' . ($medicine['dosage'] ?? 'N/A') . ')',
                        'date' => $prescription->created_at,
                        'amount' => $unitPrice,
                        'quantity' => $quantity,
                        'total_amount' => $itemTotal - $proportionalDiscount,
                        'discount' => $proportionalDiscount,
                        'paid_amount' => $proportionalPaid,
                        'payment_status' => $pharmacyInvoice ? ($pharmacyInvoice->payment_status ?? 'unpaid') : 'Pending',
                        'reference_id' => 'PRES-' . $prescription->id,
                        'reference' => $prescription,
                    ]);
                }
            } else {
                // If no medicines data, show prescription as a single entry
                $allServices->push([
                    'type' => 'Prescription',
                    'service_name' => 'Prescription' . ($prescription->diagnosis ? ' - ' . substr($prescription->diagnosis, 0, 30) : ''),
                    'date' => $prescription->created_at,
                    'amount' => $totalAmount,
                    'total_amount' => $totalAmount - ($pharmacyInvoice ? ($pharmacyInvoice->discount ?? 0) : 0),
                    'discount' => $pharmacyInvoice ? ($pharmacyInvoice->discount ?? 0) : 0,
                    'paid_amount' => $pharmacyInvoice ? ($pharmacyInvoice->amount_paid ?? 0) : 0,
                    'payment_status' => $pharmacyInvoice ? ($pharmacyInvoice->payment_status ?? 'unpaid') : 'Pending',
                    'reference_id' => 'PRES-' . $prescription->id,
                    'reference' => $prescription,
                ]);
            }
        }

        // Apply service type filter
        if ($serviceTypeFilter !== 'all') {
            $allServices = $allServices->filter(function ($service) use ($serviceTypeFilter) {
                return strtolower($service['type']) === strtolower($serviceTypeFilter);
            });
        }

        // Sort by date (newest first)
        $allServices = $allServices->sortByDesc('date')->values();

        // Calculate totals
        $totalAmount = $allServices->sum('total_amount');
        $totalDiscount = $allServices->sum('discount');
        $totalPaid = $allServices->sum('paid_amount');

        $pdf = Pdf::loadView('patients.unified-services-pdf', compact(
            'patient',
            'allServices',
            'serviceTypeFilter',
            'dateFrom',
            'dateTo',
            'totalAmount',
            'totalDiscount',
            'totalPaid'
        ))->setPaper('a4', 'landscape');

        $filename = 'Patient_Services_' . $patient->id . '_' . date('Y-m-d') . '.pdf';
        
        // Check if user wants to view or download
        $action = $request->get('action', 'download'); // 'view' or 'download'
        
        if ($action === 'view') {
            return $pdf->stream($filename);
        }
        
        return $pdf->stream($filename);
    }

    public function edit(Patient $patient)
    {
        return view('patients.edit', [
            'patient' => $patient,
        ]);
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:0|max:130',
            'gender' => 'required|string|in:Male,Female,Other,male,female,other',
            'address' => 'required|string|max:500',
            'phone_number' => 'nullable|string|max:20',
        ]);

        $patient->update($this->mapPatientPayload($validated));

        return redirect()->route('patients.index')
            ->with('success', '✅ Patient updated successfully!');
    }

    public function destroy(Patient $patient)
    {
        if ($patient->hasServiceRecords()) {
            $count = $patient->serviceRecordsCount();

            return back()->with(
                'error',
                "Cannot delete this patient. They have {$count} linked service record(s) (appointments, prescriptions, lab, radiology, surgery, admission, emergency, transplant, or invoices). Remove or reassign those records first."
            );
        }

        $patient->delete();

        return redirect()->route('patients.index')
            ->with('success', '✅ Patient deleted successfully!');
    }

    /**
     * Generate PDF for patient details
     */
    public function generatePdf(Patient $patient)
    {
        $patient->load([
            'appointments.doctor',
            'prescriptions.doctor',
            'labTests.doctor',
            'surgeries.doctor',
        ]);
        
        $pdf = Pdf::loadView('patients.pdf', compact('patient'));
        
        $fileName = 'Patient_' . $patient->id . '_' . str_replace(' ', '_', $patient->first_name . '_' . $patient->last_name) . '.pdf';
        
        return $pdf->download($fileName);
    }

    /**
     * Generate Patient Full Services Summary Document
     * Shows all services linked by global_appointment_code
     * Access: Receptionist, Admin (generate), Doctor, Accountant (view only)
     */
    public function showServicesSummarySelection(Request $request, Patient $patient)
    {
        $user = Auth::user();
        
        // Access control: Receptionist and Admin can generate, Doctor and Accountant can view
        if (!in_array($user->role, ['Receptionist', 'Admin', 'Doctor', 'Accountant'])) {
            abort(403, 'You do not have permission to view patient services summary.');
        }
        
        $globalAppointmentCode = $request->input('global_appointment_code');
        
        // If no global appointment code provided, get all unique codes for this patient
        if (!$globalAppointmentCode) {
            $allCodes = collect();
            
            // Get all unique global appointment codes from all services
            $appointmentCodes = Appointment::where('patient_id', $patient->id)
                ->whereNotNull('global_appointment_code')
                ->distinct()
                ->pluck('global_appointment_code');
            
            $labCodes = LabRequest::where('patient_id', $patient->id)
                ->whereNotNull('global_appointment_code')
                ->distinct()
                ->pluck('global_appointment_code');
            
            $radiologyCodes = RadiologyRequest::where('patient_id', $patient->id)
                ->whereNotNull('global_appointment_code')
                ->distinct()
                ->pluck('global_appointment_code');
            
            $surgeryCodes = Surgery::where('patient_id', $patient->id)
                ->whereNotNull('global_appointment_code')
                ->distinct()
                ->pluck('global_appointment_code');
            
            $admissionCodes = Admission::where('patient_id', $patient->id)
                ->whereNotNull('global_appointment_code')
                ->distinct()
                ->pluck('global_appointment_code');
            
            $prescriptionCodes = Prescription::where('patient_id', $patient->id)
                ->whereNotNull('global_appointment_code')
                ->distinct()
                ->pluck('global_appointment_code');
            
            $allCodes = $appointmentCodes->merge($labCodes)
                ->merge($radiologyCodes)
                ->merge($surgeryCodes)
                ->merge($admissionCodes)
                ->merge($prescriptionCodes)
                ->unique()
                ->sort()
                ->values();
            
            // If only one code, redirect with it
            if ($allCodes->count() === 1) {
                return redirect()->route('patients.services-summary', [
                    'patient' => $patient->id,
                    'global_appointment_code' => $allCodes->first()
                ]);
            }
            
            // If multiple codes, show selection page
            if ($allCodes->count() > 1) {
                return view('patients.select-global-code', compact('patient', 'allCodes'));
            }
            
            // If no codes found
            return redirect()->back()->with('error', 'No services found for this patient. Please create an appointment or service first.');
        }
        
        // Get all services linked by this global appointment code (for selection)
        $appointments = Appointment::where('global_appointment_code', $globalAppointmentCode)
            ->where('patient_id', $patient->id)
            ->count();
        
        $labRequests = LabRequest::where('global_appointment_code', $globalAppointmentCode)
            ->where('patient_id', $patient->id)
            ->count();
        
        $radiologyRequests = RadiologyRequest::where('global_appointment_code', $globalAppointmentCode)
            ->where('patient_id', $patient->id)
            ->count();
        
        $surgeries = Surgery::where('global_appointment_code', $globalAppointmentCode)
            ->where('patient_id', $patient->id)
            ->count();
        
        $admissions = Admission::where('global_appointment_code', $globalAppointmentCode)
            ->where('patient_id', $patient->id)
            ->count();
        
        $prescriptions = Prescription::where('global_appointment_code', $globalAppointmentCode)
            ->where('patient_id', $patient->id)
            ->count();
        
        $canGenerate = in_array($user->role, ['Receptionist', 'Admin']);
        
        return view('patients.services-summary-selection', compact(
            'patient',
            'globalAppointmentCode',
            'appointments',
            'labRequests',
            'radiologyRequests',
            'surgeries',
            'admissions',
            'prescriptions',
            'canGenerate'
        ));
    }

    public function generateServicesSummary(Request $request, Patient $patient)
    {
        $user = Auth::user();
        
        // Access control: Receptionist and Admin can generate, Doctor and Accountant can view
        if (!in_array($user->role, ['Receptionist', 'Admin', 'Doctor', 'Accountant'])) {
            abort(403, 'You do not have permission to view patient services summary.');
        }
        
        $globalAppointmentCode = $request->input('global_appointment_code');
        
        if (!$globalAppointmentCode) {
            return redirect()->back()->with('error', 'Global Appointment Code is required.');
        }
        
        // Get selected services from request
        $selectedServices = $request->input('services', []);
        
        // Handle array format from checkboxes - ensure it's always an array
        if (!is_array($selectedServices)) {
            if (is_string($selectedServices)) {
                $selectedServices = [$selectedServices];
            } else {
                $selectedServices = [];
            }
        }
        
        // If no services selected, return with error
        if (empty($selectedServices)) {
            return redirect()->back()->with('error', 'Please select at least one service to include in the summary.');
        }
        
        // Debug logging
        \Log::info('Generating services summary', [
            'patient_id' => $patient->id,
            'global_code' => $globalAppointmentCode,
            'selected_services' => $selectedServices,
            'services_count' => count($selectedServices)
        ]);
        
        // Initialize empty collections
        $appointments = collect();
        $labRequests = collect();
        $radiologyRequests = collect();
        $surgeries = collect();
        $admissions = collect();
        $prescriptions = collect();
        $invoices = collect(); // Initialize invoices collection (not used in selection but may exist in PDF)
        
        // Get only selected services
        if (in_array('appointment', $selectedServices)) {
            $appointments = Appointment::where('global_appointment_code', $globalAppointmentCode)
                ->where('patient_id', $patient->id)
                ->with(['doctor', 'department'])
                ->get();
        }
        
        if (in_array('lab', $selectedServices)) {
            $labRequests = LabRequest::where('global_appointment_code', $globalAppointmentCode)
                ->where('patient_id', $patient->id)
                ->with(['doctor'])
                ->get();
        }
        
        if (in_array('radiology', $selectedServices)) {
            $radiologyRequests = RadiologyRequest::where('global_appointment_code', $globalAppointmentCode)
                ->where('patient_id', $patient->id)
                ->with(['doctor', 'radiologyTest'])
                ->get();
        }
        
        if (in_array('surgery', $selectedServices)) {
            $surgeries = Surgery::where('global_appointment_code', $globalAppointmentCode)
                ->where('patient_id', $patient->id)
                ->with(['doctor']) // Surgery doesn't have direct department relationship
                ->get();
        }
        
        if (in_array('admission', $selectedServices)) {
            $admissions = Admission::where('global_appointment_code', $globalAppointmentCode)
                ->where('patient_id', $patient->id)
                ->with(['doctor', 'ward'])
                ->get();
        }
        
        if (in_array('prescription', $selectedServices)) {
            $prescriptions = Prescription::where('global_appointment_code', $globalAppointmentCode)
                ->where('patient_id', $patient->id)
                ->with(['doctor', 'medicines', 'pharmacyInvoice.payments'])
                ->get();
        }
        
        // Calculate payment summary for selected services only
        // IMPORTANT: Only count costs and payments from SELECTED services
        // Track costs BEFORE discounts, discounts separately, and payments
        $totalCostBeforeDiscount = 0; // Total cost before any discounts
        $totalDiscount = 0; // Sum of all discounts applied
        $totalPaid = 0;
        
        // From appointments (only if selected)
        foreach ($appointments as $appointment) {
            $appointmentPaid = (float) ($appointment->amount_paid ?? 0);
            
            // For unpaid appointments, if consultation_fee is 0, use doctor's fee
            $appointmentTotal = (float) ($appointment->consultation_fee ?? 0);
            $paymentStatus = strtolower($appointment->payment_status ?? 'unpaid');
            
            if (($paymentStatus === 'unpaid' || $paymentStatus === 'partial') && $appointmentTotal == 0) {
                // Load doctor relationship if not loaded
                if (!$appointment->relationLoaded('doctor')) {
                    $appointment->load('doctor');
                }
                // Use doctor's consultation fee as the expected total
                $appointmentTotal = (float) ($appointment->doctor->consultation_fee ?? 0);
            }
            
            // CRITICAL FIX: If payment exists but cost is 0, use payment as minimum cost
            // This prevents scenarios where payment is counted but cost isn't
            if ($appointmentPaid > 0 && $appointmentTotal == 0) {
                $appointmentTotal = $appointmentPaid;
            }
            
            // Appointments typically don't have discounts, so cost before discount = cost after discount
            $totalCostBeforeDiscount += $appointmentTotal;
            $totalPaid += $appointmentPaid;
        }
        
        // From lab requests
        foreach ($labRequests as $labRequest) {
            // Lab requests may have discounts
            $labTotal = (float) ($labRequest->total_amount ?? 0); // Cost before discount
            $labDiscount = (float) ($labRequest->discount ?? 0);
            $labCostAfterDiscount = max(0, $labTotal - $labDiscount);
            
            // CRITICAL: Ensure lab request cost is counted
            // If total_amount is 0 but we have data, it might be a display issue
            if ($labCostAfterDiscount <= 0 && $labTotal > 0) {
                // If discount equals total, use the original total
                $labCostAfterDiscount = $labTotal;
            }
            
            $totalCostBeforeDiscount += $labTotal; // Before discount
            $totalDiscount += $labDiscount; // Track discount
            $labPaid = (float) ($labRequest->paid_amount ?? 0);
            $totalPaid += $labPaid;
            
            // Debug logging for lab requests
            \Log::info('Lab Request Calculation', [
                'lab_request_id' => $labRequest->id,
                'total_amount' => $labTotal,
                'discount' => $labDiscount,
                'cost_after_discount' => $labCostAfterDiscount,
                'paid_amount' => $labRequest->paid_amount,
            ]);
        }
        
        // From radiology requests
        foreach ($radiologyRequests as $radiologyRequest) {
            // Radiology requests may have discounts
            $radTotal = (float) ($radiologyRequest->total_amount ?? 0); // Cost before discount
            $radDiscount = (float) ($radiologyRequest->discount ?? 0);
            $radCostAfterDiscount = max(0, $radTotal - $radDiscount);
            $totalCostBeforeDiscount += $radTotal; // Before discount
            $totalDiscount += $radDiscount; // Track discount
            $radPaid = (float) ($radiologyRequest->amount_paid ?? 0);
            $totalPaid += $radPaid;
        }
        
        // From surgeries
        foreach ($surgeries as $surgery) {
            // Surgeries have discount field
            $surgeryCost = (float) ($surgery->surgery_cost ?? $surgery->price ?? 0); // Cost before discount
            $surgeryDiscount = (float) ($surgery->discount ?? 0);
            $surgeryCostAfterDiscount = max(0, $surgeryCost - $surgeryDiscount);
            
            // CRITICAL: Log surgery calculation to debug
            \Log::info('Surgery Calculation in Summary', [
                'surgery_id' => $surgery->id,
                'surgery_type' => $surgery->surgery_type,
                'surgery_cost' => $surgeryCost,
                'discount' => $surgeryDiscount,
                'cost_after_discount' => $surgeryCostAfterDiscount,
                'amount_paid' => $surgery->amount_paid,
            ]);
            
            $totalCostBeforeDiscount += $surgeryCost; // Before discount
            $totalDiscount += $surgeryDiscount; // Track discount
            $surgeryPaid = (float) ($surgery->amount_paid ?? 0);
            $totalPaid += $surgeryPaid;
        }
        
        // From admissions - use billing service if available for accurate calculation
        foreach ($admissions as $admission) {
            // For admissions, use billing service if available to get accurate total
            if (class_exists(\App\Services\AdmissionBillingService::class)) {
                try {
                    $billingService = app(\App\Services\AdmissionBillingService::class);
                    $billing = $billingService->calculateBill($admission);
                    // billing['subtotal'] = ward_cost + equipment_cost (before discount)
                    // billing['discount'] = discount amount
                    // billing['totalAmount'] = subtotal - discount
                    $admissionSubtotal = (float) ($billing['subtotal'] ?? 0); // Cost before discount
                    $admissionDiscount = (float) ($billing['discount'] ?? $admission->discount ?? 0);
                    $admissionTotal = $billing['totalAmount'] ?? $billing['grandTotal'] ?? 0;
                    
                    \Log::info('Admission calculation in Patient Services Summary', [
                        'admission_id' => $admission->id,
                        'subtotal' => $admissionSubtotal,
                        'discount' => $admissionDiscount,
                        'total_after_discount' => $admissionTotal,
                        'amount_paid' => $admission->amount_paid ?? 0,
                    ]);
                    
                    // Use subtotal (before discount) and discount separately
                    $totalCostBeforeDiscount += $admissionSubtotal; // Before discount
                    $totalDiscount += $admissionDiscount; // Track discount
                } catch (\Exception $e) {
                    // Fallback: try to get subtotal from admission
                    \Log::warning('Billing service failed for admission', [
                        'admission_id' => $admission->id,
                        'error' => $e->getMessage()
                    ]);
                    // If billing service fails, estimate subtotal from total_amount + discount
                    $admissionTotal = (float) ($admission->total_amount ?? 0);
                    $admissionDiscount = (float) ($admission->discount ?? 0);
                    $admissionSubtotal = $admissionTotal + $admissionDiscount; // Reconstruct before discount
                    $totalCostBeforeDiscount += $admissionSubtotal;
                    $totalDiscount += $admissionDiscount;
                }
            } else {
                // Fallback: reconstruct subtotal from total_amount + discount
                $admissionTotal = (float) ($admission->total_amount ?? 0);
                $admissionDiscount = (float) ($admission->discount ?? 0);
                $admissionSubtotal = $admissionTotal + $admissionDiscount; // Reconstruct before discount
                $totalCostBeforeDiscount += $admissionSubtotal;
                $totalDiscount += $admissionDiscount;
            }
            $admissionPaid = (float) ($admission->amount_paid ?? 0);
            $totalPaid += $admissionPaid;
        }
        
        // From prescriptions - get invoice costs
        foreach ($prescriptions as $prescription) {
            if ($prescription->pharmacyInvoice) {
                $invoice = $prescription->pharmacyInvoice;
                $invoiceGrandTotal = (float) ($invoice->grand_total ?? 0);
                $invoicePaid = (float) ($invoice->amount_paid ?? 0);
                $invoiceBalance = (float) ($invoice->balance ?? 0);
                
                // For prescription invoices, use grand_total as the base cost
                // grand_total already accounts for invoice-level discounts (subtotal + tax - discount)
                // Payment-level discounts are reflected in balance field
                $effectiveTotalCost = $invoiceGrandTotal;
                
                // If grand_total is 0 but we have payment, use balance + paid (for payment-level discounts)
                if ($effectiveTotalCost <= 0 && $invoicePaid > 0) {
                    $effectiveTotalCost = $invoiceBalance + $invoicePaid;
                }
                
                // Ensure cost is at least equal to paid amount
                if ($effectiveTotalCost < $invoicePaid && $invoicePaid > 0) {
                    $effectiveTotalCost = $invoicePaid;
                }
                
                // Prescription invoices: grand_total already has discounts applied
                // We need to track: cost before discount, discount, cost after discount
                // For now, grand_total is the cost after discount
                // If we need before discount, we'd need to check invoice structure
                // Assuming grand_total is after discount
                $totalCostBeforeDiscount += $effectiveTotalCost; // Will need adjustment if we track discounts separately
                $totalPaid += $invoicePaid;
            }
        }
        
        // Calculate invoices if any
        foreach ($invoices as $invoice) {
            $invoiceTotal = (float) ($invoice->final_amount ?? $invoice->total_amount ?? 0);
            $invoiceDiscount = (float) ($invoice->discount ?? 0);
            // Reconstruct cost before discount
            $invoiceCostBeforeDiscount = $invoiceTotal + $invoiceDiscount;
            $invoicePaid = (float) ($invoice->amount_paid ?? 0);
            $totalCostBeforeDiscount += $invoiceCostBeforeDiscount;
            $totalDiscount += $invoiceDiscount;
            $totalPaid += $invoicePaid;
        }
        
        // Calculate net cost after discounts
        $totalCostAfterDiscount = max(0, $totalCostBeforeDiscount - $totalDiscount);
        
        // CRITICAL: Total Remaining = Total Cost (before discount) - Total Discount - Total Paid
        // OR: Total Remaining = Total Cost (after discount) - Total Paid
        $totalRemaining = max(0, $totalCostAfterDiscount - $totalPaid);
        
        // Also calculate for backward compatibility (use after discount as totalCost)
        $totalCost = $totalCostAfterDiscount;
        
        // Log calculation for debugging
        \Log::info('Total Remaining Calculation', [
            'total_cost_before_discount' => $totalCostBeforeDiscount,
            'total_discount' => $totalDiscount,
            'total_cost_after_discount' => $totalCostAfterDiscount,
            'total_paid' => $totalPaid,
            'total_remaining' => $totalRemaining,
            'formula' => 'totalRemaining = (totalCostBeforeDiscount - totalDiscount) - totalPaid',
        ]);
        
        // CRITICAL DEBUG: Log final totals before passing to view
        \Log::info('FINAL TOTALS BEFORE PASSING TO VIEW', [
            'totalCost' => $totalCost,
            'totalPaid' => $totalPaid,
            'totalRemaining' => $totalRemaining,
            'lab_requests_count' => $labRequests->count(),
            'surgeries_count' => $surgeries->count(),
            'prescriptions_count' => $prescriptions->count(),
            'lab_requests_sum' => $labRequests->sum(function($l) {
                return max(0, (float)($l->total_amount ?? 0) - (float)($l->discount ?? 0));
            }),
            'surgeries_sum' => $surgeries->sum(function($s) {
                return max(0, (float)($s->surgery_cost ?? $s->price ?? 0) - (float)($s->discount ?? 0));
            }),
        ]);
        
        // Final validation: Ensure totals are correct
        // Log warning if total paid > total cost (shouldn't happen unless there's an error)
        if ($totalPaid > $totalCost && $totalCost > 0) {
            \Log::warning('Payment Summary Calculation Issue: Total Paid exceeds Total Cost', [
                'total_cost' => $totalCost,
                'total_paid' => $totalPaid,
                'difference' => $totalPaid - $totalCost,
            ]);
        }
        
        // Debug logging to help identify calculation issues
        \Log::info('Patient Services Summary Calculation - DETAILED', [
            'global_code' => $globalAppointmentCode,
            'patient_id' => $patient->id,
            'selected_services' => $selectedServices,
            'service_counts' => [
                'appointments' => $appointments->count(),
                'lab_requests' => $labRequests->count(),
                'radiology_requests' => $radiologyRequests->count(),
                'surgeries' => $surgeries->count(),
                'admissions' => $admissions->count(),
                'prescriptions' => $prescriptions->count(),
            ],
            'detailed_breakdown' => [
                'lab_requests' => $labRequests->map(function($l) {
                    $total = (float)($l->total_amount ?? 0);
                    $discount = (float)($l->discount ?? 0);
                    return [
                        'id' => $l->id,
                        'total_amount' => $total,
                        'discount' => $discount,
                        'calculated_cost' => max(0, $total - $discount),
                        'paid_amount' => $l->paid_amount,
                    ];
                })->toArray(),
                'surgeries' => $surgeries->map(function($s) {
                    $cost = (float)($s->surgery_cost ?? $s->price ?? 0);
                    $discount = (float)($s->discount ?? 0);
                    return [
                        'id' => $s->id,
                        'surgery_type' => $s->surgery_type,
                        'surgery_cost' => $cost,
                        'discount' => $discount,
                        'calculated_cost' => max(0, $cost - $discount),
                        'amount_paid' => $s->amount_paid,
                    ];
                })->toArray(),
                'prescriptions' => $prescriptions->map(function($p) {
                    $inv = $p->pharmacyInvoice;
                    return [
                        'id' => $p->id,
                        'has_invoice' => $inv ? true : false,
                        'invoice_grand_total' => $inv ? $inv->grand_total : null,
                        'invoice_amount_paid' => $inv ? $inv->amount_paid : null,
                        'invoice_balance' => $inv ? $inv->balance : null,
                    ];
                })->toArray(),
            ],
            'calculated_totals' => [
                'total_cost' => $totalCost,
                'total_paid' => $totalPaid,
                'total_remaining' => $totalRemaining,
            ],
        ]);
        
        // Determine overall payment status
        $overallPaymentStatus = 'Unpaid';
        if ($totalRemaining <= 0 && $totalCost > 0) {
            $overallPaymentStatus = 'Paid';
        } elseif ($totalPaid > 0 && $totalRemaining > 0) {
            $overallPaymentStatus = 'Partial';
        }
        
        // CRITICAL: Ensure totals are properly calculated and passed
        // Double-check calculation one more time before passing to view
        $finalTotalCost = $totalCost;
        $finalTotalPaid = $totalPaid;
        $finalTotalRemaining = $totalRemaining;
        
        // Pass all calculated totals and status to view
        $pdf = Pdf::loadView('patients.services-summary-pdf', compact(
            'patient',
            'globalAppointmentCode',
            'appointments',
            'labRequests',
            'radiologyRequests',
            'surgeries',
            'admissions',
            'prescriptions',
            'invoices',
            'totalCostBeforeDiscount',
            'totalDiscount',
            'totalCost',
            'totalPaid',
            'totalRemaining',
            'overallPaymentStatus',
            'selectedServices',
            'totalCost',
            'totalPaid',
            'totalRemaining',
            'overallPaymentStatus',
            'selectedServices'
        ))->setPaper('a4', 'portrait');
        
        $fileName = 'Patient_Services_Summary_' . $globalAppointmentCode . '_' . str_replace(' ', '_', $patient->first_name . '_' . $patient->last_name) . '.pdf';
        
        return $pdf->download($fileName);
    }

    private function mapPatientPayload(array $data): array
    {
        [$firstName, $lastName] = $this->splitName($data['name']);

        return [
            'name' => Str::title($data['name']),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'age' => $data['age'],
            'gender' => $this->normaliseGender($data['gender']),
            'address' => $data['address'],
            'phone' => $data['phone_number'] ?? null,
        ];
    }

    private function splitName(string $name): array
    {
        $name = preg_replace('/\s+/', ' ', trim($name));

        if ($name === '') {
            return ['', ''];
        }

        $parts = explode(' ', $name, 2);

        $firstName = Str::title($parts[0]);
        $lastName = isset($parts[1]) ? Str::title($parts[1]) : '';

        return [$firstName, $lastName];
    }

    private function normaliseGender(string $gender): string
    {
        $normalised = (string) Str::of($gender)->lower();

        return match ($normalised) {
            'male' => 'Male',
            'female' => 'Female',
            default => 'Other',
        };
    }

    /**
     * Split parent billing totals across line items (avoids double-counting multi-test lab/radiology rows).
     */
    private function proportionalLineAmounts(float $lineUnitPrice, float $linesUnitSum, float $parentTotal, float $parentDiscount, float $parentPaid): array
    {
        if ($linesUnitSum <= 0) {
            return [
                'total_amount' => $parentTotal,
                'discount' => $parentDiscount,
                'paid_amount' => $parentPaid,
            ];
        }

        $ratio = $lineUnitPrice / $linesUnitSum;

        return [
            'total_amount' => round($parentTotal * $ratio, 2),
            'discount' => round($parentDiscount * $ratio, 2),
            'paid_amount' => round($parentPaid * $ratio, 2),
        ];
    }
}
