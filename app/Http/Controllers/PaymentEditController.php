<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\Admission;
use App\Models\EmergencyBilling;
use App\Services\PaymentEditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PaymentEditController extends Controller
{
    protected $paymentEditService;

    public function __construct(PaymentEditService $paymentEditService)
    {
        $this->middleware('auth');
        $this->paymentEditService = $paymentEditService;
    }

    /**
     * Show edit payment form for Appointment
     */
    public function editAppointment(Appointment $appointment)
    {
        // Only Receptionist can edit payments
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $appointment->load(['patient', 'doctor', 'paymentReceiver']);
        $totalFee = (float)($appointment->consultation_fee ?? 0);
        if ($totalFee <= 0 && $appointment->doctor) {
            $totalFee = (float)($appointment->doctor->consultation_fee ?? 0);
        }
        
        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('payments.edit-appointment', compact('appointment', 'totalFee', 'accounts'));
    }

    /**
     * Update payment for Appointment
     */
    public function updateAppointment(Request $request, Appointment $appointment)
    {
        // Only Receptionist can edit payments
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'notes' => 'nullable|string',
        ]);

        try {
            $result = $this->paymentEditService->editAppointmentPayment(
                $appointment,
                (float)$validated['amount_paid'],
                $validated['payment_method'] ?? null,
                $validated['notes'] ?? null,
                (int)$validated['financial_account_id']
            );

            return redirect()->route('appointments.show', $appointment)
                ->with('success', "Payment updated successfully. Changed from $" . number_format($result['old_amount'], 2) . " to $" . number_format($result['new_amount'], 2));
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show edit payment form for Lab Request
     */
    public function editLabRequest(LabRequest $labRequest)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $labRequest->load(['patient', 'doctor', 'paymentReceiver', 'financialAccount']);
        $totalAmount = (float)($labRequest->total_amount ?? 0);
        
        // Try to find FinancialTransaction first (older system)
        $transaction = \App\Models\FinancialTransaction::where('source_type', \App\Models\LabRequest::class)
            ->where('source_id', $labRequest->id)
            ->where('transaction_type', 'income')
            ->orderBy('created_at', 'desc')
            ->first();
        
        // If no FinancialTransaction, try to find AccountingTransaction (newer system)
        if (!$transaction) {
            $accountingTransaction = \App\Models\AccountingTransaction::where('source_type', \App\Models\LabRequest::class)
                ->where('source_id', $labRequest->id)
                ->where('description', 'like', '%Payment%')
                ->orderBy('created_at', 'desc')
                ->first();
            
            if ($accountingTransaction) {
                // Find the cash account line (debit side) to get the payment amount and account
                $cashLine = $accountingTransaction->lines()
                    ->where('debit', '>', 0)
                    ->first();
                
                if ($cashLine) {
                    // Create a temporary FinancialTransaction-like object for compatibility
                    $transaction = (object)[
                        'id' => $accountingTransaction->id,
                        'amount' => $cashLine->debit,
                        'financial_account_id' => $cashLine->account_id,
                        'account' => $cashLine->account,
                        'created_at' => $accountingTransaction->created_at,
                        'transaction_type' => 'income',
                        'source_type' => \App\Models\LabRequest::class,
                        'source_id' => $labRequest->id,
                        'is_accounting_transaction' => true,
                        'accounting_transaction_id' => $accountingTransaction->id,
                    ];
                }
            }
        }
        
        if (!$transaction) {
            return redirect()->route('lab-requests.show', $labRequest)
                ->with('error', 'No payment transaction found to edit. Payment may have been processed using a different system.');
        }
        
        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('payments.edit-lab-request', compact('labRequest', 'totalAmount', 'accounts', 'transaction'));
    }

    /**
     * Update payment for Lab Request
     */
    public function updateLabRequest(Request $request, LabRequest $labRequest)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'notes' => 'nullable|string',
        ]);

        try {
            $result = $this->paymentEditService->editLabRequestPayment(
                $labRequest,
                (float)$validated['paid_amount'],
                $validated['payment_method'] ?? null,
                $validated['notes'] ?? null,
                (int)$validated['financial_account_id']
            );

            return redirect()->route('lab-requests.show', $labRequest)
                ->with('success', "Payment updated successfully. Changed from $" . number_format($result['old_amount'], 2) . " to $" . number_format($result['new_amount'], 2));
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show edit payment form for Radiology Request
     */
    public function editRadiologyRequest(RadiologyRequest $radiologyRequest)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        // CRITICAL: Lock payment edits if request is approved (EXACTLY like Lab Request)
        if ($radiologyRequest->approved) {
            return redirect()->route('radiology.requests.show', $radiologyRequest)
                ->with('error', 'Cannot edit payment: This radiology request has been approved and is locked from further payment edits.');
        }

        $radiologyRequest->load(['patient', 'doctor', 'paymentReceivedBy', 'financialAccount', 'financialTransactions.account']);
        $totalAmount = (float)($radiologyRequest->total_amount ?? 0);
        $discount = (float)($radiologyRequest->discount ?? 0);
        $amountAfterDiscount = max(0, $totalAmount - $discount);
        
        // Try to find FinancialTransaction first (older system)
        $transaction = \App\Models\FinancialTransaction::where('source_type', \App\Models\RadiologyRequest::class)
            ->where('source_id', $radiologyRequest->id)
            ->where('transaction_type', 'income')
            ->orderBy('created_at', 'desc')
            ->first();
        
        // If no FinancialTransaction, try to find AccountingTransaction (newer system)
        if (!$transaction) {
            $accountingTransaction = \App\Models\AccountingTransaction::where('source_type', \App\Models\RadiologyRequest::class)
                ->where('source_id', $radiologyRequest->id)
                ->where('description', 'like', '%Payment%')
                ->orderBy('created_at', 'desc')
                ->first();
            
            if ($accountingTransaction) {
                // Find the cash account line (debit side) to get the payment amount and account
                $cashLine = $accountingTransaction->lines()
                    ->where('debit', '>', 0)
                    ->first();
                
                if ($cashLine) {
                    // Create a temporary FinancialTransaction-like object for compatibility
                    $transaction = (object)[
                        'id' => $accountingTransaction->id,
                        'amount' => $cashLine->debit,
                        'financial_account_id' => $cashLine->account_id,
                        'account' => $cashLine->account,
                        'created_at' => $accountingTransaction->created_at,
                        'transaction_type' => 'income',
                        'source_type' => \App\Models\RadiologyRequest::class,
                        'source_id' => $radiologyRequest->id,
                        'is_accounting_transaction' => true,
                        'accounting_transaction_id' => $accountingTransaction->id,
                    ];
                }
            }
        }
        
        if (!$transaction) {
            return redirect()->route('radiology.requests.show', $radiologyRequest)
                ->with('error', 'No payment transaction found to edit. Payment may have been processed using a different system.');
        }
        
        // Calculate other transactions total (excluding the one being edited)
        // Check both FinancialTransaction and AccountingTransaction
        $otherTransactionsTotal = \App\Models\FinancialTransaction::where('source_type', \App\Models\RadiologyRequest::class)
            ->where('source_id', $radiologyRequest->id)
            ->where('transaction_type', 'income')
            ->where('id', '!=', (isset($transaction->is_accounting_transaction) ? 0 : $transaction->id))
            ->sum('amount');
        
        // Also sum accounting transactions (payment receipts)
        $otherAccountingTransactions = \App\Models\AccountingTransaction::where('source_type', \App\Models\RadiologyRequest::class)
            ->where('source_id', $radiologyRequest->id)
            ->where('description', 'like', '%Payment%')
            ->where('id', '!=', (isset($transaction->accounting_transaction_id) ? $transaction->accounting_transaction_id : 0))
            ->get();
        
        foreach ($otherAccountingTransactions as $accTrans) {
            $cashLine = $accTrans->lines()->where('debit', '>', 0)->first();
            if ($cashLine) {
                $otherTransactionsTotal += $cashLine->debit;
            }
        }
        
        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('payments.edit-radiology-request', compact('radiologyRequest', 'totalAmount', 'amountAfterDiscount', 'discount', 'transaction', 'otherTransactionsTotal', 'accounts'));
    }

    /**
     * Update payment for Radiology Request
     */
    public function updateRadiologyRequest(Request $request, RadiologyRequest $radiologyRequest)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        // CRITICAL: Lock payment edits if request is approved (EXACTLY like Lab Request)
        if ($radiologyRequest->approved) {
            return redirect()->route('radiology.requests.show', $radiologyRequest)
                ->with('error', 'Cannot update payment: This radiology request has been approved and is locked from further payment edits.');
        }

        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'notes' => 'nullable|string',
        ]);

        try {
            $result = $this->paymentEditService->editRadiologyRequestPayment(
                $radiologyRequest,
                (float)$validated['amount_paid'],
                $validated['payment_method'] ?? null,
                $validated['notes'] ?? null,
                (int)$validated['financial_account_id']
            );

            return redirect()->route('radiology.requests.show', $radiologyRequest)
                ->with('success', "Payment updated successfully. Changed from $" . number_format($result['old_amount'], 2) . " to $" . number_format($result['new_amount'], 2));
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show edit payment form for Surgery
     */
    public function editSurgery(Surgery $surgery)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $surgery->load(['patient', 'doctor', 'paymentReceivedBy', 'financialAccount']);
        $totalAmount = (float)($surgery->final_amount);
        
        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('payments.edit-surgery', compact('surgery', 'totalAmount', 'accounts'));
    }

    /**
     * Update payment for Surgery
     */
    public function updateSurgery(Request $request, Surgery $surgery)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'notes' => 'nullable|string',
        ]);

        try {
            $result = $this->paymentEditService->editSurgeryPayment(
                $surgery,
                (float)$validated['amount_paid'],
                $validated['payment_method'] ?? null,
                $validated['notes'] ?? null,
                (int)$validated['financial_account_id']
            );

            return redirect()->route('surgeries.show', $surgery)
                ->with('success', "Payment updated successfully. Changed from $" . number_format($result['old_amount'], 2) . " to $" . number_format($result['new_amount'], 2));
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show edit payment form for Admission
     */
    public function editAdmission(Admission $admission)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $admission->load(['patient', 'doctor', 'ward', 'paymentReceivedBy', 'financialAccount']);
        $totalAmount = (float)($admission->total_amount ?? 0);
        if ($totalAmount <= 0) {
            $totalAmount = $admission->calculateAdmissionCost();
        }
        
        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('payments.edit-admission', compact('admission', 'totalAmount', 'accounts'));
    }

    /**
     * Update payment for Admission
     */
    public function updateAdmission(Request $request, Admission $admission)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'notes' => 'nullable|string',
        ]);

        try {
            $result = $this->paymentEditService->editAdmissionPayment(
                $admission,
                (float)$validated['amount_paid'],
                $validated['payment_method'] ?? null,
                $validated['notes'] ?? null,
                (int)$validated['financial_account_id']
            );

            return redirect()->route('admissions.show', $admission)
                ->with('success', "Payment updated successfully. Changed from $" . number_format($result['old_amount'], 2) . " to $" . number_format($result['new_amount'], 2));
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show edit payment form for Emergency Billing
     */
    public function editEmergencyBilling(EmergencyBilling $emergencyBilling)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $emergencyBilling->load(['patient', 'collectedBy', 'financialAccount', 'services']);
        $totalAmount = (float)($emergencyBilling->total_amount ?? 0);
        
        // Get only Bank and Cash accounts for selection
        $accounts = \App\Models\FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('payments.edit-emergency-billing', compact('emergencyBilling', 'totalAmount', 'accounts'));
    }

    /**
     * Update payment for Emergency Billing
     */
    public function updateEmergencyBilling(Request $request, EmergencyBilling $emergencyBilling)
    {
        if (!in_array(strtolower(Auth::user()->role), ['receptionist', 'admin'])) {
            abort(403, 'Only Receptionist can edit payments');
        }

        $validated = $request->validate([
            'amount_paid' => 'required|numeric|min:0',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'notes' => 'nullable|string',
        ]);

        try {
            $result = $this->paymentEditService->editEmergencyBillingPayment(
                $emergencyBilling,
                (float)$validated['amount_paid'],
                $validated['notes'] ?? null,
                (int)$validated['financial_account_id']
            );

            return redirect()->route('emergency-billings.show', $emergencyBilling)
                ->with('success', "Payment updated successfully. Changed from $" . number_format($result['old_amount'], 2) . " to $" . number_format($result['new_amount'], 2));
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update payment: ' . $e->getMessage())->withInput();
        }
    }
}

