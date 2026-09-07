<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\LabTest;
use App\Models\Surgery;
use App\Models\Admission;
use App\Models\Ward;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Models\RadiologyResult;
use App\Models\EmergencyBilling;
use App\Models\TransplantAppointment;
use App\Models\TransplantServiceRecord;
use App\Services\DoctorProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // BLOCK Guard/Security/Watchman users - they cannot access dashboard
        $role = strtolower(trim($user->role ?? ''));
        if (in_array($role, ['guard', 'security', 'watchman'], true)) {
            return redirect()->route('guard.restricted');
        }
        
        // Redirect transplant_hear_doctor to their own dashboard
        if ($user->role === 'transplant_hear_doctor') {
            return redirect()->route('transplant-doctor.dashboard');
        }
        
        // Admin Dashboard
        if ($user->role === 'Admin') {
            $todayPatients = Patient::whereDate('created_at', today())->count();
            $totalPatients = Patient::count();
            $totalDoctors = Doctor::count();
            $todayAppointments = Appointment::whereDate('appointment_date', today())->count();
            $pendingPrescriptions = Prescription::where('status', 'Pending')->count();
            $lowStockMedicines = Medicine::where('stock_quantity', '<', 10)->count();
            
            $recentAppointments = Appointment::with(['patient', 'doctor', 'department'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            
            $monthlyRevenue = Invoice::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->where('status', 'Paid')
                ->sum('final_amount');
            
            // Lab Request Statistics
            $totalLabRequests = LabRequest::count();
            $completedLabRequests = LabRequest::where('status', 'Completed')->count();
            $pendingLabPayments = LabRequest::where('status', 'Pending Payment')->count();
            $processingLabRequests = LabRequest::where('status', LabRequest::STATUS_IN_PROGRESS)->count();
            
            // Lab Revenue Statistics (using paid_amount and paid_at)
            $totalLabRevenue = LabRequest::where('payment_status', 'Paid')->sum('paid_amount');
            $monthlyLabRevenue = LabRequest::where('payment_status', 'Paid')
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('paid_amount');
            $todayLabRevenue = LabRequest::where('payment_status', 'Paid')
                ->whereDate('paid_at', today())
                ->sum('paid_amount');
            
            // Radiology Statistics
            $totalRadiologyRequests = RadiologyRequest::count();
            $completedRadiologyRequests = RadiologyRequest::where('status', 'Completed')->count();
            $pendingRadiologyPayments = RadiologyRequest::whereIn('payment_status', ['Unpaid', 'Pending Payment'])->count();
            $processingRadiologyRequests = RadiologyRequest::whereIn('status', ['Scheduled', 'In Progress'])->count();
            $totalRadiologyResults = RadiologyResult::count();
            $finalRadiologyResults = RadiologyResult::where('report_status', 'Final')->count();
            
            // Radiology Revenue Statistics
            $totalRadiologyRevenue = RadiologyRequest::where('payment_status', 'Paid')->sum('amount_paid');
            $monthlyRadiologyRevenue = RadiologyRequest::where('payment_status', 'Paid')
                ->whereMonth('payment_date', now()->month)
                ->whereYear('payment_date', now()->year)
                ->sum('amount_paid');
            $todayRadiologyRevenue = RadiologyRequest::where('payment_status', 'Paid')
                ->whereDate('payment_date', today())
                ->sum('amount_paid');
            
            // Monthly Breakdown for Radiology (Last 12 months)
            $radiologyMonthlyBreakdown = [];
            for ($i = 11; $i >= 0; $i--) {
                $monthStart = now()->subMonths($i)->startOfMonth();
                $monthEnd = now()->subMonths($i)->endOfMonth();
                $monthName = $monthStart->format('M Y');
                
                $monthRequests = RadiologyRequest::whereBetween('requested_at', [$monthStart, $monthEnd])->count();
                $monthResults = RadiologyResult::whereBetween('reported_at', [$monthStart, $monthEnd])->count();
                $monthRevenue = RadiologyRequest::where('payment_status', 'Paid')
                    ->whereBetween('payment_date', [$monthStart, $monthEnd])
                    ->sum('amount_paid');
                
                $radiologyMonthlyBreakdown[] = [
                    'month' => $monthName,
                    'requests' => $monthRequests,
                    'results' => $monthResults,
                    'revenue' => $monthRevenue,
                ];
            }
            
            return view('admin.dashboard', compact(
                'todayPatients',
                'totalPatients',
                'totalDoctors',
                'todayAppointments',
                'pendingPrescriptions',
                'lowStockMedicines',
                'recentAppointments',
                'monthlyRevenue',
                'totalLabRequests',
                'completedLabRequests',
                'pendingLabPayments',
                'processingLabRequests',
                'totalLabRevenue',
                'monthlyLabRevenue',
                'todayLabRevenue',
                'totalRadiologyRequests',
                'completedRadiologyRequests',
                'pendingRadiologyPayments',
                'processingRadiologyRequests',
                'totalRadiologyResults',
                'finalRadiologyResults',
                'totalRadiologyRevenue',
                'monthlyRadiologyRevenue',
                'todayRadiologyRevenue',
                'radiologyMonthlyBreakdown'
            ));
        }
        
        // Doctor Dashboard
        if ($user->role === 'Doctor') {
            $doctor = $user->doctor;

            if (!$doctor) {
                $doctor = app(DoctorProfileService::class)->ensureDoctorProfile($user, [
                    'specialization' => 'General',
                ]);
            }
            
            // Today's appointments count
            $todayAppointments = Appointment::where('doctor_id', $doctor->id)
                ->whereDate('appointment_date', today())
                ->count();
            
            // Pending appointments
            $pendingAppointments = Appointment::where('doctor_id', $doctor->id)
                ->where('status', 'Scheduled')
                ->count();
            
            // Today's appointment list
            $todayAppointmentsList = Appointment::where('doctor_id', $doctor->id)
                ->whereDate('appointment_date', today())
                ->with(['patient', 'department'])
                ->orderBy('appointment_date', 'asc')
                ->get();
            
            // My prescriptions
            $myPrescriptions = Prescription::where('doctor_id', $doctor->id)
                ->with(['patient', 'appointment', 'medicines'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            
            // My admissions
            $myAdmissions = Admission::where('doctor_id', $doctor->id)
                ->with(['patient', 'ward'])
                ->orderBy('admission_date', 'desc')
                ->limit(10)
                ->get();
            
            // My lab tests
            $myLabTests = LabTest::where('doctor_id', $doctor->id)
                ->with(['patient', 'appointment', 'technicianUser'])
                ->orderBy('requested_at', 'desc')
                ->limit(10)
                ->get();

            // Returned / Completed lab results (NEW SYSTEM)
            $returnedLabTests = LabRequest::where('doctor_id', $doctor->id)
                ->where('status', 'Completed')
                ->with(['patient', 'doctor', 'labResults.labTest', 'labResults.technician'])
                ->orderBy('completed_at', 'desc')
                ->limit(10)
                ->get();
            
            // Lab Request Statistics
            $labRequestStats = [
                'pending' => LabRequest::where('doctor_id', $doctor->id)
                    ->where('payment_status', 'Pending')->count(),
                'paid' => LabRequest::where('doctor_id', $doctor->id)
                    ->where('payment_status', 'Paid')->count(),
                'completed' => LabRequest::where('doctor_id', $doctor->id)
                    ->where('payment_status', 'Completed')->count(),
                'total_month' => LabRequest::where('doctor_id', $doctor->id)
                    ->whereMonth('requested_at', now()->month)->count(),
            ];
            
            // My surgeries
            $mySurgeries = Surgery::where('doctor_id', $doctor->id)
                ->with(['patient', 'appointment'])
                ->orderBy('scheduled_date', 'desc')
                ->limit(10)
                ->get();
            
            return view('doctor.dashboard', compact(
                'todayAppointments',
                'pendingAppointments',
                'todayAppointmentsList',
                'myPrescriptions',
                'myAdmissions',
                'myLabTests',
                'returnedLabTests',
                'labRequestStats',
                'mySurgeries',
                'doctor'
            ));
        }
        
        // Receptionist Dashboard
        if ($user->role === 'Receptionist' || $user->role === 'receptionist') {
            // Get filters from request
            $dateRange = request()->input('date_range', 'monthly'); // daily, monthly, yearly, custom
            $selectedMonth = request()->input('month', now()->month);
            $selectedYear = request()->input('year', now()->year);
            $startDate = request()->input('start_date');
            $endDate = request()->input('end_date');
            $statusFilter = request()->input('status_filter', 'all'); // legacy filter
            $paymentTypeFilter = request()->input('payment_type', 'all'); // all, lab, surgery
            $paymentStatusFilter = request()->input('payment_status', 'all'); // all, paid, partial, unpaid
            
            // Calculate date range based on filter
            if ($dateRange === 'daily') {
                $filterStartDate = now()->startOfDay();
                $filterEndDate = now()->endOfDay();
            } elseif ($dateRange === 'monthly') {
                $filterStartDate = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
                $filterEndDate = Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth();
            } elseif ($dateRange === 'yearly') {
                $filterStartDate = Carbon::create($selectedYear, 1, 1)->startOfYear();
                $filterEndDate = Carbon::create($selectedYear, 12, 31)->endOfYear();
            } elseif ($dateRange === 'custom' && $startDate && $endDate) {
                $filterStartDate = Carbon::parse($startDate)->startOfDay();
                $filterEndDate = Carbon::parse($endDate)->endOfDay();
            } else {
                // Default to current month
                $filterStartDate = now()->startOfMonth();
                $filterEndDate = now()->endOfMonth();
            }
            
            $todayPatients = Patient::whereDate('created_at', today())->count();
            $todayAppointments = Appointment::whereDate('appointment_date', today())->count();
            $pendingAppointments = Appointment::where('status', 'Scheduled')
                ->with(['patient', 'doctor', 'department'])
                ->orderBy('appointment_date', 'asc')
                ->limit(10)
                ->get();
            
            // Patient Income (Appointments consultation fees) - Only include paid appointments
            $appointmentQuery = Appointment::whereBetween('appointment_date', [$filterStartDate, $filterEndDate])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0);
            $monthlyPatientRevenue = (clone $appointmentQuery)->sum('amount_paid');
            $monthlyPatientCount = (clone $appointmentQuery)->count();
            
            // Lab Income - Include all payments (Paid and Partial)
            $labQuery = LabRequest::where('paid_amount', '>', 0)
                ->whereBetween('paid_at', [$filterStartDate, $filterEndDate]);
            $monthlyLabRevenue = $labQuery->sum('paid_amount');
            $monthlyLabCount = $labQuery->count();
            
            // Surgery Income - Include all payments (paid and partially_paid)
            $surgeryQuery = Surgery::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$filterStartDate, $filterEndDate]);
            $monthlySurgeryRevenue = $surgeryQuery->sum('amount_paid');
            $monthlySurgeryCount = $surgeryQuery->count();
            
            // Radiology Income - Include all payments (Paid and Partial)
            $radiologyQuery = RadiologyRequest::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$filterStartDate, $filterEndDate]);
            $monthlyRadiologyRevenue = $radiologyQuery->sum('amount_paid');
            $monthlyRadiologyCount = $radiologyQuery->count();
            
            // Admission Income - From admissions table directly
            $admissionQuery = Admission::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$filterStartDate, $filterEndDate]);
            $monthlyAdmissionRevenue = $admissionQuery->sum('amount_paid');
            $monthlyAdmissionCount = $admissionQuery->count();
            
            // Emergency Billing Income (net collected after discount)
            $emergencyQuery = EmergencyBilling::query()->paidInDateRange($filterStartDate, $filterEndDate);
            $monthlyEmergencyRevenue = EmergencyBilling::sumRecognizedRevenue($emergencyQuery);
            $monthlyEmergencyCount = (clone $emergencyQuery)->count();
            
            // Total Revenue (Lab + Patient + Surgery + Radiology + Admission + Emergency)
            $monthlyTotalRevenue = $monthlyPatientRevenue + $monthlyLabRevenue + $monthlySurgeryRevenue + $monthlyRadiologyRevenue + $monthlyAdmissionRevenue + $monthlyEmergencyRevenue;
            
            // Daily, Monthly, Yearly Statistics
            $todayStart = now()->startOfDay();
            $todayEnd = now()->endOfDay();
            $currentMonthStart = now()->startOfMonth();
            $currentMonthEnd = now()->endOfMonth();
            $currentYearStart = now()->startOfYear();
            $currentYearEnd = now()->endOfYear();
            
            // Daily Revenue - Count actual amount paid for appointments paid today
            // Use payment_date if available, otherwise fallback to updated_at for appointments with amount_paid > 0
            $dailyPatientRevenue = Appointment::where('amount_paid', '>', 0)
                ->where(function($q) use ($todayStart, $todayEnd) {
                    $q->whereBetween('payment_date', [$todayStart, $todayEnd])
                      ->orWhere(function($subQ) use ($todayStart, $todayEnd) {
                          // Fallback: if payment_date is null, use updated_at for paid appointments
                          $subQ->whereNull('payment_date')
                               ->whereIn('payment_status', ['Paid', 'Partial'])
                               ->whereBetween('updated_at', [$todayStart, $todayEnd]);
                      });
                })
                ->sum('amount_paid');

            // Daily Transplant Appointment Revenue (amount paid today)
            $dailyTransplantAppointmentRevenue = TransplantAppointment::where('amount_paid', '>', 0)
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereNotIn('payment_status', ['Free', 'Cancelled'])
                ->where(function($q) use ($todayStart, $todayEnd) {
                    $q->whereBetween('payment_date', [$todayStart, $todayEnd])
                      ->orWhere(function($subQ) use ($todayStart, $todayEnd) {
                          // Fallback: if payment_date is null, use updated_at for paid/partial transplant appointments
                          $subQ->whereNull('payment_date')
                               ->whereIn('payment_status', ['Paid', 'Partial'])
                               ->whereBetween('updated_at', [$todayStart, $todayEnd]);
                      });
                })
                ->sum('amount_paid');

            // Daily Transplant Services Revenue (amount paid today)
            $dailyTransplantServiceRevenue = TransplantServiceRecord::where('amount_paid', '>', 0)
                ->whereNotIn('payment_status', ['Cancelled'])
                ->whereBetween('payment_date', [$todayStart, $todayEnd])
                ->sum('amount_paid');
            $dailyLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$todayStart, $todayEnd])->sum('paid_amount');
            $dailySurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$todayStart, $todayEnd])->sum('amount_paid');
            $dailyRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$todayStart, $todayEnd])->sum('amount_paid');
            $dailyAdmissionRevenue = Admission::where('amount_paid', '>', 0)->whereBetween('payment_date', [$todayStart, $todayEnd])->sum('amount_paid');
            $dailyEmergencyRevenue = EmergencyBilling::sumRecognizedRevenue(
                EmergencyBilling::query()->paidInDateRange($todayStart, $todayEnd)
            );
            $dailyTotalRevenue = $dailyPatientRevenue + $dailyTransplantAppointmentRevenue + $dailyTransplantServiceRevenue + $dailyLabRevenue + $dailySurgeryRevenue + $dailyRadiologyRevenue + $dailyAdmissionRevenue + $dailyEmergencyRevenue;
            
            // Monthly Revenue (Current Month) - Count actual amount collected (supports partial payments)
            $monthlyPatientRevenueCurrent = Appointment::whereBetween('appointment_date', [$currentMonthStart, $currentMonthEnd])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            // Monthly Transplant Appointment Revenue (amount collected)
            $monthlyTransplantAppointmentRevenueCurrent = TransplantAppointment::whereBetween('appointment_date', [$currentMonthStart, $currentMonthEnd])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            // Monthly Transplant Services Revenue (amount collected)
            $monthlyTransplantServiceRevenueCurrent = TransplantServiceRecord::whereBetween('created_at', [$currentMonthStart, $currentMonthEnd])
                ->whereNotIn('payment_status', ['Cancelled'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');
            $monthlyLabRevenueCurrent = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$currentMonthStart, $currentMonthEnd])->sum('paid_amount');
            $monthlySurgeryRevenueCurrent = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount_paid');
            $monthlyRadiologyRevenueCurrent = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount_paid');
            $monthlyAdmissionRevenueCurrent = Admission::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount_paid');
            $monthlyEmergencyRevenueCurrent = EmergencyBilling::sumRecognizedRevenue(
                EmergencyBilling::query()->paidInDateRange($currentMonthStart, $currentMonthEnd)
            );
            $monthlyTotalRevenueCurrent = $monthlyPatientRevenueCurrent + $monthlyTransplantAppointmentRevenueCurrent + $monthlyTransplantServiceRevenueCurrent + $monthlyLabRevenueCurrent + $monthlySurgeryRevenueCurrent + $monthlyRadiologyRevenueCurrent + $monthlyAdmissionRevenueCurrent + $monthlyEmergencyRevenueCurrent;
            // When user filters by month, align Monthly Revenue card with selected period
            $displayMonthlyEmergencyRevenue = in_array($dateRange, ['monthly', 'custom'], true)
                ? $monthlyEmergencyRevenue
                : $monthlyEmergencyRevenueCurrent;
            $displayMonthlyTotalRevenue = in_array($dateRange, ['monthly', 'custom'], true)
                ? $monthlyTotalRevenue
                : $monthlyTotalRevenueCurrent;
            
            // Yearly Revenue (Current Year) - Count actual amount collected (supports partial payments)
            $yearlyPatientRevenue = Appointment::whereBetween('appointment_date', [$currentYearStart, $currentYearEnd])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            // Yearly Transplant Appointment Revenue (amount collected)
            $yearlyTransplantAppointmentRevenue = TransplantAppointment::whereBetween('appointment_date', [$currentYearStart, $currentYearEnd])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');

            // Yearly Transplant Services Revenue (amount collected)
            $yearlyTransplantServiceRevenue = TransplantServiceRecord::whereBetween('created_at', [$currentYearStart, $currentYearEnd])
                ->whereNotIn('payment_status', ['Cancelled'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');
            $yearlyLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$currentYearStart, $currentYearEnd])->sum('paid_amount');
            $yearlySurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount_paid');
            $yearlyRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount_paid');
            $yearlyAdmissionRevenue = Admission::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount_paid');
            $yearlyEmergencyRevenue = EmergencyBilling::sumRecognizedRevenue(
                EmergencyBilling::query()->paidInDateRange($currentYearStart, $currentYearEnd)
            );
            $yearlyTotalRevenue = $yearlyPatientRevenue + $yearlyTransplantAppointmentRevenue + $yearlyTransplantServiceRevenue + $yearlyLabRevenue + $yearlySurgeryRevenue + $yearlyRadiologyRevenue + $yearlyAdmissionRevenue + $yearlyEmergencyRevenue;
            
            // Monthly Breakdown (Last 12 months)
            $monthlyBreakdown = [];
            for ($i = 11; $i >= 0; $i--) {
                $monthStart = now()->subMonths($i)->startOfMonth();
                $monthEnd = now()->subMonths($i)->endOfMonth();
                $monthName = $monthStart->format('M Y');
                
                $monthPatientRevenue = Appointment::whereBetween('appointment_date', [$monthStart, $monthEnd])
                    ->whereIn('payment_status', ['Paid', 'Partial'])
                    ->where('amount_paid', '>', 0)
                    ->sum('amount_paid');
                $monthTransplantAppointmentRevenue = TransplantAppointment::whereBetween('appointment_date', [$monthStart, $monthEnd])
                    ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                    ->whereNotIn('payment_status', ['Cancelled', 'Free'])
                    ->where('amount_paid', '>', 0)
                    ->sum('amount_paid');
                $monthTransplantServiceRevenue = TransplantServiceRecord::whereBetween('created_at', [$monthStart, $monthEnd])
                    ->whereNotIn('payment_status', ['Cancelled'])
                    ->where('amount_paid', '>', 0)
                    ->sum('amount_paid');
                $monthLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$monthStart, $monthEnd])->sum('paid_amount');
                $monthSurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount_paid');
                $monthRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount_paid');
                $monthAdmissionRevenue = Admission::where('amount_paid', '>', 0)->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount_paid');
                $monthEmergencyRevenue = EmergencyBilling::sumRecognizedRevenue(
                    EmergencyBilling::query()->paidInDateRange($monthStart, $monthEnd)
                );
                $monthTotal = $monthPatientRevenue + $monthTransplantAppointmentRevenue + $monthTransplantServiceRevenue + $monthLabRevenue + $monthSurgeryRevenue + $monthRadiologyRevenue + $monthAdmissionRevenue + $monthEmergencyRevenue;
                
                $monthlyBreakdown[] = [
                    'month' => $monthName,
                    'patient_revenue' => $monthPatientRevenue,
                    'transplant_appointment_revenue' => $monthTransplantAppointmentRevenue,
                    'transplant_service_revenue' => $monthTransplantServiceRevenue,
                    'lab_revenue' => $monthLabRevenue,
                    'surgery_revenue' => $monthSurgeryRevenue,
                    'radiology_revenue' => $monthRadiologyRevenue,
                    'admission_revenue' => $monthAdmissionRevenue,
                    'emergency_revenue' => $monthEmergencyRevenue,
                    'total_revenue' => $monthTotal,
                ];
            }
            
            // Transaction details for selected month
            $selectedMonthStart = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
            $selectedMonthEnd = Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth();
            
            // Appointment Transactions - Show Paid/Partial/Free appointments (not Unpaid)
            $accountingLinkWith = ['serviceAccountingLinks.accountingTransaction'];

            $appointmentTransactions = Appointment::with(array_merge(['patient', 'doctor', 'department'], $accountingLinkWith))
                ->whereBetween('appointment_date', [$selectedMonthStart, $selectedMonthEnd])
                ->whereIn('payment_status', ['Paid', 'Partial', 'Free'])
                ->where('consultation_fee', '>', 0)
                ->orderBy('appointment_date', 'desc')
                ->get();
            
            // Lab Request Payment Transactions
            $labTransactions = LabRequest::with(array_merge(['patient', 'doctor'], $accountingLinkWith))
                ->where('paid_amount', '>', 0)
                ->whereBetween('paid_at', [$selectedMonthStart, $selectedMonthEnd])
                ->orderBy('paid_at', 'desc')
                ->get();
            
            // Surgery Payment Transactions
            $surgeryTransactions = Surgery::with(array_merge(['patient', 'doctor'], $accountingLinkWith))
                ->where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$selectedMonthStart, $selectedMonthEnd])
                ->orderBy('payment_date', 'desc')
                ->get();
            
            // Radiology Payment Transactions
            $radiologyTransactions = RadiologyRequest::with(array_merge(['patient', 'doctor'], $accountingLinkWith))
                ->where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$selectedMonthStart, $selectedMonthEnd])
                ->orderBy('payment_date', 'desc')
                ->get();
            
            // Admission Payment Transactions
            $admissionTransactions = Admission::with(array_merge(['patient', 'doctor', 'ward'], $accountingLinkWith))
                ->where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$selectedMonthStart, $selectedMonthEnd])
                ->orderBy('payment_date', 'desc')
                ->get();
            
            // Emergency Billing Payment Transactions
            $emergencyTransactions = EmergencyBilling::with(['patient', 'collectedBy'])
                ->paidInDateRange($selectedMonthStart, $selectedMonthEnd)
                ->orderByRaw('COALESCE(payment_date, created_at) DESC')
                ->get();
            
            // Calculate totals for selected month - Use actual amount collected
            $selectedMonthPatientRevenue = $appointmentTransactions->sum('amount_paid');

            // Transplant appointment transactions (for selected month)
            $transplantAppointmentTransactions = TransplantAppointment::with(array_merge(['patient', 'transplantDoctor'], $accountingLinkWith))
                ->whereBetween('appointment_date', [$selectedMonthStart, $selectedMonthEnd])
                ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
                ->whereNotIn('payment_status', ['Cancelled'])
                ->where('consultation_fee', '>', 0)
                ->orderBy('appointment_date', 'desc')
                ->get();

            // Transplant service record transactions (for selected month)
            $transplantServiceTransactions = TransplantServiceRecord::with(['patient', 'transplantDoctor'])
                ->whereBetween('created_at', [$selectedMonthStart, $selectedMonthEnd])
                ->whereNotIn('payment_status', ['Cancelled'])
                ->where('total_amount', '>', 0)
                ->orderBy('created_at', 'desc')
                ->get();

            $selectedMonthTransplantAppointmentRevenue = $transplantAppointmentTransactions->sum('amount_paid');

            $selectedMonthTransplantServiceRevenue = $transplantServiceTransactions->sum('amount_paid');
            $selectedMonthLabRevenue = $labTransactions->sum('paid_amount');
            $selectedMonthSurgeryRevenue = $surgeryTransactions->sum('amount_paid');
            $selectedMonthRadiologyRevenue = $radiologyTransactions->sum('amount_paid');
            $selectedMonthAdmissionRevenue = $admissionTransactions->sum('amount_paid');
            $selectedMonthEmergencyRevenue = $emergencyTransactions->sum(fn ($billing) => $billing->recognized_revenue);
            $selectedMonthTotalRevenue = $selectedMonthPatientRevenue + $selectedMonthTransplantAppointmentRevenue + $selectedMonthTransplantServiceRevenue + $selectedMonthLabRevenue + $selectedMonthSurgeryRevenue + $selectedMonthRadiologyRevenue + $selectedMonthAdmissionRevenue + $selectedMonthEmergencyRevenue;
            
            // Previous period comparison
            $prevStartDate = $filterStartDate->copy()->subMonth();
            $prevEndDate = $filterEndDate->copy()->subMonth();
            
            $prevPatientRevenue = Appointment::whereBetween('appointment_date', [$prevStartDate, $prevEndDate])
                ->whereIn('payment_status', ['Paid', 'Partial'])
                ->where('amount_paid', '>', 0)
                ->sum('amount_paid');
            $prevLabRevenue = LabRequest::where('payment_status', 'Paid')
                ->whereBetween('paid_at', [$prevStartDate, $prevEndDate])
                ->sum('paid_amount');
            $prevSurgeryRevenue = Surgery::where('status', 'completed')
                ->where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$prevStartDate, $prevEndDate])
                ->sum('amount_paid');
            $prevRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$prevStartDate, $prevEndDate])
                ->sum('amount_paid');
            $prevAdmissionRevenue = Admission::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$prevStartDate, $prevEndDate])
                ->sum('amount_paid');
            $prevEmergencyRevenue = EmergencyBilling::sumRecognizedRevenue(
                EmergencyBilling::query()->paidInDateRange($prevStartDate, $prevEndDate)
            );
            
            $prevMonthTotal = $prevPatientRevenue + $prevLabRevenue + $prevSurgeryRevenue + $prevRadiologyRevenue + $prevAdmissionRevenue + $prevEmergencyRevenue;
            
            // Calculate growth percentage
            $revenueGrowth = 0;
            if ($prevMonthTotal > 0) {
                $revenueGrowth = round((($monthlyTotalRevenue - $prevMonthTotal) / $prevMonthTotal) * 100, 1);
            }
            
            // Lab Payment Statistics for Receptionist
            $pendingLabPayments = LabRequest::where('status', 'Pending Payment')->count();
            $todayLabRevenue = LabRequest::where('payment_status', 'Paid')
                ->whereDate('paid_at', today())
                ->sum('paid_amount');
            
            // Today's surgery revenue
            $todaySurgeryRevenue = Surgery::where('status', 'completed')
                ->where('amount_paid', '>', 0)
                ->whereDate('payment_date', today())
                ->sum('amount_paid');
            
            // Pending surgery payments
            $pendingSurgeryPayments = Surgery::where('status', 'awaiting_payment')->count();

            $labPaymentStatusMap = [
                'paid' => ['Paid'],
                'partial' => ['Partial'],
                'unpaid' => ['Unpaid', 'Pending Payment'],
            ];

            $surgeryPaymentStatusMap = [
                'paid' => ['paid'],
                'partial' => ['partially_paid'],
                'unpaid' => ['pending'],
            ];

            $labRequestsForReceptionist = collect();
            if (in_array($paymentTypeFilter, ['all', 'lab'], true)) {
                $query = LabRequest::with(['patient', 'doctor']);
                
                // Filter by payment status - we need to calculate it based on amounts
                if ($paymentStatusFilter !== 'all') {
                    if ($paymentStatusFilter === 'paid') {
                        // Fully paid: paid_amount >= (total_amount - discount)
                        $query->whereRaw('paid_amount >= (total_amount - COALESCE(discount, 0)) - 0.01')
                              ->where('paid_amount', '>', 0);
                    } elseif ($paymentStatusFilter === 'partial') {
                        // Partially paid: paid_amount > 0 AND paid_amount < (total_amount - discount)
                        $query->where('paid_amount', '>', 0)
                              ->whereRaw('paid_amount < (total_amount - COALESCE(discount, 0)) - 0.01');
                    } elseif ($paymentStatusFilter === 'unpaid') {
                        // Unpaid: paid_amount is 0 or null
                        $query->where(function($q) {
                            $q->whereNull('paid_amount')
                              ->orWhere('paid_amount', '<=', 0);
                        });
                    }
                }
                
                $labRequestsForReceptionist = $query->orderByDesc('requested_at')
                    ->limit(50)
                    ->get();
            }

            $surgeryPaymentsForReceptionist = collect();
            if (in_array($paymentTypeFilter, ['all', 'surgery'], true)) {
                $query = Surgery::with(['patient', 'doctor']);
                
                // Filter by payment status - we need to calculate it based on amounts
                if ($paymentStatusFilter !== 'all') {
                    if ($paymentStatusFilter === 'paid') {
                        // Fully paid: amount_paid >= (surgery_cost - discount)
                        $query->whereRaw('amount_paid >= ((COALESCE(surgery_cost, 0)) - COALESCE(discount, 0)) - 0.01')
                              ->where('amount_paid', '>', 0);
                    } elseif ($paymentStatusFilter === 'partial') {
                        // Partially paid: amount_paid > 0 AND amount_paid < (surgery_cost - discount)
                        $query->where('amount_paid', '>', 0)
                              ->whereRaw('amount_paid < ((COALESCE(surgery_cost, 0)) - COALESCE(discount, 0)) - 0.01');
                    } elseif ($paymentStatusFilter === 'unpaid') {
                        // Unpaid: amount_paid is 0 or null
                        $query->where(function($q) {
                            $q->whereNull('amount_paid')
                              ->orWhere('amount_paid', '<=', 0);
                        });
                    }
                }
                
                $surgeryPaymentsForReceptionist = $query->orderByDesc('created_at')
                    ->limit(50)
                    ->get();
            }

            $emergencyBillingsForReceptionist = collect();
            if (in_array($paymentTypeFilter, ['all', 'emergency'], true)) {
                $query = EmergencyBilling::with(['patient', 'collectedBy', 'services']);
                
                // Filter by payment status
                if ($paymentStatusFilter !== 'all') {
                    if ($paymentStatusFilter === 'paid') {
                        $query->where('payment_status', 'Paid');
                    } elseif ($paymentStatusFilter === 'partial') {
                        $query->where('payment_status', 'Partial');
                    } elseif ($paymentStatusFilter === 'unpaid') {
                        $query->where('payment_status', 'Unpaid');
                    }
                }
                
                $emergencyBillingsForReceptionist = $query->orderByDesc('created_at')
                    ->limit(50)
                    ->get();
            }

            $appointmentPaymentsForReceptionist = collect();
            if (in_array($paymentTypeFilter, ['all', 'appointment'], true)) {
                $query = Appointment::with(['patient', 'doctor', 'department'])
                    ->where('consultation_fee', '>', 0);
                
                // Filter by payment status
                if ($paymentStatusFilter !== 'all') {
                    if ($paymentStatusFilter === 'paid') {
                        $query->where('payment_status', 'Paid');
                    } elseif ($paymentStatusFilter === 'partial') {
                        $query->where('payment_status', 'Partial');
                    } elseif ($paymentStatusFilter === 'unpaid') {
                        $query->where('payment_status', 'Unpaid');
                    }
                }
                
                $appointmentPaymentsForReceptionist = $query->orderByDesc('appointment_date')
                    ->limit(50)
                    ->get();
            }

            $radiologyPaymentsForReceptionist = collect();
            if (in_array($paymentTypeFilter, ['all', 'radiology'], true)) {
                $query = RadiologyRequest::with(['patient', 'doctor', 'radiologyTest']);
                
                // Filter by payment status
                if ($paymentStatusFilter !== 'all') {
                    if ($paymentStatusFilter === 'paid') {
                        $query->where('payment_status', 'Paid');
                    } elseif ($paymentStatusFilter === 'partial') {
                        $query->where('payment_status', 'Partial');
                    } elseif ($paymentStatusFilter === 'unpaid') {
                        $query->where('payment_status', 'Unpaid');
                    }
                }
                
                $radiologyPaymentsForReceptionist = $query->orderByDesc('payment_date')
                    ->orderByDesc('requested_at')
                    ->limit(50)
                    ->get();
            }

            $admissionPaymentsForReceptionist = collect();
            if (in_array($paymentTypeFilter, ['all', 'admission'], true)) {
                $query = Admission::with(['patient', 'doctor', 'ward'])
                    ->where('amount_paid', '>', 0);
                
                // Filter by payment status - Admission uses payment_status field
                if ($paymentStatusFilter !== 'all') {
                    if ($paymentStatusFilter === 'paid') {
                        $query->where('payment_status', 'Paid');
                    } elseif ($paymentStatusFilter === 'partial') {
                        $query->where('payment_status', 'Partial');
                    } elseif ($paymentStatusFilter === 'unpaid') {
                        $query->where('payment_status', 'Unpaid');
                    }
                }
                
                $admissionPaymentsForReceptionist = $query->orderByDesc('payment_date')
                    ->limit(50)
                    ->get();
            }
            
            return view('receptionist.dashboard', compact(
                'todayPatients',
                'todayAppointments',
                'pendingAppointments',
                'pendingLabPayments',
                'pendingSurgeryPayments',
                'todayLabRevenue',
                'todaySurgeryRevenue',
                'monthlyLabRevenue',
                'monthlyPatientRevenue',
                'monthlySurgeryRevenue',
                'monthlyRadiologyRevenue',
                'monthlyAdmissionRevenue',
                'monthlyPatientCount',
                'monthlyLabCount',
                'monthlySurgeryCount',
                'monthlyRadiologyCount',
                'monthlyAdmissionCount',
                'monthlyTotalRevenue',
                'revenueGrowth',
                'selectedMonth',
                'selectedYear',
                'dateRange',
                'startDate',
                'endDate',
                'statusFilter',
                'filterStartDate',
                'filterEndDate',
                'labRequestsForReceptionist',
                'surgeryPaymentsForReceptionist',
                'emergencyBillingsForReceptionist',
                'appointmentPaymentsForReceptionist',
                'radiologyPaymentsForReceptionist',
                'admissionPaymentsForReceptionist',
                'paymentStatusFilter',
                'paymentTypeFilter',
                'dailyPatientRevenue',
                'dailyTransplantAppointmentRevenue',
                'dailyTransplantServiceRevenue',
                'dailyLabRevenue',
                'dailySurgeryRevenue',
                'dailyRadiologyRevenue',
                'dailyAdmissionRevenue',
                'dailyEmergencyRevenue',
                'dailyTotalRevenue',
                'monthlyPatientRevenueCurrent',
                'monthlyTransplantAppointmentRevenueCurrent',
                'monthlyTransplantServiceRevenueCurrent',
                'monthlyLabRevenueCurrent',
                'monthlySurgeryRevenueCurrent',
                'monthlyRadiologyRevenueCurrent',
                'monthlyAdmissionRevenueCurrent',
                'monthlyEmergencyRevenueCurrent',
                'monthlyTotalRevenueCurrent',
                'displayMonthlyEmergencyRevenue',
                'displayMonthlyTotalRevenue',
                'monthlyEmergencyRevenue',
                'yearlyPatientRevenue',
                'yearlyTransplantAppointmentRevenue',
                'yearlyTransplantServiceRevenue',
                'yearlyLabRevenue',
                'yearlySurgeryRevenue',
                'yearlyRadiologyRevenue',
                'yearlyAdmissionRevenue',
                'yearlyEmergencyRevenue',
                'yearlyTotalRevenue',
                'monthlyBreakdown',
                'labRequestsForReceptionist',
                'surgeryPaymentsForReceptionist',
                'paymentStatusFilter',
                'paymentTypeFilter',
                'selectedMonthStart',
                'selectedMonthEnd',
                'appointmentTransactions',
                'labTransactions',
                'surgeryTransactions',
                'radiologyTransactions',
                'admissionTransactions',
                'selectedMonthPatientRevenue',
                'selectedMonthTransplantAppointmentRevenue',
                'selectedMonthTransplantServiceRevenue',
                'selectedMonthLabRevenue',
                'selectedMonthSurgeryRevenue',
                'selectedMonthRadiologyRevenue',
                'selectedMonthAdmissionRevenue',
                'selectedMonthEmergencyRevenue',
                'selectedMonthTotalRevenue',
                'emergencyTransactions',
                'transplantAppointmentTransactions',
                'transplantServiceTransactions'
            ));
        }
        
        // Pharmacist Dashboard - Redirect to dedicated pharmacist dashboard
        if ($user->role === 'Pharmacist') {
            return redirect()->route('pharmacist.dashboard');
        }
        
        // Lab Technician Dashboard
        if (in_array($user->role, ['Lab Technician', 'Lab_Technician'])) {
            $today = Carbon::today();
            $weekStart = Carbon::now()->startOfWeek();
            $monthStart = Carbon::now()->startOfMonth();
            $yearStart = Carbon::now()->startOfYear();

            $stats = [
                'lab_tests_total' => \App\Models\LabTestManagement::count(),
                'lab_tests_active' => \App\Models\LabTestManagement::where('is_active', true)->count(),
                'lab_tests_categories' => \App\Models\LabTestManagement::distinct()->count('category'),
                'requests_today' => LabRequest::whereDate('requested_at', $today)->count(),
                'requests_week' => LabRequest::whereBetween('requested_at', [$weekStart, Carbon::now()])->count(),
                'requests_month' => LabRequest::whereBetween('requested_at', [$monthStart, Carbon::now()])->count(),
                'requests_year' => LabRequest::whereBetween('requested_at', [$yearStart, Carbon::now()])->count(),
                'paid_processing' => LabRequest::where('payment_status', 'Paid')->where('status', LabRequest::STATUS_IN_PROGRESS)->count(),
                'completed_today' => LabRequest::where('status', 'Completed')->whereDate('completed_at', $today)->count(),
                'completed_month' => LabRequest::where('status', 'Completed')->whereBetween('completed_at', [$monthStart, Carbon::now()])->count(),
                'completed_year' => LabRequest::where('status', 'Completed')->whereBetween('completed_at', [$yearStart, Carbon::now()])->count(),
                'revenue_today' => LabRequest::whereIn('payment_status', ['Paid', 'Partial'])
                    ->where('paid_amount', '>', 0)
                    ->whereDate('payment_date', $today)
                    ->sum('paid_amount'),
                'revenue_week' => LabRequest::whereIn('payment_status', ['Paid', 'Partial'])
                    ->where('paid_amount', '>', 0)
                    ->whereBetween('payment_date', [$weekStart, Carbon::now()])
                    ->sum('paid_amount'),
                'revenue_month' => LabRequest::whereIn('payment_status', ['Paid', 'Partial'])
                    ->where('paid_amount', '>', 0)
                    ->whereBetween('payment_date', [$monthStart, Carbon::now()])
                    ->sum('paid_amount'),
                'revenue_year' => LabRequest::whereIn('payment_status', ['Paid', 'Partial'])
                    ->where('paid_amount', '>', 0)
                    ->whereBetween('payment_date', [$yearStart, Carbon::now()])
                    ->sum('paid_amount'),
            ];

            $processingRequests = LabRequest::with(['patient', 'doctor'])
                ->where('status', LabRequest::STATUS_IN_PROGRESS)
                ->where('payment_status', 'Paid')
                ->orderByDesc('requested_at')
                ->limit(10)
                ->get();

            $recentResults = LabRequest::with(['patient', 'doctor', 'labResults'])
                ->where('status', 'Completed')
                ->orderByDesc('completed_at')
                ->paginate(10);

            $filters = [
                'status' => request('status', LabRequest::STATUS_IN_PROGRESS),
                'from_date' => request('from_date'),
                'to_date' => request('to_date'),
            ];

            $totalLabTests = $stats['lab_tests_total'];
            $activeLabTests = $stats['lab_tests_active'];
            $labTestCategories = $stats['lab_tests_categories'];
            $pendingResults = $stats['paid_processing'];
            $completedToday = $stats['completed_today'];
            $completedThisMonth = $stats['completed_month'];
            $totalCompleted = LabRequest::where('status', 'Completed')->count();
            $monthlyRevenue = $stats['revenue_month'];

            return view('lab_technician.dashboard', compact(
                'stats',
                'totalLabTests',
                'activeLabTests',
                'labTestCategories',
                'pendingResults',
                'completedToday',
                'completedThisMonth',
                'totalCompleted',
                'monthlyRevenue',
                'processingRequests',
                'recentResults',
                'filters'
            ));
        }
        
        // Nurse/Ward Dashboard
        if ($user->role === 'Nurse') {
            $admittedPatients = Admission::where('status', '!=', 'Discharged')
                ->with(['patient', 'doctor', 'ward'])
                ->orderBy('admission_date', 'desc')
                ->get();
            
            $totalBeds = Ward::sum('capacity');
            $occupiedBeds = Ward::sum('occupied_beds');
            $availableBeds = $totalBeds - $occupiedBeds;
            
            $totalWards = Ward::count();
            $activeWards = Ward::where('is_active', true)->count();
            
            return view('nurse.dashboard', compact(
                'admittedPatients',
                'totalBeds',
                'occupiedBeds',
                'availableBeds',
                'totalWards',
                'activeWards'
            ));
        }
        
        // Accountant Dashboard - Redirect to Accounting Dashboard
        if ($user->role === 'Accountant') {
            return redirect()->route('accounting.dashboard');
        }
        
        // Radiologist Dashboard
        if ($user->role === 'Radiologist') {
            $today = Carbon::today();
            $weekStart = Carbon::now()->startOfWeek();
            $monthStart = Carbon::now()->startOfMonth();
            $yearStart = Carbon::now()->startOfYear();
            
            // Get filters from request
            $dateRange = request()->input('date_range', 'monthly');
            $selectedMonth = request()->input('month', now()->month);
            $selectedYear = request()->input('year', now()->year);
            $startDate = request()->input('start_date');
            $endDate = request()->input('end_date');
            
            // Calculate date range based on filter
            if ($dateRange === 'daily') {
                $filterStartDate = now()->startOfDay();
                $filterEndDate = now()->endOfDay();
            } elseif ($dateRange === 'monthly') {
                $filterStartDate = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
                $filterEndDate = Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth();
            } elseif ($dateRange === 'yearly') {
                $filterStartDate = Carbon::create($selectedYear, 1, 1)->startOfYear();
                $filterEndDate = Carbon::create($selectedYear, 12, 31)->endOfYear();
            } elseif ($dateRange === 'custom' && $startDate && $endDate) {
                $filterStartDate = Carbon::parse($startDate)->startOfDay();
                $filterEndDate = Carbon::parse($endDate)->endOfDay();
            } else {
                $filterStartDate = now()->startOfMonth();
                $filterEndDate = now()->endOfMonth();
            }
            
            // Get radiologist doctor ID if exists
            $radiologistId = $user->doctor ? $user->doctor->id : null;
            
            // Statistics
            $stats = [
                'total_requests' => RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
                    ->whereDoesntHave('result')
                    ->count(),
                'requests_today' => RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
                    ->whereDoesntHave('result')
                    ->whereDate('requested_at', $today)
                    ->count(),
                'requests_week' => RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
                    ->whereDoesntHave('result')
                    ->whereBetween('requested_at', [$weekStart, Carbon::now()])
                    ->count(),
                'requests_month' => RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
                    ->whereDoesntHave('result')
                    ->whereBetween('requested_at', [$monthStart, Carbon::now()])
                    ->count(),
                'completed_today' => RadiologyResult::whereDate('reported_at', $today)
                    ->when($radiologistId, function($q) use ($radiologistId) {
                        $q->where('radiologist_id', $radiologistId);
                    })
                    ->count(),
                'completed_month' => RadiologyResult::whereBetween('reported_at', [$monthStart, Carbon::now()])
                    ->when($radiologistId, function($q) use ($radiologistId) {
                        $q->where('radiologist_id', $radiologistId);
                    })
                    ->count(),
                'completed_year' => RadiologyResult::whereBetween('reported_at', [$yearStart, Carbon::now()])
                    ->when($radiologistId, function($q) use ($radiologistId) {
                        $q->where('radiologist_id', $radiologistId);
                    })
                    ->count(),
                'final_results' => RadiologyResult::where('report_status', 'Final')
                    ->when($radiologistId, function($q) use ($radiologistId) {
                        $q->where('radiologist_id', $radiologistId);
                    })
                    ->count(),
            ];
            
            // Monthly Breakdown (Last 12 months)
            $monthlyBreakdown = [];
            for ($i = 11; $i >= 0; $i--) {
                $monthStart = now()->subMonths($i)->startOfMonth();
                $monthEnd = now()->subMonths($i)->endOfMonth();
                $monthName = $monthStart->format('M Y');
                
                $monthRequests = RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
                    ->whereBetween('requested_at', [$monthStart, $monthEnd])
                    ->count();
                $monthResults = RadiologyResult::whereBetween('reported_at', [$monthStart, $monthEnd])
                    ->when($radiologistId, function($q) use ($radiologistId) {
                        $q->where('radiologist_id', $radiologistId);
                    })
                    ->count();
                $monthFinalResults = RadiologyResult::where('report_status', 'Final')
                    ->whereBetween('reported_at', [$monthStart, $monthEnd])
                    ->when($radiologistId, function($q) use ($radiologistId) {
                        $q->where('radiologist_id', $radiologistId);
                    })
                    ->count();
                
                $monthlyBreakdown[] = [
                    'month' => $monthName,
                    'requests' => $monthRequests,
                    'results' => $monthResults,
                    'final_results' => $monthFinalResults,
                ];
            }
            
            // Recent requests in queue
            $recentRequests = RadiologyRequest::whereIn('payment_status', ['Paid', 'Partial'])
                ->whereDoesntHave('result')
                ->with(['patient', 'doctor', 'radiologyTest.department'])
                ->orderByRaw("FIELD(priority, 'Emergency', 'Urgent', 'Routine')")
                ->orderBy('requested_at', 'asc')
                ->limit(10)
                ->get();
            
            // Recent completed results
            $recentResults = RadiologyResult::with(['request.patient', 'request.doctor', 'request.radiologyTest.department'])
                ->when($radiologistId, function($q) use ($radiologistId) {
                    $q->where('radiologist_id', $radiologistId);
                })
                ->orderBy('reported_at', 'desc')
                ->limit(10)
                ->get();
            
            return view('radiologist.dashboard', compact(
                'stats',
                'monthlyBreakdown',
                'recentRequests',
                'recentResults',
                'dateRange',
                'selectedMonth',
                'selectedYear',
                'startDate',
                'endDate',
                'filterStartDate',
                'filterEndDate'
            ));
        }
        
        // Patient Dashboard
        if ($user->role === 'Patient') {
            // Assuming there's a patient_id or similar in users table
            // This may need adjustment based on your user-patient relationship
            return view('patient.dashboard', compact('user'));
        }
        
        return view('dashboard');
    }
    
    /**
     * Generate PDF report for radiology statistics
     */
    public function generateRadiologyPdf(Request $request)
    {
        $user = Auth::user();
        
        if (!in_array($user->role, ['Admin', 'Radiologist'])) {
            abort(403, 'Access denied.');
        }
        
        $dateRange = $request->input('date_range', 'monthly');
        $selectedMonth = $request->input('month', now()->month);
        $selectedYear = $request->input('year', now()->year);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        
        // Calculate date range
        if ($dateRange === 'daily') {
            $filterStartDate = now()->startOfDay();
            $filterEndDate = now()->endOfDay();
        } elseif ($dateRange === 'monthly') {
            $filterStartDate = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
            $filterEndDate = Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth();
        } elseif ($dateRange === 'yearly') {
            $filterStartDate = Carbon::create($selectedYear, 1, 1)->startOfYear();
            $filterEndDate = Carbon::create($selectedYear, 12, 31)->endOfYear();
        } elseif ($dateRange === 'custom' && $startDate && $endDate) {
            $filterStartDate = Carbon::parse($startDate)->startOfDay();
            $filterEndDate = Carbon::parse($endDate)->endOfDay();
        } else {
            $filterStartDate = now()->startOfMonth();
            $filterEndDate = now()->endOfMonth();
        }
        
        // Get radiologist ID if applicable
        $radiologistId = ($user->role === 'Radiologist' && $user->doctor) ? $user->doctor->id : null;
        
        // Statistics
        $totalRequests = RadiologyRequest::whereBetween('requested_at', [$filterStartDate, $filterEndDate])->count();
        $completedRequests = RadiologyRequest::where('status', 'Completed')
            ->whereBetween('requested_at', [$filterStartDate, $filterEndDate])
            ->count();
        $totalResults = RadiologyResult::whereBetween('reported_at', [$filterStartDate, $filterEndDate])
            ->when($radiologistId, function($q) use ($radiologistId) {
                $q->where('radiologist_id', $radiologistId);
            })
            ->count();
        $finalResults = RadiologyResult::where('report_status', 'Final')
            ->whereBetween('reported_at', [$filterStartDate, $filterEndDate])
            ->when($radiologistId, function($q) use ($radiologistId) {
                $q->where('radiologist_id', $radiologistId);
            })
            ->count();
        $totalRevenue = RadiologyRequest::where('payment_status', 'Paid')
            ->whereBetween('payment_date', [$filterStartDate, $filterEndDate])
            ->sum('amount_paid');
        
        // Monthly Breakdown
        $monthlyBreakdown = [];
        $periodStart = $filterStartDate->copy();
        while ($periodStart->lte($filterEndDate)) {
            $monthStart = $periodStart->copy()->startOfMonth();
            $monthEnd = $periodStart->copy()->endOfMonth();
            if ($monthEnd->gt($filterEndDate)) {
                $monthEnd = $filterEndDate->copy();
            }
            
            $monthRequests = RadiologyRequest::whereBetween('requested_at', [$monthStart, $monthEnd])->count();
            $monthResults = RadiologyResult::whereBetween('reported_at', [$monthStart, $monthEnd])
                ->when($radiologistId, function($q) use ($radiologistId) {
                    $q->where('radiologist_id', $radiologistId);
                })
                ->count();
            $monthRevenue = RadiologyRequest::where('payment_status', 'Paid')
                ->whereBetween('payment_date', [$monthStart, $monthEnd])
                ->sum('amount_paid');
            
            $monthlyBreakdown[] = [
                'month' => $monthStart->format('M Y'),
                'requests' => $monthRequests,
                'results' => $monthResults,
                'revenue' => $monthRevenue,
            ];
            
            $periodStart->addMonth();
        }
        
        $pdf = Pdf::loadView('radiology.reports.dashboard-pdf', compact(
            'totalRequests',
            'completedRequests',
            'totalResults',
            'finalResults',
            'totalRevenue',
            'monthlyBreakdown',
            'filterStartDate',
            'filterEndDate',
            'dateRange',
            'user'
        ))->setPaper('a4', 'portrait');
        
        $filename = 'Radiology_Report_' . $filterStartDate->format('Y-m-d') . '_to_' . $filterEndDate->format('Y-m-d') . '.pdf';
        
        return $pdf->stream($filename);
    }
}
