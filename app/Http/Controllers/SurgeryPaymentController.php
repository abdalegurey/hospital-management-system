<?php

namespace App\Http\Controllers;

use App\Models\Surgery;
use App\Models\Revenue;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SurgeryPaymentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Only receptionist and admin can access payment methods
        $this->middleware(function ($request, $next) {
            $userRole = Auth::user()->role;
            $hasSpatie = method_exists(Auth::user(), 'hasRole');
            // Check for both lowercase and capitalized variations, and Spatie roles
            $isReceptionist = in_array($userRole, ['Receptionist', 'receptionist', 'Receptionalist', 'receptionalist'], true) ||
                ($hasSpatie && (Auth::user()->hasRole('Receptionist') || Auth::user()->hasRole('Receptionalist')));
            $isAdmin = in_array($userRole, ['Admin', 'admin'], true) || ($hasSpatie && Auth::user()->hasRole('Admin'));
            
            if (!($isReceptionist || $isAdmin)) {
                abort(403, 'Only receptionists can handle surgery payments.');
            }
            return $next($request);
        });
    }

    /**
     * Display all surgeries awaiting payment
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'start_date', 'end_date']);
        
        $surgeries = Surgery::with(['patient', 'doctor', 'paymentReceivedBy'])
            ->where('status', 'awaiting_payment')
            ->when($filters['search'] ?? null, function ($query) use ($filters) {
                $query->where('surgery_type', 'like', "%{$filters['search']}%")
                    ->orWhereHas('patient', function ($q) use ($filters) {
                        $q->where('first_name', 'like', "%{$filters['search']}%")
                          ->orWhere('last_name', 'like', "%{$filters['search']}%");
                    });
            })
            ->when($filters['start_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('created_at', '>=', $filters['start_date']);
            })
            ->when($filters['end_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('created_at', '<=', $filters['end_date']);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('surgery-payments.index', compact('surgeries', 'filters'));
    }

    /**
     * Show payment form for a specific surgery
     */
    public function show(Surgery $surgery)
    {
        if ($surgery->status !== 'awaiting_payment') {
            return redirect()->route('surgery-payments.index')
                ->with('error', 'This surgery is not awaiting payment.');
        }

        $surgery->load(['patient', 'doctor']);
        return view('surgery-payments.payment-form', compact('surgery'));
    }

    /**
     * Process payment
     */
    public function processPayment(Request $request, Surgery $surgery)
    {
        if ($surgery->status !== 'awaiting_payment') {
            return back()->with('error', 'This surgery is not awaiting payment.');
        }

        // Get surgery cost (use surgery_cost, fallback to price for backward compatibility)
        $surgeryCost = $surgery->surgery_cost ?? $surgery->cost ?? $surgery->price ?? 0;

        $validated = $request->validate([
            'discount' => ['nullable', 'numeric', 'min:0', 'max:' . $surgeryCost],
            'amount_paid' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,card,mobile,bank_transfer,insurance,other',
            'payment_notes' => 'nullable|string|max:500',
        ]);

        // Calculate final amount after discount
        $discount = $validated['discount'] ?? 0;
        $finalAmount = max(0, $surgeryCost - $discount);

        // Validate that amount_paid matches final amount (or is less if partial payment allowed)
        if ($validated['amount_paid'] > $finalAmount) {
            return back()
                ->withErrors(['amount_paid' => "Amount paid cannot exceed the final amount after discount ($" . number_format($finalAmount, 2) . ")."])
                ->withInput();
        }

        DB::beginTransaction();
        try {
            // Update surgery with payment details
            $surgery->update([
                'discount' => $discount,
                'amount_paid' => $validated['amount_paid'],
                'payment_method' => $validated['payment_method'],
                'payment_received_by' => Auth::id(),
                'payment_date' => now(),
                'status' => 'completed',
            ]);

            // Create revenue record
            Revenue::create([
                'receptionist_id' => Auth::id(),
                'source_type' => 'surgery',
                'amount' => $validated['amount_paid'],
                'date' => now()->toDateString(),
                'reference_type' => 'Surgery',
                'reference_id' => $surgery->id,
                'notes' => $validated['payment_notes'] ?? "Surgery payment: {$surgery->surgery_type}",
            ]);

            // Send notifications
            NotificationService::notifyDoctorSurgeryPaid($surgery);
            NotificationService::notifyReceptionistSurgeryPaymentConfirmed($surgery, Auth::user());

            DB::commit();

            return redirect()->route('surgery-payments.index')
                ->with('success', 'Payment confirmed successfully. Revenue updated and doctor notified.');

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
        $filters = $request->only(['search', 'payment_method', 'payment_status', 'start_date', 'end_date']);
        
        $query = Surgery::with(['patient', 'doctor', 'paymentReceivedBy']);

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

        return view('surgery-payments.history', compact('surgeries', 'filters', 'totalRevenue', 'totalSurgeries', 'paidSurgeries'));
    }
}

