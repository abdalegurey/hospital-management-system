@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Prescribed Medicines</h1>
                <p class="text-gray-600 mt-1">View all prescriptions made by you after viewing processed lab results</p>
                <p class="text-xs text-blue-600 mt-1">
                    <i class="fas fa-info-circle mr-1"></i>
                    Only prescriptions created from "All Returned Lab Results" are shown here
                </p>
            </div>
            <div>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.prescribed-medicines') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, phone, medicine, diagnosis..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Statuses</option>
                        <option value="Pending" {{ ($filters['status'] ?? '') === 'Pending' ? 'selected' : '' }}>Pending</option>
                        <option value="Active" {{ ($filters['status'] ?? '') === 'Active' ? 'selected' : '' }}>Active</option>
                        <option value="Completed" {{ ($filters['status'] ?? '') === 'Completed' ? 'selected' : '' }}>Completed</option>
                        <option value="Dispensed" {{ ($filters['status'] ?? '') === 'Dispensed' ? 'selected' : '' }}>Dispensed</option>
                        <option value="Cancelled" {{ ($filters['status'] ?? '') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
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
                <a href="{{ route('doctor.prescribed-medicines') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Prescriptions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Prescription ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicines</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Prescription Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Follow Up</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($prescriptions as $prescription)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $prescription->id }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}</div>
                                <div class="text-xs text-gray-500">ID: #{{ $prescription->patient_id }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ $prescription->patient->phone }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900">
                                    @if($prescription->medicines && $prescription->medicines->count() > 0)
                                        @foreach($prescription->medicines->take(3) as $medicine)
                                            <div class="mb-1">
                                                <span class="font-medium">{{ $medicine->name ?? 'N/A' }}</span>
                                                @if($medicine->pivot && $medicine->pivot->quantity)
                                                    <span class="text-xs text-gray-500">(Qty: {{ $medicine->pivot->quantity }})</span>
                                                @endif
                                            </div>
                                        @endforeach
                                        @if($prescription->medicines->count() > 3)
                                            <div class="text-xs text-blue-600 mt-1">+{{ $prescription->medicines->count() - 3 }} more medicines</div>
                                        @endif
                                    @elseif($prescription->medicines_data && is_array($prescription->medicines_data) && count($prescription->medicines_data) > 0)
                                        @foreach(array_slice($prescription->medicines_data, 0, 3) as $medicine)
                                            <div class="mb-1">
                                                <span class="font-medium">{{ $medicine['name'] ?? 'N/A' }}</span>
                                                @if(isset($medicine['quantity']))
                                                    <span class="text-xs text-gray-500">(Qty: {{ $medicine['quantity'] }})</span>
                                                @endif
                                            </div>
                                        @endforeach
                                        @if(count($prescription->medicines_data) > 3)
                                            <div class="text-xs text-blue-600 mt-1">+{{ count($prescription->medicines_data) - 3 }} more medicines</div>
                                        @endif
                                    @else
                                        <span class="text-gray-500">No medicines listed</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <div>{{ $prescription->created_at->format('M d, Y') }}</div>
                                <div class="text-xs">{{ $prescription->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $statusClass = match($prescription->status ?? 'Pending') {
                                        'Pending' => 'bg-yellow-100 text-yellow-800',
                                        'Active' => 'bg-green-100 text-green-800',
                                        'Completed' => 'bg-blue-100 text-blue-800',
                                        'Dispensed' => 'bg-purple-100 text-purple-800',
                                        'Cancelled' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-800',
                                    };
                                @endphp
                                <span class="px-2 py-1 rounded-full text-xs font-bold {{ $statusClass }}">
                                    {{ $prescription->status ?? 'Pending' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($prescription->followUp)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-calendar-check mr-1"></i>Follow Up
                                    </span>
                                    @if($prescription->followUp->follow_up_date)
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $prescription->followUp->follow_up_date->format('M d, Y') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-500 text-sm">No Follow Up</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('prescriptions.show', $prescription) }}" 
                                       class="text-blue-600 hover:text-blue-900 font-medium" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('prescriptions.pdf', $prescription) }}" 
                                       target="_blank"
                                       class="text-red-600 hover:text-red-900 font-medium" title="View PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-prescription-bottle text-4xl mb-2 text-gray-400"></i>
                                <div class="text-lg font-semibold mb-2">No prescriptions found</div>
                                <div class="text-sm text-gray-400">
                                    <p>This section only shows prescriptions created after viewing processed lab results.</p>
                                    <p class="mt-2">To create a prescription linked to a lab result:</p>
                                    <ol class="list-decimal list-inside mt-2 space-y-1">
                                        <li>Go to "All Returned Lab Results"</li>
                                        <li>Open a processed lab result</li>
                                        <li>Click "Write Prescription"</li>
                                    </ol>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($prescriptions->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $prescriptions->appends($filters)->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

