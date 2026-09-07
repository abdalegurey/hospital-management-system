@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">🔬 Lab Test Payment History</h1>
                <p class="text-gray-600 mt-1">View all lab test payments (Paid, Unpaid, Partial)</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('lab-requests.index') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Lab Requests
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Revenue</p>
                        <p class="text-2xl font-bold text-green-600">₹{{ number_format($totalPaid ?? 0, 2) }}</p>
                    </div>
                    <div class="bg-green-100 p-3 rounded-full">
                        <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Filtered Revenue</p>
                        <p class="text-2xl font-bold text-blue-600">₹{{ number_format($totalPaidFiltered ?? 0, 2) }}</p>
                    </div>
                    <div class="bg-blue-100 p-3 rounded-full">
                        <i class="fas fa-filter text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Requests</p>
                        <p class="text-2xl font-bold text-purple-600">{{ $requests->total() ?? 0 }}</p>
                    </div>
                    <div class="bg-purple-100 p-3 rounded-full">
                        <i class="fas fa-flask text-purple-600 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Showing</p>
                        <p class="text-2xl font-bold text-indigo-600">{{ $requests->count() }}</p>
                    </div>
                    <div class="bg-indigo-100 p-3 rounded-full">
                        <i class="fas fa-list text-indigo-600 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Filtered Count</p>
                        <p class="text-2xl font-bold text-orange-600">{{ $filteredCount ?? 0 }}</p>
                    </div>
                    <div class="bg-orange-100 p-3 rounded-full">
                        <i class="fas fa-hashtag text-orange-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('lab-test-payments.history') }}" id="filterForm" class="grid grid-cols-1 md:grid-cols-8 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search Patient</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-md" 
                           placeholder="Patient name...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Filter By</label>
                    <select name="filter_type" id="filter_type" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">None</option>
                        <option value="doctor" @selected(($filters['filter_type'] ?? '') === 'doctor')>Doctor</option>
                        <option value="receptionist" @selected(($filters['filter_type'] ?? '') === 'receptionist')>Receptionist</option>
                    </select>
                </div>
                <div style="position: relative;">
                    <div id="doctor_filter_container" style="display: {{ ($filters['filter_type'] ?? '') === 'doctor' ? 'block' : 'none' }};">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Doctor</label>
                        <select name="doctor_id" id="doctor_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                            <option value="">All Doctors</option>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @selected(($filters['doctor_id'] ?? '') == $doctor->id)>
                                    Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div id="receptionist_filter_container" style="display: {{ ($filters['filter_type'] ?? '') === 'receptionist' ? 'block' : 'none' }};">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Receptionist</label>
                        <select name="receptionist_id" id="receptionist_id" class="w-full px-4 py-2 border border-gray-300 rounded-md">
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
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="Paid" @selected(($filters['payment_status'] ?? '') === 'Paid')>Paid</option>
                        <option value="Partial" @selected(($filters['payment_status'] ?? '') === 'Partial')>Partial</option>
                        <option value="Unpaid" @selected(($filters['payment_status'] ?? '') === 'Unpaid')>Unpaid</option>
                        <option value="Pending Payment" @selected(($filters['payment_status'] ?? '') === 'Pending Payment')>Pending Payment</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                    <select name="payment_method" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                        <option value="">All Methods</option>
                        <option value="Cash" @selected(($filters['payment_method'] ?? '') === 'Cash')>Cash</option>
                        <option value="Card" @selected(($filters['payment_method'] ?? '') === 'Card')>Card</option>
                        <option value="UPI" @selected(($filters['payment_method'] ?? '') === 'UPI')>UPI</option>
                        <option value="Bank Transfer" @selected(($filters['payment_method'] ?? '') === 'Bank Transfer')>Bank Transfer</option>
                        <option value="Insurance" @selected(($filters['payment_method'] ?? '') === 'Insurance')>Insurance</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('lab-test-payments.history') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">Reset</a>
                </div>
            </form>
        </div>

        <!-- Payment History Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-blue-600 to-blue-700">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">ID</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Patient</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Doctor</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Receptionist</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Tests</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-white uppercase">Total Amount</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-white uppercase">Discount</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-white uppercase">Amount Paid</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-white uppercase">Balance</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Payment Status</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Payment Method</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Payment Date</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Financial Account</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-white uppercase">Journal Entry</th>
                            <th class="px-6 py-4 text-center text-xs font-bold text-white uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($requests as $request)
                        <tr class="hover:bg-blue-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold">#{{ $request->id }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if($request->patient)
                                    <div class="font-semibold text-gray-900">
                                        {{ $request->patient->first_name }} {{ $request->patient->last_name }}
                                        @if($request->patient->trashed())
                                            <span class="text-xs font-normal text-amber-600">(removed)</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500">ID: #{{ $request->patient->id }}</div>
                                    @if($request->patient->phone)
                                        <div class="text-xs text-blue-600 mt-1">
                                            <i class="fas fa-phone mr-1"></i>{{ $request->patient->phone }}
                                        </div>
                                    @endif
                                @elseif($request->patient_id)
                                    <div class="font-semibold text-gray-500">Patient #{{ $request->patient_id }}</div>
                                    <div class="text-xs text-amber-600">Record unavailable</div>
                                @else
                                    <span class="text-gray-500">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if($request->doctor_id && $request->doctor)
                                    Dr. {{ $request->doctor->first_name }} {{ $request->doctor->last_name }}
                                @elseif($request->doctor_id && $request->doctor_name)
                                    Dr. {{ $request->doctor_name }}
                                @else
                                    <span class="text-gray-500">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                {{-- Display receptionist name if receptionist_id is not null --}}
                                @if($request->receptionist_id && $request->receptionist)
                                    <div class="font-semibold text-gray-900">{{ $request->receptionist->name }}</div>
                                @elseif($request->receptionist_id && $request->receptionist_name)
                                    <div class="font-semibold text-gray-900">{{ $request->receptionist_name }}</div>
                                @else
                                    <span class="text-gray-500">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @php
                                    $testNames = $request->tests->pluck('test_name')->take(2)->implode(', ');
                                @endphp
                                <span class="font-medium text-gray-800">{{ $testNames ?: $request->custom_test_name }}</span>
                                @if($request->tests->count() > 2)
                                    <span class="block text-xs text-blue-600 mt-1">+{{ $request->tests->count() - 2 }} more</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                <span class="font-bold text-gray-900">₹{{ number_format($request->total_amount, 2) }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                @if($request->discount > 0)
                                    <span class="text-red-600">-₹{{ number_format($request->discount, 2) }}</span>
                                @else
                                    <span class="text-gray-400">₹0.00</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                <span class="font-bold text-green-600">₹{{ number_format($request->paid_amount ?? 0, 2) }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                @php
                                    $remainingBalance = $request->total_amount - ($request->paid_amount ?? 0) - ($request->discount ?? 0);
                                @endphp
                                @if($remainingBalance > 0.01)
                                    <span class="text-red-600 font-semibold">₹{{ number_format($remainingBalance, 2) }}</span>
                                @else
                                    <span class="text-gray-400">₹0.00</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $paymentStatusClass = match($request->payment_status) {
                                        'Paid' => 'bg-green-100 text-green-800',
                                        'Partial' => 'bg-orange-100 text-orange-800',
                                        'Unpaid' => 'bg-red-100 text-red-800',
                                        'Pending Payment' => 'bg-yellow-100 text-yellow-800',
                                        default => 'bg-gray-100 text-gray-800',
                                    };
                                    $paymentStatusIcon = match($request->payment_status) {
                                        'Paid' => 'fa-check-circle',
                                        'Partial' => 'fa-exclamation-circle',
                                        'Unpaid' => 'fa-times-circle',
                                        'Pending Payment' => 'fa-clock',
                                        default => 'fa-circle',
                                    };
                                @endphp
                                <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $paymentStatusClass }}">
                                    <i class="fas {{ $paymentStatusIcon }} mr-1"></i> {{ $request->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if($request->payment_method)
                                <span class="px-2 py-1 text-xs rounded bg-blue-100 text-blue-800">
                                    {{ $request->payment_method }}
                                </span>
                                @else
                                <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($request->payment_date)
                                    {{ $request->payment_date->format('M d, Y') }}
                                    <div class="text-xs">{{ $request->payment_date->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if(in_array($request->payment_status, ['Paid', 'Partial']) && $request->financialAccount)
                                    <div class="font-medium text-gray-900">{{ $request->financialAccount->account_name }}</div>
                                    @if($request->financialAccount->account_number)
                                        <div class="text-xs text-gray-500">#{{ $request->financialAccount->account_number }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @include('accounting.partials.journal-ref', ['model' => $request])
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                <div class="flex justify-center gap-2">
                                    <a href="{{ route('lab-requests.show', $request) }}" 
                                       class="text-blue-600 hover:text-blue-900 font-medium" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('lab-requests.invoice-pdf', $request) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900 font-medium" title="Invoice PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="15" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-4 block"></i>
                                <p class="text-lg">No payment history found</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($requests->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $requests->appends($filters)->links() }}</div>
            @endif
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const filterType = document.getElementById('filter_type');
        const doctorContainer = document.getElementById('doctor_filter_container');
        const receptionistContainer = document.getElementById('receptionist_filter_container');
        const doctorSelect = document.getElementById('doctor_id');
        const receptionistSelect = document.getElementById('receptionist_id');
        const filterForm = document.getElementById('filterForm');

        // Handle filter type change
        if (filterType) {
            filterType.addEventListener('change', function() {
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

        // Update count boxes when form changes (auto-submit on filter change)
        if (filterForm) {
            const formInputs = filterForm.querySelectorAll('input, select');
            formInputs.forEach(input => {
                // Don't auto-submit on text input (only on select/date changes)
                if (input.type === 'text') {
                    return;
                }
                input.addEventListener('change', function() {
                    // Auto-submit form to update all boxes
                    filterForm.submit();
                });
            });
        }
    });
</script>
@endsection



