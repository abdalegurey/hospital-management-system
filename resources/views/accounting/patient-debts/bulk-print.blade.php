@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">🖨️ Bulk Invoice Printing</h1>
                <p class="text-gray-600 mt-1">Select multiple invoices to print in one PDF</p>
            </div>
            <div class="flex gap-2">
                <button type="button" onclick="selectAll()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-check-square mr-2"></i>Select All
                </button>
                <button type="button" onclick="deselectAll()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-square mr-2"></i>Deselect All
                </button>
                <a href="{{ route('patient-debts.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('patient-debts.bulk-print') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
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

        <!-- Bulk Print Form -->
        <form action="{{ route('patient-debts.print-bulk') }}" method="POST" id="bulkPrintForm">
            @csrf
            @if(isset($filters['date_from']))
                <input type="hidden" name="date_from" value="{{ $filters['date_from'] }}">
            @endif
            @if(isset($filters['date_to']))
                <input type="hidden" name="date_to" value="{{ $filters['date_to'] }}">
            @endif
            <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
                <div class="p-4 bg-green-50 border-b border-green-200 flex items-center justify-between">
                    <div>
                        <p class="text-sm text-green-700 font-semibold">Selected: <span id="selectedCount">0</span> invoices</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" formaction="{{ route('patient-debts.download-bulk') }}" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700" id="downloadButton" disabled>
                            <i class="fas fa-download mr-2"></i>Download PDF
                        </button>
                        <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700" id="printButton" disabled>
                            <i class="fas fa-print mr-2"></i>Print Selected Invoices
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left">
                                    <input type="checkbox" id="selectAllCheckbox" onchange="toggleAll(this)">
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Service Type</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reference ID</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Balance</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($debts as $debt)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <input type="checkbox" 
                                           name="debt_ids[]" 
                                           value="{{ $debt['type'] }}-{{ $debt['id'] }}"
                                           class="debt-checkbox"
                                           onchange="updateSelectedCount()">
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 rounded text-xs font-semibold bg-blue-100 text-blue-800">
                                        {{ $debt['service_type'] }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-semibold">{{ $debt['reference_id'] }}</td>
                                <td class="px-6 py-4">{{ $debt['patient_name'] }}</td>
                                <td class="px-6 py-4">₹{{ number_format($debt['total_amount'], 2) }}</td>
                                <td class="px-6 py-4 text-red-600 font-semibold">₹{{ number_format($debt['balance'], 2) }}</td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 rounded text-xs font-bold {{ $debt['payment_status'] === 'Unpaid' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800' }}">
                                        {{ $debt['payment_status'] }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ \Carbon\Carbon::parse($debt['date'])->format('M d, Y') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-inbox text-4xl mb-4"></i>
                                    <p>No debts found</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAll(checkbox) {
    const checkboxes = document.querySelectorAll('.debt-checkbox');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
    updateSelectedCount();
}

function selectAll() {
    const checkboxes = document.querySelectorAll('.debt-checkbox');
    checkboxes.forEach(cb => cb.checked = true);
    document.getElementById('selectAllCheckbox').checked = true;
    updateSelectedCount();
}

function deselectAll() {
    const checkboxes = document.querySelectorAll('.debt-checkbox');
    checkboxes.forEach(cb => cb.checked = false);
    document.getElementById('selectAllCheckbox').checked = false;
    updateSelectedCount();
}

function updateSelectedCount() {
    const checked = document.querySelectorAll('.debt-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = checked;
    const hasSelection = checked > 0;
    document.getElementById('printButton').disabled = !hasSelection;
    document.getElementById('downloadButton').disabled = !hasSelection;
}

// Initialize count on page load
document.addEventListener('DOMContentLoaded', updateSelectedCount);
</script>
@endsection

