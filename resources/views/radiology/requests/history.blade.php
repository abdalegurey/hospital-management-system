@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Radiology Request History</h1>
            <p class="text-gray-600 mt-1">View all radiology requests with complete history</p>
        </div>
        <div>
            <a href="{{ route('radiology.payments.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition mr-2">
                <i class="fas fa-arrow-left mr-2"></i>Back to Payments
            </a>
            <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-home mr-2"></i>Dashboard
            </a>
        </div>
    </div>

    <!-- Statistics Card -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600">Filtered Count</p>
                <p class="text-3xl font-bold text-orange-600">{{ $filteredCount ?? 0 }}</p>
            </div>
            <div class="bg-orange-100 p-4 rounded-full">
                <i class="fas fa-hashtag text-orange-600 text-2xl"></i>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <form method="GET" action="{{ route('radiology.requests.history') }}" id="filterForm" class="grid grid-cols-1 md:grid-cols-7 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Created By</label>
                <select name="created_by" id="created_by" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All</option>
                    <option value="doctor" @selected(($filters['created_by'] ?? '') === 'doctor')>Doctor</option>
                    <option value="receptionist" @selected(($filters['created_by'] ?? '') === 'receptionist')>Receptionist</option>
                </select>
            </div>

            <div style="position: relative;">
                <div id="doctor_filter_container" style="display: {{ ($filters['created_by'] ?? '') === 'doctor' ? 'block' : 'none' }};">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Doctor</label>
                    <select name="doctor_id" id="doctor_id" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="">All Doctors</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}" @selected(($filters['doctor_id'] ?? '') == $doctor->id)>
                                Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div id="receptionist_filter_container" style="display: {{ ($filters['created_by'] ?? '') === 'receptionist' ? 'block' : 'none' }};">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Receptionist</label>
                    <select name="receptionist_id" id="receptionist_id" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="">All Receptionists</option>
                        @foreach($receptionists as $receptionist)
                            <option value="{{ $receptionist->id }}" @selected(($filters['receptionist_id'] ?? '') == $receptionist->id)>
                                {{ $receptionist->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Status</label>
                <select name="payment_status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="Paid" {{ ($filters['payment_status'] ?? 'Paid') === 'Paid' ? 'selected' : '' }}>Paid</option>
                    <option value="Partial" {{ ($filters['payment_status'] ?? '') === 'Partial' ? 'selected' : '' }}>Partial</option>
                    <option value="Unpaid" {{ ($filters['payment_status'] ?? '') === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="Pending Payment" {{ ($filters['payment_status'] ?? '') === 'Pending Payment' ? 'selected' : '' }}>Pending Payment</option>
                </select>
                <p class="text-xs text-gray-500 mt-1">Default shows Paid payments only</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="Requested" {{ ($filters['status'] ?? '') === 'Requested' ? 'selected' : '' }}>Requested</option>
                    <option value="Scheduled" {{ ($filters['status'] ?? '') === 'Scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="In Progress" {{ ($filters['status'] ?? '') === 'In Progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="Completed" {{ ($filters['status'] ?? '') === 'Completed' ? 'selected' : '' }}>Completed</option>
                    <option value="Cancelled" {{ ($filters['status'] ?? '') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                       placeholder="Patient name, phone, test..." 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex items-end gap-2 md:col-span-7">
                <button type="submit" 
                        class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                <a href="{{ route('radiology.requests.history') }}" 
                   class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                    <i class="fas fa-redo mr-2"></i>Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Radiology Requests History Table -->
    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request #</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request Date</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Result</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Financial Account</th>
                        <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($radiologyRequests as $radiologyRequest)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $radiologyRequest->id }}</span>
                                @if($radiologyRequest->request_number)
                                    <div class="text-xs text-gray-500">{{ $radiologyRequest->request_number }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">
                                    @if($radiologyRequest->patient)
                                        {{ $radiologyRequest->patient->first_name }} {{ $radiologyRequest->patient->last_name }}
                                    @else
                                        N/A
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500">ID: #{{ $radiologyRequest->patient_id ?? 'N/A' }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ optional($radiologyRequest->patient)->phone ?? 'N/A' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    // Get all tests - prefer multi-test relationship, fallback to single test
                                    $tests = $radiologyRequest->radiologyTests->count() > 0 
                                        ? $radiologyRequest->radiologyTests 
                                        : ($radiologyRequest->radiologyTest ? collect([$radiologyRequest->radiologyTest]) : collect());
                                @endphp
                                
                                @if($tests->count() > 0)
                                    @foreach($tests as $index => $test)
                                        <div class="text-sm font-medium text-gray-900 {{ $index > 0 ? 'mt-2' : '' }}">
                                            {{ $test->test_name ?? $test->name ?? 'N/A' }}
                                        </div>
                                        @if($test->department)
                                            <div class="text-xs text-gray-500 mt-1">
                                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">
                                                    {{ $test->department->name }}
                                                </span>
                                            </div>
                                        @endif
                                    @endforeach
                                    
                                    @if($tests->count() > 1)
                                        <div class="text-xs text-gray-500 mt-2 font-semibold">
                                            <i class="fas fa-list mr-1"></i>{{ $tests->count() }} tests
                                        </div>
                                    @endif
                                @else
                                    <div class="text-sm font-medium text-gray-900">N/A</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($radiologyRequest->requested_at)
                                    <div class="font-medium">{{ $radiologyRequest->requested_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $radiologyRequest->requested_at->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-bold text-gray-900">${{ number_format($radiologyRequest->total_amount ?? 0, 2) }}</div>
                                @if($radiologyRequest->discount > 0)
                                    <div class="text-xs text-orange-600">Discount: ${{ number_format($radiologyRequest->discount, 2) }}</div>
                                @endif
                                @if($radiologyRequest->amount_paid > 0)
                                    <div class="text-xs text-green-600">Paid: ${{ number_format($radiologyRequest->amount_paid, 2) }}</div>
                                @endif
                                @if(in_array($radiologyRequest->payment_status, ['Partial', 'Unpaid', 'Pending Payment']))
                                    <div class="text-xs text-red-600">
                                        @php
                                            $totalAfterDiscount = ($radiologyRequest->total_amount ?? 0) - ($radiologyRequest->discount ?? 0);
                                            $balance = max(0, $totalAfterDiscount - ($radiologyRequest->amount_paid ?? 0));
                                        @endphp
                                        Balance: ${{ number_format($balance, 2) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Partial' ? 'bg-orange-100 text-orange-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Unpaid' ? 'bg-red-100 text-red-800' : '' }}
                                    {{ $radiologyRequest->payment_status === 'Pending Payment' ? 'bg-yellow-100 text-yellow-800' : '' }}">
                                    {{ $radiologyRequest->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $radiologyRequest->status === 'Completed' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $radiologyRequest->status === 'In Progress' ? 'bg-blue-100 text-blue-800' : '' }}
                                    {{ $radiologyRequest->status === 'Scheduled' ? 'bg-purple-100 text-purple-800' : '' }}
                                    {{ $radiologyRequest->status === 'Requested' ? 'bg-gray-100 text-gray-800' : '' }}
                                    {{ $radiologyRequest->status === 'Cancelled' ? 'bg-red-100 text-red-800' : '' }}">
                                    {{ $radiologyRequest->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if($radiologyRequest->result)
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold
                                        {{ $radiologyRequest->result->report_status === 'Final' ? 'bg-green-100 text-green-800' : '' }}
                                        {{ $radiologyRequest->result->report_status === 'Preliminary' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                        {{ $radiologyRequest->result->report_status === 'Draft' ? 'bg-gray-100 text-gray-800' : '' }}">
                                        {{ $radiologyRequest->result->report_status }}
                                    </span>
                                    @if($radiologyRequest->result->reported_at)
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $radiologyRequest->result->reported_at->format('M d, Y') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-400 text-xs">No Result</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if(in_array($radiologyRequest->payment_status, ['Paid', 'Partial']) && $radiologyRequest->financialAccount)
                                    <div class="font-medium text-gray-900">{{ $radiologyRequest->financialAccount->account_name }}</div>
                                    @if($radiologyRequest->financialAccount->account_number)
                                        <div class="text-xs text-gray-500">#{{ $radiologyRequest->financialAccount->account_number }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
                                       class="text-blue-600 hover:text-blue-900" title="View Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    @if($radiologyRequest->id && in_array(strtolower(auth()->user()->role), ['receptionist', 'admin', 'accountant']))
                                    <a href="{{ route('radiology.requests.pdf', ['radiologyRequest' => $radiologyRequest->id]) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900" title="Print PDF">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                    @endif
                                    @if($radiologyRequest->result && $radiologyRequest->result->report_status === 'Final')
                                    <a href="{{ route('radiology.requests.result-pdf', ['radiologyRequest' => $radiologyRequest->id]) }}" 
                                       target="_blank"
                                       class="text-green-600 hover:text-green-900" title="Print Result PDF">
                                        <i class="fas fa-file-medical-alt"></i> Result
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-x-ray text-4xl mb-3 block opacity-50"></i>
                                <p class="text-lg font-semibold">No radiology requests found</p>
                                <p class="text-sm mt-2">No radiology requests match your filter criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($radiologyRequests->hasPages())
            <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                {{ $radiologyRequests->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const createdBy = document.getElementById('created_by');
        const doctorContainer = document.getElementById('doctor_filter_container');
        const receptionistContainer = document.getElementById('receptionist_filter_container');
        const doctorSelect = document.getElementById('doctor_id');
        const receptionistSelect = document.getElementById('receptionist_id');

        // Handle "Created By" change
        if (createdBy) {
            createdBy.addEventListener('change', function() {
                if (this.value === 'doctor') {
                    doctorContainer.style.display = 'block';
                    receptionistContainer.style.display = 'none';
                    receptionistSelect.value = ''; // Clear receptionist selection
                } else if (this.value === 'receptionist') {
                    doctorContainer.style.display = 'none';
                    receptionistContainer.style.display = 'block';
                    doctorSelect.value = ''; // Clear doctor selection
                } else {
                    doctorContainer.style.display = 'none';
                    receptionistContainer.style.display = 'none';
                    doctorSelect.value = '';
                    receptionistSelect.value = '';
                }
            });
        }
    });
</script>
@endsection

