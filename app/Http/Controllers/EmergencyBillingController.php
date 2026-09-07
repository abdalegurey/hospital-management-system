<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LoadsManualJournalInvoices;
use App\Models\EmergencyBilling;
use App\Models\EmergencyService;
use App\Models\Patient;
use App\Models\Revenue;
use App\Models\FinancialTransaction;
use App\Services\EmergencyBillingService;
use App\Services\FinancialTransactionService;
use App\Services\PaymentEditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class EmergencyBillingController extends Controller
{
    use LoadsManualJournalInvoices;

    protected $billingService;
    protected $transactionService;
    protected $paymentEditService;

    public function __construct(
        EmergencyBillingService $billingService,
        FinancialTransactionService $transactionService,
        PaymentEditService $paymentEditService
    ) {
        $this->middleware('auth');
        $this->billingService = $billingService;
        $this->transactionService = $transactionService;
        $this->paymentEditService = $paymentEditService;
    }

    /**
     * Display a listing of emergency billings
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', EmergencyBilling::class);

        $filters = $request->only(['search', 'payment_status', 'start_date', 'end_date']);
        
        $query = EmergencyBilling::with(['patient', 'collectedBy', 'financialAccount', 'services', 'serviceAccountingLinks.journalEntry'])
            ->when($filters['search'] ?? null, function ($q) use ($filters) {
                $q->whereHas('patient', function ($query) use ($filters) {
                    $query->where('first_name', 'like', "%{$filters['search']}%")
                        ->orWhere('last_name', 'like', "%{$filters['search']}%");
                });
            })
            ->when($filters['payment_status'] ?? null, function ($q) use ($filters) {
                $paymentStatus = $filters['payment_status'];
                if (is_array($paymentStatus)) {
                    $q->whereIn('payment_status', $paymentStatus);
                } else {
                    $q->where('payment_status', $paymentStatus);
                }
            })
            ->when($filters['start_date'] ?? null, function ($q) use ($filters) {
                $q->whereDate('created_at', '>=', $filters['start_date']);
            })
            ->when($filters['end_date'] ?? null, function ($q) use ($filters) {
                $q->whereDate('created_at', '<=', $filters['end_date']);
            })
            ->orderBy('created_at', 'desc');

        $billings = $query->paginate(15);

        $manualJournalInvoices = $this->manualJournalInvoices($request, 'Emergency');

        return view('emergency-billings.index', compact('billings', 'filters', 'manualJournalInvoices'));
    }

    /**
     * Show the form for creating a new emergency billing
     */
    public function create(Request $request)
    {
        $this->authorize('create', EmergencyBilling::class);

        $patients = Patient::orderBy('first_name')->get();
        $services = EmergencyService::where('status', 'active')->orderBy('service_name')->get();
        
        $selectedPatientId = $request->get('patient_id');

        return view('emergency-billings.create', compact('patients', 'services', 'selectedPatientId'));
    }

    /**
     * Store a newly created emergency billing
     */
    public function store(Request $request)
    {
        $this->authorize('create', EmergencyBilling::class);

            $validated = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'service_ids' => 'required|array|min:1',
                'service_ids.*' => 'exists:emergency_services,id',
                'discount' => 'nullable|numeric|min:0',
                'payment_status' => 'required|in:Paid,Partial,Unpaid',
                'amount_paid' => $request->payment_status === 'Unpaid' ? 'nullable|numeric|min:0' : 'required|numeric|min:0',
                'financial_account_id' => $request->payment_status === 'Unpaid' ? 'nullable|exists:financial_accounts,id' : 'required|exists:financial_accounts,id',
                'payment_date' => 'nullable|date',
                'notes' => 'nullable|string',
            ]);

        DB::beginTransaction();
        try {
            // Get selected services
            $services = EmergencyService::whereIn('id', $validated['service_ids'])
                ->where('status', 'active')
                ->get();

            if ($services->isEmpty()) {
                return back()->withErrors(['service_ids' => 'At least one active service must be selected.'])->withInput();
            }

            // Calculate subtotal
            $subtotal = $services->sum('price');
            $discount = (float)($validated['discount'] ?? 0);
            $totalAmount = max(0, $subtotal - $discount);
            [$amountPaid, $remainingBalance] = $this->normalizeEmergencyPayment(
                $totalAmount,
                (float) ($validated['amount_paid'] ?? 0),
                $validated['payment_status']
            );

            // Create emergency billing
            $billing = EmergencyBilling::create([
                'patient_id' => $validated['patient_id'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'amount_paid' => $amountPaid,
                'remaining_balance' => $remainingBalance,
                'payment_status' => $validated['payment_status'],
                'financial_account_id' => $validated['financial_account_id'] ?? null,
                'payment_date' => $validated['payment_date'] ?? now(),
                'collected_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Attach services with prices at time of billing
            foreach ($services as $service) {
                $billing->services()->attach($service->id, [
                    'service_price' => $service->price,
                ]);
            }

            // Revenue recognition (gross) and Sales Discount (contra-revenue)
            $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
            $salesDiscountService->recordRevenueRecognitionIfMissing(
                sourceType: EmergencyBilling::class,
                sourceId: $billing->id,
                grossAmount: $subtotal,
                discountAmount: $discount,
                transactionDate: $billing->created_at ?? now(),
                description: "Emergency Billing #{$billing->id} Revenue"
            );

            $salesDiscountService->applyDiscountAdjustmentIfNeeded(
                sourceType: EmergencyBilling::class,
                sourceId: $billing->id,
                discountAmount: $discount,
                transactionDate: $billing->created_at ?? now(),
                description: "Emergency Billing #{$billing->id} Discount"
            );

            // Record payment receipt (Cash/AR)
            if ($amountPaid > 0 && !empty($validated['financial_account_id'])) {
                $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
                $salesDiscountService->recordPaymentReceipt(
                    cashAccount: $account,
                    sourceType: EmergencyBilling::class,
                    sourceId: $billing->id,
                    amount: $amountPaid,
                    transactionDate: $validated['payment_date'] ? \Carbon\Carbon::parse($validated['payment_date']) : now(),
                    description: "Emergency Billing #{$billing->id} Payment"
                );

                // Create revenue record (net cash receipt only)
                $paymentDate = $validated['payment_date'] ? \Carbon\Carbon::parse($validated['payment_date']) : now();
                Revenue::create([
                    'receptionist_id' => Auth::id(),
                    'source_type' => 'emergency',
                    'amount' => $amountPaid,
                    'date' => $paymentDate->format('Y-m-d'),
                    'reference_type' => 'EmergencyBilling',
                    'reference_id' => $billing->id,
                    'notes' => $validated['notes'] ?? "Emergency billing payment",
                ]);
            }

            DB::commit();

            return redirect()->route('emergency-billings.show', $billing)
                ->with('success', '✅ Emergency billing created successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error creating billing: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Display the specified emergency billing
     */
    public function show(EmergencyBilling $emergencyBilling)
    {
        $this->authorize('view', $emergencyBilling);

        $emergencyBilling->load(['patient', 'collectedBy', 'financialAccount', 'services', 'editLogs.user']);
        $billing = $this->billingService->calculateBill($emergencyBilling);

        return view('emergency-billings.show', compact('emergencyBilling', 'billing'));
    }

    /**
     * Show collect payment form
     */
    public function collectPayment(EmergencyBilling $emergencyBilling)
    {
        $this->authorize('update', $emergencyBilling);

        // Only allow collecting payment if there's a remaining balance
        if ($emergencyBilling->payment_status === 'Paid' && $emergencyBilling->remaining_balance <= 0) {
            return redirect()->route('emergency-billings.show', $emergencyBilling)
                ->with('error', 'This billing is already fully paid.');
        }

        $emergencyBilling->load(['patient', 'services', 'financialAccount']);
        $billing = $this->billingService->calculateBill($emergencyBilling);
        
        // Get only Bank and Cash accounts for payment
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('emergency-billings.collect-payment', compact('emergencyBilling', 'billing', 'accounts'));
    }

    /**
     * Process payment collection
     */
    public function processPayment(Request $request, EmergencyBilling $emergencyBilling)
    {
        $this->authorize('update', $emergencyBilling);

        $billing = $this->billingService->calculateBill($emergencyBilling);
        
        $validated = $request->validate([
            'discount' => 'nullable|numeric|min:0|max:' . $billing['subtotal'],
            'amount_paid' => 'required|numeric|min:0.01',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'payment_notes' => 'nullable|string|max:500',
        ]);

        // Recalculate totals with new discount
        $subtotal = $billing['subtotal'];
        $newDiscount = (float)($validated['discount'] ?? $billing['discount']);
        $newTotalAmount = max(0, $subtotal - $newDiscount);
        
        // Calculate remaining balance with new discount
        $currentAmountPaid = (float)$emergencyBilling->amount_paid ?? 0;
        $remainingBalance = max(0, $newTotalAmount - $currentAmountPaid);
        
        // Validate amount doesn't exceed remaining balance
        $amountToCollect = (float)$validated['amount_paid'];
        if ($amountToCollect > $remainingBalance) {
            return back()->withErrors(['amount_paid' => 'Amount cannot exceed remaining balance of $' . number_format($remainingBalance, 2)])->withInput();
        }
        
        $newTotalPaid = min($newTotalAmount, $currentAmountPaid + $amountToCollect);
        $newRemainingBalance = max(0, $newTotalAmount - $newTotalPaid);

        // Determine payment status
        if ($newRemainingBalance <= 0.01) {
            $paymentStatus = 'Paid';
            $newTotalPaid = $newTotalAmount;
            $newRemainingBalance = 0;
        } elseif ($newTotalPaid > 0) {
            $paymentStatus = 'Partial';
        } else {
            $paymentStatus = 'Unpaid';
        }

        DB::beginTransaction();
        try {
            // Update emergency billing
            $emergencyBilling->update([
                'discount' => $newDiscount,
                'subtotal' => $subtotal,
                'total_amount' => $newTotalAmount,
                'amount_paid' => $newTotalPaid,
                'remaining_balance' => $newRemainingBalance,
                'payment_status' => $paymentStatus,
                'payment_date' => now(),
                'collected_by' => Auth::id(),
                'financial_account_id' => $validated['financial_account_id'],
            ]);

            // Revenue recognition (gross) and Sales Discount (contra-revenue)
            $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
            $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
            $salesDiscountService->recordRevenueRecognitionIfMissing(
                sourceType: EmergencyBilling::class,
                sourceId: $emergencyBilling->id,
                grossAmount: $subtotal,
                discountAmount: $newDiscount,
                transactionDate: $emergencyBilling->created_at ?? now(),
                description: "Emergency Billing #{$emergencyBilling->id} Revenue"
            );

            $salesDiscountService->applyDiscountAdjustmentIfNeeded(
                sourceType: EmergencyBilling::class,
                sourceId: $emergencyBilling->id,
                discountAmount: $newDiscount,
                transactionDate: $emergencyBilling->created_at ?? now(),
                description: "Emergency Billing #{$emergencyBilling->id} Discount"
            );

            // Record payment receipt (Cash/AR)
            $salesDiscountService->recordPaymentReceipt(
                cashAccount: $account,
                sourceType: EmergencyBilling::class,
                sourceId: $emergencyBilling->id,
                amount: $amountToCollect,
                transactionDate: now(),
                description: "Emergency Billing #{$emergencyBilling->id} Payment"
            );

            // Create revenue record
            Revenue::create([
                'receptionist_id' => Auth::id(),
                'source_type' => 'emergency',
                'amount' => $amountToCollect,
                'date' => now()->format('Y-m-d'),
                'reference_type' => 'EmergencyBilling',
                'reference_id' => $emergencyBilling->id,
                'notes' => $validated['payment_notes'] ?? "Emergency billing payment collected",
            ]);

            DB::commit();

            return redirect()->route('emergency-billings.show', $emergencyBilling)
                ->with('success', '✅ Payment collected successfully! Amount collected: $' . number_format($amountToCollect, 2) . '. Total paid: $' . number_format($newTotalPaid, 2));
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing payment
     */
    public function edit(EmergencyBilling $emergencyBilling)
    {
        $this->authorize('update', $emergencyBilling);

        $emergencyBilling->load(['patient', 'services', 'financialAccount']);
        $billing = $this->billingService->calculateBill($emergencyBilling);
        
        // Get only Bank and Cash accounts for payment
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('emergency-billings.edit', compact('emergencyBilling', 'billing', 'accounts'));
    }

    /**
     * Update the payment
     */
    public function update(Request $request, EmergencyBilling $emergencyBilling)
    {
        $this->authorize('update', $emergencyBilling);

        $validated = $request->validate([
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'exists:emergency_services,id',
            'discount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|in:Paid,Partial,Unpaid',
            'amount_paid' => $request->payment_status === 'Unpaid' ? 'nullable|numeric|min:0' : 'required|numeric|min:0',
            'financial_account_id' => $request->payment_status === 'Unpaid' ? 'nullable|exists:financial_accounts,id' : 'required|exists:financial_accounts,id',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $services = EmergencyService::whereIn('id', $validated['service_ids'])
                ->where('status', 'active')
                ->get();

            if ($services->isEmpty()) {
                return back()->withErrors(['service_ids' => 'At least one active service must be selected.'])->withInput();
            }

            $subtotal = $services->sum('price');
            $discount = (float)($validated['discount'] ?? 0);
            $totalAmount = max(0, $subtotal - $discount);
            [$newAmountPaid, $remainingBalance] = $this->normalizeEmergencyPayment(
                $totalAmount,
                (float) ($validated['amount_paid'] ?? 0),
                $validated['payment_status']
            );

            // Check if there's an existing transaction (FinancialTransaction or AccountingTransaction)
            $existingFinancialTransaction = FinancialTransaction::where('source_type', EmergencyBilling::class)
                ->where('source_id', $emergencyBilling->id)
                ->where('transaction_type', 'income')
                ->first();
            
            $existingAccountingTransaction = \App\Models\AccountingTransaction::where('source_type', EmergencyBilling::class)
                ->where('source_id', $emergencyBilling->id)
                ->where('description', 'like', '%Payment%')
                ->first();
            
            $hasExistingTransaction = $existingFinancialTransaction || $existingAccountingTransaction;

            if ($hasExistingTransaction && $newAmountPaid > 0 && !empty($validated['financial_account_id'])) {
                // Use PaymentEditService for financial accuracy when editing existing payment
                $this->paymentEditService->editEmergencyBillingPayment(
                    $emergencyBilling,
                    $newAmountPaid,
                    $validated['notes'] ?? null,
                    $validated['financial_account_id'],
                    $discount,
                    $subtotal
                );
            } elseif ($newAmountPaid > 0 && !empty($validated['financial_account_id'])) {
                // No existing transaction, create revenue recognition and receipt
                $account = \App\Models\FinancialAccount::findOrFail($validated['financial_account_id']);
                $salesDiscountService = app(\App\Services\SalesDiscountAccountingService::class);
                $salesDiscountService->recordRevenueRecognitionIfMissing(
                    sourceType: EmergencyBilling::class,
                    sourceId: $emergencyBilling->id,
                    grossAmount: $subtotal,
                    discountAmount: $discount,
                    transactionDate: $emergencyBilling->created_at ?? now(),
                    description: "Emergency Billing #{$emergencyBilling->id} Revenue"
                );

                $salesDiscountService->applyDiscountAdjustmentIfNeeded(
                    sourceType: EmergencyBilling::class,
                    sourceId: $emergencyBilling->id,
                    discountAmount: $discount,
                    transactionDate: $emergencyBilling->created_at ?? now(),
                    description: "Emergency Billing #{$emergencyBilling->id} Discount"
                );

                $salesDiscountService->recordPaymentReceipt(
                    cashAccount: $account,
                    sourceType: EmergencyBilling::class,
                    sourceId: $emergencyBilling->id,
                    amount: $newAmountPaid,
                    transactionDate: now(),
                    description: "Emergency Billing #{$emergencyBilling->id} Payment"
                );

                // Create revenue record (net cash receipt)
                $paymentDate = $emergencyBilling->payment_date ?? now();
                Revenue::create([
                    'receptionist_id' => Auth::id(),
                    'source_type' => 'emergency',
                    'amount' => $newAmountPaid,
                    'date' => \Carbon\Carbon::parse($paymentDate)->format('Y-m-d'),
                    'reference_type' => 'EmergencyBilling',
                    'reference_id' => $emergencyBilling->id,
                    'notes' => $validated['notes'] ?? "Emergency billing payment",
                ]);
            } elseif ($hasExistingTransaction && ($newAmountPaid == 0 || empty($validated['financial_account_id']))) {
                // Removing payment (setting to Unpaid) - reverse the transaction
                if ($existingFinancialTransaction) {
                    $account = $existingFinancialTransaction->account;
                    if ($account) {
                        $account->debit($existingFinancialTransaction->amount);
                        $account->save();
                    }
                    $existingFinancialTransaction->delete();
                } elseif ($existingAccountingTransaction) {
                    // Handle AccountingTransaction reversal
                    $cashLine = $existingAccountingTransaction->lines()->where('debit', '>', 0)->first();
                    if ($cashLine) {
                        $account = $cashLine->account;
                        $amount = $cashLine->debit;
                        // Reverse: credit cash (decrease), debit AR (increase)
                        $account->increment('current_balance', -$amount);
                        $account->save();
                        
                        $arLine = $existingAccountingTransaction->lines()->where('credit', '>', 0)->first();
                        if ($arLine && $arLine->account) {
                            $arLine->account->increment('current_balance', $amount);
                            $arLine->account->save();
                        }
                    }
                    $existingAccountingTransaction->delete();
                }
                
                // Delete revenue records
                Revenue::where('reference_type', 'EmergencyBilling')
                    ->where('reference_id', $emergencyBilling->id)
                    ->delete();
            }

            // Update services attached to the billing
            $emergencyBilling->services()->sync($services->mapWithKeys(function ($service) {
                return [$service->id => ['service_price' => $service->price]];
            })->toArray());

            // Update other fields in EmergencyBilling
            $emergencyBilling->update([
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'amount_paid' => $newAmountPaid,
                'remaining_balance' => $remainingBalance,
                'payment_status' => $validated['payment_status'],
                'financial_account_id' => $validated['financial_account_id'] ?? null,
                'notes' => $validated['notes'] ?? $emergencyBilling->notes,
            ]);

            DB::commit();
            return redirect()->route('emergency-billings.show', $emergencyBilling)
                ->with('success', '✅ Emergency billing updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified emergency billing
     */
    public function destroy(EmergencyBilling $emergencyBilling)
    {
        $this->authorize('delete', $emergencyBilling);

        DB::beginTransaction();
        try {
            // Reverse any associated financial transactions
            $transaction = FinancialTransaction::where('source_type', EmergencyBilling::class)
                ->where('source_id', $emergencyBilling->id)
                ->where('transaction_type', 'income')
                ->first();

            if ($transaction && $transaction->amount > 0) {
                $account = $transaction->account;
                if ($account) {
                    $account->debit($transaction->amount);
                    $account->save();
                }
                $transaction->delete();
            }

            // Delete associated revenue records
            Revenue::where('reference_type', 'EmergencyBilling')
                ->where('reference_id', $emergencyBilling->id)
                ->delete();

            // Delete the emergency billing (this will cascade delete related records via model events if configured)
            $emergencyBilling->services()->detach();
            $emergencyBilling->editLogs()->delete();
            $emergencyBilling->delete();

            DB::commit();

            return redirect()->route('emergency-billings.index')
                ->with('success', '✅ Emergency billing deleted successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete emergency billing: ' . $e->getMessage());
        }
    }

    /**
     * Generate PDF invoice
     */
    public function generatePdf(EmergencyBilling $emergencyBilling)
    {
        $this->authorize('view', $emergencyBilling);

        $emergencyBilling->load(['patient', 'collectedBy', 'financialAccount', 'services']);
        $billing = $this->billingService->calculateBill($emergencyBilling);

        $pdf = Pdf::loadView('emergency-billings.pdf', compact('emergencyBilling', 'billing'))
            ->setPaper('a5', 'portrait');

        $fileName = 'Emergency_Billing_' . $emergencyBilling->id . '_' . $emergencyBilling->patient->first_name . '_' . $emergencyBilling->patient->last_name . '_' . date('Y-m-d') . '.pdf';

        return $pdf->stream($fileName);
    }

    /**
     * Print view (browser print)
     */
    public function print(EmergencyBilling $emergencyBilling)
    {
        $this->authorize('view', $emergencyBilling);

        $emergencyBilling->load(['patient', 'collectedBy', 'financialAccount', 'services']);
        $billing = $this->billingService->calculateBill($emergencyBilling);

        return view('emergency-billings.print', compact('emergencyBilling', 'billing'));
    }

    /**
     * @return array{0: float, 1: float} [amountPaid, remainingBalance]
     */
    private function normalizeEmergencyPayment(float $totalAmount, float $amountPaid, string $paymentStatus): array
    {
        $amountPaid = max(0, $amountPaid);

        if ($paymentStatus === 'Paid') {
            $amountPaid = $totalAmount;
        } else {
            $amountPaid = min($amountPaid, $totalAmount);
        }

        return [$amountPaid, max(0, $totalAmount - $amountPaid)];
    }
}
