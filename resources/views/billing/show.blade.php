@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Invoice {{ $invoice->invoice_number }}</h1>
            <a href="{{ route('invoices.pdf', $invoice) }}" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                <i class="fas fa-file-pdf mr-1"></i>Download PDF
            </a>
        </div>

        <div class="bg-white rounded shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h3 class="font-semibold text-gray-700">Patient</h3>
                    <p>{{ $invoice->patient->first_name }} {{ $invoice->patient->last_name }}</p>
                    <p class="text-sm text-gray-500">{{ $invoice->patient->phone }}</p>
                </div>
                <div class="text-right">
                    <h3 class="font-semibold text-gray-700">Totals</h3>
                    <p>Subtotal: ${{ number_format($invoice->total_amount, 2) }}</p>
                    <p>Tax: ${{ number_format($invoice->tax, 2) }}</p>
                    <p>Discount: ${{ number_format($invoice->discount, 2) }}</p>
                    <p class="font-bold">Total: ${{ number_format($invoice->final_amount, 2) }}</p>
                    <p class="text-green-700">Paid: ${{ number_format($invoice->payments->sum('amount'), 2) }}</p>
                    <p class="text-orange-700">Balance: ${{ number_format($invoice->final_amount - $invoice->payments->sum('amount'), 2) }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded shadow overflow-hidden mb-6">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Qty</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Unit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($invoice->items as $item)
                        <tr>
                            <td class="px-6 py-4">{{ $item->item_name }}</td>
                            <td class="px-6 py-4 text-right">{{ $item->quantity }}</td>
                            <td class="px-6 py-4 text-right">${{ number_format($item->unit_price, 2) }}</td>
                            <td class="px-6 py-4 text-right">${{ number_format($item->total_price, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded shadow p-6">
            <h3 class="font-semibold mb-3">Record Payment</h3>
            <form method="POST" action="{{ route('invoices.pay', $invoice) }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium">Amount</label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="w-full border rounded px-3 py-2" required>
                </div>
                <div>
                    <label class="block text-sm font-medium">Method</label>
                    <select name="payment_method" class="w-full border rounded px-3 py-2">
                        <option>Cash</option>
                        <option>Card</option>
                        <option>Insurance</option>
                        <option>Check</option>
                        <option>Online</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium">Notes</label>
                    <input type="text" name="notes" class="w-full border rounded px-3 py-2">
                </div>
                <div class="md:col-span-4 text-right">
                    <button class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Add Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection



