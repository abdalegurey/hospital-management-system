@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Surgeries Ordered</h1>
                <p class="text-gray-600 mt-1">View all surgery requests you have created</p>
            </div>
            <div>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.surgeries-ordered') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, surgery type..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="scheduled" {{ ($filters['status'] ?? '') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                        <option value="in_progress" {{ ($filters['status'] ?? '') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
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
                <a href="{{ route('doctor.surgeries-ordered') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Surgeries Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Scheduled Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Follow Up</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($surgeries as $surgery)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $surgery->id }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</div>
                                <div class="text-xs text-gray-500">ID: #{{ $surgery->patient_id }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-phone-alt mr-1"></i>{{ $surgery->patient->phone }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900">{{ $surgery->surgery_type ?? 'N/A' }}</div>
                                @if($surgery->description)
                                    <div class="text-xs text-gray-500 mt-1">{{ Str::limit($surgery->description, 40) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                @if($surgery->scheduled_date)
                                    <div>{{ $surgery->scheduled_date->format('M d, Y') }}</div>
                                    <div class="text-xs">{{ $surgery->scheduled_date->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">Not scheduled</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($surgery->status === 'cancelled')
                                    <div class="space-y-1">
                                        <span class="px-2 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800">
                                            <i class="fas fa-ban mr-1"></i>Cancelled
                                        </span>
                                        @if($surgery->cancelledBy)
                                            <div class="text-xs text-gray-600 mt-1">
                                                <i class="fas fa-user-times mr-1"></i>Cancelled by: {{ $surgery->cancelledBy->name }}
                                            </div>
                                        @endif
                                        @if($surgery->cancelled_at)
                                            <div class="text-xs text-gray-500">
                                                <i class="fas fa-calendar-times mr-1"></i>{{ $surgery->cancelled_at->format('M d, Y h:i A') }}
                                            </div>
                                        @endif
                                        @if($surgery->cancellation_reason)
                                            <div class="text-xs text-gray-600 mt-1 italic">
                                                <i class="fas fa-comment-alt mr-1"></i>{{ Str::limit($surgery->cancellation_reason, 50) }}
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    @php
                                        $statusClass = match(strtolower($surgery->status ?? '')) {
                                            'scheduled' => 'bg-blue-100 text-blue-800',
                                            'in_progress' => 'bg-yellow-100 text-yellow-800',
                                            'completed' => 'bg-green-100 text-green-800',
                                            'awaiting_payment' => 'bg-orange-100 text-orange-800',
                                            default => 'bg-gray-100 text-gray-800',
                                        };
                                    @endphp
                                    <span class="px-2 py-1 rounded-full text-xs font-bold {{ $statusClass }}">
                                        {{ ucfirst(str_replace('_', ' ', $surgery->status ?? 'N/A')) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                                    $paymentClass = match($paymentStatus) {
                                        'paid' => 'bg-green-100 text-green-800',
                                        'partially_paid' => 'bg-orange-100 text-orange-800',
                                        default => 'bg-red-100 text-red-800',
                                    };
                                    $paymentLabel = match($paymentStatus) {
                                        'paid' => 'Paid',
                                        'partially_paid' => 'Partial',
                                        default => 'Unpaid',
                                    };
                                @endphp
                                <span class="px-2 py-1 rounded-full text-xs font-bold {{ $paymentClass }}">
                                    {{ $paymentLabel }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($surgery->followUp)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-calendar-check mr-1"></i>Follow Up
                                    </span>
                                    @if($surgery->followUp->follow_up_date)
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $surgery->followUp->follow_up_date->format('M d, Y') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-500 text-sm">No Follow Up</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('surgeries.edit', $surgery) }}"
                                       class="text-green-600 hover:text-green-900 font-medium" title="Edit Surgery">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="{{ route('surgeries.patient-letter-pdf', $surgery) }}"
                                       target="_blank"
                                       class="text-green-600 hover:text-green-900 font-medium" title="Patient Consent Letter PDF">
                                        <i class="fas fa-file-medical"></i>
                                    </a>
                                    <a href="{{ route('surgeries.receptionist-invoice-pdf', $surgery) }}"
                                       target="_blank"
                                       class="text-purple-600 hover:text-purple-900 font-medium" title="Surgery Invoice PDF">
                                        <i class="fas fa-file-invoice"></i>
                                    </a>
                                    <form action="{{ route('surgeries.destroy', $surgery) }}" method="POST" onsubmit="return confirm('Delete this surgery?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-gray-600 hover:text-gray-900 font-medium" title="Delete Surgery">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-procedures text-4xl mb-2 text-gray-400"></i>
                                <div>No surgeries found</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($surgeries->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">{{ $surgeries->appends($filters)->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

















