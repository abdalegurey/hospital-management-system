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

        // Calculate totals
        $totalBalance = $debts->sum('balance');
        $totalUnpaid = $debts->where('payment_status', 'Unpaid')->sum('balance');
        $totalPartial = $debts->where('payment_status', 'Partial')->sum('balance');

        // Group by service type for summary
        $groupedByService = $this->debtService->getDebtsGroupedByService($filters);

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

        $pdf = Pdf::loadView('accounting.patient-debts.pdf.single-invoice', compact('debt'))
            ->setPaper('a4', 'portrait');

        $fileName = $debt['reference_id'] . '_Invoice_' . date('Y-m-d') . '.pdf';
        
        // Check if download parameter is set
        if ($request->has('download') && $request->get('download') === 'true') {
            return $pdf->download($fileName);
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

        // Group by patient for better organization
        $groupedByPatient = $debts->groupBy('patient_id');

        $pdf = Pdf::loadView('accounting.patient-debts.pdf.bulk-invoices', compact('debts', 'groupedByPatient'))
            ->setPaper('a4', 'portrait');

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

        // Group by patient for better organization
        $groupedByPatient = $debts->groupBy('patient_id');

        $pdf = Pdf::loadView('accounting.patient-debts.pdf.bulk-invoices', compact('debts', 'groupedByPatient'))
            ->setPaper('a4', 'portrait');

        $fileName = 'Bulk_Invoices_' . date('Y-m-d') . '.pdf';
        
        return $pdf->download($fileName);
    }
}

