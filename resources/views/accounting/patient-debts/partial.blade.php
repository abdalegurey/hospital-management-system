@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">💵 Partial Payments</h1>
                <p class="text-gray-600 mt-1">View all invoices with partial payments</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('patient-debts.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>All Debts
                </a>
            </div>
        </div>

        <!-- Summary Card -->
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg shadow p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-yellow-600 font-semibold">Total Partial Balance</p>
                    <p class="text-3xl font-bold text-yellow-600">₹{{ number_format($totalBalance, 2) }}</p>
                    <p class="text-sm text-gray-600 mt-1">{{ $debts->count() }} partial invoices</p>
                </div>
                <div class="text-5xl text-yellow-500">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('patient-debts.partial') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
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
                    <thead class="bg-yellow-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Service Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reference ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Paid Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($debts as $debt)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs font-semibold bg-blue-100 text-blue-800">
                                    {{ $debt['service_type'] }}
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
                            <td class="px-6 py-4">₹{{ number_format($debt['total_amount'], 2) }}</td>
                            <td class="px-6 py-4 text-green-600">₹{{ number_format($debt['paid_amount'], 2) }}</td>
                            <td class="px-6 py-4 text-yellow-600 font-semibold">₹{{ number_format($debt['balance'], 2) }}</td>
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
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-check-circle text-4xl mb-4 text-green-500"></i>
                                <p>No partial payments found</p>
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

