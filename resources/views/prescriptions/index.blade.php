@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Prescriptions</h1>
            @can('is_doctor')
                <!-- <a href="{{ route('prescriptions.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>Create Prescription
                </a> -->
            @endcan
        </div>
 
        <!-- Search & Filter Section -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('prescriptions.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Diagnosis, notes..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                </div>

                <!-- Status Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                        <option value="">All Statuses</option>
                        @if(isset($statusOptions) && !empty($statusOptions))
                            @foreach($statusOptions as $key => $label)
                                <option value="{{ $key }}" @selected(($filters['status'] ?? '') == $key)>{{ $label }}</option>
                            @endforeach
                        @else
                            <option value="Pending" @selected(($filters['status'] ?? '') == 'Pending')>Pending</option>
                            <option value="Dispensed" @selected(($filters['status'] ?? '') == 'Dispensed')>Dispensed</option>
                            <option value="Partial" @selected(($filters['status'] ?? '') == 'Partial')>Partial</option>
                            <option value="Cancelled" @selected(($filters['status'] ?? '') == 'Cancelled')>Cancelled</option>
                        @endif
                    </select>
                </div>

                <!-- Start Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                </div>

                <!-- End Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                </div>

                <!-- Action Buttons -->
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('prescriptions.index') }}" class="flex-1 text-center bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Prescriptions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Diagnosis</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($prescriptions as $prescription)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    {{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    Dr. {{ $prescription->doctor->first_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ Str::limit($prescription->diagnosis, 30) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    {{ $prescription->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                        @if($prescription->status === 'Pending') bg-yellow-100 text-yellow-800
                                        @elseif($prescription->status === 'Dispensed') bg-green-100 text-green-800
                                        @elseif($prescription->status === 'Partial') bg-blue-100 text-blue-800
                                        @else bg-red-100 text-red-800 @endif">
                                        {{ $prescription->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('prescriptions.show', $prescription) }}" 
                                           class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 transition">
                                            <i class="fas fa-eye mr-1"></i>View
                                        </a>
                                        
                                        @can('update', $prescription)
                                            <a href="{{ route('prescriptions.edit', $prescription) }}" 
                                               class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700 transition">
                                                <i class="fas fa-edit mr-1"></i>Edit
                                            </a>
                                        @endcan
                                        
                                        @can('delete', $prescription)
                                            <form action="{{ route('prescriptions.destroy', $prescription) }}" 
                                                  method="POST" 
                                                  class="inline-block"
                                                  onsubmit="return confirm('⚠️ DELETE CONFIRMATION\n\nAre you sure you want to delete Prescription #{{ $prescription->id }}?\n\n✗ This will permanently remove:\n  • Patient prescription details\n  • All medicine information\n  • Diagnosis and notes\n\n❗ This action CANNOT be undone!\n\nClick OK to confirm deletion.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 transition">
                                                    <i class="fas fa-trash mr-1"></i>Delete
                                                </button>
                                            </form>
                                        @endcan
                                        
                                        @cannot('update', $prescription)
                                            @cannot('delete', $prescription)
                                                @if(auth()->user()->role === 'Doctor')
                                                    @if($prescription->status === 'Completed')
                                                        <span class="text-xs text-gray-500 italic px-2 py-1 bg-gray-100 rounded">
                                                            <i class="fas fa-lock mr-1"></i>Completed
                                                        </span>
                                                    @elseif($prescription->doctor_id != auth()->user()->doctor->id)
                                                        <span class="text-xs text-gray-500 italic px-2 py-1 bg-gray-100 rounded">
                                                            <i class="fas fa-user-md mr-1"></i>Other doctor's
                                                        </span>
                                                    @endif
                                                @endif
                                            @endcannot
                                        @endcannot
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                                    No prescriptions found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        <div class="mt-6">
            {{ $prescriptions->appends($filters)->links() }}
        </div>
    </div>
</div>
@endsection
