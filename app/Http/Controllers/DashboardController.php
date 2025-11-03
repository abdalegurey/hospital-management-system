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
            $processingLabRequests = LabRequest::where('status', 'Processing')->count();
            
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
        if ($user->role === 'Receptionist') {
            // Get month filter from request or use current month
            $selectedMonth = request()->input('month', now()->month);
            $selectedYear = request()->input('year', now()->year);
            
            $todayPatients = Patient::whereDate('created_at', today())->count();
            $todayAppointments = Appointment::whereDate('appointment_date', today())->count();
            $pendingAppointments = Appointment::where('status', 'Scheduled')
                ->with(['patient', 'doctor', 'department'])
                ->orderBy('appointment_date', 'asc')
                ->limit(10)
                ->get();
            
            // Monthly Revenue Filter
            // Patient Income for selected month
            $monthlyPatientRevenue = Patient::whereMonth('created_at', $selectedMonth)
                ->whereYear('created_at', $selectedYear)
                ->sum('price');
            
            $monthlyPatientCount = Patient::whereMonth('created_at', $selectedMonth)
                ->whereYear('created_at', $selectedYear)
                ->whereNotNull('price')
                ->where('price', '>', 0)
                ->count();
            
            // Lab Income for selected month
            $monthlyLabRevenue = LabRequest::where('payment_status', 'Paid')
                ->whereMonth('paid_at', $selectedMonth)
                ->whereYear('paid_at', $selectedYear)
                ->sum('paid_amount');
            
            $monthlyLabCount = LabRequest::where('payment_status', 'Paid')
                ->whereMonth('paid_at', $selectedMonth)
                ->whereYear('paid_at', $selectedYear)
                ->count();
            
            // Total Monthly Revenue
            $monthlyTotalRevenue = $monthlyPatientRevenue + $monthlyLabRevenue;
            
            // Previous month comparison
            $prevMonth = $selectedMonth == 1 ? 12 : $selectedMonth - 1;
            $prevYear = $selectedMonth == 1 ? $selectedYear - 1 : $selectedYear;
            
            $prevMonthPatientRevenue = Patient::whereMonth('created_at', $prevMonth)
                ->whereYear('created_at', $prevYear)
                ->sum('price');
            
            $prevMonthLabRevenue = LabRequest::where('payment_status', 'Paid')
                ->whereMonth('paid_at', $prevMonth)
                ->whereYear('paid_at', $prevYear)
                ->sum('paid_amount');
            
            $prevMonthTotal = $prevMonthPatientRevenue + $prevMonthLabRevenue;
            
            // Calculate growth percentage
            $revenueGrowth = 0;
            if ($prevMonthTotal > 0) {
                $revenueGrowth = round((($monthlyTotalRevenue - $prevMonthTotal) / $prevMonthTotal) * 100, 1);
            }
            
            // Lab Payment Statistics for Receptionist (using paid_amount and paid_at)
            $pendingLabPayments = LabRequest::where('status', 'Pending Payment')->count();
            $todayLabRevenue = LabRequest::where('payment_status', 'Paid')
                ->whereDate('paid_at', today())
                ->sum('paid_amount');
            
            return view('receptionist.dashboard', compact(
                'todayPatients',
                'todayAppointments',
                'pendingAppointments',
                'pendingLabPayments',
                'todayLabRevenue',
                'monthlyLabRevenue',
                'monthlyPatientRevenue',
                'monthlyPatientCount',
                'monthlyLabCount',
                'monthlyTotalRevenue',
                'revenueGrowth',
                'selectedMonth',
                'selectedYear'
            ));
        }
        
        // Pharmacist Dashboard - Redirect to dedicated pharmacist dashboard
        if ($user->role === 'Pharmacist') {
            return redirect()->route('pharmacist.dashboard');
        }
        
        // Lab Technician Dashboard
        if ($user->role === 'Lab Technician') {
            // Lab Request Statistics (NEW SYSTEM)
            $processingRequests = LabRequest::where('status', 'Processing')
                ->with(['patient', 'doctor'])
                ->orderBy('requested_at', 'desc')
                ->limit(15)
                ->get();
            
            $completedToday = LabRequest::where('status', 'Completed')
                ->whereDate('completed_at', today())
                ->count();
            
            $completedThisMonth = LabRequest::where('status', 'Completed')
                ->whereMonth('completed_at', now()->month)
                ->whereYear('completed_at', now()->year)
                ->count();
            
            $pendingResults = LabRequest::where('status', 'Processing')->count();
            $totalCompleted = LabRequest::where('status', 'Completed')->count();
            
            // Lab Test Master Data Statistics
            $totalLabTests = \App\Models\LabTestManagement::count();
            $activeLabTests = \App\Models\LabTestManagement::where('is_active', true)->count();
            $labTestCategories = \App\Models\LabTestManagement::distinct()->count('category');
            
            // Revenue Contribution (using paid_amount and paid_at)
            $monthlyRevenue = LabRequest::where('status', 'Completed')
                ->where('payment_status', 'Paid')
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('paid_amount');
            
            return view('lab_technician.dashboard', compact(
                'processingRequests',
                'completedToday',
                'completedThisMonth',
                'pendingResults',
                'totalCompleted',
                'totalLabTests',
                'activeLabTests',
                'labTestCategories',
                'monthlyRevenue'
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
        
        // Accountant Dashboard
        if ($user->role === 'Accountant') {
            $totalRevenue = Invoice::where('status', 'Paid')->sum('final_amount');
            $monthlyRevenue = Invoice::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->where('status', 'Paid')
                ->sum('final_amount');
            
            $pendingPayments = Invoice::where('status', 'Pending')
                ->orWhere('status', 'Partially Paid')
                ->count();
            
            $paidInvoices = Invoice::where('status', 'Paid')->count();
            $totalInvoices = Invoice::count();
            
            $recentInvoices = Invoice::with(['patient'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            
            return view('accountant.dashboard', compact(
                'totalRevenue',
                'monthlyRevenue',
                'pendingPayments',
                'paidInvoices',
                'totalInvoices',
                'recentInvoices'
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
}
