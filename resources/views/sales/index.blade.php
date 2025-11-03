@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Sales</h1>
            <a href="{{ route('sales.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded">New Sale</a>
        </div>

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($sales as $sale)
                        <tr>
                            <td class="px-6 py-4 text-sm">{{ $sale->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-4 text-sm">{{ $sale->customer_name ?? '-' }}</td>
                            <td class="px-6 py-4 text-sm">{{ number_format($sale->total, 2) }}</td>
                            <td class="px-6 py-4 text-sm"><a href="{{ route('sales.show', $sale) }}" class="text-blue-600">View</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-6 text-center text-gray-500">No sales found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $sales->links() }}</div>
        </div>
    </div>
</div>
@endsection









