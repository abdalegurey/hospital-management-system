<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsManualJournalInvoices;
use App\Models\Surgery;
use App\Models\Doctor;
use App\Models\Revenue;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SurgeryPaymentController extends Controller
{
    use LoadsManualJournalInvoices;

    public function __construct()
    {
        $this->middleware('auth');
        // Receptionist, Admin, and Accountant can access payment methods
        // Accountant has read-only access (can view but not process payments)
        $this->middleware(function ($request, $next) {
            $userRole = Auth::user()->role;
            $hasSpatie = method_exists(Auth::user(), 'hasRole');
            // Check for both lowercase and capitalized variations, and Spatie roles
            $isReceptionist = in_array($userRole, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && (Auth::user()->hasRole('Receptionist') || Auth::user()->hasRole('Receptionalist')));
            $isAdmin = in_array($userRole, ['Admin', 'admin'], true) || ($hasSpatie && Auth::user()->hasRole('Admin'));
            $isAccountant = in_array($userRole, ['Accountant', 'accountant'], true) || ($hasSpatie && Auth::user()->hasRole('Accountant'));
            
            if (!($isReceptionist || $isAdmin || $isAccountant)) {
                abort(403, 'Only receptionists, admins, and accountants can access surgery payments.');
            }
            return $next($request);
        });
    }

    /**
     * Display all surgeries awaiting payment
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'start_date', 'end_date', 'payment_status', 'doctor_id']);
        $statusFilter = $filters['status'] ?? 'awaiting_payment';
        
        $surgeries = Surgery::with(['patient', 'doctor', 'paymentReceivedBy', 'cancelledBy', 'financialAccount', 'journalEntry', 'serviceAccountingLinks.journalEntry'])
            ->where(function($query) {
                // Show surgeries that are awaiting payment OR partially paid OR cancelled
                $query->whereIn('status', ['Pending Payment', 'pending_payment', 'awaiting_payment', 'Scheduled', 'scheduled'])
                      ->orWhere('payment_status', 'partially_paid')
                      ->orWhere('payment_status', 'pending')
                      ->orWhereIn('status', ['Cancelled', 'cancelled']);
            })
            ->when($filters['status'] ?? null, function ($query) use ($filters) {
                $status = $filters['status'];
                // Support both new and old status formats
                if ($status === 'Pending Payment') {
                    $query->whereIn('status', ['Pending Payment', 'pending_payment', 'awaiting_payment']);
                } elseif ($status === 'Cancelled') {
                    $query->whereIn('status', ['Cancelled', 'cancelled']);
                } elseif ($status === 'In Progress') {
                    $query->whereIn('status', ['In Progress', 'in_progress']);
                } elseif ($status === 'Completed') {
                    $query->whereIn('status', ['Completed', 'completed']);
                } elseif ($status === 'Scheduled') {
                    $query->whereIn('status', ['Scheduled', 'scheduled']);
                } else {
                    $query->where('status', $status);
                }
            })
            ->when($filters['search'] ?? null, function ($query) use ($filters) {
                $query->where('surgery_type', 'like', "%{$filters['search']}%")
                    ->orWhereHas('patient', function ($q) use ($filters) {
                        $q->where('first_name', 'like', "%{$filters['search']}%")
                          ->orWhere('last_name', 'like', "%{$filters['search']}%");
                    });
            })
            ->when($filters['doctor_id'] ?? null, function ($query) use ($filters) {
                $query->where('doctor_id', $filters['doctor_id']);
            })
            ->when($filters['payment_status'] ?? null, function ($query) use ($filters) {
                $paymentStatus = $filters['payment_status'];
                if (is_array($paymentStatus)) {
                    $query->whereIn('payment_status', $paymentStatus);
                } else {
                    $query->where('payment_status', $paymentStatus);
                }
            })
            ->when($filters['start_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('created_at', '>=', $filters['start_date']);
            })
            ->when($filters['end_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('created_at', '<=', $filters['end_date']);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        // Get all doctors for filter dropdown
        $doctors = Doctor::orderBy('first_name')->orderBy('last_name')->get();
        
        // Get filtered count
        $filteredCount = $surgeries->total();

        $manualJournalInvoices = $this->manualJournalInvoices($request, 'Surgery');

        return view('surgery-payments.index', compact('surgeries', 'filters', 'statusFilter', 'doctors', 'filteredCount', 'manualJournalInvoices'));
    }

    /**
     * Show payment form for a specific surgery
     */
    public function show(Surgery $surgery)
    {
        // Allow access if surgery is awaiting payment OR partially paid
        if ($surgery->payment_status === 'paid') {
            return redirect()->route('surgery-payments.index')
                ->with('info', 'This surgery has already been fully paid.');
        }

        $surgery->load(['patient', 'doctor']);
        
        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();
        
        return view('surgery-payments.payment-form', compact('surgery', 'accounts'));
    }

    /**
     * Process payment
     */
    public function processPayment(Request $request, Surgery $surgery)
    {
        // Only Receptionist and Admin can process payments (Accountant is read-only)
        $userRole = Auth::user()->role;
        $hasSpatie = method_exists(Auth::user(), 'hasRole');
        $isReceptionist = in_array($userRole, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
            ($hasSpatie && (Auth::user()->hasRole('Receptionist') || Auth::user()->hasRole('Receptionalist')));
        $isAdmin = in_array($userRole, ['Admin', 'admin'], true) || ($hasSpatie && Auth::user()->hasRole('Admin'));
        
        if (!($isReceptionist || $isAdmin)) {
            abort(403, 'Only receptionists and admins can process surgery payments. Accountants have read-only access.');
        }
        
        // Allow payment processing if surgery is awaiting payment OR partially paid
        if ($surgery->payment_status === 'paid') {
            return back()->with('error', 'This surgery has already been fully paid.');
        }

        // Get surgery cost (use surgery_cost, fallback to price for backward compatibility)
        $surgeryCost = $surgery->surgery_cost ?? $surgery->cost ?? $surgery->price ?? 0;

        $validated = $request->validate([
            'discount' => ['nullable', 'numeric', 'min:0', 'max:' . $surgeryCost],
            'amount_paid' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,card,mobile,bank_transfer,insurance,other',
            'payment_notes' => 'nullable|string|max:500',
            'financial_account_id' => 'required|exists:financial_accounts,id',
        ]);

        // Calculate final amount after discount
        $discount = $validated['discount'] ?? 0;
        $finalAmount = max(0, $surgeryCost - $discount);
        $existingPaid = $surgery->amount_paid ?? 0;
        $newPayment = $validated['amount_paid'];
        $newPaidTotal = $existingPaid + $newPayment;

        // Validate that cumulative payments do not exceed final amount
        if ($newPaidTotal - $finalAmount > 0.01) {
            return back()
                ->withErrors(['amount_paid' => "Amount paid cannot exceed the final amount after discount ($" . number_format($finalAmount, 2) . ")."])
                ->withInput();
        }

        if ($newPaidTotal > $finalAmount - 0.01 && $newPaidTotal > 0) {
            $newPaidTotal = $finalAmount;
        }

        $paymentStatus = 'pending';
        if ($newPaidTotal >= $finalAmount - 0.01 && $newPaidTotal > 0) {
            $paymentStatus = 'paid';
        } elseif ($newPaidTotal > 0) {
            $paymentStatus = 'partially_paid';
        }

        // Get financial account
        $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);

        DB::beginTransaction();
        try {
            // CRITICAL: When payment is made, automatically change status to "In Progress"
            $newStatus = $surgery->status;
            if ($newPaidTotal > 0 && in_array($paymentStatus, ['paid', 'partially_paid'])) {
                // Only change to In Progress if currently Pending Payment or Scheduled
                if (in_array($surgery->status, ['Pending Payment', 'pending_payment', 'awaiting_payment', 'Scheduled', 'scheduled'])) {
                    $newStatus = 'In Progress';
                }
            }

            // Update surgery with payment details
            $surgery->update([
                'discount' => $discount,
                'amount_paid' => $newPaidTotal,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $paymentStatus,
                'payment_received_by' => Auth::id(),
                'payment_date' => now(),
                'status' => $newStatus, // Auto-update status to In Progress when payment is made
                'receptionist_id' => Auth::id(),
                'notes' => $validated['payment_notes'] ?? $surgery->notes,
                'financial_account_id' => $account->id,
            ]);

            // Revenue recognition (gross) and Sales Discount (contra-revenue)
            $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
            $salesDiscountService->recordRevenueRecognitionIfMissing(
                sourceType: Surgery::class,
                sourceId: $surgery->id,
                grossAmount: $surgeryCost,
                discountAmount: $discount,
                transactionDate: $surgery->surgery_date ?? now(),
                description: "Surgery #{$surgery->id} Revenue"
            );
            // REV is only created once; discounts added later must update the recognition lines (same as payment edits).
            $salesDiscountService->syncRevenueRecognitionToCurrentDiscount(
                Surgery::class,
                $surgery->id,
                (float) $surgeryCost,
                (float) $discount
            );

            // Record payment receipt (Cash/AR)
            $salesDiscountService->recordPaymentReceipt(
                cashAccount: $account,
                sourceType: Surgery::class,
                sourceId: $surgery->id,
                amount: $newPayment,
                transactionDate: now(),
                description: "Surgery #{$surgery->id} Payment"
            );

            // Create revenue record
            Revenue::create([
                'receptionist_id' => Auth::id(),
                'source_type' => 'surgery',
                'amount' => $newPayment,
                'date' => now()->toDateString(),
                'reference_type' => 'Surgery',
                'reference_id' => $surgery->id,
                'notes' => $validated['payment_notes'] ?? "Surgery payment: {$surgery->surgery_type}",
            ]);

            // Send notifications
            if ($paymentStatus === 'paid') {
                NotificationService::notifyDoctorSurgeryPaid($surgery);
                NotificationService::notifySurgeryTeamPaymentConfirmed($surgery);
            }
            NotificationService::notifyReceptionistSurgeryPaymentConfirmed($surgery, Auth::user());

            DB::commit();

            app(\App\Services\AppointmentStatusService::class)
                ->tryMarkCompletedFromConsultation($surgery->appointment_id);

            return redirect()->route('surgery-payments.index')
                ->with('success', '✅ ' . ($paymentStatus === 'paid'
                    ? 'Payment confirmed successfully. Surgery team has been notified.'
                    : 'Partial payment recorded successfully.'));

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error processing payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Display all surgery payment history (paid, unpaid, partial)
     */
    public function paymentsHistory(Request $request)
    {
        $filters = $request->only(['search', 'payment_method', 'payment_status', 'start_date', 'end_date', 'doctor_id']);
        
        $query = Surgery::with(['patient', 'doctor', 'paymentReceivedBy', 'financialAccount']);

        // Show all surgeries, not just completed ones
        // Filter by payment status if provided
        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'Paid') {
                $query->where('amount_paid', '>', 0)
                      ->whereRaw('amount_paid >= (surgery_cost - COALESCE(discount, 0))');
            } elseif ($request->payment_status === 'Partial') {
                $query->where('amount_paid', '>', 0)
                      ->whereRaw('amount_paid < (surgery_cost - COALESCE(discount, 0))');
            } elseif ($request->payment_status === 'Unpaid') {
                $query->where(function($q) {
                    $q->whereNull('amount_paid')
                      ->orWhere('amount_paid', '<=', 0);
                });
            }
        } else {
            // Show all surgeries with any payment information
            $query->where(function($q) {
                $q->where('amount_paid', '>', 0)
                  ->orWhereNotNull('payment_date')
                  ->orWhere('status', 'awaiting_payment');
            });
        }

        $query->when($filters['search'] ?? null, function ($query) use ($filters) {
                $query->where('surgery_type', 'like', "%{$filters['search']}%")
                    ->orWhereHas('patient', function ($q) use ($filters) {
                        $q->where('first_name', 'like', "%{$filters['search']}%")
                          ->orWhere('last_name', 'like', "%{$filters['search']}%");
                    });
            })
            ->when($filters['doctor_id'] ?? null, function ($query) use ($filters) {
                $query->where('doctor_id', $filters['doctor_id']);
            })
            ->when($filters['payment_method'] ?? null, function ($query) use ($filters) {
                $query->where('payment_method', $filters['payment_method']);
            })
            ->when($filters['start_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('payment_date', '>=', $filters['start_date']);
            })
            ->when($filters['end_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('payment_date', '<=', $filters['end_date']);
            });

        $surgeries = $query->orderBy('payment_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        // Calculate statistics
        $totalRevenue = Surgery::where('amount_paid', '>', 0)->sum('amount_paid');
        $totalSurgeries = Surgery::count();
        $paidSurgeries = Surgery::where('amount_paid', '>', 0)
            ->whereRaw('amount_paid >= (surgery_cost - COALESCE(discount, 0))')
            ->count();

        // Get all doctors for filter dropdown
        $doctors = Doctor::orderBy('first_name')->orderBy('last_name')->get();
        
        // Get filtered count
        $filteredCount = $surgeries->total();

        return view('surgery-payments.history', compact('surgeries', 'filters', 'totalRevenue', 'totalSurgeries', 'paidSurgeries', 'doctors', 'filteredCount'));
    }
}


