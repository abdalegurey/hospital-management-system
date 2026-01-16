@extends('layouts.app')

@section('content')
<style>
    @media print {
        .no-print {
            display: none !important;
        }
        body {
            background: white;
            font-size: 12px;
        }
        .bg-white {
            background: white !important;
        }
        .shadow-xl, .shadow-lg, .shadow {
            box-shadow: none !important;
        }
        .rounded-xl, .rounded-lg, .rounded {
            border-radius: 0 !important;
        }
        
        /* Print Header Image */
        .print-header {
            display: block !important;
            width: 100%;
            margin: 0;
            padding: 0;
            text-align: center;
            background: white;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 15px;
            page-break-inside: avoid;
        }
        .print-header img {
            width: 100%;
            max-width: 100%;
            height: auto;
            max-height: 80px;
            display: block;
            margin: 0 auto;
            object-fit: contain;
        }
        
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 11px;
        }
        th, td {
            border: 1px solid #e5e7eb !important;
            padding: 8px !important;
        }
        th {
            background-color: #f3f4f6 !important;
            font-weight: bold;
        }
        .bg-gray-50 {
            background-color: #f9fafb !important;
        }
        .bg-blue-50 {
            background-color: #eff6ff !important;
        }
        .text-red-600 {
            color: #dc2626 !important;
        }
        .text-green-600 {
            color: #059669 !important;
        }
        .text-gray-500 {
            color: #6b7280 !important;
        }
        /* Ensure outstanding balance is visible */
        .bg-blue-50 {
            background-color: #eff6ff !important;
            border: 2px solid #2563eb !important;
            padding: 12px !important;
        }
        /* Page break handling */
        @page {
            margin: 1cm;
            size: A4 landscape;
        }
        /* Prevent page breaks inside table rows */
        tr {
            page-break-inside: avoid;
        }
    }
