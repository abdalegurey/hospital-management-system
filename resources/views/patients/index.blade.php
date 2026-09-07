@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Patients</h1>
                <p class="text-gray-500">Manage registrations, view history, and launch next actions.</p>
            </div>
            @can('patients.manage')
            <a href="{{ route('patients.create') }}"
               class="inline-flex items-center px-5 py-3 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 transition">
                <i class="fas fa-user-plus mr-2"></i>
                Register Patient
            </a>
            @endcan
        </div>

        <div class="bg-white shadow rounded-xl p-6">
            <form method="GET" action="{{ route('patients.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-600 mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                           placeholder="Name or phone number"
                           class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}"
                           class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}"
                           class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="flex items-end gap-3">
                    <button type="submit"
                            class="flex-1 inline-flex justify-center items-center px-4 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i>Apply
                    </button>
                    <a href="{{ route('patients.index') }}"
                       class="inline-flex justify-center items-center px-4 py-2 border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-50 transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="bg-white shadow rounded-xl overflow-hidden">
            <div class="px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-gray-100">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">Patient Directory</h2>
                    <p class="text-sm text-gray-500">Total Patients: <span class="font-semibold text-gray-900">{{ number_format($totalPatients) }}</span></p>
                </div>
                @if(($filters['start_date'] ?? null) || ($filters['end_date'] ?? null) || ($filters['search'] ?? null))
                    <div class="text-sm text-gray-500">
                        <span class="font-semibold text-gray-700">Active filters:</span>
                        @if($filters['search'] ?? null)
                            <span class="inline-flex items-center px-2 py-1 bg-blue-50 text-blue-700 rounded-full text-xs">{{ $filters['search'] }}</span>
                        @endif
                        @if($filters['start_date'] ?? null)
                            <span class="inline-flex items-center px-2 py-1 bg-green-50 text-green-700 rounded-full text-xs">From {{ \Illuminate\Support\Carbon::parse($filters['start_date'])->format('M d, Y') }}</span>
                        @endif
                        @if($filters['end_date'] ?? null)
                            <span class="inline-flex items-center px-2 py-1 bg-purple-50 text-purple-700 rounded-full text-xs">To {{ \Illuminate\Support\Carbon::parse($filters['end_date'])->format('M d, Y') }}</span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr class="text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <th class="px-6 py-3">Name</th>
                            <th class="px-6 py-3">Age</th>
                            <th class="px-6 py-3">Gender</th>
                            <th class="px-6 py-3">Address</th>
                            <th class="px-6 py-3">Registration Date</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($patients as $patient)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="h-10 w-10 flex items-center justify-center rounded-full bg-blue-100 text-blue-600 font-semibold">
                                            {{ strtoupper(substr($patient->name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">{{ $patient->name }}</p>
                                            @if($patient->phone)
                                                <p class="text-xs text-gray-500">{{ $patient->phone }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    {{ $patient->calculated_age ?? '—' }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full
                                        @class([
                                            'bg-blue-50 text-blue-700' => $patient->gender === 'Male',
                                            'bg-pink-50 text-pink-600' => $patient->gender === 'Female',
                                            'bg-purple-50 text-purple-600' => $patient->gender === 'Other',
                                        ])">
                                        {{ $patient->gender }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 max-w-xs">
                                    <p class="truncate">{{ $patient->address ?? '—' }}</p>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ optional($patient->created_at)->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end items-center gap-2">
                                        <a href="{{ route('patients.show', $patient) }}"
                                           class="inline-flex items-center px-3 py-2 text-sm font-medium text-blue-600 hover:text-blue-800 transition">
                                            Manage
                                            <i class="fas fa-arrow-right ml-2"></i>
                                        </a>
                                        @can('patients.manage')
                                            @if(in_array($patient->id, $patientsWithServiceRecords ?? [], true))
                                                <span class="inline-flex items-center px-3 py-2 text-sm text-gray-400 cursor-not-allowed"
                                                      title="Cannot delete — patient has linked service records.">
                                                    <i class="fas fa-trash"></i>
                                                </span>
                                            @else
                                                <form action="{{ route('patients.destroy', $patient) }}" method="POST"
                                                      onsubmit="return confirm('Delete this patient record? This action cannot be undone.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="inline-flex items-center px-3 py-2 text-sm font-medium text-red-600 hover:text-red-800 transition"
                                                            title="Delete patient">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-address-book text-4xl mb-3"></i>
                                    <p class="font-medium">No patients found for the selected filters.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100">
                {{ $patients->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

