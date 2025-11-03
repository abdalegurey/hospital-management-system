@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg p-6">
            <h1 class="text-2xl font-bold mb-4">Sale #{{ $sale->id }}</h1>
            <p class="text-sm text-gray-600 mb-2">Date: {{ $sale->created_at->format('M d, Y H:i') }}</p>
            <p class="text-sm text-gray-600 mb-4">Customer: {{ $sale->customer_name ?? '-' }}</p>

            <table class="min-w-full divide-y divide-gray-200 mb-4">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Medicine</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Qty</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($sale->items as $item)
                        <tr>
                            <td class="px-6 py-2 text-sm">{{ $item->medicine->name }}</td>
                            <td class="px-6 py-2 text-sm">{{ $item->quantity }}</td>
                            <td class="px-6 py-2 text-sm">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="px-6 py-2 text-sm">{{ number_format($item->total_price, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="text-right">
                <p>Subtotal: <strong>{{ number_format($sale->subtotal, 2) }}</strong></p>
                <p>Tax: <strong>{{ number_format($sale->tax, 2) }}</strong></p>
                <p>Total: <strong>{{ number_format($sale->total, 2) }}</strong></p>
            </div>
        </div>
    </div>
</div>
@endsection









