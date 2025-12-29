@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💰 Patient Debt Summary</h1>
                <p class="text-gray-600 mt-1">{{ $patient->first_name }} {{ $patient->last_name }} - All Outstanding Invoices</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('patient-debts.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>All Debts
                </a>
            </div>
        </div>

        <!-- Patient Info Card -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-600">Patient Name</p>
                    <p class="text-lg font-bold">{{ $patient->first_name }} {{ $patient->last_name }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Phone</p>
                    <p class="text-lg">{{ $patient->phone ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Email</p>
                    <p class="text-lg">{{ $patient->email ?? 'N/A' }}</p>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-red-50 border border-red-200 rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-red-600 font-semibold">Total Outstanding</p>
                        <p class="text-3xl font-bold text-red-600">₹{{ number_format($totalBalance, 2) }}</p>
                    </div>
                    <div class="text-4xl text-red-500">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                </div>
            </div>
            <div class="bg-orange-50 border border-orange-200 rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-orange-600 font-semibold">Unpaid Invoices</p>
                        <p class="text-3xl font-bold text-orange-600">₹{{ number_format($totalUnpaid, 2) }}</p>
                        <p class="text-sm text-gray-600">{{ $debts->where('payment_status', 'Unpaid')->count() }} invoices</p>
                    </div>
                    <div class="text-4xl text-orange-500">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                </div>
            </div>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-yellow-600 font-semibold">Partial Payments</p>
                        <p class="text-3xl font-bold text-yellow-600">₹{{ number_format($totalPartial, 2) }}</p>
                        <p class="text-sm text-gray-600">{{ $debts->where('payment_status', 'Partial')->count() }} invoices</p>
                    </div>
                    <div class="text-4xl text-yellow-500">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grouped by Service Type -->
        @foreach($groupedDebts as $serviceType => $serviceDebts)
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="p-4 bg-blue-50 border-b border-blue-200">
                <h2 class="text-xl font-bold text-blue-800">
                    {{ $serviceType }} 
                    <span class="text-sm font-normal text-gray-600">
                        ({{ $serviceDebts->count() }} invoices, 
                        ₹{{ number_format($serviceDebts->sum('balance'), 2) }} outstanding)
                    </span>
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reference ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Paid Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($serviceDebts as $debt)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold">{{ $debt['reference_id'] }}</td>
                            <td class="px-6 py-4">${{ number_format($debt['total_amount'], 2) }}</td>
                            <td class="px-6 py-4 text-green-600">${{ number_format($debt['paid_amount'], 2) }}</td>
                            <td class="px-6 py-4 text-red-600 font-semibold">${{ number_format($debt['balance'], 2) }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $debt['payment_status'] === 'Unpaid' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ $debt['payment_status'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ \Carbon\Carbon::parse($debt['date'])->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <form action="{{ route('patient-debts.print-invoice') }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="type" value="{{ $debt['type'] }}">
                                        <input type="hidden" name="id" value="{{ $debt['id'] }}">
                                        <button type="submit" class="text-green-600 hover:text-green-800" title="Print Invoice">
                                            <i class="fas fa-print"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('patient-debts.print-invoice') }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="type" value="{{ $debt['type'] }}">
                                        <input type="hidden" name="id" value="{{ $debt['id'] }}">
                                        <input type="hidden" name="download" value="true">
                                        <button type="submit" class="text-blue-600 hover:text-blue-800" title="Download PDF">
                                            <i class="fas fa-download"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td class="px-6 py-4 font-bold">Subtotal</td>
                            <td class="px-6 py-4 font-bold">${{ number_format($serviceDebts->sum('total_amount'), 2) }}</td>
                            <td class="px-6 py-4 font-bold text-green-600">${{ number_format($serviceDebts->sum('paid_amount'), 2) }}</td>
                            <td class="px-6 py-4 font-bold text-red-600">${{ number_format($serviceDebts->sum('balance'), 2) }}</td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endforeach

        @if($debts->isEmpty())
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="fas fa-check-circle text-6xl text-green-500 mb-4"></i>
            <p class="text-xl text-gray-600">No outstanding debts for this patient</p>
        </div>
        @endif
    </div>
</div>
@endsection

