<?php

namespace App\Http\Controllers;

use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Services\ManualJournalInvoicePaymentService;
use App\Services\ManualJournalInvoiceService;
use App\Services\PatientDebtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ManualJournalInvoiceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function showPayment(Request $request, JournalEntry $journalEntry, PatientDebtService $patientDebtService)
    {
        $this->authorizePaymentCollection();

        $invoice = $patientDebtService->findManualJournalInvoiceById($journalEntry->id);
        if (! $invoice) {
            return redirect()->back()->with('error', 'This journal entry is not a manual service invoice or cannot be paid.');
        }

        if ((float) ($invoice['balance'] ?? 0) <= 0.009) {
            return redirect()->to($this->returnUrl($request))
                ->with('info', 'This invoice has already been fully paid.');
        }

        $accounts = FinancialAccount::query()
            ->where('status', 'active')
            ->whereIn('account_type', FinancialAccount::liquidityAccountTypes())
            ->orderBy('account_name')
            ->get();

        $returnRoute = $request->query('return', $invoice['service_type'] ?? '');

        return view('manual-journal-invoices.pay', compact('journalEntry', 'invoice', 'accounts', 'returnRoute'));
    }

    public function processPayment(
        Request $request,
        JournalEntry $journalEntry,
        ManualJournalInvoicePaymentService $paymentService,
        PatientDebtService $patientDebtService
    ) {
        $this->authorizePaymentCollection();

        $invoice = $patientDebtService->findManualJournalInvoiceById($journalEntry->id);
        if (! $invoice) {
            return redirect()->back()->with('error', 'This journal entry is not a manual service invoice.');
        }

        $balance = (float) ($invoice['balance'] ?? 0);

        $validated = $request->validate([
            'discount' => 'nullable|numeric|min:0|max:' . max(0, $balance),
            'amount_paid' => 'required|numeric|min:0.01',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'payment_method' => 'required|in:cash,card,mobile,bank_transfer,insurance,other',
            'payment_notes' => 'nullable|string|max:500',
            'return' => 'nullable|string|max:100',
        ]);

        $discount = max(0, (float) ($validated['discount'] ?? 0));
        $amountPaid = (float) $validated['amount_paid'];
        $maxCash = max(0, $balance - $discount);

        if ($amountPaid - $maxCash > 0.009) {
            return back()
                ->withErrors(['amount_paid' => 'Amount to pay cannot exceed $' . number_format($maxCash, 2) . ' after discount.'])
                ->withInput();
        }

        if ($amountPaid + $discount - $balance > 0.009) {
            return back()
                ->withErrors(['amount_paid' => 'Payment plus discount cannot exceed the balance due.'])
                ->withInput();
        }

        try {
            $paymentEntry = $paymentService->collectPayment(
                saleEntry: $journalEntry,
                cashAccountId: (int) $validated['financial_account_id'],
                amount: $amountPaid,
                discount: $discount,
                paymentMethod: $validated['payment_method'],
                notes: $validated['payment_notes'] ?? null
            );

            return redirect()->to($this->returnUrl($request, $validated['return'] ?? null))
                ->with('success', 'Payment collected successfully. Receipt journal: ' . $paymentEntry->entry_number);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    protected function authorizePaymentCollection(): void
    {
        $role = strtolower(trim(Auth::user()->role ?? ''));
        $hasSpatie = method_exists(Auth::user(), 'hasRole');
        $allowed = in_array($role, ['receptionist', 'admin', 'receptionalist'], true)
            || ($hasSpatie && (Auth::user()->hasRole('Receptionist') || Auth::user()->hasRole('Admin')));

        if (! $allowed) {
            abort(403, 'Only receptionists and admins can collect manual journal invoice payments.');
        }
    }

    protected function returnUrl(Request $request, ?string $serviceType = null): string
    {
        $serviceType = $serviceType ?: $request->query('return', '');
        $routeName = app(ManualJournalInvoiceService::class)->indexRouteForServiceType($serviceType);

        return route($routeName);
    }
}
