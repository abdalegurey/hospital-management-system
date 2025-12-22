<?php

namespace App\Http\Controllers;

use App\Models\LabRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class LabTestPaymentController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:lab_test.view_for_payment')->only(['index']);
        $this->middleware('can:lab_test.payment.create')->only(['create', 'store']);
        $this->middleware('can:lab_test.payment.edit')->only(['edit', 'update']);
        $this->middleware('can:lab_test.payment.delete')->only(['destroy']);
        $this->middleware('can:lab_test.payment.pdf')->only(['generateReceipt']);
    }

    /**
     * Display pending and paid lab test payments
     */
    public function index(Request $request)
    {
        $query = LabRequest::with(['patient', 'doctor'])
            ->whereIn('payment_status', ['Unpaid', 'Pending Payment', 'Paid']);

        // Date filters
        $filters = $request->only(['date_from', 'date_to', 'payment_status', 'search', 'month_filter']);

        if (!empty($filters['date_from'])) {
            $query->whereDate('requested_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('requested_at', '<=', $filters['date_to']);
        }
        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }
        if (!empty($filters['search'])) {
            $query->whereHas('patient', function($q) use ($filters) {
                $q->where('first_name', 'like', "%{$filters['search']}%")
                  ->orWhere('last_name', 'like', "%{$filters['search']}%");
            });
        }

        // Month filter (e.g., "2025-01" for January 2025)
        if (!empty($filters['month_filter'])) {
            $monthStart = Carbon::parse($filters['month_filter'] . '-01')->startOfMonth();
            $monthEnd = Carbon::parse($filters['month_filter'] . '-01')->endOfMonth();
            $query->whereBetween('requested_at', [$monthStart, $monthEnd]);
        }

        $labRequests = $query->orderByRaw("FIELD(payment_status, 'Pending', 'Paid')")
            ->orderBy('requested_at', 'desc')
            ->paginate(15);

        // Revenue statistics - Daily, Monthly, Yearly
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        $thisYear = Carbon::now()->startOfYear();

        // Today's revenue (using paid_amount which includes discount)
        $todayRevenue = LabRequest::where('payment_status', 'Paid')
            ->whereDate('paid_at', $today)
            ->sum('paid_amount');

        $todayCount = LabRequest::where('payment_status', 'Paid')
            ->whereDate('paid_at', $today)
            ->count();

        // This Month's revenue
        $monthRevenue = LabRequest::where('payment_status', 'Paid')
            ->whereMonth('paid_at', $thisMonth->month)
            ->whereYear('paid_at', $thisMonth->year)
            ->sum('paid_amount');

        $monthCount = LabRequest::where('payment_status', 'Paid')
            ->whereMonth('paid_at', $thisMonth->month)
            ->whereYear('paid_at', $thisMonth->year)
            ->count();

        // This Year's revenue
        $yearRevenue = LabRequest::where('payment_status', 'Paid')
            ->whereYear('paid_at', $thisYear->year)
            ->sum('paid_amount');

        $yearCount = LabRequest::where('payment_status', 'Paid')
            ->whereYear('paid_at', $thisYear->year)
            ->count();

        // Filtered range revenue (based on applied filters)
        $filteredQuery = LabRequest::where('payment_status', 'Paid');
        if (!empty($filters['date_from'])) {
            $filteredQuery->whereDate('paid_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $filteredQuery->whereDate('paid_at', '<=', $filters['date_to']);
        }
        if (!empty($filters['month_filter'])) {
            $monthStart = Carbon::parse($filters['month_filter'] . '-01')->startOfMonth();
            $monthEnd = Carbon::parse($filters['month_filter'] . '-01')->endOfMonth();
            $filteredQuery->whereBetween('paid_at', [$monthStart, $monthEnd]);
        }

        $filteredRevenue = $filteredQuery->sum('paid_amount');
        $filteredCount = $filteredQuery->count();
        $avgPayment = $filteredCount > 0 ? $filteredRevenue / $filteredCount : 0;

        // Total pending payments
        $pendingCount = LabRequest::whereIn('payment_status', ['Unpaid', 'Pending Payment'])->count();
        $pendingAmount = LabRequest::whereIn('payment_status', ['Unpaid', 'Pending Payment'])->sum('total_amount');

        return view('lab-tests.payments.index', compact(
            'labRequests',
            'filters',
            'todayRevenue',
            'todayCount',
            'monthRevenue',
            'monthCount',
            'yearRevenue',
            'yearCount',
            'filteredRevenue',
            'filteredCount',
            'avgPayment',
            'pendingCount',
            'pendingAmount'
        ));
    }

    /**
     * Show payment entry form
     */
    public function create(LabTest $labTest)
    {
        $labTest->load(['patient', 'doctor', 'appointment']);
        
        // Check if already paid
        if ($labTest->isPaid()) {
            return redirect()->back()->with('error', 'This lab test has already been paid.');
        }

        $paymentMethods = LabTestPayment::getPaymentMethods();

        return view('lab-tests.payments.create', compact('labTest', 'paymentMethods'));
    }

    /**
     * Store payment and update lab test status
     */
    public function store(Request $request, LabTest $labTest)
    {
        // Check if already paid
        if ($labTest->isPaid()) {
            return redirect()->back()->with('error', 'This lab test has already been paid.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:Cash,Card,Insurance,Online',
            'transaction_id' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        // Create payment record
        $payment = LabTestPayment::create([
            'lab_test_id' => $labTest->id,
            'patient_id' => $labTest->patient_id,
            'receptionist_id' => Auth::id(),
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'transaction_id' => $validated['transaction_id'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'paid_at' => now(),
        ]);

        // Update lab test payment status
        $labTest->update([
            'payment_status' => 'Paid',
            'test_fee' => $validated['amount'],
        ]);

        // 🔔 Notify lab technician about payment completion
        \App\Services\NotificationService::notifyLabTechnicianPaymentComplete($labTest);

        return redirect()->route('lab-tests.payments.receipt', $payment)
            ->with('success', 'Payment recorded successfully. Generate receipt below.');
    }

    /**
     * Show payment details
     */
    public function show(LabTestPayment $payment)
    {
        $payment->load(['labTest.patient', 'labTest.doctor', 'receptionist']);

        return view('lab-tests.payments.show', compact('payment'));
    }

    /**
     * Show edit payment form
     */
    public function edit(LabTestPayment $payment)
    {
        $payment->load(['labTest.patient', 'labTest.doctor']);
        $paymentMethods = LabTestPayment::getPaymentMethods();

        return view('lab-tests.payments.edit', compact('payment', 'paymentMethods'));
    }

    /**
     * Update payment record
     */
    public function update(Request $request, LabTestPayment $payment)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:Cash,Card,Insurance,Online',
            'transaction_id' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $payment->update($validated);

        // Update lab test fee
        $payment->labTest->update(['test_fee' => $validated['amount']]);

        return redirect()->route('lab-tests.payments.show', $payment)
            ->with('success', '✅ Payment updated successfully!');
    }

    /**
     * Delete payment (unpay lab test)
     */
    public function destroy(LabTestPayment $payment)
    {
        $labTest = $payment->labTest;
        
        // Reset payment status
        $labTest->update([
            'payment_status' => 'Pending',
            'test_fee' => 0,
        ]);

        $payment->delete();

        return redirect()->route('lab-tests.payments.index')
            ->with('success', '✅ Payment record deleted. Lab test marked as unpaid.');
    }

    /**
     * Generate payment receipt PDF
     */
    public function generateReceipt(LabTestPayment $payment)
    {
        $payment->load(['labTest.patient', 'labTest.doctor', 'labTest.appointment', 'receptionist']);

        $pdf = Pdf::loadView('lab-tests.payments.receipt-pdf', compact('payment'));

        $fileName = 'Lab_Test_Receipt_' . $payment->id . '_' . now()->format('Ymd') . '.pdf';

        return $pdf->download($fileName);
    }
}

