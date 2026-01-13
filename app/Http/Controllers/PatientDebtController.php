<?php

namespace App\Http\Controllers;

use App\Services\PatientDebtService;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class PatientDebtController extends Controller
{
    protected $debtService;

    public function __construct(PatientDebtService $debtService)
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            if (!in_array(auth()->user()->role, ['Admin', 'Accountant'])) {
                abort(403, 'Only Accountants and Admins can access debt management.');
            }
            return $next($request);
        });
        
        $this->debtService = $debtService;
    }

    /**
     * Display all patient debts
     */
    public function index(Request $request)
    {
        $filters = [
            'patient_id' => $request->get('patient_id'),
            'patient_search' => $request->get('patient_search'),
            'payment_status' => $request->get('payment_status'),
            'service_type' => $request->get('service_type'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];

        // Remove empty filters
        $filters = array_filter($filters, function ($value) {
            return $value !== null && $value !== '';
        });

        $debts = $this->debtService->getAllDebts($filters);
        
        // Apply service type filter if provided
        if ($request->has('service_type') && $request->service_type) {
            $debts = $debts->filter(function ($debt) use ($request) {
                return $debt['service_type'] === $request->service_type;
            })->values();
        }

        // Apply patient name search filter if provided
        if ($request->has('patient_search') && $request->patient_search) {
            $searchTerm = strtolower($request->patient_search);
            $debts = $debts->filter(function ($debt) use ($searchTerm) {
                $patientName = strtolower($debt['patient_name'] ?? '');
                return str_contains($patientName, $searchTerm);
            })->values();
        }

        // Get patients for filter dropdown
        $patients = Patient::orderBy('first_name')->get();

        // Calculate totals from filtered debts
        $totalBalance = $debts->sum('balance');
        $totalUnpaid = $debts->where('payment_status', 'Unpaid')->sum('balance');
        $totalPartial = $debts->where('payment_status', 'Partial')->sum('balance');

        // Group by service type from the filtered debts (respects all filters including service_type)
        $groupedByService = $debts->groupBy('service_type')->map(function ($group) {
            return [
                'count' => $group->count(),
                'total_balance' => $group->sum('balance'),
                'items' => $group->values(),
            ];
        })->toArray();

        return view('accounting.patient-debts.index', compact(
            'debts',
            'patients',
            'filters',
            'totalBalance',
            'totalUnpaid',
            'totalPartial',
            'groupedByService'
        ));
    }

    /**
     * Display debts for a specific patient
     */
    public function patientDebts(Request $request, Patient $patient)
    {
        $filters = [
            'patient_id' => $patient->id,
            'payment_status' => $request->get('payment_status'),
            'service_type' => $request->get('service_type'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];

        // Remove empty filters
        $filters = array_filter($filters, function ($value) {
            return $value !== null && $value !== '';
        });

        $debts = $this->debtService->getPatientDebts($patient->id, $filters);
        
        // Apply service type filter if provided
        if ($request->has('service_type') && $request->service_type) {
            $debts = $debts->filter(function ($debt) use ($request) {
                return $debt['service_type'] === $request->service_type;
            })->values();
        }

        // Group by service type
        $groupedDebts = $debts->groupBy('service_type');

        // Calculate totals
        $totalBalance = $debts->sum('balance');
        $totalUnpaid = $debts->where('payment_status', 'Unpaid')->sum('balance');
        $totalPartial = $debts->where('payment_status', 'Partial')->sum('balance');

        return view('accounting.patient-debts.patient-summary', compact(
            'patient',
            'debts',
            'groupedDebts',
            'totalBalance',
            'totalUnpaid',
            'totalPartial',
            'filters'
        ));
    }

    /**
     * Display unpaid invoices only
     */
    public function unpaidInvoices(Request $request)
    {
        $filters = [
            'patient_id' => $request->get('patient_id'),
            'patient_search' => $request->get('patient_search'),
            'service_type' => $request->get('service_type'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
            'payment_status' => 'unpaid',
        ];

        // Remove empty filters
        $filters = array_filter($filters, function ($value) {
            return $value !== null && $value !== '';
        });

        $debts = $this->debtService->getAllDebts($filters);
        
        // Apply service type filter if provided
        if ($request->has('service_type') && $request->service_type) {
            $debts = $debts->filter(function ($debt) use ($request) {
                return $debt['service_type'] === $request->service_type;
            })->values();
        }

        // Apply patient name search filter if provided
        if ($request->has('patient_search') && $request->patient_search) {
            $searchTerm = strtolower($request->patient_search);
            $debts = $debts->filter(function ($debt) use ($searchTerm) {
                $patientName = strtolower($debt['patient_name'] ?? '');
                return str_contains($patientName, $searchTerm);
            })->values();
        }

        $patients = Patient::orderBy('first_name')->get();
        $totalBalance = $debts->sum('balance');

        return view('accounting.patient-debts.unpaid', compact(
            'debts',
            'patients',
            'filters',
            'totalBalance'
        ));
    }

    /**
     * Display partial payments only
     */
    public function partialPayments(Request $request)
    {
        $filters = [
            'patient_id' => $request->get('patient_id'),
            'patient_search' => $request->get('patient_search'),
            'service_type' => $request->get('service_type'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
            'payment_status' => 'partial',
        ];

        // Remove empty filters
        $filters = array_filter($filters, function ($value) {
            return $value !== null && $value !== '';
        });

        $debts = $this->debtService->getAllDebts($filters);
        
        // Apply service type filter if provided
        if ($request->has('service_type') && $request->service_type) {
            $debts = $debts->filter(function ($debt) use ($request) {
                return $debt['service_type'] === $request->service_type;
            })->values();
        }

        // Apply patient name search filter if provided
        if ($request->has('patient_search') && $request->patient_search) {
            $searchTerm = strtolower($request->patient_search);
            $debts = $debts->filter(function ($debt) use ($searchTerm) {
                $patientName = strtolower($debt['patient_name'] ?? '');
                return str_contains($patientName, $searchTerm);
            })->values();
        }

        $patients = Patient::orderBy('first_name')->get();
        $totalBalance = $debts->sum('balance');

        return view('accounting.patient-debts.partial', compact(
            'debts',
            'patients',
            'filters',
            'totalBalance'
        ));
    }

    /**
     * Display bulk invoice printing page
     */
    public function bulkPrint(Request $request)
    {
        $filters = [
            'patient_id' => $request->get('patient_id'),
            'patient_search' => $request->get('patient_search'),
            'payment_status' => $request->get('payment_status'),
            'service_type' => $request->get('service_type'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];

        // Remove empty filters
        $filters = array_filter($filters, function ($value) {
            return $value !== null && $value !== '';
        });

        $debts = $this->debtService->getAllDebts($filters);
        
        // Apply service type filter if provided
        if ($request->has('service_type') && $request->service_type) {
            $debts = $debts->filter(function ($debt) use ($request) {
                return $debt['service_type'] === $request->service_type;
            })->values();
        }

        // Apply patient name search filter if provided
        if ($request->has('patient_search') && $request->patient_search) {
            $searchTerm = strtolower($request->patient_search);
            $debts = $debts->filter(function ($debt) use ($searchTerm) {
                $patientName = strtolower($debt['patient_name'] ?? '');
                return str_contains($patientName, $searchTerm);
            })->values();
        }

        $patients = Patient::orderBy('first_name')->get();

        return view('accounting.patient-debts.bulk-print', compact(
            'debts',
            'patients',
            'filters'
        ));
    }

    /**
     * Print single invoice
     */
    public function printInvoice(Request $request)
    {
        $type = $request->get('type');
        $id = $request->get('id');

        if (!$type || !$id) {
            return back()->with('error', 'Invalid invoice parameters.');
        }

        $debt = null;
        $allDebts = $this->debtService->getAllDebts();
        
        foreach ($allDebts as $d) {
            if ($d['type'] === $type && $d['id'] == $id) {
                $debt = $d;
                break;
            }
        }

        if (!$debt) {
            return back()->with('error', 'Invoice not found or already paid.');
        }

        // Load Emergency Billing services if type is Emergency Billing
        $emergencyBilling = null;
        if ($type === 'Emergency Billing') {
            $emergencyBilling = \App\Models\EmergencyBilling::with(['services', 'patient', 'collectedBy', 'financialAccount'])
                ->find($id);
        }

        // Load Pharmacy Invoice items if type is Pharmacy Invoice
        $pharmacyInvoice = null;
        if ($type === 'Pharmacy Invoice') {
            $pharmacyInvoice = \App\Models\PharmacyInvoice::with(['patient', 'pharmacist', 'financialAccount', 'sales'])
                ->find($id);
        }

        // Load Lab Request tests if type is Lab Request
        $labRequest = null;
        if ($type === 'Lab Request') {
            $labRequest = \App\Models\LabRequest::with(['patient', 'doctor', 'paymentReceiver', 'financialAccount'])
                ->find($id);
        }

        // Load Radiology Request tests if type is Radiology Request
        $radiologyRequest = null;
        if ($type === 'Radiology Request') {
            $radiologyRequest = \App\Models\RadiologyRequest::with(['patient', 'doctor', 'paymentReceivedBy', 'financialAccount', 'radiologyTests', 'radiologyTest'])
                ->find($id);
        }

        // Load Surgery details if type is Surgery
        $surgery = null;
        if ($type === 'Surgery') {
            $surgery = \App\Models\Surgery::with(['patient', 'doctor', 'paymentReceivedBy', 'financialAccount'])
                ->find($id);
        }

        $pdf = Pdf::loadView('accounting.patient-debts.pdf.single-invoice', compact('debt', 'emergencyBilling', 'pharmacyInvoice', 'labRequest', 'radiologyRequest', 'surgery'))
            ->setPaper('a4', 'portrait');

        $fileName = $debt['reference_id'] . '_Invoice_' . date('Y-m-d') . '.pdf';
        
        // Check if download parameter is set
        if ($request->has('download') && $request->get('download') === 'true') {
            return $pdf->stream($fileName);
        }
        
        return $pdf->stream($fileName);
    }

    /**
     * Print bulk invoices
     */
    public function printBulkInvoices(Request $request)
    {
        $debtIds = $request->get('debt_ids', []);

        if (empty($debtIds)) {
            return back()->with('error', 'Please select at least one invoice to print.');
        }

        $debts = $this->debtService->getDebtsForBulkPrint($debtIds);

        if ($debts->isEmpty()) {
            return back()->with('error', 'No valid invoices found to print.');
        }

        // Load Emergency Billing services for Emergency Billing debts
        $emergencyBillingIds = $debts->where('type', 'Emergency Billing')->pluck('id')->unique();
        $emergencyBillings = [];
        if ($emergencyBillingIds->isNotEmpty()) {
            $emergencyBillingsCollection = \App\Models\EmergencyBilling::with(['services', 'patient', 'collectedBy', 'financialAccount'])
                ->whereIn('id', $emergencyBillingIds)
                ->get();
            
            foreach ($emergencyBillingsCollection as $eb) {
                $emergencyBillings[$eb->id] = $eb;
            }
        }

        // Load Pharmacy Invoice items for Pharmacy Invoice debts
        $pharmacyInvoiceIds = $debts->where('type', 'Pharmacy Invoice')->pluck('id')->unique();
        $pharmacyInvoices = [];
        if ($pharmacyInvoiceIds->isNotEmpty()) {
            $pharmacyInvoicesCollection = \App\Models\PharmacyInvoice::with(['patient', 'pharmacist', 'financialAccount', 'sales'])
                ->whereIn('id', $pharmacyInvoiceIds)
                ->get();
            
            foreach ($pharmacyInvoicesCollection as $pi) {
                $pharmacyInvoices[$pi->id] = $pi;
            }
        }

        // Load Lab Request tests for Lab Request debts
        $labRequestIds = $debts->where('type', 'Lab Request')->pluck('id')->unique();
        $labRequests = [];
        if ($labRequestIds->isNotEmpty()) {
            $labRequestsCollection = \App\Models\LabRequest::with(['patient', 'doctor', 'paymentReceiver', 'financialAccount'])
                ->whereIn('id', $labRequestIds)
                ->get();
            
            foreach ($labRequestsCollection as $lr) {
                $labRequests[$lr->id] = $lr;
            }
        }

        // Load Radiology Request tests for Radiology Request debts
        $radiologyRequestIds = $debts->where('type', 'Radiology Request')->pluck('id')->unique();
        $radiologyRequests = [];
        if ($radiologyRequestIds->isNotEmpty()) {
            $radiologyRequestsCollection = \App\Models\RadiologyRequest::with(['patient', 'doctor', 'paymentReceivedBy', 'financialAccount', 'radiologyTests', 'radiologyTest'])
                ->whereIn('id', $radiologyRequestIds)
                ->get();
            
            foreach ($radiologyRequestsCollection as $rr) {
                $radiologyRequests[$rr->id] = $rr;
            }
        }

        // Load Surgery details for Surgery debts
        $surgeryIds = $debts->where('type', 'Surgery')->pluck('id')->unique();
        $surgeries = [];
        if ($surgeryIds->isNotEmpty()) {
            $surgeriesCollection = \App\Models\Surgery::with(['patient', 'doctor', 'paymentReceivedBy', 'financialAccount'])
                ->whereIn('id', $surgeryIds)
                ->get();
            
            foreach ($surgeriesCollection as $s) {
                $surgeries[$s->id] = $s;
            }
        }

        // Get date range from request for PDF header
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        // Group by patient for better organization
        $groupedByPatient = $debts->groupBy('patient_id');

        // Calculate totals for PDF
        $totalBalance = $debts->sum('balance');
        $totalUnpaid = $debts->where('payment_status', 'Unpaid')->sum('balance');
        $totalPartial = $debts->where('payment_status', 'Partial')->sum('balance');

        $pdf = Pdf::loadView('accounting.patient-debts.pdf.bulk-invoices', compact(
            'debts', 
            'groupedByPatient',
            'dateFrom',
            'dateTo',
            'totalBalance',
            'totalUnpaid',
            'totalPartial',
            'emergencyBillings',
            'pharmacyInvoices',
            'labRequests',
            'radiologyRequests',
            'surgeries'
        ))->setPaper('a4', 'portrait');

        $fileName = 'Bulk_Invoices_' . date('Y-m-d') . '.pdf';
        
        return $pdf->stream($fileName);
    }

    /**
     * Download bulk invoices as PDF
     */
    public function downloadBulkInvoices(Request $request)
    {
        $debtIds = $request->get('debt_ids', []);

        if (empty($debtIds)) {
            return back()->with('error', 'Please select at least one invoice to download.');
        }

        $debts = $this->debtService->getDebtsForBulkPrint($debtIds);

        if ($debts->isEmpty()) {
            return back()->with('error', 'No valid invoices found to download.');
        }

        // Get date range from request for PDF header
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        // Group by patient for better organization
        $groupedByPatient = $debts->groupBy('patient_id');

        // Calculate totals for PDF
        $totalBalance = $debts->sum('balance');
        $totalUnpaid = $debts->where('payment_status', 'Unpaid')->sum('balance');
        $totalPartial = $debts->where('payment_status', 'Partial')->sum('balance');

        $pdf = Pdf::loadView('accounting.patient-debts.pdf.bulk-invoices', compact(
            'debts', 
            'groupedByPatient',
            'dateFrom',
            'dateTo',
            'totalBalance',
            'totalUnpaid',
            'totalPartial'
        ))->setPaper('a4', 'portrait');

        $fileName = 'Bulk_Invoices_' . date('Y-m-d') . '.pdf';
        
        return $pdf->stream($fileName);
    }
}

