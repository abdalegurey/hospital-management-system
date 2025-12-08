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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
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
                'todayLabRevenue'
            ));
        }
        
        // Doctor Dashboard
        if ($user->role === 'Doctor') {
            $doctor = $user->doctor;
            
            if (!$doctor) {
                return redirect()->route('dashboard')->with('error', 'Doctor profile not found');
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
            $returnedLabTests = \App\Models\LabRequest::where('doctor_id', $doctor->id)
                ->where('status', 'Completed')
                ->with(['patient', 'doctor', 'labResults.labTest', 'labResults.technician'])
                ->orderBy('completed_at', 'desc')
                ->limit(10)
                ->get();
            
            // Lab Request Statistics
            $labRequestStats = [
                'pending' => \App\Models\LabRequest::where('doctor_id', $doctor->id)
                    ->where('payment_status', 'Pending')->count(),
                'paid' => \App\Models\LabRequest::where('doctor_id', $doctor->id)
                    ->where('payment_status', 'Paid')->count(),
                'completed' => \App\Models\LabRequest::where('doctor_id', $doctor->id)
                    ->where('payment_status', 'Completed')->count(),
                'total_month' => \App\Models\LabRequest::where('doctor_id', $doctor->id)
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
                $filterStartDate = \Carbon\Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
                $filterEndDate = \Carbon\Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth();
            } elseif ($dateRange === 'yearly') {
                $filterStartDate = \Carbon\Carbon::create($selectedYear, 1, 1)->startOfYear();
                $filterEndDate = \Carbon\Carbon::create($selectedYear, 12, 31)->endOfYear();
            } elseif ($dateRange === 'custom' && $startDate && $endDate) {
                $filterStartDate = \Carbon\Carbon::parse($startDate)->startOfDay();
                $filterEndDate = \Carbon\Carbon::parse($endDate)->endOfDay();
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
            
            // Total Revenue (Lab + Patient + Surgery)
            $monthlyTotalRevenue = $monthlyPatientRevenue + $monthlyLabRevenue + $monthlySurgeryRevenue;
            
            // Daily, Monthly, Yearly Statistics
            $todayStart = now()->startOfDay();
            $todayEnd = now()->endOfDay();
            $currentMonthStart = now()->startOfMonth();
            $currentMonthEnd = now()->endOfMonth();
            $currentYearStart = now()->startOfYear();
            $currentYearEnd = now()->endOfYear();
            
            // Daily Revenue - Count consultation_fee for Paid/Partial/Free appointments (not Unpaid)
            $dailyPatientRevenue = Appointment::whereBetween('appointment_date', [$todayStart, $todayEnd])
                ->whereIn('payment_status', ['Paid', 'Partial', 'Free'])
                ->where('consultation_fee', '>', 0)
                ->sum('consultation_fee');
            $dailyLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$todayStart, $todayEnd])->sum('paid_amount');
            $dailySurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$todayStart, $todayEnd])->sum('amount_paid');
            $dailyTotalRevenue = $dailyPatientRevenue + $dailyLabRevenue + $dailySurgeryRevenue;
            
            // Monthly Revenue (Current Month) - Count consultation_fee for Paid/Partial/Free appointments
            $monthlyPatientRevenueCurrent = Appointment::whereBetween('appointment_date', [$currentMonthStart, $currentMonthEnd])
                ->whereIn('payment_status', ['Paid', 'Partial', 'Free'])
                ->where('consultation_fee', '>', 0)
                ->sum('consultation_fee');
            $monthlyLabRevenueCurrent = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$currentMonthStart, $currentMonthEnd])->sum('paid_amount');
            $monthlySurgeryRevenueCurrent = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount_paid');
            $monthlyTotalRevenueCurrent = $monthlyPatientRevenueCurrent + $monthlyLabRevenueCurrent + $monthlySurgeryRevenueCurrent;
            
            // Yearly Revenue (Current Year) - Count consultation_fee for Paid/Partial/Free appointments
            $yearlyPatientRevenue = Appointment::whereBetween('appointment_date', [$currentYearStart, $currentYearEnd])
                ->whereIn('payment_status', ['Paid', 'Partial', 'Free'])
                ->where('consultation_fee', '>', 0)
                ->sum('consultation_fee');
            $yearlyLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$currentYearStart, $currentYearEnd])->sum('paid_amount');
            $yearlySurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount_paid');
            $yearlyTotalRevenue = $yearlyPatientRevenue + $yearlyLabRevenue + $yearlySurgeryRevenue;
            
            // Monthly Breakdown (Last 12 months)
            $monthlyBreakdown = [];
            for ($i = 11; $i >= 0; $i--) {
                $monthStart = now()->subMonths($i)->startOfMonth();
                $monthEnd = now()->subMonths($i)->endOfMonth();
                $monthName = $monthStart->format('M Y');
                
                $monthPatientRevenue = Appointment::whereBetween('appointment_date', [$monthStart, $monthEnd])
                    ->whereIn('payment_status', ['Paid', 'Partial', 'Free'])
                    ->where('consultation_fee', '>', 0)
                    ->sum('consultation_fee');
                $monthLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$monthStart, $monthEnd])->sum('paid_amount');
                $monthSurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount_paid');
                $monthTotal = $monthPatientRevenue + $monthLabRevenue + $monthSurgeryRevenue;
                
                $monthlyBreakdown[] = [
                    'month' => $monthName,
                    'patient_revenue' => $monthPatientRevenue,
                    'lab_revenue' => $monthLabRevenue,
                    'surgery_revenue' => $monthSurgeryRevenue,
                    'total_revenue' => $monthTotal,
                ];
            }
            
            // Transaction details for selected month
            $selectedMonthStart = \Carbon\Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
            $selectedMonthEnd = \Carbon\Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth();
            
            // Appointment Transactions - Show Paid/Partial/Free appointments (not Unpaid)
            $appointmentTransactions = Appointment::with(['patient', 'doctor', 'department'])
                ->whereBetween('appointment_date', [$selectedMonthStart, $selectedMonthEnd])
                ->whereIn('payment_status', ['Paid', 'Partial', 'Free'])
                ->where('consultation_fee', '>', 0)
                ->orderBy('appointment_date', 'desc')
                ->get();
            
            // Lab Request Payment Transactions
            $labTransactions = LabRequest::with(['patient', 'doctor'])
                ->where('paid_amount', '>', 0)
                ->whereBetween('paid_at', [$selectedMonthStart, $selectedMonthEnd])
                ->orderBy('paid_at', 'desc')
                ->get();
            
            // Surgery Payment Transactions
            $surgeryTransactions = Surgery::with(['patient', 'doctor'])
                ->where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$selectedMonthStart, $selectedMonthEnd])
                ->orderBy('payment_date', 'desc')
                ->get();
            
            // Calculate totals for selected month - Use consultation_fee for appointments
            $selectedMonthPatientRevenue = $appointmentTransactions->sum('consultation_fee');
            $selectedMonthLabRevenue = $labTransactions->sum('paid_amount');
            $selectedMonthSurgeryRevenue = $surgeryTransactions->sum('amount_paid');
            $selectedMonthTotalRevenue = $selectedMonthPatientRevenue + $selectedMonthLabRevenue + $selectedMonthSurgeryRevenue;
            
            // Previous period comparison
            $prevStartDate = $filterStartDate->copy()->subMonth();
            $prevEndDate = $filterEndDate->copy()->subMonth();
            
            $prevPatientRevenue = Appointment::whereBetween('appointment_date', [$prevStartDate, $prevEndDate])
                ->whereIn('payment_status', ['Paid', 'Partial', 'Free'])
                ->where('consultation_fee', '>', 0)
                ->sum('consultation_fee');
            $prevLabRevenue = LabRequest::where('payment_status', 'Paid')
                ->whereBetween('paid_at', [$prevStartDate, $prevEndDate])
                ->sum('paid_amount');
            $prevSurgeryRevenue = Surgery::where('status', 'completed')
                ->where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$prevStartDate, $prevEndDate])
                ->sum('amount_paid');
            
            $prevMonthTotal = $prevPatientRevenue + $prevLabRevenue + $prevSurgeryRevenue;
            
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
                        $query->whereRaw('amount_paid >= ((COALESCE(surgery_cost, price, 0)) - COALESCE(discount, 0)) - 0.01')
                              ->where('amount_paid', '>', 0);
                    } elseif ($paymentStatusFilter === 'partial') {
                        // Partially paid: amount_paid > 0 AND amount_paid < (surgery_cost - discount)
                        $query->where('amount_paid', '>', 0)
                              ->whereRaw('amount_paid < ((COALESCE(surgery_cost, price, 0)) - COALESCE(discount, 0)) - 0.01');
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
                'monthlyPatientCount',
                'monthlyLabCount',
                'monthlySurgeryCount',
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
                'paymentStatusFilter',
                'paymentTypeFilter',
                'dailyPatientRevenue',
                'dailyLabRevenue',
                'dailySurgeryRevenue',
                'dailyTotalRevenue',
                'monthlyPatientRevenueCurrent',
                'monthlyLabRevenueCurrent',
                'monthlySurgeryRevenueCurrent',
                'monthlyTotalRevenueCurrent',
                'yearlyPatientRevenue',
                'yearlyLabRevenue',
                'yearlySurgeryRevenue',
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
                'selectedMonthPatientRevenue',
                'selectedMonthLabRevenue',
                'selectedMonthSurgeryRevenue',
                'selectedMonthTotalRevenue'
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
                'revenue_today' => LabRequest::where('payment_status', 'Paid')->whereDate('payment_date', $today)->sum('paid_amount'),
                'revenue_week' => LabRequest::where('payment_status', 'Paid')->whereBetween('payment_date', [$weekStart, Carbon::now()])->sum('paid_amount'),
                'revenue_month' => LabRequest::where('payment_status', 'Paid')->whereBetween('payment_date', [$monthStart, Carbon::now()])->sum('paid_amount'),
                'revenue_year' => LabRequest::where('payment_status', 'Paid')->whereBetween('payment_date', [$yearStart, Carbon::now()])->sum('paid_amount'),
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
        
        // Patient Dashboard
        if ($user->role === 'Patient') {
            // Assuming there's a patient_id or similar in users table
            // This may need adjustment based on your user-patient relationship
            return view('patient.dashboard', compact('user'));
        }
        
        return view('dashboard');
    }
}
