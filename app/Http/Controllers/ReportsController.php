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
use App\Models\Doctor;
use App\Models\Department;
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
            // Consultation fees collected via appointments
            $patientRevenue = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->sum('consultation_fee');

            $patientPaymentCount = Appointment::whereBetween('appointment_date', [$dateRange['start'], $dateRange['end']])
                ->whereNotNull('consultation_fee')
                ->where('consultation_fee', '>', 0)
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
            $labRevenue = LabRequest::where('paid_amount', '>', 0)
                ->whereBetween('paid_at', [$dateRange['start'], $dateRange['end']])
                ->sum('paid_amount');

            $labPaymentCount = LabRequest::where('paid_amount', '>', 0)
                ->whereBetween('paid_at', [$dateRange['start'], $dateRange['end']])
                ->count();
        }

        // Surgery payments (from surgeries where amount_paid > 0)
        $surgeryRevenue = 0;
        $surgeryPaymentCount = 0;
        
        if ($statusFilter === 'all' || $statusFilter === 'surgery') {
            $surgeryRevenue = Surgery::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->sum('amount_paid');

            $surgeryPaymentCount = Surgery::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->count();
        }

        // Radiology payments (from radiology_requests where amount_paid > 0)
        $radiologyRevenue = 0;
        $radiologyPaymentCount = 0;
        
        if ($statusFilter === 'all' || $statusFilter === 'radiology') {
            $radiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)
                ->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])
                ->sum('amount_paid');

            $radiologyPaymentCount = RadiologyRequest::where('amount_paid', '>', 0)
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

        // Combined totals (Patient + Lab + Surgery + Radiology + Admission)
        $totalRevenue = $totalPatientRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue;

        return [
            'patient_revenue' => $totalPatientRevenue,
            'patient_registration_revenue' => $patientRevenue,
            'patient_additional_revenue' => $additionalPatientRevenue,
            'patient_count' => $totalPatientCount,
            'lab_revenue' => $labRevenue,
            'lab_count' => $labPaymentCount,
            'surgery_revenue' => $surgeryRevenue,
            'surgery_count' => $surgeryPaymentCount,
            'radiology_revenue' => $radiologyRevenue,
            'radiology_count' => $radiologyPaymentCount,
            'admission_revenue' => $admissionRevenue,
            'admission_count' => $admissionPaymentCount,
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalPatientCount + $labPaymentCount + $surgeryPaymentCount + $radiologyPaymentCount + $admissionPaymentCount,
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

            $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $patientRevenue = array_fill(0, 12, 0);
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

            return [
                'labels' => $labels,
                'patient_revenue' => $patientRevenue,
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

            $daysInMonth = $dateRange['end']->day;
            $labels = range(1, $daysInMonth);
            $patientRevenue = array_fill(0, $daysInMonth, 0);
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

            return [
                'labels' => $labels,
                'patient_revenue' => $patientRevenue,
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

            $allDates = $patientData->pluck('date')
                ->merge($labData->pluck('date'))
                ->merge($surgeryData->pluck('date'))
                ->unique()->sort()->values();
            
            $labels = $allDates->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray();
            $patientRevenue = [];
            $labRevenue = [];
            $surgeryRevenue = [];

            foreach ($allDates as $date) {
                $patientRevenue[] = $patientData->firstWhere('date', $date)->total ?? 0;
                $labRevenue[] = $labData->firstWhere('date', $date)->total ?? 0;
                $surgeryRevenue[] = $surgeryData->firstWhere('date', $date)->total ?? 0;
            }

            return [
                'labels' => $labels,
                'patient_revenue' => $patientRevenue,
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
        $currentRevenue = Patient::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->sum('price')
            + LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$dateRange['start'], $dateRange['end']])->sum('paid_amount')
            + Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$dateRange['start'], $dateRange['end']])->sum('amount_paid');

        // Previous period stats
        $prevAppointments = Appointment::whereBetween('appointment_date', [$prevStart, $prevEnd])->count();
        $prevPatients = Patient::whereBetween('created_at', [$prevStart, $prevEnd])->count();
        $prevRevenue = Patient::whereBetween('created_at', [$prevStart, $prevEnd])->sum('price')
            + LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$prevStart, $prevEnd])->sum('paid_amount')
            + Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$prevStart, $prevEnd])->sum('amount_paid');

        return [
            'appointments' => $prevAppointments > 0 ? round((($currentAppointments - $prevAppointments) / $prevAppointments) * 100, 1) : 0,
            'patients' => $prevPatients > 0 ? round((($currentPatients - $prevPatients) / $prevPatients) * 100, 1) : 0,
            'revenue' => $prevRevenue > 0 ? round((($currentRevenue - $prevRevenue) / $prevRevenue) * 100, 1) : 0,
        ];
    }

    public function monthlyBreakdown(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $month = $request->input('month');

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

            $monthlyData[] = [
                'month' => $m,
                'month_name' => Carbon::create($year, $m, 1)->format('F'),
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
                'total_revenue' => $patientRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue,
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
                    'total_revenue' => $patientRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue,
                ];
            }
        }

        return view('reports.monthly-breakdown', compact('monthlyData', 'dailyData', 'year', 'month'));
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
        return $pdf->download($filename);
    }

    public function exportMonthlyBreakdownPDF(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $month = $request->input('month');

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

            $monthlyData[] = [
                'month' => $m,
                'month_name' => Carbon::create($year, $m, 1)->format('F'),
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
                'total_revenue' => $patientRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue,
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

                $dailyData[] = [
                    'date' => $date->format('Y-m-d'),
                    'day' => $d,
                    'day_name' => $date->format('l'),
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
                    'total_revenue' => $patientRevenue + $labRevenue + $surgeryRevenue + $radiologyRevenue + $admissionRevenue,
                ];
            }
        }

        // Calculate totals
        $yearlyPatientRevenue = array_sum(array_column($monthlyData, 'patient_revenue'));
        $yearlyLabRevenue = array_sum(array_column($monthlyData, 'lab_revenue'));
        $yearlySurgeryRevenue = array_sum(array_column($monthlyData, 'surgery_revenue'));
        $yearlyRadiologyRevenue = array_sum(array_column($monthlyData, 'radiology_revenue'));
        $yearlyAdmissionRevenue = array_sum(array_column($monthlyData, 'admission_revenue'));
        $yearlyTotal = $yearlyPatientRevenue + $yearlyLabRevenue + $yearlySurgeryRevenue + $yearlyRadiologyRevenue + $yearlyAdmissionRevenue;
        $yearlyPatientCount = array_sum(array_column($monthlyData, 'patient_count'));
        $yearlyLabCount = array_sum(array_column($monthlyData, 'lab_count'));
        $yearlySurgeryCount = array_sum(array_column($monthlyData, 'surgery_count'));
        $yearlyRadiologyCount = array_sum(array_column($monthlyData, 'radiology_count'));
        $yearlyAdmissionCount = array_sum(array_column($monthlyData, 'admission_count'));

        $pdf = PDF::loadView('reports.monthly-breakdown-pdf', compact(
            'monthlyData',
            'dailyData',
            'year',
            'month',
            'yearlyPatientRevenue',
            'yearlyLabRevenue',
            'yearlySurgeryRevenue',
            'yearlyRadiologyRevenue',
            'yearlyAdmissionRevenue',
            'yearlyTotal',
            'yearlyPatientCount',
            'yearlyLabCount',
            'yearlySurgeryCount',
            'yearlyRadiologyCount',
            'yearlyAdmissionCount'
        ))->setPaper('a4', 'landscape');

        $filename = 'monthly-revenue-breakdown-' . $year . ($month ? '-' . str_pad($month, 2, '0', STR_PAD_LEFT) : '') . '.pdf';
        return $pdf->download($filename);
    }
}

