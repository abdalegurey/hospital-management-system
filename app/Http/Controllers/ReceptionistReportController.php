<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\Surgery;
use App\Models\RadiologyRequest;
use App\Models\AdmissionPayment;
use App\Models\EmergencyBilling;
use App\Models\TransplantAppointment;
use App\Models\TransplantServiceRecord;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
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
        $dailyEmergencyRevenue = EmergencyBilling::sumRecognizedRevenue(
            EmergencyBilling::query()->paidInDateRange($todayStart, $todayEnd)
        );
        $dailyTransplantAppointmentRevenue = TransplantAppointment::where('amount_paid', '>', 0)
            ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
            ->whereNotIn('payment_status', ['Free', 'Cancelled'])
            ->where(function($q) use ($todayStart, $todayEnd) {
                $q->whereBetween('payment_date', [$todayStart, $todayEnd])
                  ->orWhere(function($subQ) use ($todayStart, $todayEnd) {
                      $subQ->whereNull('payment_date')
                           ->whereIn('payment_status', ['Paid', 'Partial'])
                           ->whereBetween('updated_at', [$todayStart, $todayEnd]);
                  });
            })
            ->sum('amount_paid');
        $dailyTransplantServiceRevenue = TransplantServiceRecord::where('amount_paid', '>', 0)
            ->whereNotIn('payment_status', ['Cancelled'])
            ->whereBetween('payment_date', [$todayStart, $todayEnd])
            ->sum('amount_paid');
        $dailyTotalRevenue = $dailyPatientRevenue + $dailyTransplantAppointmentRevenue + $dailyTransplantServiceRevenue + $dailyLabRevenue + $dailySurgeryRevenue + $dailyRadiologyRevenue + $dailyAdmissionRevenue + $dailyEmergencyRevenue;
        
        // Monthly Statistics (Current Month)
        $currentMonthStart = now()->startOfMonth();
        $currentMonthEnd = now()->endOfMonth();
        $monthlyPatientRevenue = Appointment::whereBetween('appointment_date', [$currentMonthStart, $currentMonthEnd])
            ->whereIn('payment_status', ['Paid', 'Partial'])
            ->where('amount_paid', '>', 0)
            ->sum('amount_paid');
        $monthlyLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$currentMonthStart, $currentMonthEnd])->sum('paid_amount');
        $monthlySurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount_paid');
        $monthlyRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount_paid');
        $monthlyAdmissionRevenue = AdmissionPayment::whereBetween('payment_date', [$currentMonthStart, $currentMonthEnd])->sum('amount');
        $monthlyEmergencyRevenue = EmergencyBilling::sumRecognizedRevenue(
            EmergencyBilling::query()->paidInDateRange($currentMonthStart, $currentMonthEnd)
        );
        $monthlyTransplantAppointmentRevenue = TransplantAppointment::whereBetween('appointment_date', [$currentMonthStart, $currentMonthEnd])
            ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
            ->whereNotIn('payment_status', ['Cancelled', 'Free'])
            ->where('amount_paid', '>', 0)
            ->sum('amount_paid');
        $monthlyTransplantServiceRevenue = TransplantServiceRecord::whereBetween('created_at', [$currentMonthStart, $currentMonthEnd])
            ->whereNotIn('payment_status', ['Cancelled'])
            ->where('amount_paid', '>', 0)
            ->sum('amount_paid');
        $monthlyTotalRevenue = $monthlyPatientRevenue + $monthlyTransplantAppointmentRevenue + $monthlyTransplantServiceRevenue + $monthlyLabRevenue + $monthlySurgeryRevenue + $monthlyRadiologyRevenue + $monthlyAdmissionRevenue + $monthlyEmergencyRevenue;
        
        // Yearly Statistics (Current Year)
        $currentYearStart = now()->startOfYear();
        $currentYearEnd = now()->endOfYear();
        $yearlyPatientRevenue = Appointment::whereBetween('appointment_date', [$currentYearStart, $currentYearEnd])
            ->whereIn('payment_status', ['Paid', 'Partial'])
            ->where('amount_paid', '>', 0)
            ->sum('amount_paid');
        $yearlyLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$currentYearStart, $currentYearEnd])->sum('paid_amount');
        $yearlySurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount_paid');
        $yearlyRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount_paid');
        $yearlyAdmissionRevenue = AdmissionPayment::whereBetween('payment_date', [$currentYearStart, $currentYearEnd])->sum('amount');
        $yearlyEmergencyRevenue = EmergencyBilling::sumRecognizedRevenue(
            EmergencyBilling::query()->paidInDateRange($currentYearStart, $currentYearEnd)
        );
        $yearlyTransplantAppointmentRevenue = TransplantAppointment::whereBetween('appointment_date', [$currentYearStart, $currentYearEnd])
            ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
            ->whereNotIn('payment_status', ['Cancelled', 'Free'])
            ->where('amount_paid', '>', 0)
            ->sum('amount_paid');
        $yearlyTransplantServiceRevenue = TransplantServiceRecord::whereBetween('created_at', [$currentYearStart, $currentYearEnd])
            ->whereNotIn('payment_status', ['Cancelled'])
            ->where('amount_paid', '>', 0)
            ->sum('amount_paid');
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
            $monthAdmissionRevenue = AdmissionPayment::whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount');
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
        
        // Selected Period Statistics
        $periodPatientRevenue = Appointment::whereBetween('appointment_date', [$filterStartDate, $filterEndDate])
            ->whereIn('payment_status', ['Paid', 'Partial'])
            ->where('amount_paid', '>', 0)
            ->sum('amount_paid');
        $periodLabRevenue = LabRequest::where('paid_amount', '>', 0)->whereBetween('paid_at', [$filterStartDate, $filterEndDate])->sum('paid_amount');
        $periodSurgeryRevenue = Surgery::where('amount_paid', '>', 0)->whereBetween('payment_date', [$filterStartDate, $filterEndDate])->sum('amount_paid');
        $periodRadiologyRevenue = RadiologyRequest::where('amount_paid', '>', 0)->whereBetween('payment_date', [$filterStartDate, $filterEndDate])->sum('amount_paid');
        $periodAdmissionRevenue = AdmissionPayment::whereBetween('payment_date', [$filterStartDate, $filterEndDate])->sum('amount');
        $periodEmergencyRevenue = EmergencyBilling::sumRecognizedRevenue(
            EmergencyBilling::query()->paidInDateRange($filterStartDate, $filterEndDate)
        );
        $periodTransplantAppointmentRevenue = TransplantAppointment::whereBetween('appointment_date', [$filterStartDate, $filterEndDate])
            ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
            ->whereNotIn('payment_status', ['Cancelled', 'Free'])
            ->where('amount_paid', '>', 0)
            ->sum('amount_paid');
        $periodTransplantServiceRevenue = TransplantServiceRecord::whereBetween('created_at', [$filterStartDate, $filterEndDate])
            ->whereNotIn('payment_status', ['Cancelled'])
            ->where('amount_paid', '>', 0)
            ->sum('amount_paid');
        $periodTotalRevenue = $periodPatientRevenue + $periodTransplantAppointmentRevenue + $periodTransplantServiceRevenue + $periodLabRevenue + $periodSurgeryRevenue + $periodRadiologyRevenue + $periodAdmissionRevenue + $periodEmergencyRevenue;
        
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

        $transplantAppointmentTransactions = TransplantAppointment::with(['patient', 'transplantDoctor'])
            ->whereBetween('appointment_date', [$filterStartDate, $filterEndDate])
            ->where('status', '!=', TransplantAppointment::STATUS_CANCELLED)
            ->whereNotIn('payment_status', ['Cancelled'])
            ->where('consultation_fee', '>', 0)
            ->orderBy('appointment_date', 'desc')
            ->get();

        $transplantServiceTransactions = TransplantServiceRecord::with(['patient', 'transplantDoctor'])
            ->whereBetween('created_at', [$filterStartDate, $filterEndDate])
            ->whereNotIn('payment_status', ['Cancelled'])
            ->where('total_amount', '>', 0)
            ->orderBy('created_at', 'desc')
            ->get();
        
        $data = [
            'periodLabel' => $periodLabel,
            'dateRange' => $dateRange,
            'dailyPatientRevenue' => $dailyPatientRevenue,
            'dailyTransplantAppointmentRevenue' => $dailyTransplantAppointmentRevenue,
            'dailyTransplantServiceRevenue' => $dailyTransplantServiceRevenue,
            'dailyLabRevenue' => $dailyLabRevenue,
            'dailySurgeryRevenue' => $dailySurgeryRevenue,
            'dailyRadiologyRevenue' => $dailyRadiologyRevenue,
            'dailyAdmissionRevenue' => $dailyAdmissionRevenue,
            'dailyEmergencyRevenue' => $dailyEmergencyRevenue,
            'dailyTotalRevenue' => $dailyTotalRevenue,
            'monthlyPatientRevenue' => $monthlyPatientRevenue,
            'monthlyTransplantAppointmentRevenue' => $monthlyTransplantAppointmentRevenue,
            'monthlyTransplantServiceRevenue' => $monthlyTransplantServiceRevenue,
            'monthlyLabRevenue' => $monthlyLabRevenue,
            'monthlySurgeryRevenue' => $monthlySurgeryRevenue,
            'monthlyRadiologyRevenue' => $monthlyRadiologyRevenue,
            'monthlyAdmissionRevenue' => $monthlyAdmissionRevenue,
            'monthlyEmergencyRevenue' => $monthlyEmergencyRevenue,
            'monthlyTotalRevenue' => $monthlyTotalRevenue,
            'yearlyPatientRevenue' => $yearlyPatientRevenue,
            'yearlyTransplantAppointmentRevenue' => $yearlyTransplantAppointmentRevenue,
            'yearlyTransplantServiceRevenue' => $yearlyTransplantServiceRevenue,
            'yearlyLabRevenue' => $yearlyLabRevenue,
            'yearlySurgeryRevenue' => $yearlySurgeryRevenue,
            'yearlyRadiologyRevenue' => $yearlyRadiologyRevenue,
            'yearlyAdmissionRevenue' => $yearlyAdmissionRevenue,
            'yearlyEmergencyRevenue' => $yearlyEmergencyRevenue,
            'yearlyTotalRevenue' => $yearlyTotalRevenue,
            'monthlyBreakdown' => $monthlyBreakdown,
            'periodPatientRevenue' => $periodPatientRevenue,
            'periodTransplantAppointmentRevenue' => $periodTransplantAppointmentRevenue,
            'periodTransplantServiceRevenue' => $periodTransplantServiceRevenue,
            'periodLabRevenue' => $periodLabRevenue,
            'periodSurgeryRevenue' => $periodSurgeryRevenue,
            'periodRadiologyRevenue' => $periodRadiologyRevenue,
            'periodAdmissionRevenue' => $periodAdmissionRevenue,
            'periodEmergencyRevenue' => $periodEmergencyRevenue,
            'periodTotalRevenue' => $periodTotalRevenue,
            'appointmentTransactions' => $appointmentTransactions,
            'transplantAppointmentTransactions' => $transplantAppointmentTransactions,
            'transplantServiceTransactions' => $transplantServiceTransactions,
            'labTransactions' => $labTransactions,
            'surgeryTransactions' => $surgeryTransactions,
            'radiologyTransactions' => $radiologyTransactions,
            'admissionTransactions' => $admissionTransactions,
            'emergencyTransactions' => $emergencyTransactions,
            'generatedAt' => now()->format('F d, Y H:i:s'),
        ];
        
        $pdf = Pdf::loadView('receptionist.financial-report-pdf', $data)
            ->setPaper('a4', 'portrait');
        
        $filename = 'Financial_Report_' . str_replace(' ', '_', $periodLabel) . '.pdf';
        return $pdf->stream($filename);
    }
}

