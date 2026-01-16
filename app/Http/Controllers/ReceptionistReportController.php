<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\Surgery;
use App\Models\RadiologyRequest;
use App\Models\AdmissionPayment;
use App\Models\EmergencyBilling;
use Illuminate\Http\Request;
use PDF;
use Carbon\Carbon;

class ReceptionistReportController extends Controller
{
    /**
     * Generate PDF report for receptionist financial statistics
     */
    public function generateFinancialReport(Request $request)
    {
        $dateRange = $request->input('date_range', 'monthly');
        $selectedMonth = $request->input('month', now()->month);
        $selectedYear = $request->input('year', now()->year);
        
        // Calculate date range
        if ($dateRange === 'daily') {
            $filterStartDate = now()->startOfDay();
            $filterEndDate = now()->endOfDay();
            $periodLabel = now()->format('F d, Y');
        } elseif ($dateRange === 'monthly') {
            $filterStartDate = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
            $filterEndDate = Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth();
            $periodLabel = $filterStartDate->format('F Y');
        } elseif ($dateRange === 'yearly') {
            $filterStartDate = Carbon::create($selectedYear, 1, 1)->startOfYear();
            $filterEndDate = Carbon::create($selectedYear, 12, 31)->endOfYear();
            $periodLabel = $selectedYear;
        } else {
            $filterStartDate = now()->startOfMonth();
            $filterEndDate = now()->endOfMonth();
            $periodLabel = now()->format('F Y');
        }
        
        // Daily Statistics
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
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
        $dailyLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$todayStart, $todayEnd])->sum('paid_amount');
        $dailySurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$todayStart, $todayEnd])->sum('amount_paid');
        $dailyRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$todayStart, $todayEnd])->sum('amount_paid');
        $dailyAdmissionRevenue = AdmissionPayment::whereBetween('payment_date', [$todayStart, $todayEnd])->sum('amount');
        $dailyEmergencyRevenue = EmergencyBilling::where('amount_paid', '>', 0)->whereBetween('payment_date', [$todayStart, $todayEnd])->sum('amount_paid');
        $dailyTotalRevenue = $dailyPatientRevenue + $dailyLabRevenue + $dailySurgeryRevenue + $dailyRadiologyRevenue + $dailyAdmissionRevenue + $dailyEmergencyRevenue;
        
        // Monthly Statistics (Current Month)
        $currentMonthStart = now()->startOfMonth();
        $currentMonthEnd = now()->endOfMonth();
        $monthlyPatientRevenue = Appointment::whereBetween('appointment_date', [$currentMonthStart, $currentMonthEnd])->sum('consultation_fee');
        $monthlyLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$currentMonthStart, $currentMonthEnd])->sum('paid_amount');
        $monthlySurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount_paid');
        $monthlyRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount_paid');
        $monthlyAdmissionRevenue = AdmissionPayment::whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount');
        $monthlyEmergencyRevenue = EmergencyBilling::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount_paid');
        $monthlyTotalRevenue = $monthlyPatientRevenue + $monthlyLabRevenue + $monthlySurgeryRevenue + $monthlyRadiologyRevenue + $monthlyAdmissionRevenue + $monthlyEmergencyRevenue;
        
        // Yearly Statistics (Current Year)
        $currentYearStart = now()->startOfYear();
        $currentYearEnd = now()->endOfYear();
        $yearlyPatientRevenue = Appointment::whereBetween('appointment_date', [$currentYearStart, $currentYearEnd])->sum('consultation_fee');
        $yearlyLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$currentYearStart, $currentYearEnd])->sum('paid_amount');
        $yearlySurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount_paid');
        $yearlyRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount_paid');
        $yearlyAdmissionRevenue = AdmissionPayment::whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount');
        $yearlyEmergencyRevenue = EmergencyBilling::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount_paid');
        $yearlyTotalRevenue = $yearlyPatientRevenue + $yearlyLabRevenue + $yearlySurgeryRevenue + $yearlyRadiologyRevenue + $yearlyAdmissionRevenue + $yearlyEmergencyRevenue;
        
        // Monthly Breakdown (Last 12 months)
        $monthlyBreakdown = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthStart = now()->subMonths($i)->startOfMonth();
            $monthEnd = now()->subMonths($i)->endOfMonth();
            $monthName = $monthStart->format('M Y');
            
            $monthPatientRevenue = Appointment::whereBetween('appointment_date', [$monthStart, $monthEnd])->sum('consultation_fee');
            $monthLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$monthStart, $monthEnd])->sum('paid_amount');
            $monthSurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount_paid');
            $monthRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount_paid');
            $monthAdmissionRevenue = AdmissionPayment::whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount');
            $monthEmergencyRevenue = EmergencyBilling::where('amount_paid', '>', 0)->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount_paid');
            $monthTotal = $monthPatientRevenue + $monthLabRevenue + $monthSurgeryRevenue + $monthRadiologyRevenue + $monthAdmissionRevenue + $monthEmergencyRevenue;
            
            $monthlyBreakdown[] = [
                'month' => $monthName,
                'patient_revenue' => $monthPatientRevenue,
                'lab_revenue' => $monthLabRevenue,
                'surgery_revenue' => $monthSurgeryRevenue,
                'radiology_revenue' => $monthRadiologyRevenue,
                'admission_revenue' => $monthAdmissionRevenue,
                'emergency_revenue' => $monthEmergencyRevenue,
                'total_revenue' => $monthTotal,
            ];
        }
        
        // Selected Period Statistics
        $periodPatientRevenue = Appointment::whereBetween('appointment_date', [$filterStartDate, $filterEndDate])->sum('consultation_fee');
        $periodLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$filterStartDate, $filterEndDate])->sum('paid_amount');
        $periodSurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$filterStartDate, $filterEndDate])->sum('amount_paid');
        $periodRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$filterStartDate, $filterEndDate])->sum('amount_paid');
        $periodAdmissionRevenue = AdmissionPayment::whereBetween('payment_date', [$filterStartDate, $filterEndDate])->sum('amount');
        $periodEmergencyRevenue = EmergencyBilling::where('amount_paid', '>', 0)->whereBetween('payment_date', [$filterStartDate, $filterEndDate])->sum('amount_paid');
        $periodTotalRevenue = $periodPatientRevenue + $periodLabRevenue + $periodSurgeryRevenue + $periodRadiologyRevenue + $periodAdmissionRevenue + $periodEmergencyRevenue;
        
        // Transaction Details for Selected Period
        $appointmentTransactions = Appointment::with(['patient', 'doctor', 'department'])
            ->whereBetween('appointment_date', [$filterStartDate, $filterEndDate])
            ->where('consultation_fee', '>', 0)
            ->orderBy('appointment_date', 'desc')
            ->get();
        
        $labTransactions = LabRequest::with(['patient', 'doctor'])
            ->where('paid_amount', '>', 0)
            ->whereBetween('paid_at', [$filterStartDate, $filterEndDate])
            ->orderBy('paid_at', 'desc')
            ->get();
        
        $surgeryTransactions = Surgery::with(['patient', 'doctor'])
            ->where('amount_paid', '>', 0)
            ->whereBetween('payment_date', [$filterStartDate, $filterEndDate])
            ->orderBy('payment_date', 'desc')
            ->get();
        
        $radiologyTransactions = RadiologyRequest::with(['patient', 'doctor'])
            ->where('amount_paid', '>', 0)
            ->whereBetween('payment_date', [$filterStartDate, $filterEndDate])
            ->orderBy('payment_date', 'desc')
            ->get();
        
        $admissionTransactions = AdmissionPayment::with(['admission.patient', 'admission.doctor', 'receivedBy'])
            ->whereBetween('payment_date', [$filterStartDate, $filterEndDate])
            ->orderBy('payment_date', 'desc')
            ->get();
        
        $emergencyTransactions = EmergencyBilling::with(['patient', 'collectedBy'])
            ->where('amount_paid', '>', 0)
            ->whereBetween('payment_date', [$filterStartDate, $filterEndDate])
            ->orderBy('payment_date', 'desc')
            ->get();
        
        $data = [
            'periodLabel' => $periodLabel,
            'dateRange' => $dateRange,
            'dailyPatientRevenue' => $dailyPatientRevenue,
            'dailyLabRevenue' => $dailyLabRevenue,
            'dailySurgeryRevenue' => $dailySurgeryRevenue,
            'dailyRadiologyRevenue' => $dailyRadiologyRevenue,
            'dailyAdmissionRevenue' => $dailyAdmissionRevenue,
            'dailyEmergencyRevenue' => $dailyEmergencyRevenue,
            'dailyTotalRevenue' => $dailyTotalRevenue,
            'monthlyPatientRevenue' => $monthlyPatientRevenue,
            'monthlyLabRevenue' => $monthlyLabRevenue,
            'monthlySurgeryRevenue' => $monthlySurgeryRevenue,
            'monthlyRadiologyRevenue' => $monthlyRadiologyRevenue,
            'monthlyAdmissionRevenue' => $monthlyAdmissionRevenue,
            'monthlyEmergencyRevenue' => $monthlyEmergencyRevenue,
            'monthlyTotalRevenue' => $monthlyTotalRevenue,
            'yearlyPatientRevenue' => $yearlyPatientRevenue,
            'yearlyLabRevenue' => $yearlyLabRevenue,
            'yearlySurgeryRevenue' => $yearlySurgeryRevenue,
            'yearlyRadiologyRevenue' => $yearlyRadiologyRevenue,
            'yearlyAdmissionRevenue' => $yearlyAdmissionRevenue,
            'yearlyEmergencyRevenue' => $yearlyEmergencyRevenue,
            'yearlyTotalRevenue' => $yearlyTotalRevenue,
            'monthlyBreakdown' => $monthlyBreakdown,
            'periodPatientRevenue' => $periodPatientRevenue,
            'periodLabRevenue' => $periodLabRevenue,
            'periodSurgeryRevenue' => $periodSurgeryRevenue,
            'periodRadiologyRevenue' => $periodRadiologyRevenue,
            'periodAdmissionRevenue' => $periodAdmissionRevenue,
            'periodEmergencyRevenue' => $periodEmergencyRevenue,
            'periodTotalRevenue' => $periodTotalRevenue,
            'appointmentTransactions' => $appointmentTransactions,
            'labTransactions' => $labTransactions,
            'surgeryTransactions' => $surgeryTransactions,
            'radiologyTransactions' => $radiologyTransactions,
            'admissionTransactions' => $admissionTransactions,
            'emergencyTransactions' => $emergencyTransactions,
            'generatedAt' => now()->format('F d, Y H:i:s'),
        ];
        
        $pdf = PDF::loadView('receptionist.financial-report-pdf', $data)
            ->setPaper('a4', 'portrait');
        
        $filename = 'Financial_Report_' . str_replace(' ', '_', $periodLabel) . '.pdf';
        return $pdf->stream($filename);
    }
}

