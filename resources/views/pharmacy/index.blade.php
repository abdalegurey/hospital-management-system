@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Pharmacy Dashboard</h1>
            <a href="{{ route('pharmacy.medicines') }}" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                <i class="fas fa-pills mr-2"></i>Manage Inventory
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Pending</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $stats['pending_count'] }}</div>
                <p class="text-xs text-gray-500 mt-2">Awaiting dispensing</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Partial</div>
                <div class="text-3xl font-bold text-blue-600">{{ $stats['partial_count'] }}</div>
                <p class="text-xs text-gray-500 mt-2">Partially dispensed</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Dispensed Today</div>
                <div class="text-3xl font-bold text-green-600">{{ $stats['dispensed_today'] }}</div>
                <p class="text-xs text-gray-500 mt-2">{{ now()->format('M d, Y') }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Low Stock</div>
                <div class="text-3xl font-bold text-red-600">{{ $stats['low_stock_count'] }}</div>
                <p class="text-xs text-gray-500 mt-2">Below 10 units</p>
            </div>
        </div>

        <!-- Search & Filter -->
        <x-search-filter 
            :route="route('pharmacy.index')" 
            :filters="$filters"
            :statusOptions="$statusOptions"
            :placeholders="['search' => 'Patient name, diagnosis...']"
        />

        <!-- Prescriptions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="border-b border-gray-200 p-6">
                <h2 class="text-lg font-bold">Pending Prescriptions</h2>
                <p class="text-sm text-gray-500 mt-1">Real-time prescription queue</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rx #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Medicines</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($prescriptions as $prescription)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono">
                                    #{{ str_pad($prescription->id, 5, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    {{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    Dr. {{ $prescription->doctor->first_name }}
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($prescription->medicines as $medicine)
                                            <span class="inline-block px-2 py-1 bg-gray-100 rounded text-xs">
                                                {{ Str::limit($medicine->name, 15) }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    {{ $prescription->created_at->diffForHumans() }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                        @if($prescription->status === 'Pending') bg-yellow-100 text-yellow-800
                                        @elseif($prescription->status === 'Partial') bg-blue-100 text-blue-800
                                        @else bg-green-100 text-green-800 @endif">
                                        {{ $prescription->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <a href="{{ route('prescriptions.show', $prescription) }}" 
                                       class="inline-block bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700 transition">
                                        Dispense
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-inbox text-3xl mb-3 block opacity-50"></i>
                                    No prescriptions found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="p-6 border-t border-gray-200">
                {{ $prescriptions->appends($filters)->links() }}
            </div>
        </div>

        <!-- Real-Time Update Notice -->
        <div class="mt-6 bg-blue-50 rounded-lg border border-blue-200 p-4">
            <div class="flex items-start">
                <i class="fas fa-info-circle text-blue-600 mr-3 mt-1"></i>
                <div>
                    <h3 class="font-semibold text-blue-900">Real-Time Updates</h3>
                    <p class="text-sm text-blue-700">This view automatically updates when doctors create new prescriptions. Refresh the page to see latest prescriptions.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Auto-refresh pharmacy dashboard every 30 seconds
    // In a production environment, use Livewire or Echo for true real-time updates
    setInterval(() => {
        // Uncomment to enable auto-refresh
        // location.reload();
    }, 30000);
</script>
@endsection
