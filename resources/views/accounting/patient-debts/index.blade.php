@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💰 Patient Debts Management</h1>
                <p class="text-gray-600 mt-1">View and manage all unpaid and partial payments across all modules</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('patient-debts.bulk-print') }}" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-print mr-2"></i>Bulk Print
                </a>
                @if($debts->count() > 0)
                <form action="{{ route('patient-debts.download-bulk') }}" method="POST" class="inline">
                    @csrf
                    @foreach($debts as $debt)
                        <input type="hidden" name="debt_ids[]" value="{{ $debt['type'] }}-{{ $debt['id'] }}">
                    @endforeach
                    @if(isset($filters['date_from']))
                        <input type="hidden" name="date_from" value="{{ $filters['date_from'] }}">
                    @endif
                    @if(isset($filters['date_to']))
                        <input type="hidden" name="date_to" value="{{ $filters['date_to'] }}">
                    @endif
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-download mr-2"></i>Download All ({{ $debts->count() }})
                    </button>
                </form>
                @endif
                <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Outstanding</p>
                        <p class="text-2xl font-bold text-red-600">₹{{ number_format($totalBalance, 2) }}</p>
                    </div>
                    <div class="text-3xl text-red-500">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Unpaid Invoices</p>
                        <p class="text-2xl font-bold text-orange-600">₹{{ number_format($totalUnpaid, 2) }}</p>
                    </div>
                    <div class="text-3xl text-orange-500">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Partial Payments</p>
                        <p class="text-2xl font-bold text-yellow-600">₹{{ number_format($totalPartial, 2) }}</p>
                    </div>
                    <div class="text-3xl text-yellow-500">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Invoices</p>
                        <p class="text-2xl font-bold text-blue-600">{{ $debts->count() }}</p>
                    </div>
                    <div class="text-3xl text-blue-500">
                        <i class="fas fa-list"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Service Type Summary -->
        @if(!empty($groupedByService))
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Debts by Service Type</h2>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                @foreach($groupedByService as $serviceType => $data)
                <a href="{{ route('patient-debts.index', ['service_type' => $serviceType, 'payment_status' => 'unpaid']) }}" 
                   class="border rounded p-3 hover:bg-gray-50 transition cursor-pointer">
                    <p class="text-sm text-gray-600">{{ $serviceType }}</p>
                    <p class="text-lg font-bold">{{ $data['count'] }} invoices</p>
                    <p class="text-sm text-red-600">₹{{ number_format($data['total_balance'], 2) }}</p>
                    <p class="text-xs text-blue-600 mt-1">Click to view →</p>
                </a>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Transplant Hair Specific Boxes -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            @php
                $transplantAppointmentDebts = collect($debts)->where('service_type', 'Appointment for Transplant Hair');
                $transplantServiceDebts = collect($debts)->where('service_type', 'Services for Transplant Hair');
                $transplantAppointmentTotal = $transplantAppointmentDebts->sum('balance');
                $transplantServiceTotal = $transplantServiceDebts->sum('balance');
            @endphp
            
            <!-- Appointment for Transplant Hair Box -->
            <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-800">Appointment for Transplant Hair</h3>
                    <i class="fas fa-user-md text-2xl text-blue-500"></i>
                </div>
                <div class="mb-4">
                    <p class="text-sm text-gray-600">Total Unpaid</p>
                    <p class="text-2xl font-bold text-red-600">₹{{ number_format($transplantAppointmentTotal, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $transplantAppointmentDebts->count() }} unpaid appointment(s)</p>
                </div>
                <a href="{{ route('patient-debts.index', ['service_type' => 'Appointment for Transplant Hair', 'payment_status' => 'unpaid']) }}" 
                   class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                    <i class="fas fa-eye mr-2"></i>
                    View Patient Breakdown
                </a>
            </div>

            <!-- Services for Transplant Hair Box -->
            <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-800">Services for Transplant Hair</h3>
                    <i class="fas fa-procedures text-2xl text-green-500"></i>
                </div>
                <div class="mb-4">
                    <p class="text-sm text-gray-600">Total Unpaid</p>
                    <p class="text-2xl font-bold text-red-600">₹{{ number_format($transplantServiceTotal, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $transplantServiceDebts->count() }} unpaid service(s)</p>
                </div>
                <a href="{{ route('patient-debts.index', ['service_type' => 'Services for Transplant Hair', 'payment_status' => 'unpaid']) }}" 
                   class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                    <i class="fas fa-eye mr-2"></i>
                    View Patient Breakdown
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('patient-debts.index') }}" class="grid grid-cols-1 md:grid-cols-7 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search Patient Name</label>
                    <input type="text" 
                           name="patient_search" 
                           value="{{ $filters['patient_search'] ?? '' }}" 
                           placeholder="Type patient name..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Patient</label>
                    <select name="patient_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Patients</option>
                        @foreach($patients as $patient)
                        <option value="{{ $patient->id }}" @selected(($filters['patient_id'] ?? '') == $patient->id)>
                            {{ $patient->first_name }} {{ $patient->last_name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Status</option>
                        <option value="unpaid" @selected(($filters['payment_status'] ?? '') === 'unpaid')>Unpaid</option>
                        <option value="partial" @selected(($filters['payment_status'] ?? '') === 'partial')>Partial</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Service Type</label>
                    <select name="service_type" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Services</option>
                        <option value="Appointment" @selected(($filters['service_type'] ?? '') === 'Appointment')>Appointment</option>
                        <option value="Lab" @selected(($filters['service_type'] ?? '') === 'Lab')>Lab</option>
                        <option value="Radiology" @selected(($filters['service_type'] ?? '') === 'Radiology')>Radiology</option>
                        <option value="Surgery" @selected(($filters['service_type'] ?? '') === 'Surgery')>Surgery</option>
                        <option value="Admission" @selected(($filters['service_type'] ?? '') === 'Admission')>Admission</option>
                        <option value="Emergency" @selected(($filters['service_type'] ?? '') === 'Emergency')>Emergency</option>
                        <option value="Pharmacy" @selected(($filters['service_type'] ?? '') === 'Pharmacy')>Pharmacy</option>
                        <option value="Appointment for Transplant Hair" @selected(($filters['service_type'] ?? '') === 'Appointment for Transplant Hair')>Appointment for Transplant Hair</option>
                        <option value="Services for Transplant Hair" @selected(($filters['service_type'] ?? '') === 'Services for Transplant Hair')>Services for Transplant Hair</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Debts Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Service Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reference ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Phone</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Paid Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($debts as $debt)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs font-semibold bg-blue-100 text-blue-800">
                                    {{ $debt['service_label'] ?? $debt['service_type'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-semibold">{{ $debt['reference_id'] }}</td>
                            <td class="px-6 py-4">
                                @if(isset($debt['patient_id']) && $debt['patient_id'])
                                    <a href="{{ route('patient-debts.patient', $debt['patient_id']) }}" class="text-blue-600 hover:text-blue-800">
                                        {{ $debt['patient_name'] }}
                                    </a>
                                @else
                                    {{ $debt['patient_name'] }}
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                @if(isset($debt['patient_phone']) && $debt['patient_phone'] !== 'N/A')
                                    <a href="tel:{{ $debt['patient_phone'] }}" class="hover:text-blue-600">
                                        <i class="fas fa-phone mr-1"></i>{{ $debt['patient_phone'] }}
                                    </a>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">₹{{ number_format($debt['total_amount'], 2) }}</td>
                            <td class="px-6 py-4 text-green-600">₹{{ number_format($debt['paid_amount'], 2) }}</td>
                            <td class="px-6 py-4 text-red-600 font-semibold">₹{{ number_format($debt['balance'], 2) }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusColors = [
                                        'Unpaid' => 'bg-red-100 text-red-800',
                                        'Partial' => 'bg-yellow-100 text-yellow-800',
                                    ];
                                @endphp
                                <span class="px-2 py-1 rounded text-xs font-bold {{ $statusColors[$debt['payment_status']] ?? 'bg-gray-100' }}">
                                    {{ $debt['payment_status'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ \Carbon\Carbon::parse($debt['date'])->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if($debt['type'] === 'Journal Entry')
                                        <a href="{{ route('accounting.journal-entries.show', $debt['id']) }}"
                                           class="text-indigo-600 hover:text-indigo-800" title="View Journal Entry">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @else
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
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-4"></i>
                                <p>No debts found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

