@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">❤️ Volunteer Payments Report</h1>
                <p class="text-gray-600 mt-1">View and export volunteer payment records</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('hr.reports.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Reports
                </a>
                @if(request()->has('month') || request()->has('year'))
                    <a href="{{ route('hr.reports.volunteer', array_merge(request()->all(), ['export' => 'pdf', 'view' => 'pdf'])) }}" target="_blank" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-eye mr-2"></i>View PDF
                    </a>
                    <a href="{{ route('hr.reports.volunteer', array_merge(request()->all(), ['export' => 'pdf'])) }}" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>Export PDF
                    </a>
                @endif
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('hr.reports.volunteer') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Month</label>
                    <select name="month" class="w-full border-gray-300 rounded-md">
                        <option value="">All Months</option>
                        @for($i = 1; $i <= 12; $i++)
                            <option value="{{ $i }}" {{ (request('month') ?? '') == $i ? 'selected' : '' }}>
                                {{ date('F', mktime(0, 0, 0, $i, 1)) }}
                            </option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                    <input type="number" name="year" value="{{ request('year', date('Y')) }}" min="2020" max="2100" class="w-full border-gray-300 rounded-md">
                </div>
                <div class="md:col-span-3">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('hr.reports.volunteer') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 ml-2">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        @if(request()->has('month') || request()->has('year'))
            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Total Records</div>
                    <div class="text-3xl font-bold text-blue-600">{{ $stats['total_records'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Paid</div>
                    <div class="text-3xl font-bold text-green-600">{{ $stats['paid'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Unpaid</div>
                    <div class="text-3xl font-bold text-orange-600">{{ $stats['unpaid'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Total Paid</div>
                    <div class="text-3xl font-bold text-green-600">${{ number_format($stats['total_paid_amount'], 2) }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500 uppercase">Total Unpaid</div>
                    <div class="text-3xl font-bold text-red-600">${{ number_format($stats['total_unpaid_amount'], 2) }}</div>
                </div>
            </div>

            <!-- Volunteer Payments Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Employee</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Period</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Volunteer Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($volunteerPayments as $payment)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $payment->employee->full_name ?? 'N/A' }}</div>
                                    <div class="text-sm text-gray-500">{{ $payment->employee->role ?? 'N/A' }}</div>
                                    @if(isset($payment->type) && $payment->type === 'expense')
                                        <div class="text-xs text-blue-600 mt-1">
                                            <i class="fas fa-file-invoice-dollar mr-1"></i>From Expenses
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $payment->month_name }} {{ $payment->year }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right font-mono">
                                    ${{ number_format($payment->volunteer_amount, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($payment->payment_status === 'paid')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Paid</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800">Unpaid</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @if($payment->payment_date)
                                        @if(is_object($payment->payment_date) && method_exists($payment->payment_date, 'format'))
                                            {{ $payment->payment_date->format('M d, Y') }}
                                        @else
                                            {{ \Carbon\Carbon::parse($payment->payment_date)->format('M d, Y') }}
                                        @endif
                                    @else
                                        N/A
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                                    No volunteer payment records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection






