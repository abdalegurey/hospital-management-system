<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    /**
     * Display all payments
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'payment_method', 'start_date', 'end_date']);

        $payments = Payment::with(['invoice.patient', 'processedBy'])
            ->when($filters['search'] ?? null, function ($query) use ($filters) {
                $query->whereHas('invoice', function ($q) use ($filters) {
                    $q->where('invoice_number', 'like', "%{$filters['search']}%")
                      ->orWhereHas('patient', function ($p) use ($filters) {
                          $p->where('first_name', 'like', "%{$filters['search']}%")
                            ->orWhere('last_name', 'like', "%{$filters['search']}%");
                      });
                });
            })
            ->when($filters['status'] ?? null, function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when($filters['payment_method'] ?? null, function ($query) use ($filters) {
                $query->where('payment_method', $filters['payment_method']);
            })
            ->when($filters['start_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('payment_date', '>=', $filters['start_date']);
            })
            ->when($filters['end_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('payment_date', '<=', $filters['end_date']);
            })
            ->orderBy('payment_date', 'desc')
            ->paginate(15);

        $statusOptions = Payment::getStatusOptions();
        $paymentMethods = Payment::getPaymentMethods();

        return view('payments.index', compact('payments', 'statusOptions', 'paymentMethods', 'filters'));
    }

    /**
     * Show form to record payment
     */
    public function create()
    {
        $invoices = Invoice::where('status', '!=', 'Paid')
            ->with('patient')
            ->orderBy('created_at', 'desc')
            ->get();

        $paymentMethods = Payment::getPaymentMethods();

        return view('payments.create', compact('invoices', 'paymentMethods'));
    }

    /**
     * Create payment form for specific invoice
     */
    public function createForInvoice(Invoice $invoice)
    {
        $paymentMethods = Payment::getPaymentMethods();

        return view('payments.create-for-invoice', compact('invoice', 'paymentMethods'));
    }

    /**
     * Store payment record
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Card,Insurance,Check,Online',
            'transaction_id' => 'nullable|string|max:255',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $payment = Payment::create([
            ...$validated,
            'status' => 'Completed',
            'payment_date' => now(),
            'processed_by' => Auth::id(),
        ]);

        // ✅ Update invoice status if fully paid
        $invoice = $payment->invoice;
        $totalPaid = $invoice->payments()->where('status', 'Completed')->sum('amount');

        if ($totalPaid >= $invoice->final_amount) {
            $invoice->update(['status' => 'Paid']);
        } elseif ($totalPaid > 0) {
            $invoice->update(['status' => 'Partial']);
        }

        return redirect()->route('payments.index')
            ->with('success', '✅ Payment recorded successfully!');
    }

    /**
     * Display payment details
     */
    public function show(Payment $payment)
    {
        $payment->load(['invoice.patient', 'processedBy']);
        return view('payments.show', compact('payment'));
    }

    /**
     * Edit payment
     */
    public function edit(Payment $payment)
    {
        $paymentMethods = Payment::getPaymentMethods();
        $statusOptions = Payment::getStatusOptions();

        return view('payments.edit', compact('payment', 'paymentMethods', 'statusOptions'));
    }

    /**
     * Update payment
     */
    public function update(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Card,Insurance,Check,Online',
            'status' => 'required|in:Pending,Completed,Failed,Refunded',
            'transaction_id' => 'nullable|string|max:255',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $payment->update($validated);

        return redirect()->route('payments.show', $payment)
            ->with('success', '✅ Payment updated successfully!');
    }

    /**
     * Delete payment
     */
    public function destroy(Payment $payment)
    {
        $invoice = $payment->invoice;
        $payment->delete();

        // Recalculate invoice status
        $totalPaid = $invoice->payments()->where('status', 'Completed')->sum('amount');
        if ($totalPaid >= $invoice->final_amount) {
            $invoice->update(['status' => 'Paid']);
        } elseif ($totalPaid > 0) {
            $invoice->update(['status' => 'Partial']);
        } else {
            $invoice->update(['status' => 'Pending']);
        }

        return redirect()->route('payments.index')
            ->with('success', '✅ Payment deleted successfully!');
    }

    /**
     * Generate payment report (PDF)
     */
    public function report(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'payment_method' => 'nullable|string',
        ]);

        $payments = Payment::with('invoice')
            ->when($validated['start_date'] ?? null, function ($query) use ($validated) {
                $query->whereDate('payment_date', '>=', $validated['start_date']);
            })
            ->when($validated['end_date'] ?? null, function ($query) use ($validated) {
                $query->whereDate('payment_date', '<=', $validated['end_date']);
            })
            ->when($validated['payment_method'] ?? null, function ($query) use ($validated) {
                $query->where('payment_method', $validated['payment_method']);
            })
            ->get();

        $totalAmount = $payments->sum('amount');

        return view('payments.report', compact('payments', 'totalAmount', 'validated'));
    }
}

















