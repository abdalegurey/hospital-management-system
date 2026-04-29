<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AdmissionPayment;
use App\Services\AdmissionBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AdmissionPaymentController extends Controller
{
    protected $billingService;

    public function __construct(AdmissionBillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    /**
     * Display admission billing details
     */
    public function show(Admission $admission)
    {
        $admission->load(['patient', 'ward', 'doctor', 'payments.receivedBy']);
        $billing = $this->billingService->calculateBill($admission);
        $unpaidNights = $this->billingService->getUnpaidNights($admission);

        return view('admissions.billing', compact('admission', 'billing', 'unpaidNights'));
    }

    /**
     * Show payment form
     */
    public function create(Admission $admission)
    {
        $admission->load(['patient', 'ward', 'doctor']);
        $billing = $this->billingService->calculateBill($admission);
        $unpaidNights = $this->billingService->getUnpaidNights($admission);

        return view('admissions.payment', compact('admission', 'billing', 'unpaidNights'));
    }

    /**
     * Process payment
     */
    public function store(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|max:255',
            'payment_for_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
            'discount' => 'nullable|numeric|min:0',
            'discount_reason' => 'nullable|string|max:500',
        ]);

        try {
            // Apply discount if provided
            if (!empty($validated['discount']) && $validated['discount'] > 0) {
                $admission->discount += $validated['discount'];
                $admission->total_amount = $admission->calculateTotalAmount();
                
                // Add discount reason to notes
                $discountNote = "Discount: $" . number_format($validated['discount'], 2);
                if (!empty($validated['discount_reason'])) {
                    $discountNote .= " (Reason: " . $validated['discount_reason'] . ")";
                }
                
                $validated['notes'] = $validated['notes'] 
                    ? $validated['notes'] . " | " . $discountNote 
                    : $discountNote;
            }

            $paymentForDate = $validated['payment_for_date'] 
                ? Carbon::parse($validated['payment_for_date']) 
                : today();

            $payment = $this->billingService->processPayment(
                $admission,
                $validated['amount'],
                Auth::id(),
                $validated['payment_method'],
                $paymentForDate,
                $validated['notes'] ?? null
            );

            $successMessage = 'Payment of $' . number_format($validated['amount'], 2) . ' recorded successfully.';
            if (!empty($validated['discount']) && $validated['discount'] > 0) {
                $successMessage .= ' Discount of $' . number_format($validated['discount'], 2) . ' applied.';
            }

            return redirect()
                ->route('admissions.billing', $admission)
                ->with('success', '✅ ' . $successMessage);
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Failed to process payment: ' . $e->getMessage());
        }
    }

    /**
     * Apply discount to admission
     */
    public function applyDiscount(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'discount' => 'required|numeric|min:0',
            'reason' => 'nullable|string|max:500',
        ]);

        $admission->discount = $validated['discount'];
        $admission->total_amount = $admission->calculateTotalAmount();
        $admission->updatePaymentStatus();

        return redirect()
            ->route('admissions.billing', $admission)
            ->with('success', '✅ Discount of $' . number_format($validated['discount'], 2) . ' applied successfully!');
    }

    /**
     * Dashboard for receptionist - list all active admissions with billing
     */
    public function index(Request $request)
    {
        $statusFilter = $request->input('status', 'all'); // all, admitted, discharged
        $paymentFilter = $request->input('payment', 'all'); // all, paid, partial, unpaid

        $query = Admission::with(['patient', 'ward', 'doctor', 'payments']);

        // Status filter
        if ($statusFilter === 'admitted') {
            $query->whereIn('status', ['Admitted', 'Under Observation']);
        } elseif ($statusFilter === 'discharged') {
            $query->where('status', 'Discharged');
        }

        // Payment filter
        if ($paymentFilter === 'paid') {
            $query->where('payment_status', 'Paid');
        } elseif ($paymentFilter === 'partial') {
            $query->where('payment_status', 'Partial');
        } elseif ($paymentFilter === 'unpaid') {
            $query->where('payment_status', 'Unpaid');
        }

        $admissions = $query->orderByDesc('admission_date')->paginate(20);

        // Calculate billing for each admission
        $admissions->getCollection()->transform(function ($admission) {
            $admission->billing = $this->billingService->calculateBill($admission);
            return $admission;
        });

        // Statistics
        $activeAdmissions = Admission::whereIn('status', ['Admitted', 'Under Observation'])->count();
        $totalOutstanding = $this->billingService->getTotalOutstandingBalance();
        $todayIncome = $this->billingService->calculateDailyIncome(today());
        $monthlyIncome = $this->billingService->calculateMonthlyIncome(now()->month, now()->year);

        return view('receptionist.admissions', compact(
            'admissions',
            'activeAdmissions',
            'totalOutstanding',
            'todayIncome',
            'monthlyIncome',
            'statusFilter',
            'paymentFilter'
        ));
    }

    /**
     * Payment history for an admission
     */
    public function history(Admission $admission)
    {
        $admission->load(['patient', 'ward', 'doctor', 'payments.receivedBy']);
        $payments = $admission->payments()->orderByDesc('payment_date')->get();
        $billing = $this->billingService->calculateBill($admission);

        return view('admissions.payment_history', compact('admission', 'payments', 'billing'));
    }
}