</style>
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Print Header Image (hidden on screen, visible when printing) -->
        <div class="print-header" style="display: none;">
            <img src="{{ asset('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" onerror="this.style.display='none';">
        </div>
        
        <!-- Header -->
        <div class="bg-white shadow-xl rounded-xl overflow-hidden mb-6">
            <div class="px-6 py-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4 no-print">
                <div class="flex items-center gap-4">
                    <a href="{{ route('patients.show', $patient) }}" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-arrow-left text-xl"></i>
                    </a>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Unified Patient Services</h1>
                        <p class="text-gray-500">{{ $patient->name }} - All Services History</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('patients.unified-services.pdf', $patient) }}?{{ http_build_query(array_merge(request()->query(), ['action' => 'view'])) }}"
                       target="_blank"
                       class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-eye mr-2"></i>View PDF
                    </a>
                    <a href="{{ route('patients.unified-services.pdf', $patient) }}?{{ http_build_query(array_merge(request()->query(), ['action' => 'download'])) }}"
                       class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>Download PDF
                    </a>
                    <button onclick="window.print()"
                       class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                        <i class="fas fa-print mr-2"></i>Print
                    </button>
                    <a href="{{ route('patients.show', $patient) }}"
                       class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        <i class="fas fa-user mr-2"></i>Back to Patient
                    </a>
                </div>
            </div>

            <!-- Filters -->
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 no-print">
                <form method="GET" action="{{ route('patients.unified-services', $patient) }}" class="flex flex-wrap gap-4 items-end">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Service Type</label>
                        <select name="service_type" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="all" {{ $serviceTypeFilter === 'all' ? 'selected' : '' }}>All Services</option>
                            <option value="emergency" {{ $serviceTypeFilter === 'emergency' ? 'selected' : '' }}>Emergency</option>
                            <option value="pharmacy" {{ $serviceTypeFilter === 'pharmacy' ? 'selected' : '' }}>Pharmacy</option>
                            <option value="prescription" {{ $serviceTypeFilter === 'prescription' ? 'selected' : '' }}>Prescription</option>
                            <option value="lab" {{ $serviceTypeFilter === 'lab' ? 'selected' : '' }}>Lab Tests</option>
                            <option value="radiology" {{ $serviceTypeFilter === 'radiology' ? 'selected' : '' }}>Radiology</option>
                            <option value="surgery" {{ $serviceTypeFilter === 'surgery' ? 'selected' : '' }}>Surgery</option>
                            <option value="appointment" {{ $serviceTypeFilter === 'appointment' ? 'selected' : '' }}>Appointment</option>
                            <option value="admission" {{ $serviceTypeFilter === 'admission' ? 'selected' : '' }}>Admission</option>
                        </select>
                    </div>
                    <div class="min-w-[150px]">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="min-w-[150px]">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                            <i class="fas fa-filter mr-2"></i>Filter
                        </button>
                    </div>
                    <div>
                        <a href="{{ route('patients.unified-services', $patient) }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Services Table -->
        <div class="bg-white shadow-xl rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="text-xl font-semibold text-gray-900">
                    All Services ({{ $allServices->count() }})
                </h2>
            </div>

            @if($allServices->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reference ID</th>
                            @if($serviceTypeFilter === 'pharmacy' || $serviceTypeFilter === 'all')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                            @endif
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Price</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Discount</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Paid</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($allServices as $service)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ \Carbon\Carbon::parse($service['date'])->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full
                                    @if($service['type'] === 'Emergency') bg-red-100 text-red-800
                                    @elseif($service['type'] === 'Pharmacy') bg-green-100 text-green-800
                                    @elseif($service['type'] === 'Prescription') bg-yellow-100 text-yellow-800
                                    @elseif($service['type'] === 'Lab') bg-blue-100 text-blue-800
                                    @elseif($service['type'] === 'Radiology') bg-purple-100 text-purple-800
                                    @elseif($service['type'] === 'Surgery') bg-orange-100 text-orange-800
                                    @elseif($service['type'] === 'Appointment') bg-indigo-100 text-indigo-800
                                    @elseif($service['type'] === 'Admission') bg-gray-100 text-gray-800
                                    @else bg-gray-100 text-gray-800
                                    @endif">
                                    {{ $service['type'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                {{ $service['service_name'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $service['reference_id'] }}
                            </td>
                            @if($serviceTypeFilter === 'pharmacy' || $serviceTypeFilter === 'all')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                                {{ $service['quantity'] ?? '—' }}
                            </td>
                            @endif
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                                ₹{{ number_format($service['amount'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900 text-right">
                                ₹{{ number_format($service['total_amount'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">
                                @if(($service['discount'] ?? 0) > 0)
                                    <span class="text-red-600">-₹{{ number_format($service['discount'], 2) }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                                ₹{{ number_format($service['paid_amount'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @php
                                    $status = strtolower($service['payment_status'] ?? 'unpaid');
                                    $statusClass = 'bg-gray-100 text-gray-800';
                                    if (in_array($status, ['paid', 'completed'])) {
                                        $statusClass = 'bg-green-100 text-green-800';
                                    } elseif (in_array($status, ['partial', 'partially_paid'])) {
                                        $statusClass = 'bg-yellow-100 text-yellow-800';
                                    } elseif (in_array($status, ['unpaid', 'pending', 'pending payment'])) {
                                        $statusClass = 'bg-red-100 text-red-800';
                                    }
                                @endphp
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $statusClass }}">
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        @php
                            $totalAmount = $allServices->sum('total_amount');
                            $totalDiscount = $allServices->sum('discount');
                            $totalPaid = $allServices->sum('paid_amount');
                            $outstandingBalance = $totalAmount - $totalDiscount - $totalPaid;
                        @endphp
                        <tr>
                            <td colspan="{{ $serviceTypeFilter === 'pharmacy' || $serviceTypeFilter === 'all' ? '6' : '5' }}" class="px-6 py-4 text-sm font-semibold text-gray-900 text-right">
                                Total:
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900 text-right">
                                ₹{{ number_format($totalAmount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-red-600 text-right">
                                -₹{{ number_format($totalDiscount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-green-600 text-right">
                                ₹{{ number_format($totalPaid, 2) }}
                            </td>
                            <td class="px-6 py-4"></td>
                        </tr>
                        <tr class="bg-blue-50">
                            <td colspan="{{ $serviceTypeFilter === 'pharmacy' || $serviceTypeFilter === 'all' ? '9' : '8' }}" class="px-6 py-4 text-sm font-bold text-gray-900 text-right">
                                Outstanding Balance: 
                                <span class="text-lg {{ $outstandingBalance > 0 ? 'text-red-600' : 'text-green-600' }}">
                                    ₹{{ number_format($outstandingBalance, 2) }}
                                </span>
                                <span class="text-xs text-gray-500 font-normal ml-2">
                                    (₹{{ number_format($totalAmount, 2) }} - ₹{{ number_format($totalDiscount, 2) }} - ₹{{ number_format($totalPaid, 2) }})
                                </span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @else
            <div class="px-6 py-12 text-center">
                <i class="fas fa-inbox text-4xl text-gray-400 mb-4"></i>
                <p class="text-gray-500 text-lg">No services found for this patient.</p>
                <p class="text-gray-400 text-sm mt-2">Try adjusting your filters or check back later.</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection


