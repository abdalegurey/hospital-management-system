@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Admissions Created</h1>
                <p class="text-gray-600 mt-1">View all hospital admissions that you have initiated</p>
            </div>
            <div class="flex gap-2">
                @if(auth()->user()->role === 'Admin')
                    <form id="bulkDeleteForm" action="{{ route('admissions.bulk-delete') }}" method="POST" class="inline">
                        @csrf
                        <button type="button" 
                                id="bulkDeleteButton"
                                class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition disabled:bg-gray-400 disabled:cursor-not-allowed"
                                disabled
                                onclick="submitBulkDelete()">
                            <i class="fas fa-trash mr-2"></i>Delete Selected (<span id="selectedCount">0</span>)
                        </button>
                    </form>
                @endif
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.admissions-created') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, ward, reason..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="Admitted" {{ ($filters['status'] ?? '') === 'Admitted' ? 'selected' : '' }}>Admitted</option>
                        <option value="Discharged" {{ ($filters['status'] ?? '') === 'Discharged' ? 'selected' : '' }}>Discharged</option>
                        <option value="Pending" {{ ($filters['status'] ?? '') === 'Pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" 
                           name="from_date" 
                           value="{{ $filters['from_date'] ?? '' }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" 
                           name="to_date" 
                           value="{{ $filters['to_date'] ?? '' }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md" />
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-1"></i>Filter
                    </button>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <a href="{{ route('doctor.admissions-created') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Admissions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            @if(auth()->user()->role === 'Admin')
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                    <input type="checkbox" id="selectAllCheckbox" onchange="toggleAll(this)" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </th>
                            @endif
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Admission ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Ward</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Bed Number</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Admission Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Follow Up</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($admissions as $admission)
                        <tr class="hover:bg-gray-50">
                            @if(auth()->user()->role === 'Admin')
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <input type="checkbox" 
                                           name="admission_ids[]" 
                                           value="{{ $admission->id }}" 
                                           class="admission-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                           onchange="updateSelectedCount()">
                                </td>
                            @endif
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $admission->id }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</div>
                                <div class="text-xs text-gray-500">ID: #{{ $admission->patient_id }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ $admission->patient->phone }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($admission->ward)
                                    <div class="font-medium text-gray-900">{{ $admission->ward->name }}</div>
                                @else
                                    <span class="text-gray-500">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-medium text-gray-900">{{ $admission->bed_number ?? '—' }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if($admission->admission_date)
                                    <div>{{ $admission->admission_date->format('M d, Y') }}</div>
                                    <div class="text-xs">{{ $admission->admission_date->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $statusClass = match($admission->status ?? '') {
                                        'Admitted' => 'bg-green-100 text-green-800',
                                        'Discharged' => 'bg-blue-100 text-blue-800',
                                        'Pending' => 'bg-yellow-100 text-yellow-800',
                                        default => 'bg-gray-100 text-gray-800',
                                    };
                                @endphp
                                <span class="px-2 py-1 rounded-full text-xs font-bold {{ $statusClass }}">
                                    {{ $admission->status ?? 'N/A' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($admission->followUp)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-calendar-check mr-1"></i>Follow Up
                                    </span>
                                    @if($admission->followUp->follow_up_date)
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $admission->followUp->follow_up_date->format('M d, Y') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-500 text-sm">No Follow Up</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('admissions.show', $admission) }}" 
                                       class="text-blue-600 hover:text-blue-900 font-medium" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('admissions.pdf', $admission) }}"
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900 font-medium" title="View PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    <form action="{{ route('admissions.destroy', $admission) }}" 
                                          method="POST" 
                                          onsubmit="return confirm('⚠️ Are you sure you want to delete this admission? This action cannot be undone.');" 
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="text-red-600 hover:text-red-900 font-medium"
                                                title="Delete Admission">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->role === 'Admin' ? '9' : '8' }}" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-hospital-user text-4xl mb-2 text-gray-400"></i>
                                <div>No admissions found</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($admissions->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $admissions->appends($filters)->links() }}</div>
            @endif
        </div>
    </div>
</div>

@if(auth()->user()->role === 'Admin')
<script>
function toggleAll(checkbox) {
    const checkboxes = document.querySelectorAll('.admission-checkbox');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
    updateSelectedCount();
}

function updateSelectedCount() {
    const checkboxes = document.querySelectorAll('.admission-checkbox:checked');
    const count = checkboxes.length;
    const selectedCountElement = document.getElementById('selectedCount');
    const bulkDeleteButton = document.getElementById('bulkDeleteButton');
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    
    if (selectedCountElement) {
        selectedCountElement.textContent = count;
    }
    
    if (bulkDeleteButton) {
        bulkDeleteButton.disabled = count === 0;
    }
    
    // Update select all checkbox state
    if (selectAllCheckbox) {
        const allCheckboxes = document.querySelectorAll('.admission-checkbox');
        selectAllCheckbox.checked = allCheckboxes.length > 0 && count === allCheckboxes.length;
        selectAllCheckbox.indeterminate = count > 0 && count < allCheckboxes.length;
    }
}

function submitBulkDelete() {
    const checkboxes = document.querySelectorAll('.admission-checkbox:checked');
    const ids = Array.from(checkboxes).map(cb => cb.value);
    
    if (ids.length === 0) {
        alert('Please select at least one admission to delete.');
        return;
    }
    
    if (!confirm('⚠️ Are you sure you want to delete ' + ids.length + ' selected admission(s)? This action cannot be undone.')) {
        return;
    }
    
    // Create hidden inputs for each selected ID
    const form = document.getElementById('bulkDeleteForm');
    
    // Remove any existing hidden inputs
    const existingInputs = form.querySelectorAll('input[name="admission_ids[]"]');
    existingInputs.forEach(input => input.remove());
    
    // Add new hidden inputs for selected IDs
    ids.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'admission_ids[]';
        input.value = id;
        form.appendChild(input);
    });
    
    // Submit the form
    form.submit();
}

// Initialize count on page load
document.addEventListener('DOMContentLoaded', function() {
    updateSelectedCount();
});
</script>
@endif
@endsection






















