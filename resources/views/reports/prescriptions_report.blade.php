@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Prescriptions Report</h1>
            <p class="text-gray-600 mt-2">Pharmacy prescriptions and dispensing records</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reports.prescriptions', array_merge($validated, ['export_type' => 'pdf'])) }}" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 transition">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <a href="javascript:window.print()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                <i class="fas fa-print mr-2"></i>Print
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <form method="GET" action="{{ route('reports.prescriptions') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="Pending" @selected(($validated['status'] ?? '') == 'Pending')>Pending</option>
                    <option value="Dispensed" @selected(($validated['status'] ?? '') == 'Dispensed')>Dispensed</option>
                    <option value="Partial" @selected(($validated['status'] ?? '') == 'Partial')>Partial</option>
                    <option value="Cancelled" @selected(($validated['status'] ?? '') == 'Cancelled')>Cancelled</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                <input type="date" name="start_date" value="{{ $validated['start_date'] ?? '' }}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                <input type="date" name="end_date" value="{{ $validated['end_date'] ?? '' }}" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                <a href="{{ route('reports.prescriptions') }}" class="flex-1 text-center bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 transition">Reset</a>
            </div>
        </form>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm">Total Prescriptions</p>
                    <p class="text-3xl font-bold text-gray-900">{{ $totalPrescriptions }}</p>
                </div>
                <div class="bg-blue-100 p-3 rounded-full">
                    <i class="fas fa-prescription-bottle text-blue-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm">Dispensed</p>
                    <p class="text-3xl font-bold text-green-600">{{ $dispensed }}</p>
                </div>
                <div class="bg-green-100 p-3 rounded-full">
                    <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm">Pending</p>
                    <p class="text-3xl font-bold text-yellow-600">{{ $pending }}</p>
                </div>
                <div class="bg-yellow-100 p-3 rounded-full">
                    <i class="fas fa-hourglass-half text-yellow-600 text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-600 text-sm">Dispensing Rate</p>
                    <p class="text-3xl font-bold text-blue-600">{{ $totalPrescriptions > 0 ? round(($dispensed / $totalPrescriptions) * 100) : 0 }}%</p>
                </div>
                <div class="bg-blue-100 p-3 rounded-full">
                    <i class="fas fa-chart-pie text-blue-600 text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Prescriptions Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Prescription Records</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Diagnosis</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($prescriptions as $prescription)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $prescription->patient->first_name ?? 'N/A' }} {{ $prescription->patient->last_name ?? '' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $prescription->doctor->first_name ?? 'N/A' }} {{ $prescription->doctor->last_name ?? '' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ Str::limit($prescription->diagnosis, 30) }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $prescription->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if($prescription->status === 'Dispensed')
                                    <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-xs">Dispensed</span>
                                @elseif($prescription->status === 'Pending')
                                    <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-xs">Pending</span>
                                @elseif($prescription->status === 'Partial')
                                    <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-xs">Partial</span>
                                @else
                                    <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-xs">{{ $prescription->status }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-500">No prescriptions found for the selected period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

















