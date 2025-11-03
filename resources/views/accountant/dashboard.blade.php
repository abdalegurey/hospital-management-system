@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold mb-6">Accounting Dashboard</h1>
        
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Revenue</div>
                <div class="text-3xl font-bold text-green-600">₨ {{ number_format($totalRevenue, 0) }}</div>
                <p class="text-xs text-gray-500 mt-2">All time</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">This Month</div>
                <div class="text-3xl font-bold text-blue-600">₨ {{ number_format($monthlyRevenue, 0) }}</div>
                <p class="text-xs text-gray-500 mt-2">{{ now()->format('M Y') }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Pending Payments</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $pendingPayments }}</div>
                <p class="text-xs text-gray-500 mt-2">Awaiting payment</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Paid Invoices</div>
                <div class="text-3xl font-bold text-purple-600">{{ $paidInvoices }} / {{ $totalInvoices }}</div>
                <p class="text-xs text-gray-500 mt-2">{{ round(($paidInvoices / max($totalInvoices, 1)) * 100) }}% collected</p>
            </div>
        </div>

        <!-- Invoice Status Overview -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold mb-4">Invoice Status</h3>
                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between mb-2">
                            <span class="text-sm font-medium">Paid</span>
                            <span class="text-sm font-bold text-green-600">{{ $paidInvoices }}</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-green-600 h-2 rounded-full" style="width: {{ round(($paidInvoices / max($totalInvoices, 1)) * 100) }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between mb-2">
                            <span class="text-sm font-medium">Pending</span>
                            <span class="text-sm font-bold text-yellow-600">{{ $pendingPayments }}</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-yellow-600 h-2 rounded-full" style="width: {{ round(($pendingPayments / max($totalInvoices, 1)) * 100) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue Chart Placeholder (ready for ApexCharts) -->
            <div class="bg-white rounded-lg shadow p-6 md:col-span-2">
                <h3 class="text-lg font-bold mb-4">Revenue Trend (Placeholder)</h3>
                <div id="revenueChart" class="h-64 bg-gray-50 rounded flex items-center justify-center">
                    <div class="text-center">
                        <i class="fas fa-chart-line text-4xl text-gray-300 mb-3 block"></i>
                        <p class="text-gray-500">Add ApexCharts library to enable charts</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Status Pie Chart Placeholder -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold mb-4">Payment Distribution</h3>
                <div id="paymentChart" class="h-64 bg-gray-50 rounded flex items-center justify-center">
                    <div class="text-center">
                        <i class="fas fa-pie-chart text-4xl text-gray-300 mb-3 block"></i>
                        <p class="text-gray-500">ApexCharts pie chart ready</p>
                    </div>
                </div>
            </div>

            <!-- Top Services/Categories -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold mb-4">Top Revenue Sources</h3>
                <div class="space-y-4">
                    <div class="flex items-center justify-between pb-4 border-b">
                        <div class="flex items-center">
                            <span class="w-3 h-3 bg-blue-600 rounded-full mr-3"></span>
                            <span class="text-sm font-medium">Consultations</span>
                        </div>
                        <span class="text-sm font-bold">35%</span>
                    </div>
                    <div class="flex items-center justify-between pb-4 border-b">
                        <div class="flex items-center">
                            <span class="w-3 h-3 bg-green-600 rounded-full mr-3"></span>
                            <span class="text-sm font-medium">Lab Tests</span>
                        </div>
                        <span class="text-sm font-bold">25%</span>
                    </div>
                    <div class="flex items-center justify-between pb-4 border-b">
                        <div class="flex items-center">
                            <span class="w-3 h-3 bg-purple-600 rounded-full mr-3"></span>
                            <span class="text-sm font-medium">Pharmacy</span>
                        </div>
                        <span class="text-sm font-bold">30%</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <span class="w-3 h-3 bg-orange-600 rounded-full mr-3"></span>
                            <span class="text-sm font-medium">Admissions</span>
                        </div>
                        <span class="text-sm font-bold">10%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Invoices -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 p-6 flex justify-between items-center">
                <h2 class="text-xl font-bold">Recent Invoices</h2>
                <a href="{{ route('billing.index') }}" class="text-blue-600 hover:text-blue-900 text-sm">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invoice #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($recentInvoices as $invoice)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">#{{ $invoice->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    {{ $invoice->patient->first_name }} {{ $invoice->patient->last_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-green-600">
                                    ₨ {{ number_format($invoice->final_amount, 0) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $invoice->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                        @if($invoice->status === 'Paid') bg-green-100 text-green-800
                                        @elseif($invoice->status === 'Pending') bg-yellow-100 text-yellow-800
                                        @else bg-blue-100 text-blue-800 @endif">
                                        {{ $invoice->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">No recent invoices</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Chart Library Note -->
        <div class="mt-6 bg-blue-50 rounded-lg border border-blue-200 p-4">
            <div class="flex items-start">
                <i class="fas fa-lightbulb text-blue-600 mr-3 mt-1"></i>
                <div>
                    <h3 class="font-semibold text-blue-900">Chart Enhancement</h3>
                    <p class="text-sm text-blue-700">To enable interactive charts, install ApexCharts with: <code class="bg-blue-100 px-2 py-1 rounded text-xs">npm install apexcharts</code></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
