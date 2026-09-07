<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\LabRequest;
use App\Models\Surgery;
use App\Models\RadiologyRequest;
use App\Models\Admission;
use App\Models\AdmissionPayment;
use App\Models\EmergencyBilling;
use App\Models\TransplantAppointment;
use App\Models\TransplantServiceRecord;
use App\Models\PharmacyInvoice;
use App\Models\InvoicePayment;
use App\Models\PharmacySale;
use App\Models\Doctor;
use App\Models\Department;
use App\Services\ManualJournalAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportsController extends Controller
{
    private function ensureAppointmentReportAccess(): void
    {
        if (!auth()->check() || !auth()->user()->can('appointments.analytics')) {
            abort(403);
        }
    }

    public function index(Request $request)
    {
        // Prevent Receptionist from accessing this page
        $userRole = strtolower(trim(auth()->user()->role ?? ''));
        if ($userRole === 'receptionist') {
            abort(403, 'Access denied. Receptionist role does not have permission to view Analytics & Reports.');
        }

        // Get filter parameters
        $filterType = $request->input('filter', 'month'); // today, month, year, custom
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $statusFilter = $request->input('status_filter', 'all'); // all, patient, lab, surgery

        // Determine date range based on filter
        $dateRange = $this->getDateRange($filterType, $startDate, $endDate);

        // Get analytics data
        $appointmentStats = $this->getAppointmentAnalytics($dateRange);
        $patientStats = $this->getPatientAnalytics($dateRange);
        $revenueStats = $this->getRevenueAnalytics($dateRange, $statusFilter);
        
        // Get chart data
        $appointmentChartData = $this->getAppointmentChartData($dateRange, $filterType);
        $patientChartData = $this->getPatientChartData($dateRange, $filterType);
        $revenueChartData = $this->getRevenueChartData($dateRange, $filterType);

        // Calculate growth percentages
        $growthStats = $this->calculateGrowth($dateRange, $filterType);

        return view('reports.analytics', compact(
            'appointmentStats',
            'patientStats',
            'revenueStats',
            'appointmentChartData',
            'patientChartData',
            'revenueChartData',
            'growthStats',
            'filterType',
            'startDate',
            'endDate',
            'statusFilter'
        ));
    }

    private function getDateRange($filterType, $startDate = null, $endDate = null)
    {
        switch ($filterType) {
            case 'today':
                return [
                    'start' => Carbon::today(),
                    'end' => Carbon::today()->endOfDay()
                ];
            case 'month':
                return [
                    'start' => Carbon::now()->startOfMonth(),
                    'end' => Carbon::now()->endOfMonth()
                ];
            case 'year':
                return [
                    'start' => Carbon::now()->startOfYear(),
                    'end' => Carbon::now()->endOfYear()
                ];
            case 'custom':
                return [
                    'start' => $startDate ? Carbon::parse($startDate) : Carbon::today(),
                    'end' => $endDate ? Carbon::parse($endDate)->endOfDay() : Carbon::today()->endOfDay()
                ];
            default:
                return [
                    'start' => Carbon::today(),
                    'end' => Carbon::today()->endOfDay()
                ];
        }
    }

    private function getAppointmentAnalytics($dateRange)
    {
        $total = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
            ->count();

        $byStatus = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return [
            'total' => $total,
            'by_status' => $byStatus,
            'completed' => $byStatus['Completed'] ?? 0,
            'pending' => $byStatus['Scheduled'] ?? 0,
            'cancelled' => $byStatus['Cancelled'] ?? 0,
        ];
    }

    private function getPatientAnalytics($dateRange)
    {
        $total = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $byGender = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->select('gender', DB::raw('count(*) as count'))
            ->groupBy('gender')
            ->pluck('count', 'gender')
            ->toArray();

        return [
            'total' => $total,
            'by_gender' => $byGender,
            'male' => $byGender['Male'] ?? 0,
            'female' => $byGender['Female'] ?? 0,
            'other' => $byGender['Other'] ?? 0,
        ];
    }

    private function getRevenueAnalytics($dateRange, $statusFilter = 'all')
    {
        // Patient income (consultation fees from appointments + any additional patient payments)
        $patientRevenue = 0;
        $patientPaymentCount = 0;
        $additionalPatientRevenue = 0;
        $additionalPatientCount = 0;
        
        if ($statusFilter === 'all' || $statusFilter === 'patient') {
            // Actual cash collected for appointments (excludes Free / Unpaid)
            $patientRevenue = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('payment_status', '!=', 'Free')
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            $patientPaymentCount = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->count();

            // Additional patient payments (legacy or other fees) from payments table (if any)
            $additionalPatientRevenue = Payment::whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->sum('amount');

            $additionalPatientCount = Payment::whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->count();
        }

        // Combine patient revenues
        $totalPatientRevenue = $patientRevenue + $additionalPatientRevenue;
        $totalPatientCount = $patientPaymentCount + $additionalPatientCount;

        // Lab test payments (from lab_requests where paid_amount > 0)
        $labRevenue = 0;
        $labPaymentCount = 0;
        
        if ($statusFilter === 'all' || $statusFilter === 'lab') {
            // CRITICAL: Exclude cancelled lab requests from revenue reports
            $labRevenue = LabRequest::where('paid_amount', '>', 0)
                ->where('status', '!=', LabRequest::STATUS_CANCELLED)
                ->whereBetween('paid_at', [$dateRange['start'], $dateRange['end']])
                ->sum('paid_amount');

            $labPaymentCount = LabRequest::where('paid_amount', '>', 0)
                ->where('status', '!=', LabRequest::STATUS_CANCELLED)
                ->whereBetween('paid_at', [$dateRange['start'], $dateRange['end']])
                ->count();
        }

        // Surgery payments (from surgeries where amount_paid > 0)
        $surgeryRevenue = 0;
        $surgeryPaymentCount = 0;
        
        if ($statusFilter === 'all' || $statusFilter === 'surgery') {
            // CRITICAL: Exclude cancelled surgeries from revenue reports
            $surgeryRevenue = Surgery::where('amount_paid', '>', 0)
                ->where('status', '!=', 'Cancelled')
                ->where('status', '!=', 'cancelled')
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->sum('amount_paid');

            $surgeryPaymentCount = Surgery::where('amount_paid', '>', 0)
                ->where('status', '!=', 'Cancelled')
                ->where('status', '!=', 'cancelled')
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->count();
        }

        // Radiology payments (from radiology_requests where amount_paid > 0)
        $radiologyRevenue = 0;
        $radiologyPaymentCount = 0;
        
        if ($statusFilter === 'all' || $statusFilter === 'radiology') {
            // CRITICAL: Exclude cancelled radiology requests from revenue reports
            $radiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)
                ->where('status', '!=', RadiologyRequest::STATUS_CANCELLED)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->sum('amount_paid');

            $radiologyPaymentCount = RadiologyRequest::where('amount_paid', '>', 0)
                ->where('status', '!=', RadiologyRequest::STATUS_CANCELLED)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->count();
        }

        // Admission payments (from admissions table)
        $admissionRevenue = 0;
        $admissionPaymentCount = 0;
        
        if ($statusFilter === 'all' || $statusFilter === 'admission') {
            $admissionRevenue = Admission::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->sum('amount_paid');

            $admissionPaymentCount = Admission::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->count();
        }

        // Emergency billing payments
        $emergencyRevenue = 0;
        $emergencyPaymentCount = 0;
        
        if ($statusFilter === 'all' || $statusFilter === 'emergency') {
            $emergencyRevenueQuery = EmergencyBilling::query()->paidInDateRange($dateRange['start'], $dateRange['end']);
            $emergencyRevenue = EmergencyBilling::sumRecognizedRevenue($emergencyRevenueQuery);
            $emergencyPaymentCount = (clone $emergencyRevenueQuery)->count();
        }

        // Transplant Appointment income (using actual amount_paid for Paid/Partial records)
        $transplantAppointmentRevenue = 0;
        $transplantAppointmentCount = 0;
        if ($statusFilter === 'all' || $statusFilter === 'transplant_appointment') {
            $transplantAppointmentRevenue = TransplantAppointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            $transplantAppointmentCount = TransplantAppointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->count();
        }

        // Transplant Services income (using actual amount_paid for Paid/Partial records)
        $transplantServiceRevenue = 0;
        $transplantServiceCount = 0;
        if ($statusFilter === 'all' || $statusFilter === 'transplant_services') {
            $transplantServiceRevenue = TransplantServiceRecord::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            $transplantServiceCount = TransplantServiceRecord::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->count();
        }

        // Pharmacy: all sale lines in period (walk-in + invoice), net of returns — matches Income Statement
        $pharmacyRevenue = 0;
        $pharmacyPaymentCount = 0;
        $pharmacyWalkInCount = 0;
        $pharmacyInvoiceCount = 0;
        $pharmacyProfit = 0;
        $pharmacyCashCollected = 0;

        if ($statusFilter === 'all' || $statusFilter === 'pharmacy') {
            $pharmacyAgg = $this->calculatePharmacyRevenueForMonth($dateRange['start'], $dateRange['end']);
            $pharmacyRevenue = $pharmacyAgg['revenue'];
            $pharmacyPaymentCount = $pharmacyAgg['count'];
            $pharmacyWalkInCount = $pharmacyAgg['walk_in_count'];
            $pharmacyInvoiceCount = $pharmacyAgg['invoice_count'];
            $pharmacyProfit = $pharmacyAgg['profit'];
            $pharmacyCashCollected = $pharmacyAgg['cash_collected'];
        }

        // Manual journal entry invoice payments (cash collected via JE receipts)
        $manualJournal = app(ManualJournalAnalyticsService::class)
            ->cashCollectedByAnalyticsKey($dateRange['start'], $dateRange['end']);

        if ($statusFilter === 'all' || $statusFilter === 'lab') {
            $labRevenue += (float) ($manualJournal['lab']['cash'] ?? 0);
            $labPaymentCount += (int) ($manualJournal['lab']['count'] ?? 0);
        }
        if ($statusFilter === 'all' || $statusFilter === 'surgery') {
            $surgeryRevenue += (float) ($manualJournal['surgery']['cash'] ?? 0);
            $surgeryPaymentCount += (int) ($manualJournal['surgery']['count'] ?? 0);
        }
        if ($statusFilter === 'all' || $statusFilter === 'radiology') {
            $radiologyRevenue += (float) ($manualJournal['radiology']['cash'] ?? 0);
            $radiologyPaymentCount += (int) ($manualJournal['radiology']['count'] ?? 0);
        }
        if ($statusFilter === 'all' || $statusFilter === 'admission') {
            $admissionRevenue += (float) ($manualJournal['admission']['cash'] ?? 0);
            $admissionPaymentCount += (int) ($manualJournal['admission']['count'] ?? 0);
        }
        if ($statusFilter === 'all' || $statusFilter === 'emergency') {
            $emergencyRevenue += (float) ($manualJournal['emergency']['cash'] ?? 0);
            $emergencyPaymentCount += (int) ($manualJournal['emergency']['count'] ?? 0);
        }
        if ($statusFilter === 'all' || $statusFilter === 'patient') {
            $totalPatientRevenue += (float) ($manualJournal['patient']['cash'] ?? 0);
            $totalPatientCount += (int) ($manualJournal['patient']['count'] ?? 0);
        }
        if ($statusFilter === 'all' || $statusFilter === 'transplant_appointment') {
            $transplantAppointmentRevenue += (float) ($manualJournal['transplant_appointment']['cash'] ?? 0);
            $transplantAppointmentCount += (int) ($manualJournal['transplant_appointment']['count'] ?? 0);
        }
        if ($statusFilter === 'all' || $statusFilter === 'transplant_services') {
            $transplantServiceRevenue += (float) ($manualJournal['transplant_services']['cash'] ?? 0);
            $transplantServiceCount += (int) ($manualJournal['transplant_services']['count'] ?? 0);
        }
        if ($statusFilter === 'all' || $statusFilter === 'pharmacy') {
            $pharmacyRevenue += (float) ($manualJournal['pharmacy']['cash'] ?? 0);
            $pharmacyPaymentCount += (int) ($manualJournal['pharmacy']['count'] ?? 0);
        }

        $manualJournalCash = array_sum(array_column($manualJournal, 'cash'));
        $manualJournalDiscount = array_sum(array_column($manualJournal, 'discount'));
        $salesDiscountTotal = app(ManualJournalAnalyticsService::class)
            ->totalSalesDiscount($dateRange['start'], $dateRange['end']);

        // Combined totals (Patient + TX Appointment + TX Services + Lab + Surgery + Radiology + Admission + Emergency + Pharmacy)
        $totalRevenue = $totalPatientRevenue + $transplantAppointmentRevenue + $transplantServiceRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue + $emergencyRevenue + $pharmacyRevenue;

        return [
            'patient_revenue' => $totalPatientRevenue,
            'patient_registration_revenue' => $patientRevenue,
            'patient_additional_revenue' => $additionalPatientRevenue,
            'patient_count' => $totalPatientCount,
            'transplant_appointment_revenue' => $transplantAppointmentRevenue,
            'transplant_appointment_count' => $transplantAppointmentCount,
            'transplant_service_revenue' => $transplantServiceRevenue,
            'transplant_service_count' => $transplantServiceCount,
            'lab_revenue' => $labRevenue,
            'lab_count' => $labPaymentCount,
            'surgery_revenue' => $surgeryRevenue,
            'surgery_count' => $surgeryPaymentCount,
            'radiology_revenue' => $radiologyRevenue,
            'radiology_count' => $radiologyPaymentCount,
            'admission_revenue' => $admissionRevenue,
            'admission_count' => $admissionPaymentCount,
            'emergency_revenue' => $emergencyRevenue,
            'emergency_count' => $emergencyPaymentCount,
            'pharmacy_revenue' => $pharmacyRevenue,
            'pharmacy_count' => $pharmacyPaymentCount,
            'pharmacy_walk_in_count' => $pharmacyWalkInCount,
            'pharmacy_invoice_count' => $pharmacyInvoiceCount,
            'pharmacy_cash_collected' => $pharmacyCashCollected,
            'pharmacy_profit' => $pharmacyProfit,
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalPatientCount + $transplantAppointmentCount + $transplantServiceCount + $labPaymentCount + $surgeryPaymentCount + $radiologyPaymentCount + $admissionPaymentCount + $emergencyPaymentCount + $pharmacyPaymentCount,
            'sales_discount_total' => $salesDiscountTotal,
            'manual_journal_cash' => $manualJournalCash,
            'manual_journal_discount' => $manualJournalDiscount,
            'manual_journal_by_service' => $manualJournal,
        ];
    }

    private function getAppointmentChartData($dateRange, $filterType)
    {
        if ($filterType === 'year') {
            // Group by month for yearly view
            $data = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('MONTH(appointment_date) as month'),
                    DB::raw('count(*) as count')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->get();

            $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $counts = array_fill(0, 12, 0);

            foreach ($data as $item) {
                $counts[$item->month - 1] = $item->count;
            }

            return ['labels' => $labels, 'data' => $counts];
        } elseif ($filterType === 'month') {
            // Group by day for monthly view
            $data = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('DAY(appointment_date) as day'),
                    DB::raw('count(*) as count')
                )
                ->groupBy('day')
                ->orderBy('day')
                ->get();

            $daysInMonth = $dateRange['end']->day;
            $labels = range(1, $daysInMonth);
            $counts = array_fill(0, $daysInMonth, 0);

            foreach ($data as $item) {
                $counts[$item->day - 1] = $item->count;
            }

            return ['labels' => $labels, 'data' => $counts];
        } else {
            // For today or custom range, group by hour or date
            if ($filterType === 'today') {
                $data = Appointment::whereDate('appointment_date', $dateRange['start'])
                    ->select(
                        DB::raw('HOUR(appointment_date) as hour'),
                        DB::raw('count(*) as count')
                    )
                    ->groupBy('hour')
                    ->orderBy('hour')
                    ->get();

                $labels = range(0, 23);
                $counts = array_fill(0, 24, 0);

                foreach ($data as $item) {
                    $counts[$item->hour] = $item->count;
                }

                return ['labels' => array_map(fn($h) => $h . ':00', $labels), 'data' => $counts];
            } else {
                // Custom date range - group by date
                $data = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                    ->select(
                        DB::raw('DATE(appointment_date) as date'),
                        DB::raw('count(*) as count')
                    )
                    ->groupBy('date')
                    ->orderBy('date')
                    ->get();

                $labels = $data->pluck('date')->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray();
                $counts = $data->pluck('count')->toArray();

                return ['labels' => $labels, 'data' => $counts];
            }
        }
    }

    private function getPatientChartData($dateRange, $filterType)
    {
        if ($filterType === 'year') {
            $data = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('MONTH(created_at) as month'),
                    DB::raw('count(*) as count')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->get();

            $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $counts = array_fill(0, 12, 0);

            foreach ($data as $item) {
                $counts[$item->month - 1] = $item->count;
            }

            return ['labels' => $labels, 'data' => $counts];
        } elseif ($filterType === 'month') {
            $data = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('DAY(created_at) as day'),
                    DB::raw('count(*) as count')
                )
                ->groupBy('day')
                ->orderBy('day')
                ->get();

            $daysInMonth = $dateRange['end']->day;
            $labels = range(1, $daysInMonth);
            $counts = array_fill(0, $daysInMonth, 0);

            foreach ($data as $item) {
                $counts[$item->day - 1] = $item->count;
            }

            return ['labels' => $labels, 'data' => $counts];
        } else {
            $data = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('count(*) as count')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $labels = $data->pluck('date')->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray();
            $counts = $data->pluck('count')->toArray();

            return ['labels' => $labels, 'data' => $counts];
        }
    }

    private function getRevenueChartData($dateRange, $filterType)
    {
        if ($filterType === 'year') {
            // Patient revenue by month (from patients.price)
            $patientData = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('MONTH(created_at) as month'),
                    DB::raw('SUM(price) as total')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('total', 'month');

            // Lab revenue by month
            $labData = LabRequest::where('payment_status', 'Paid')
                ->whereBetween('paid_at', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('MONTH(paid_at) as month'),
                    DB::raw('SUM(paid_amount) as total')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('total', 'month');

            // Surgery revenue by month
            $surgeryData = Surgery::where('status', 'completed')
                ->where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('MONTH(payment_date) as month'),
                    DB::raw('SUM(amount_paid) as total')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('total', 'month');

            // Transplant Appointment revenue by month (using actual amount_paid)
            $txAppointmentData = TransplantAppointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->select(
                    DB::raw('MONTH(appointment_date) as month'),
                    DB::raw('SUM(amount_paid) as total')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('total', 'month');

            // Transplant Services revenue by month (using actual amount_paid)
            $txServiceData = TransplantServiceRecord::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->select(
                    DB::raw('MONTH(created_at) as month'),
                    DB::raw('SUM(amount_paid) as total')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('total', 'month');

            $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $patientRevenue = array_fill(0, 12, 0);
            $txAppointmentRevenue = array_fill(0, 12, 0);
            $txServiceRevenue = array_fill(0, 12, 0);
            $labRevenue = array_fill(0, 12, 0);
            $surgeryRevenue = array_fill(0, 12, 0);

            foreach ($patientData as $month => $total) {
                $patientRevenue[$month - 1] = $total;
            }

            foreach ($labData as $month => $total) {
                $labRevenue[$month - 1] = $total;
            }

            foreach ($surgeryData as $month => $total) {
                $surgeryRevenue[$month - 1] = $total;
            }

            foreach ($txAppointmentData as $month => $total) {
                $txAppointmentRevenue[$month - 1] = $total;
            }

            foreach ($txServiceData as $month => $total) {
                $txServiceRevenue[$month - 1] = $total;
            }

            $this->mergeManualJournalIntoChartSeries(
                $dateRange,
                $filterType,
                $patientRevenue,
                $txAppointmentRevenue,
                $txServiceRevenue,
                $labRevenue,
                $surgeryRevenue
            );

            return [
                'labels' => $labels,
                'patient_revenue' => $patientRevenue,
                'transplant_appointment_revenue' => $txAppointmentRevenue,
                'transplant_service_revenue' => $txServiceRevenue,
                'lab_revenue' => $labRevenue,
                'surgery_revenue' => $surgeryRevenue,
            ];
        } elseif ($filterType === 'month') {
            $patientData = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('DAY(created_at) as day'),
                    DB::raw('SUM(price) as total')
                )
                ->groupBy('day')
                ->orderBy('day')
                ->pluck('total', 'day');

            $labData = LabRequest::where('payment_status', 'Paid')
                ->whereBetween('paid_at', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('DAY(paid_at) as day'),
                    DB::raw('SUM(paid_amount) as total')
                )
                ->groupBy('day')
                ->orderBy('day')
                ->pluck('total', 'day');

            // Surgery revenue by day
            $surgeryData = Surgery::where('status', 'completed')
                ->where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('DAY(payment_date) as day'),
                    DB::raw('SUM(amount_paid) as total')
                )
                ->groupBy('day')
                ->orderBy('day')
                ->pluck('total', 'day');

            $txAppointmentData = TransplantAppointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->select(
                    DB::raw('DAY(appointment_date) as day'),
                    DB::raw('SUM(amount_paid) as total')
                )
                ->groupBy('day')
                ->orderBy('day')
                ->pluck('total', 'day');

            $txServiceData = TransplantServiceRecord::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->select(
                    DB::raw('DAY(created_at) as day'),
                    DB::raw('SUM(amount_paid) as total')
                )
                ->groupBy('day')
                ->orderBy('day')
                ->pluck('total', 'day');

            $daysInMonth = $dateRange['end']->day;
            $labels = range(1, $daysInMonth);
            $patientRevenue = array_fill(0, $daysInMonth, 0);
            $txAppointmentRevenue = array_fill(0, $daysInMonth, 0);
            $txServiceRevenue = array_fill(0, $daysInMonth, 0);
            $labRevenue = array_fill(0, $daysInMonth, 0);
            $surgeryRevenue = array_fill(0, $daysInMonth, 0);

            foreach ($patientData as $day => $total) {
                $patientRevenue[$day - 1] = $total;
            }

            foreach ($labData as $day => $total) {
                $labRevenue[$day - 1] = $total;
            }

            foreach ($surgeryData as $day => $total) {
                $surgeryRevenue[$day - 1] = $total;
            }

            foreach ($txAppointmentData as $day => $total) {
                $txAppointmentRevenue[$day - 1] = $total;
            }

            foreach ($txServiceData as $day => $total) {
                $txServiceRevenue[$day - 1] = $total;
            }

            $this->mergeManualJournalIntoChartSeries(
                $dateRange,
                $filterType,
                $patientRevenue,
                $txAppointmentRevenue,
                $txServiceRevenue,
                $labRevenue,
                $surgeryRevenue
            );

            return [
                'labels' => $labels,
                'patient_revenue' => $patientRevenue,
                'transplant_appointment_revenue' => $txAppointmentRevenue,
                'transplant_service_revenue' => $txServiceRevenue,
                'lab_revenue' => $labRevenue,
                'surgery_revenue' => $surgeryRevenue,
            ];
        } else {
            $patientData = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('SUM(price) as total')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $labData = LabRequest::where('payment_status', 'Paid')
                ->whereBetween('paid_at', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('DATE(paid_at) as date'),
                    DB::raw('SUM(paid_amount) as total')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            // Surgery revenue by date
            $surgeryData = Surgery::where('status', 'completed')
                ->where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->select(
                    DB::raw('DATE(payment_date) as date'),
                    DB::raw('SUM(amount_paid) as total')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $txAppointmentData = TransplantAppointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->select(
                    DB::raw('DATE(appointment_date) as date'),
                    DB::raw('SUM(amount_paid) as total')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $txServiceData = TransplantServiceRecord::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('SUM(amount_paid) as total')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $allDates = $patientData->pluck('date')
                ->merge($labData->pluck('date'))
                ->merge($surgeryData->pluck('date'))
                ->merge($txAppointmentData->pluck('date'))
                ->merge($txServiceData->pluck('date'))
                ->unique()->sort()->values();
            
            $labels = $allDates->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray();
            $patientRevenue = [];
            $txAppointmentRevenue = [];
            $txServiceRevenue = [];
            $labRevenue = [];
            $surgeryRevenue = [];

            foreach ($allDates as $date) {
                $patientRevenue[] = $patientData->firstWhere('date', $date)->total ?? 0;
                $txAppointmentRevenue[] = $txAppointmentData->firstWhere('date', $date)->total ?? 0;
                $txServiceRevenue[] = $txServiceData->firstWhere('date', $date)->total ?? 0;
                $labRevenue[] = $labData->firstWhere('date', $date)->total ?? 0;
                $surgeryRevenue[] = $surgeryData->firstWhere('date', $date)->total ?? 0;
            }

            return [
                'labels' => $labels,
                'patient_revenue' => $patientRevenue,
                'transplant_appointment_revenue' => $txAppointmentRevenue,
                'transplant_service_revenue' => $txServiceRevenue,
                'lab_revenue' => $labRevenue,
                'surgery_revenue' => $surgeryRevenue,
            ];
        }
    }

    private function calculateGrowth($dateRange, $filterType)
    {
        // Calculate previous period for comparison
        $diff = $dateRange['start']->diffInDays($dateRange['end']);
        $prevStart = $dateRange['start']->copy()->subDays($diff + 1);
        $prevEnd = $dateRange['end']->copy()->subDays($diff + 1);

        // Current period stats
        $currentAppointments = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])->count();
        $currentPatients = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count();
        $currentRevenue = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])->sum('consultation_fee')
            + TransplantAppointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid')
            + TransplantServiceRecord::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid')
            + LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$dateRange['start'], $dateRange['end']])->sum('paid_amount')
            + Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])->sum('amount_paid')
            + RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])->sum('amount_paid')
            + Admission::where('amount_paid', '>', 0)->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])->sum('amount_paid')
            + EmergencyBilling::sumRecognizedRevenue(EmergencyBilling::query()->paidInDateRange($dateRange['start'], $dateRange['end']))
            + $this->calculatePharmacyRevenueForMonth($dateRange['start'], $dateRange['end'])['revenue'];

        // Previous period stats
        $prevAppointments = Appointment::whereBetween('appointment_date', [$prevStart, $prevEnd])->count();
        $prevPatients = Patient::whereBetween('created_at', [$prevStart, $prevEnd])->count();
        $prevRevenue = Appointment::whereBetween('appointment_date', [$prevStart, $prevEnd])->sum('consultation_fee')
            + TransplantAppointment::whereBetween('appointment_date', [$prevStart, $prevEnd])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid')
            + TransplantServiceRecord::whereBetween('created_at', [$prevStart, $prevEnd])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid')
            + LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$prevStart, $prevEnd])->sum('paid_amount')
            + Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$prevStart, $prevEnd])->sum('amount_paid')
            + RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$prevStart, $prevEnd])->sum('amount_paid')
            + Admission::where('amount_paid', '>', 0)->whereBetween('payment_date', [$prevStart, $prevEnd])->sum('amount_paid')
            + EmergencyBilling::sumRecognizedRevenue(EmergencyBilling::query()->paidInDateRange($prevStart, $prevEnd))
            + $this->calculatePharmacyRevenueForMonth($prevStart, $prevEnd)['revenue'];

        return [
            'appointments' => $prevAppointments > 0 ? round((($currentAppointments - $prevAppointments) / $prevAppointments) * 100, 1) : 0,
            'patients' => $prevPatients > 0 ? round((($currentPatients - $prevPatients) / $prevPatients) * 100, 1) : 0,
            'revenue' => $prevRevenue > 0 ? round((($currentRevenue - $prevRevenue) / $prevRevenue) * 100, 1) : 0,
        ];
    }

    public function monthlyBreakdown(Request $request)
    {
        // Prevent Receptionist from accessing this page
        $userRole = strtolower(trim(auth()->user()->role ?? ''));
        if ($userRole === 'receptionist') {
            abort(403, 'Access denied. Receptionist role does not have permission to view Monthly Breakdown.');
        }
        $year = $request->input('year', Carbon::now()->year);
        $month = $request->input('month');
        $serviceFilter = $request->input('service', 'all');

        // Get all months data for the selected year
        $monthlyData = [];
        
        for ($m = 1; $m <= 12; $m++) {
            $startDate = Carbon::create($year, $m, 1)->startOfMonth();
            $endDate = Carbon::create($year, $m, 1)->endOfMonth();

            // Patient revenue from appointments (using amount_paid or consultation_fee where payment is made)
            $patientRevenue = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->where(function($query) {
                    $query->whereIn('payment_status', ['Paid', 'Partial'])
                          ->orWhere('amount_paid', '>', 0);
                })
                ->sum(\DB::raw('COALESCE(amount_paid, consultation_fee, 0)'));

            $patientCount = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->where(function($query) {
                    $query->whereIn('payment_status', ['Paid', 'Partial'])
                          ->orWhere('amount_paid', '>', 0);
                })
                ->count();

            // Transplant appointment revenue (using amount_paid or consultation_fee where payment is made)
            $txAppointmentRevenue = TransplantAppointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                ->where(function($query) {
                    $query->whereIn('payment_status', ['Paid', 'Partial'])
                          ->orWhere('amount_paid', '>', 0);
                })
                ->sum(\DB::raw('COALESCE(amount_paid, consultation_fee, 0)'));

            $txAppointmentCount = TransplantAppointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                ->where(function($query) {
                    $query->whereIn('payment_status', ['Paid', 'Partial'])
                          ->orWhere('amount_paid', '>', 0);
                })
                ->count();

            // Transplant service record revenue (payments collected)
            $txServiceRevenue = TransplantServiceRecord::whereBetween('created_at', [$startDate, $endDate])
                ->whereNotIn('payment_status', ['Cancelled'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            $txServiceCount = TransplantServiceRecord::whereBetween('created_at', [$startDate, $endDate])
                ->whereNotIn('payment_status', ['Cancelled'])
                ->where('amount_paid', '>', 0)
                ->count();

            // Lab revenue (using paid_amount - check if paid_amount > 0, not just payment_status)
            $labRevenue = LabRequest::where('paid_amount', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('paid_at', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('paid_at')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->sum('paid_amount');

            $labCount = LabRequest::where('paid_amount', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('paid_at', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('paid_at')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->count();

            // Surgery revenue - use payment_status IN ('paid', 'partially_paid') and amount_paid > 0
            $surgeryRevenue = Surgery::whereIn('payment_status', ['paid', 'partially_paid'])
                ->where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->sum('amount_paid');

            $surgeryCount = Surgery::whereIn('payment_status', ['paid', 'partially_paid'])
                ->where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->count();

            // Radiology revenue
            $radiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->sum('amount_paid');

            $radiologyCount = RadiologyRequest::where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->count();

            // Admission revenue
            $admissionRevenue = Admission::where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('admission_date', [$startDate, $endDate]);
                          });
                })
                ->sum('amount_paid');

            $admissionCount = Admission::where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('admission_date', [$startDate, $endDate]);
                          });
                })
                ->count();

            // Emergency billing revenue
            $emergencyRevenueQuery = EmergencyBilling::query()->paidInDateRange($startDate, $endDate);
            $emergencyRevenue = EmergencyBilling::sumRecognizedRevenue($emergencyRevenueQuery);
            $emergencyCount = (clone $emergencyRevenueQuery)->count();

            // Pharmacy revenue
            $pharmacyData = $this->calculatePharmacyRevenueForMonth($startDate, $endDate);
            $pharmacyRevenue = $pharmacyData['revenue'];
            $pharmacyCount = $pharmacyData['count'];
            $pharmacyProfit = $pharmacyData['profit'];

            $manualMonth = $this->getManualJournalBreakdownAdds($startDate, $endDate);
            $patientRevenue += $manualMonth['patient_revenue'];
            $patientCount += $manualMonth['patient_count'];
            $txAppointmentRevenue += $manualMonth['transplant_appointment_revenue'];
            $txAppointmentCount += $manualMonth['transplant_appointment_count'];
            $txServiceRevenue += $manualMonth['transplant_service_revenue'];
            $txServiceCount += $manualMonth['transplant_service_count'];
            $labRevenue += $manualMonth['lab_revenue'];
            $labCount += $manualMonth['lab_count'];
            $surgeryRevenue += $manualMonth['surgery_revenue'];
            $surgeryCount += $manualMonth['surgery_count'];
            $radiologyRevenue += $manualMonth['radiology_revenue'];
            $radiologyCount += $manualMonth['radiology_count'];
            $admissionRevenue += $manualMonth['admission_revenue'];
            $admissionCount += $manualMonth['admission_count'];
            $emergencyRevenue += $manualMonth['emergency_revenue'];
            $emergencyCount += $manualMonth['emergency_count'];
            $pharmacyRevenue += $manualMonth['pharmacy_revenue'];
            $pharmacyCount += $manualMonth['pharmacy_count'];

            $monthlyData[] = [
                'month' => $m,
                'month_name' => Carbon::create($year, $m, 1)->format('F'),
                'patient_revenue' => $patientRevenue,
                'patient_count' => $patientCount,
                'transplant_appointment_revenue' => $txAppointmentRevenue,
                'transplant_appointment_count' => $txAppointmentCount,
                'transplant_service_revenue' => $txServiceRevenue,
                'transplant_service_count' => $txServiceCount,
                'lab_revenue' => $labRevenue,
                'lab_count' => $labCount,
                'surgery_revenue' => $surgeryRevenue,
                'surgery_count' => $surgeryCount,
                'radiology_revenue' => $radiologyRevenue,
                'radiology_count' => $radiologyCount,
                'admission_revenue' => $admissionRevenue,
                'admission_count' => $admissionCount,
                'emergency_revenue' => $emergencyRevenue,
                'emergency_count' => $emergencyCount,
                'pharmacy_revenue' => $pharmacyRevenue,
                'pharmacy_count' => $pharmacyCount,
                'pharmacy_profit' => $pharmacyProfit,
                'total_revenue' => $patientRevenue + $txAppointmentRevenue + $txServiceRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue + $emergencyRevenue + $pharmacyRevenue,
            ];
        }

        // If specific month selected, get daily breakdown
        $dailyData = [];
        if ($month) {
            $startDate = Carbon::create($year, $month, 1)->startOfMonth();
            $endDate = Carbon::create($year, $month, 1)->endOfMonth();
            $daysInMonth = $endDate->day;

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $date = Carbon::create($year, $month, $d);

                // Patient revenue from appointments
                $patientRevenue = Appointment::whereDate('appointment_date', $date)
                    ->where(function($query) {
                        $query->whereIn('payment_status', ['Paid', 'Partial'])
                              ->orWhere('amount_paid', '>', 0);
                    })
                    ->sum(\DB::raw('COALESCE(amount_paid, consultation_fee, 0)'));

                $patientCount = Appointment::whereDate('appointment_date', $date)
                    ->where(function($query) {
                        $query->whereIn('payment_status', ['Paid', 'Partial'])
                              ->orWhere('amount_paid', '>', 0);
                    })
                    ->count();

                // Transplant appointment revenue
                $txAppointmentRevenue = TransplantAppointment::whereDate('appointment_date', $date)
                    ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                    ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                    ->where(function($query) {
                        $query->whereIn('payment_status', ['Paid', 'Partial'])
                              ->orWhere('amount_paid', '>', 0);
                    })
                    ->sum(\DB::raw('COALESCE(amount_paid, consultation_fee, 0)'));

                $txAppointmentCount = TransplantAppointment::whereDate('appointment_date', $date)
                    ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                    ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                    ->where(function($query) {
                        $query->whereIn('payment_status', ['Paid', 'Partial'])
                              ->orWhere('amount_paid', '>', 0);
                    })
                    ->count();

                // Transplant service record revenue
                $txServiceRevenue = TransplantServiceRecord::whereDate('created_at', $date)
                    ->whereNotIn('payment_status', ['Cancelled'])
                    ->where('amount_paid', '>', 0)
                    ->sum('amount_paid');

                $txServiceCount = TransplantServiceRecord::whereDate('created_at', $date)
                    ->whereNotIn('payment_status', ['Cancelled'])
                    ->where('amount_paid', '>', 0)
                    ->count();

                // Lab revenue
                $labRevenue = LabRequest::where('paid_amount', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('paid_at', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('paid_at')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->sum('paid_amount');

                $labCount = LabRequest::where('paid_amount', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('paid_at', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('paid_at')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->count();

                // Surgery revenue - use payment_status IN ('paid', 'partially_paid')
                $surgeryRevenue = Surgery::whereIn('payment_status', ['paid', 'partially_paid'])
                    ->where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->sum('amount_paid');

                $surgeryCount = Surgery::whereIn('payment_status', ['paid', 'partially_paid'])
                    ->where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->count();

                // Radiology revenue
                $radiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->sum('amount_paid');

                $radiologyCount = RadiologyRequest::where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->count();

                // Admission revenue
                $admissionRevenue = Admission::where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('admission_date', $date);
                              });
                    })
                    ->sum('amount_paid');

                $admissionCount = Admission::where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('admission_date', $date);
                              });
                    })
                    ->count();

                // Emergency billing revenue
                $dayStart = $date->copy()->startOfDay();
                $dayEnd = $date->copy()->endOfDay();
                $emergencyRevenueQuery = EmergencyBilling::query()->paidInDateRange($dayStart, $dayEnd);
                $emergencyRevenue = EmergencyBilling::sumRecognizedRevenue($emergencyRevenueQuery);
                $emergencyCount = (clone $emergencyRevenueQuery)->count();

                $dayStart = $date->copy()->startOfDay();
                $dayEnd = $date->copy()->endOfDay();
                $pharmacyDayAgg = $this->calculatePharmacyRevenueForMonth($dayStart, $dayEnd);
                $pharmacyRevenue = $pharmacyDayAgg['revenue'];
                $pharmacyCount = $pharmacyDayAgg['count'];
                $pharmacyProfit = $pharmacyDayAgg['profit'];

                $mjDay = $this->getManualJournalBreakdownAdds($dayStart, $dayEnd);
                $patientRevenue += $mjDay['patient_revenue'];
                $patientCount += $mjDay['patient_count'];
                $txAppointmentRevenue += $mjDay['transplant_appointment_revenue'];
                $txAppointmentCount += $mjDay['transplant_appointment_count'];
                $txServiceRevenue += $mjDay['transplant_service_revenue'];
                $txServiceCount += $mjDay['transplant_service_count'];
                $labRevenue += $mjDay['lab_revenue'];
                $labCount += $mjDay['lab_count'];
                $surgeryRevenue += $mjDay['surgery_revenue'];
                $surgeryCount += $mjDay['surgery_count'];
                $radiologyRevenue += $mjDay['radiology_revenue'];
                $radiologyCount += $mjDay['radiology_count'];
                $admissionRevenue += $mjDay['admission_revenue'];
                $admissionCount += $mjDay['admission_count'];
                $emergencyRevenue += $mjDay['emergency_revenue'];
                $emergencyCount += $mjDay['emergency_count'];
                $pharmacyRevenue += $mjDay['pharmacy_revenue'];
                $pharmacyCount += $mjDay['pharmacy_count'];

                $dailyData[] = [
                    'date' => $date->format('Y-m-d'),
                    'day' => $d,
                    'patient_revenue' => $patientRevenue,
                    'patient_count' => $patientCount,
                    'lab_revenue' => $labRevenue,
                    'lab_count' => $labCount,
                    'surgery_revenue' => $surgeryRevenue,
                    'surgery_count' => $surgeryCount,
                    'radiology_revenue' => $radiologyRevenue,
                    'radiology_count' => $radiologyCount,
                    'admission_revenue' => $admissionRevenue,
                    'admission_count' => $admissionCount,
                    'emergency_revenue' => $emergencyRevenue,
                    'emergency_count' => $emergencyCount,
                    'pharmacy_revenue' => $pharmacyRevenue,
                    'pharmacy_count' => $pharmacyCount,
                    'pharmacy_profit' => $pharmacyProfit,
                    'total_revenue' => $patientRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue + $emergencyRevenue + $pharmacyRevenue,
                ];
            }
        }

        return view('reports.monthly-breakdown', compact('monthlyData', 'dailyData', 'year', 'month', 'serviceFilter'));
    }

    /**
     * Manual journal invoice cash/count adds for monthly/daily breakdown rows.
     */
    private function getManualJournalBreakdownAdds(Carbon $startDate, Carbon $endDate): array
    {
        $manual = app(ManualJournalAnalyticsService::class)->cashCollectedByAnalyticsKey($startDate, $endDate);

        return [
            'patient_revenue' => (float) ($manual['patient']['cash'] ?? 0),
            'patient_count' => (int) ($manual['patient']['count'] ?? 0),
            'transplant_appointment_revenue' => (float) ($manual['transplant_appointment']['cash'] ?? 0),
            'transplant_appointment_count' => (int) ($manual['transplant_appointment']['count'] ?? 0),
            'transplant_service_revenue' => (float) ($manual['transplant_services']['cash'] ?? 0),
            'transplant_service_count' => (int) ($manual['transplant_services']['count'] ?? 0),
            'lab_revenue' => (float) ($manual['lab']['cash'] ?? 0),
            'lab_count' => (int) ($manual['lab']['count'] ?? 0),
            'surgery_revenue' => (float) ($manual['surgery']['cash'] ?? 0),
            'surgery_count' => (int) ($manual['surgery']['count'] ?? 0),
            'radiology_revenue' => (float) ($manual['radiology']['cash'] ?? 0),
            'radiology_count' => (int) ($manual['radiology']['count'] ?? 0),
            'admission_revenue' => (float) ($manual['admission']['cash'] ?? 0),
            'admission_count' => (int) ($manual['admission']['count'] ?? 0),
            'emergency_revenue' => (float) ($manual['emergency']['cash'] ?? 0),
            'emergency_count' => (int) ($manual['emergency']['count'] ?? 0),
            'pharmacy_revenue' => (float) ($manual['pharmacy']['cash'] ?? 0),
            'pharmacy_count' => (int) ($manual['pharmacy']['count'] ?? 0),
        ];
    }

    /**
     * Add manual journal invoice payment cash into revenue chart series.
     */
    private function mergeManualJournalIntoChartSeries(
        array $dateRange,
        string $filterType,
        array &$patientRevenue,
        array &$txAppointmentRevenue,
        array &$txServiceRevenue,
        array &$labRevenue,
        array &$surgeryRevenue
    ): void {
        if (! in_array($filterType, ['year', 'month'], true)) {
            return;
        }

        $manual = app(ManualJournalAnalyticsService::class)->chartBuckets(
            $dateRange['start'],
            $dateRange['end'],
            $filterType
        );

        foreach ($manual['patient'] ?? [] as $i => $amount) {
            if (isset($patientRevenue[$i])) {
                $patientRevenue[$i] += $amount;
            }
        }
        foreach ($manual['transplant_appointment'] ?? [] as $i => $amount) {
            if (isset($txAppointmentRevenue[$i])) {
                $txAppointmentRevenue[$i] += $amount;
            }
        }
        foreach ($manual['transplant_services'] ?? [] as $i => $amount) {
            if (isset($txServiceRevenue[$i])) {
                $txServiceRevenue[$i] += $amount;
            }
        }
        foreach ($manual['lab'] ?? [] as $i => $amount) {
            if (isset($labRevenue[$i])) {
                $labRevenue[$i] += $amount;
            }
        }
        foreach ($manual['surgery'] ?? [] as $i => $amount) {
            if (isset($surgeryRevenue[$i])) {
                $surgeryRevenue[$i] += $amount;
            }
        }
    }

    /**
     * Pharmacy revenue for analytics (matches Income Statement pharmacy sales).
     * Uses all pharmacy sale lines in the window (walk-in + invoice/prescription), net of returns.
     * Also tracks cash collected (invoice payments + walk-in) for reference.
     */
    private function calculatePharmacyRevenueForMonth($startDate, $endDate)
    {
        $sales = PharmacySale::query()
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->with('returns')
            ->get();

        $revenue = 0.0;
        $profit = 0.0;

        foreach ($sales as $sale) {
            $returnedAmount = (float) $sale->returns->sum('total_amount');
            $returnedProfit = (float) $sale->returns->sum('profit');
            $revenue += max(0.0, (float) $sale->total_amount - $returnedAmount);
            $profit += max(0.0, (float) ($sale->profit ?? 0) - $returnedProfit);
        }

        $walkInCount = $sales->where('sale_type', 'walk-in')->count();
        $invoiceCount = $sales->whereNotNull('invoice_id')->pluck('invoice_id')->unique()->count();

        $cashFromPayments = (float) InvoicePayment::query()
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->whereHas('invoice', function ($q) {
                $q->whereIn('sale_type', ['invoice', 'prescription']);
            })
            ->sum('amount_paid');

        $cashFromWalkIn = (float) $sales
            ->where('sale_type', 'walk-in')
            ->whereNotNull('financial_account_id')
            ->sum(function (PharmacySale $sale) {
                return max(0.0, (float) $sale->total_amount - (float) $sale->returns->sum('total_amount'));
            });

        return [
            'revenue' => $revenue,
            'count' => $sales->count(),
            'walk_in_count' => $walkInCount,
            'invoice_count' => $invoiceCount,
            'profit' => $profit,
            'cash_collected' => $cashFromPayments + $cashFromWalkIn,
        ];
    }

    public function exportPDF(Request $request)
    {
        $filterType = $request->input('filter', 'today');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $dateRange = $this->getDateRange($filterType, $startDate, $endDate);
        $statusFilter = $request->input('status_filter', 'all');
        
        $appointmentStats = $this->getAppointmentAnalytics($dateRange);
        $patientStats = $this->getPatientAnalytics($dateRange);
        $revenueStats = $this->getRevenueAnalytics($dateRange, $statusFilter);
        $growthStats = $this->calculateGrowth($dateRange, $filterType);

        $pdf = PDF::loadView('reports.pdf', compact(
            'appointmentStats',
            'patientStats',
            'revenueStats',
            'growthStats',
            'dateRange',
            'filterType'
        ));

        $filename = 'hospital-report-' . Carbon::now()->format('Y-m-d') . '.pdf';
        return $pdf->stream($filename);
    }

    public function exportMonthlyBreakdownPDF(Request $request)
    {
        // Prevent Receptionist from accessing this page
        $userRole = strtolower(trim(auth()->user()->role ?? ''));
        if ($userRole === 'receptionist') {
            abort(403, 'Access denied. Receptionist role does not have permission to export Monthly Breakdown PDF.');
        }
        $year = $request->input('year', Carbon::now()->year);
        $month = $request->input('month');
        $serviceFilter = $request->input('service', 'all');

        // Get all months data for the selected year
        $monthlyData = [];
        
        for ($m = 1; $m <= 12; $m++) {
            $startDate = Carbon::create($year, $m, 1)->startOfMonth();
            $endDate = Carbon::create($year, $m, 1)->endOfMonth();

            // Patient revenue from appointments (using amount_paid or consultation_fee where payment is made)
            $patientRevenue = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->where(function($query) {
                    $query->whereIn('payment_status', ['Paid', 'Partial'])
                          ->orWhere('amount_paid', '>', 0);
                })
                ->sum(\DB::raw('COALESCE(amount_paid, consultation_fee, 0)'));

            $patientCount = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->where(function($query) {
                    $query->whereIn('payment_status', ['Paid', 'Partial'])
                          ->orWhere('amount_paid', '>', 0);
                })
                ->count();

            // Lab revenue (using paid_amount - check if paid_amount > 0, not just payment_status)
            $labRevenue = LabRequest::where('paid_amount', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('paid_at', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('paid_at')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->sum('paid_amount');

            $labCount = LabRequest::where('paid_amount', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('paid_at', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('paid_at')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->count();

            // Surgery revenue - use payment_status IN ('paid', 'partially_paid') and amount_paid > 0
            $surgeryRevenue = Surgery::whereIn('payment_status', ['paid', 'partially_paid'])
                ->where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->sum('amount_paid');

            $surgeryCount = Surgery::whereIn('payment_status', ['paid', 'partially_paid'])
                ->where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->count();

            // Radiology revenue
            $radiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->sum('amount_paid');

            $radiologyCount = RadiologyRequest::where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('created_at', [$startDate, $endDate]);
                          });
                })
                ->count();

            // Admission revenue
            $admissionRevenue = Admission::where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('admission_date', [$startDate, $endDate]);
                          });
                })
                ->sum('amount_paid');

            $admissionCount = Admission::where('amount_paid', '>', 0)
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('payment_date', [$startDate, $endDate])
                          ->orWhere(function($q) use ($startDate, $endDate) {
                              $q->whereNull('payment_date')
                                ->whereBetween('admission_date', [$startDate, $endDate]);
                          });
                })
                ->count();

            // Emergency billing revenue
            $emergencyRevenueQuery = EmergencyBilling::query()->paidInDateRange($startDate, $endDate);
            $emergencyRevenue = EmergencyBilling::sumRecognizedRevenue($emergencyRevenueQuery);
            $emergencyCount = (clone $emergencyRevenueQuery)->count();

            // Pharmacy revenue + profit
            $pharmacyData = $this->calculatePharmacyRevenueForMonth($startDate, $endDate);
            $pharmacyRevenue = $pharmacyData['revenue'];
            $pharmacyCount = $pharmacyData['count'];
            $pharmacyProfit = $pharmacyData['profit'];

            // Transplant appointment revenue
            $txAppointmentRevenue = TransplantAppointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                ->where(function($query) {
                    $query->whereIn('payment_status', ['Paid', 'Partial'])
                          ->orWhere('amount_paid', '>', 0);
                })
                ->sum(\DB::raw('COALESCE(amount_paid, consultation_fee, 0)'));

            $txAppointmentCount = TransplantAppointment::whereBetween('appointment_date', [$startDate, $endDate])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                ->where(function($query) {
                    $query->whereIn('payment_status', ['Paid', 'Partial'])
                          ->orWhere('amount_paid', '>', 0);
                })
                ->count();

            // Transplant service record revenue
            $txServiceRevenue = TransplantServiceRecord::whereBetween('created_at', [$startDate, $endDate])
                ->whereNotIn('payment_status', ['Cancelled'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            $txServiceCount = TransplantServiceRecord::whereBetween('created_at', [$startDate, $endDate])
                ->whereNotIn('payment_status', ['Cancelled'])
                ->where('amount_paid', '>', 0)
                ->count();

            $manualMonth = $this->getManualJournalBreakdownAdds($startDate, $endDate);
            $patientRevenue += $manualMonth['patient_revenue'];
            $patientCount += $manualMonth['patient_count'];
            $txAppointmentRevenue += $manualMonth['transplant_appointment_revenue'];
            $txAppointmentCount += $manualMonth['transplant_appointment_count'];
            $txServiceRevenue += $manualMonth['transplant_service_revenue'];
            $txServiceCount += $manualMonth['transplant_service_count'];
            $labRevenue += $manualMonth['lab_revenue'];
            $labCount += $manualMonth['lab_count'];
            $surgeryRevenue += $manualMonth['surgery_revenue'];
            $surgeryCount += $manualMonth['surgery_count'];
            $radiologyRevenue += $manualMonth['radiology_revenue'];
            $radiologyCount += $manualMonth['radiology_count'];
            $admissionRevenue += $manualMonth['admission_revenue'];
            $admissionCount += $manualMonth['admission_count'];
            $emergencyRevenue += $manualMonth['emergency_revenue'];
            $emergencyCount += $manualMonth['emergency_count'];
            $pharmacyRevenue += $manualMonth['pharmacy_revenue'];
            $pharmacyCount += $manualMonth['pharmacy_count'];

            $monthlyData[] = [
                'month' => $m,
                'month_name' => Carbon::create($year, $m, 1)->format('F'),
                'patient_revenue' => $patientRevenue,
                'patient_count' => $patientCount,
                'transplant_appointment_revenue' => $txAppointmentRevenue,
                'transplant_appointment_count' => $txAppointmentCount,
                'transplant_service_revenue' => $txServiceRevenue,
                'transplant_service_count' => $txServiceCount,
                'lab_revenue' => $labRevenue,
                'lab_count' => $labCount,
                'surgery_revenue' => $surgeryRevenue,
                'surgery_count' => $surgeryCount,
                'radiology_revenue' => $radiologyRevenue,
                'radiology_count' => $radiologyCount,
                'admission_revenue' => $admissionRevenue,
                'admission_count' => $admissionCount,
                'emergency_revenue' => $emergencyRevenue,
                'emergency_count' => $emergencyCount,
                'pharmacy_revenue' => $pharmacyRevenue,
                'pharmacy_count' => $pharmacyCount,
                'pharmacy_profit' => $pharmacyProfit,
                'total_revenue' => $patientRevenue + $txAppointmentRevenue + $txServiceRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue + $emergencyRevenue + $pharmacyRevenue,
            ];
        }

        // If specific month selected, get daily breakdown
        $dailyData = [];
        if ($month) {
            $startDate = Carbon::create($year, $month, 1)->startOfMonth();
            $endDate = Carbon::create($year, $month, 1)->endOfMonth();
            $daysInMonth = $endDate->day;

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $date = Carbon::create($year, $month, $d);

                // Patient revenue from appointments
                $patientRevenue = Appointment::whereDate('appointment_date', $date)
                    ->where(function($query) {
                        $query->whereIn('payment_status', ['Paid', 'Partial'])
                              ->orWhere('amount_paid', '>', 0);
                    })
                    ->sum(\DB::raw('COALESCE(amount_paid, consultation_fee, 0)'));

                $patientCount = Appointment::whereDate('appointment_date', $date)
                    ->where(function($query) {
                        $query->whereIn('payment_status', ['Paid', 'Partial'])
                              ->orWhere('amount_paid', '>', 0);
                    })
                    ->count();

                // Transplant appointment revenue
                $txAppointmentRevenue = TransplantAppointment::whereDate('appointment_date', $date)
                    ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                    ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                    ->where(function($query) {
                        $query->whereIn('payment_status', ['Paid', 'Partial'])
                              ->orWhere('amount_paid', '>', 0);
                    })
                    ->sum(\DB::raw('COALESCE(amount_paid, consultation_fee, 0)'));

                $txAppointmentCount = TransplantAppointment::whereDate('appointment_date', $date)
                    ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                    ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                    ->where(function($query) {
                        $query->whereIn('payment_status', ['Paid', 'Partial'])
                              ->orWhere('amount_paid', '>', 0);
                    })
                    ->count();

                // Transplant service record revenue
                $txServiceRevenue = TransplantServiceRecord::whereDate('created_at', $date)
                    ->whereNotIn('payment_status', ['Cancelled'])
                    ->where('amount_paid', '>', 0)
                    ->sum('amount_paid');

                $txServiceCount = TransplantServiceRecord::whereDate('created_at', $date)
                    ->whereNotIn('payment_status', ['Cancelled'])
                    ->where('amount_paid', '>', 0)
                    ->count();

                // Lab revenue
                $labRevenue = LabRequest::where('paid_amount', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('paid_at', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('paid_at')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->sum('paid_amount');

                $labCount = LabRequest::where('paid_amount', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('paid_at', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('paid_at')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->count();

                // Surgery revenue - use payment_status IN ('paid', 'partially_paid')
                $surgeryRevenue = Surgery::whereIn('payment_status', ['paid', 'partially_paid'])
                    ->where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->sum('amount_paid');

                $surgeryCount = Surgery::whereIn('payment_status', ['paid', 'partially_paid'])
                    ->where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->count();

                // Radiology revenue
                $radiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->sum('amount_paid');

                $radiologyCount = RadiologyRequest::where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('created_at', $date);
                              });
                    })
                    ->count();

                // Admission revenue
                $admissionRevenue = Admission::where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('admission_date', $date);
                              });
                    })
                    ->sum('amount_paid');

                $admissionCount = Admission::where('amount_paid', '>', 0)
                    ->where(function($query) use ($date) {
                        $query->whereDate('payment_date', $date)
                              ->orWhere(function($q) use ($date) {
                                  $q->whereNull('payment_date')
                                    ->whereDate('admission_date', $date);
                              });
                    })
                    ->count();

                // Emergency billing revenue
                $dayStart = $date->copy()->startOfDay();
                $dayEnd = $date->copy()->endOfDay();
                $emergencyRevenueQuery = EmergencyBilling::query()->paidInDateRange($dayStart, $dayEnd);
                $emergencyRevenue = EmergencyBilling::sumRecognizedRevenue($emergencyRevenueQuery);
                $emergencyCount = (clone $emergencyRevenueQuery)->count();

                $dayStart = $date->copy()->startOfDay();
                $dayEnd = $date->copy()->endOfDay();
                $pharmacyDayAgg = $this->calculatePharmacyRevenueForMonth($dayStart, $dayEnd);
                $pharmacyRevenue = $pharmacyDayAgg['revenue'];
                $pharmacyCount = $pharmacyDayAgg['count'];
                $pharmacyProfit = $pharmacyDayAgg['profit'];

                $mjDay = $this->getManualJournalBreakdownAdds($dayStart, $dayEnd);
                $patientRevenue += $mjDay['patient_revenue'];
                $patientCount += $mjDay['patient_count'];
                $txAppointmentRevenue += $mjDay['transplant_appointment_revenue'];
                $txAppointmentCount += $mjDay['transplant_appointment_count'];
                $txServiceRevenue += $mjDay['transplant_service_revenue'];
                $txServiceCount += $mjDay['transplant_service_count'];
                $labRevenue += $mjDay['lab_revenue'];
                $labCount += $mjDay['lab_count'];
                $surgeryRevenue += $mjDay['surgery_revenue'];
                $surgeryCount += $mjDay['surgery_count'];
                $radiologyRevenue += $mjDay['radiology_revenue'];
                $radiologyCount += $mjDay['radiology_count'];
                $admissionRevenue += $mjDay['admission_revenue'];
                $admissionCount += $mjDay['admission_count'];
                $emergencyRevenue += $mjDay['emergency_revenue'];
                $emergencyCount += $mjDay['emergency_count'];
                $pharmacyRevenue += $mjDay['pharmacy_revenue'];
                $pharmacyCount += $mjDay['pharmacy_count'];

                $dailyData[] = [
                    'date' => $date->format('Y-m-d'),
                    'day' => $d,
                    'day_name' => $date->format('l'),
                    'patient_revenue' => $patientRevenue,
                    'patient_count' => $patientCount,
                    'transplant_appointment_revenue' => $txAppointmentRevenue,
                    'transplant_appointment_count' => $txAppointmentCount,
                    'transplant_service_revenue' => $txServiceRevenue,
                    'transplant_service_count' => $txServiceCount,
                    'lab_revenue' => $labRevenue,
                    'lab_count' => $labCount,
                    'surgery_revenue' => $surgeryRevenue,
                    'surgery_count' => $surgeryCount,
                    'radiology_revenue' => $radiologyRevenue,
                    'radiology_count' => $radiologyCount,
                    'admission_revenue' => $admissionRevenue,
                    'admission_count' => $admissionCount,
                    'emergency_revenue' => $emergencyRevenue,
                    'emergency_count' => $emergencyCount,
                    'pharmacy_revenue' => $pharmacyRevenue,
                    'pharmacy_count' => $pharmacyCount,
                    'pharmacy_profit' => $pharmacyProfit,
                    'total_revenue' => $patientRevenue + $txAppointmentRevenue + $txServiceRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue + $emergencyRevenue + $pharmacyRevenue,
                ];
            }
        }

        // Calculate totals
        $yearlyPatientRevenue = array_sum(array_column($monthlyData, 'patient_revenue'));
        $yearlyTxAppointmentRevenue = array_sum(array_column($monthlyData, 'transplant_appointment_revenue'));
        $yearlyTxServiceRevenue = array_sum(array_column($monthlyData, 'transplant_service_revenue'));
        $yearlyLabRevenue = array_sum(array_column($monthlyData, 'lab_revenue'));
        $yearlySurgeryRevenue = array_sum(array_column($monthlyData, 'surgery_revenue'));
        $yearlyRadiologyRevenue = array_sum(array_column($monthlyData, 'radiology_revenue'));
        $yearlyAdmissionRevenue = array_sum(array_column($monthlyData, 'admission_revenue'));
        $yearlyEmergencyRevenue = array_sum(array_column($monthlyData, 'emergency_revenue'));
        $yearlyPharmacyRevenue = array_sum(array_column($monthlyData, 'pharmacy_revenue'));
        $yearlyPharmacyProfit = array_sum(array_column($monthlyData, 'pharmacy_profit'));
        $yearlyTotal = $yearlyPatientRevenue + $yearlyTxAppointmentRevenue + $yearlyTxServiceRevenue + $yearlyLabRevenue + $yearlySurgeryRevenue + $yearlyRadiologyRevenue + $yearlyAdmissionRevenue + $yearlyEmergencyRevenue + $yearlyPharmacyRevenue;
        $yearlyPatientCount = array_sum(array_column($monthlyData, 'patient_count'));
        $yearlyTxAppointmentCount = array_sum(array_column($monthlyData, 'transplant_appointment_count'));
        $yearlyTxServiceCount = array_sum(array_column($monthlyData, 'transplant_service_count'));
        $yearlyLabCount = array_sum(array_column($monthlyData, 'lab_count'));
        $yearlySurgeryCount = array_sum(array_column($monthlyData, 'surgery_count'));
        $yearlyRadiologyCount = array_sum(array_column($monthlyData, 'radiology_count'));
        $yearlyAdmissionCount = array_sum(array_column($monthlyData, 'admission_count'));
        $yearlyEmergencyCount = array_sum(array_column($monthlyData, 'emergency_count'));
        $yearlyPharmacyCount = array_sum(array_column($monthlyData, 'pharmacy_count'));

        $pdf = PDF::loadView('reports.monthly-breakdown-pdf', compact(
            'monthlyData',
            'dailyData',
            'year',
            'month',
            'serviceFilter',
            'yearlyPatientRevenue',
            'yearlyTxAppointmentRevenue',
            'yearlyTxServiceRevenue',
            'yearlyLabRevenue',
            'yearlySurgeryRevenue',
            'yearlyRadiologyRevenue',
            'yearlyAdmissionRevenue',
            'yearlyEmergencyRevenue',
            'yearlyPharmacyRevenue',
            'yearlyPharmacyProfit',
            'yearlyTotal',
            'yearlyPatientCount',
            'yearlyTxAppointmentCount',
            'yearlyTxServiceCount',
            'yearlyLabCount',
            'yearlySurgeryCount',
            'yearlyRadiologyCount',
            'yearlyAdmissionCount',
            'yearlyEmergencyCount',
            'yearlyPharmacyCount'
        ))->setPaper('a4', 'landscape');

        $filename = 'monthly-revenue-breakdown-' . $year . ($month ? '-' . str_pad($month, 2, '0', STR_PAD_LEFT) : '') . '.pdf';
        return $pdf->stream($filename);
    }
}

