<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function create()
    {
        $patients = Patient::orderBy('first_name')->get();
        return view('billing.create', compact('patients'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'nullable|exists:patients,id',
            'patient_name' => 'nullable|string|max:255',
            'due_date' => 'nullable|date',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'status' => 'required|in:paid,unpaid,partial',
            'amount_paid' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        // If patient_id not provided, create a minimal patient record from name
        if (empty($validated['patient_id'])) {
            $request->validate([
                'patient_name' => 'required|string|max:255',
            ]);
            $name = $request->input('patient_name');
            [$first, $last] = array_pad(explode(' ', $name, 2), 2, '');
            $patient = \App\Models\Patient::create([
                'first_name' => $first ?: $name,
                'last_name' => $last,
                'gender' => 'Other',
                'phone' => null,
                'address' => null,
                'date_of_birth' => now()->subYears(30),
            ]);
            $validated['patient_id'] = $patient->id;
        }

        // Compute totals
        $subtotal = 0;
        foreach ($validated['items'] as $item) {
            $subtotal += ($item['qty'] * $item['unit_price']);
        }
        $discount = $validated['discount'] ?? 0;
        $tax = $validated['tax'] ?? 0;
        $total = max($subtotal - $discount + $tax, 0);

        // Validate partial payments
        if ($validated['status'] === 'partial') {
            $request->validate([
                'amount_paid' => 'required|numeric|min:0|max:' . $total,
            ]);
        }
        if ($validated['status'] === 'paid') {
            $request->merge(['amount_paid' => $total]);
        }

        $invoice = DB::transaction(function () use ($validated, $total, $discount, $tax, $subtotal, $request) {
            $invoice = Invoice::create([
                'patient_id' => $validated['patient_id'],
                'invoice_number' => app(\App\Services\InvoiceService::class)->generateInvoiceNumber(),
                'total_amount' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'final_amount' => $total,
                'status' => match ($validated['status']) {
                    'paid' => 'Paid',
                    'partial' => 'Partially Paid',
                    default => 'Pending',
                },
                'due_date' => $validated['due_date'] ?? null,
                'notes' => $request->input('notes'),
            ]);

            foreach ($validated['items'] as $item) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => 'Service',
                    'item_name' => $item['description'],
                    'quantity' => $item['qty'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['qty'] * $item['unit_price'],
                ]);
            }

            // Record payment transaction if needed
            $paid = (float) ($request->input('amount_paid') ?? 0);
            if ($paid > 0) {
                $payment = Payment::create([
                    'invoice_id' => $invoice->id,
                    'amount' => $paid,
                    'payment_method' => $request->input('payment_method', 'Cash'),
                    'status' => 'Completed',
                    'transaction_id' => null,
                    'reference_number' => $request->input('reference_number'),
                    'notes' => 'Initial payment on invoice creation',
                    'processed_by' => auth()->id(),
                    'payment_date' => now(),
                ]);

                \App\Services\AccountingService::recordPayment($payment);
                $invoice->refresh();
                $invoice->calculateBalance();
                $invoice->save();
            }

            return $invoice->fresh(['patient', 'items', 'payments']);
        });

        return redirect()->route('invoices.show', $invoice)->with('success', '✅ Invoice created successfully!');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['patient', 'items', 'payments']);
        return view('billing.show', compact('invoice'));
    }

    public function addPayment(Request $request, Invoice $invoice)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . ($invoice->final_amount - $invoice->payments()->where('status', 'Completed')->sum('amount')),
            'payment_method' => 'required|in:Cash,Card,Insurance,Check,Online',
            'notes' => 'nullable|string',
        ]);

        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => $request->amount,
            'payment_method' => $request->payment_method,
            'status' => 'Completed',
            'reference_number' => $request->input('reference_number'),
            'notes' => $request->notes,
            'processed_by' => auth()->id(),
            'payment_date' => now(),
        ]);

        \App\Services\AccountingService::recordPayment($payment);
        $invoice->refresh();
        $invoice->calculateBalance();
        $invoice->save();

        return back()->with('success', '✅ Payment recorded successfully!');
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['patient', 'items', 'payments']);
        $pdf = \PDF::loadView('billing.pdf', compact('invoice'))->setPaper('a4', 'portrait');
        return $pdf->download('invoice-' . $invoice->invoice_number . '.pdf');
    }
}


