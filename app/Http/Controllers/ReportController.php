<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Prescription;
use App\Models\LabTest;
use App\Models\Medicine;
use App\Models\Admission;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index()
    {
        $totalPatients = Patient::count();
        $totalAppointments = Appointment::count();
        $totalRevenue = Invoice::where('status', 'Paid')->sum('final_amount');
        $totalPrescriptions = Prescription::count();
        
        return view('reports.index', compact(
            'totalPatients',
            'totalAppointments',
            'totalRevenue',
            'totalPrescriptions'
        ));
    }

    /**
     * Generate Revenue Report
     */
    public function revenueReport(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'export_type' => 'nullable|in:view,pdf',
        ]);

        $startDate = !empty($validated['start_date']) ? Carbon::parse($validated['start_date'])->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = !empty($validated['end_date']) ? Carbon::parse($validated['end_date'])->endOfDay() : Carbon::now()->endOfDay();

        $invoices = Invoice::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'Paid')
            ->with('patient')
            ->orderBy('created_at', 'desc')
            ->get();

        $totalRevenue = $invoices->sum('final_amount');
        $totalInvoices = $invoices->count();
        $averageAmount = $totalInvoices > 0 ? $totalRevenue / $totalInvoices : 0;

        $exportType = $validated['export_type'] ?? null;
        if ($exportType === 'pdf') {
            return $this->generatePdf('reports.revenue_report_pdf', compact('invoices', 'totalRevenue', 'totalInvoices', 'averageAmount', 'startDate', 'endDate'), 'revenue_report');
        }

        return view('reports.revenue_report', compact('invoices', 'totalRevenue', 'totalInvoices', 'averageAmount', 'startDate', 'endDate', 'validated'));
    }

    /**
     * Generate Prescriptions Report
     */
    public function prescriptionsReport(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'status' => 'nullable|string',
            'export_type' => 'nullable|in:view,pdf',
        ]);

        $startDate = !empty($validated['start_date']) ? Carbon::parse($validated['start_date'])->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = !empty($validated['end_date']) ? Carbon::parse($validated['end_date'])->endOfDay() : Carbon::now()->endOfDay();

        $prescriptions = Prescription::whereBetween('created_at', [$startDate, $endDate])
            ->with(['patient', 'doctor'])
            ->orderBy('created_at', 'desc');

        if (!empty($validated['status'])) {
            $prescriptions->where('status', $validated['status']);
        }

        $prescriptions = $prescriptions->get();
        $totalPrescriptions = $prescriptions->count();
        $dispensed = $prescriptions->where('status', 'Dispensed')->count();
        $pending = $prescriptions->where('status', 'Pending')->count();

        $exportType = $validated['export_type'] ?? null;
        if ($exportType === 'pdf') {
            return $this->generatePdf('reports.prescriptions_report_pdf', compact('prescriptions', 'totalPrescriptions', 'dispensed', 'pending', 'startDate', 'endDate'), 'prescriptions_report');
        }

        return view('reports.prescriptions_report', compact('prescriptions', 'totalPrescriptions', 'dispensed', 'pending', 'startDate', 'endDate', 'validated'));
    }

    /**
     * Generate Lab Tests Report
     */
    public function labTestsReport(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'export_type' => 'nullable|in:view,pdf',
        ]);

        $startDate = !empty($validated['start_date']) ? Carbon::parse($validated['start_date'])->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = !empty($validated['end_date']) ? Carbon::parse($validated['end_date'])->endOfDay() : Carbon::now()->endOfDay();

        $tests = LabTest::whereBetween('created_at', [$startDate, $endDate])
            ->with(['patient', 'doctor'])
            ->orderBy('created_at', 'desc')
            ->get();

        $totalTests = $tests->count();
        $completed = $tests->where('status', 'Completed')->count();
        $pending = $tests->where('status', 'Pending')->count();

        $exportType = $validated['export_type'] ?? null;
        if ($exportType === 'pdf') {
            return $this->generatePdf('reports.lab_tests_report_pdf', compact('tests', 'totalTests', 'completed', 'pending', 'startDate', 'endDate'), 'lab_tests_report');
        }

        return view('reports.lab_tests_report', compact('tests', 'totalTests', 'completed', 'pending', 'startDate', 'endDate', 'validated'));
    }

    /**
     * Generate Admissions Report
     */
    public function admissionsReport(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'export_type' => 'nullable|in:view,pdf',
        ]);

        $startDate = !empty($validated['start_date']) ? Carbon::parse($validated['start_date'])->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = !empty($validated['end_date']) ? Carbon::parse($validated['end_date'])->endOfDay() : Carbon::now()->endOfDay();

        $admissions = Admission::whereBetween('created_at', [$startDate, $endDate])
            ->with(['patient', 'doctor', 'ward'])
            ->orderBy('created_at', 'desc')
            ->get();

        $totalAdmissions = $admissions->count();
        $discharged = $admissions->where('status', 'Discharged')->count();
        $currentlyAdmitted = $admissions->where('status', '!=', 'Discharged')->count();

        $exportType = $validated['export_type'] ?? null;
        if ($exportType === 'pdf') {
            return $this->generatePdf('reports.admissions_report_pdf', compact('admissions', 'totalAdmissions', 'discharged', 'currentlyAdmitted', 'startDate', 'endDate'), 'admissions_report');
        }

        return view('reports.admissions_report', compact('admissions', 'totalAdmissions', 'discharged', 'currentlyAdmitted', 'startDate', 'endDate', 'validated'));
    }

    /**
     * Generate Inventory Report
     */
    public function inventoryReport(Request $request)
    {
        $validated = $request->validate([
            'export_type' => 'nullable|in:view,pdf',
        ]);

        $medicines = Medicine::with('category')
            ->orderBy('stock_quantity', 'asc')
            ->get();

        $totalMedicines = $medicines->count();
        $lowStock = $medicines->where('stock_quantity', '<', 10)->count();
        $expired = $medicines->where('expiry_date', '<', now())->count();
        $totalValue = $medicines->sum(function ($m) {
            return $m->stock_quantity * ($m->purchase_price ?? 0);
        });

        $exportType = $validated['export_type'] ?? null;
        if ($exportType === 'pdf') {
            return $this->generatePdf('reports.inventory_report_pdf', compact('medicines', 'totalMedicines', 'lowStock', 'expired', 'totalValue'), 'inventory_report');
        }

        return view('reports.inventory_report', compact('medicines', 'totalMedicines', 'lowStock', 'expired', 'totalValue', 'validated'));
    }

    /**
     * Generate PDF using HTML to PDF conversion
     */
    private function generatePdf($view, $data, $filename)
    {
        $html = view($view, $data)->render();
        
        // For now, we'll return an HTML response with print styling
        // In production, integrate barryvdh/laravel-dompdf if needed
        return response()->view($view, $data)
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}.html\"");
    }
}
