@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Prescription (After Returned Radiology)</h1>
                <p class="text-gray-600 mt-1">Prescribe medications based on returned radiology results</p>
            </div>
            <div>
                <a href="{{ route('doctor.returned-radiology-results') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Returned Radiology Results
                </a>
            </div>
        </div>

        <!-- Info Alert -->
        <div class="bg-purple-50 border-l-4 border-purple-500 p-4 mb-6 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-purple-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-purple-700">
                        <strong>Based on Returned Radiology Result:</strong> These patients have returned radiology results that require medication. 
                        When creating a prescription, the system will automatically link it to the returned radiology result.
                    </p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.prescriptions-after-radiology') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Patient name, phone..." 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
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
                <a href="{{ route('doctor.prescriptions-after-radiology') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Existing Prescriptions Section -->
        @if($prescriptions->count() > 0)
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="bg-purple-50 px-6 py-4 border-b border-purple-200">
                <h2 class="text-lg font-semibold text-purple-900">
                    <i class="fas fa-prescription mr-2"></i>Existing Prescriptions ({{ $prescriptions->total() }})
                </h2>
                <p class="text-sm text-purple-700 mt-1">Prescriptions already created from returned radiology results</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Prescription ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Radiology Result</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Diagnosis</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicines</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($prescriptions as $prescription)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $prescription->id }}</span>
                                <div class="text-xs text-gray-500">{{ $prescription->global_appointment_code ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($prescription->returnedRadiologyResult)
                                    <span class="font-semibold text-gray-900">#{{ $prescription->returnedRadiologyResult->id }}</span>
                                    @if($prescription->returnedRadiologyResult->request)
                                        <div class="text-xs text-gray-500">Request: #{{ $prescription->returnedRadiologyResult->request->id }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($prescription->patient)
                                    <div class="font-semibold text-gray-900">{{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $prescription->patient_id }}</div>
                                    <div class="text-xs text-blue-600 mt-1">
                                        <i class="fas fa-phone-alt mr-1"></i>{{ $prescription->patient->phone }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 max-w-xs truncate" title="{{ $prescription->diagnosis }}">
                                    {{ $prescription->diagnosis }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($prescription->medicines_data && is_array($prescription->medicines_data))
                                    <div class="text-sm">
                                        @foreach(array_slice($prescription->medicines_data, 0, 2) as $medicine)
                                            <div class="text-gray-900">
                                                <i class="fas fa-pills mr-1 text-purple-500"></i>{{ $medicine['name'] ?? 'N/A' }}
                                            </div>
                                        @endforeach
                                        @if(count($prescription->medicines_data) > 2)
                                            <div class="text-xs text-gray-500 mt-1">
                                                +{{ count($prescription->medicines_data) - 2 }} more
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-gray-400">No medicines</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <div class="font-medium">{{ $prescription->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $prescription->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $prescription->status === 'Dispensed' ? 'bg-green-100 text-green-800' : 
                                       ($prescription->status === 'Pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') }}">
                                    {{ $prescription->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('prescriptions.show', $prescription) }}" 
                                       class="px-3 py-1 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition" 
                                       title="View Prescription">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @can('update', $prescription)
                                    <a href="{{ route('prescriptions.edit', $prescription) }}" 
                                       class="px-3 py-1 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700 transition" 
                                       title="Edit Prescription">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($prescriptions->hasPages())
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                    {{ $prescriptions->appends($filters)->links() }}
                </div>
            @endif
        </div>
        @endif

        <!-- Radiology Results Section (for creating new prescriptions) -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-x-ray mr-2"></i>Radiology Results Available for Prescription ({{ $results->total() }})
                </h2>
                <p class="text-sm text-gray-700 mt-1">Create new prescriptions based on returned radiology results</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Radiology Result</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Radiologist</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Reported Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($results as $result)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $result->id }}</span>
                                @if($result->request)
                                    <div class="text-xs text-gray-500">Request: #{{ $result->request->id }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($result->request && $result->request->patient)
                                    <div class="font-semibold text-gray-900">{{ $result->request->patient->first_name }} {{ $result->request->patient->last_name }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $result->request->patient_id }}</div>
                                    <div class="text-xs text-blue-600 mt-1">
                                        <i class="fas fa-phone-alt mr-1"></i>{{ $result->request->patient->phone }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($result->request && $result->request->radiologyTest)
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $result->request->radiologyTest->test_name ?? $result->request->radiologyTest->name ?? 'N/A' }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($result->radiologist)
                                    <div class="font-medium text-gray-900">
                                        Dr. {{ $result->radiologist->first_name ?? 'N/A' }} {{ $result->radiologist->last_name ?? '' }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($result->reported_at)
                                    <div class="font-medium">{{ $result->reported_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $result->reported_at->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">Not reported</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $result->report_status === 'Final' ? 'bg-green-100 text-green-800' : 
                                       ($result->report_status === 'Preliminary' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-800') }}">
                                    {{ $result->report_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                @if($result->request && $result->request->patient)
                                    <a href="{{ route('prescriptions.create', ['patient_id' => $result->request->patient_id, 'doctor_id' => auth()->user()->doctor->id, 'returned_radiology_result_id' => $result->id]) }}" 
                                       class="px-4 py-2 bg-purple-600 text-white text-sm font-medium rounded hover:bg-purple-700 transition" 
                                       title="Create Prescription Based on This Radiology Result">
                                        <i class="fas fa-prescription mr-1"></i>Prescribe Medicine
                                    </a>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-x-ray text-4xl mb-3 block opacity-50"></i>
                                    <p class="text-lg font-semibold">No radiology results found</p>
                                    <p class="text-sm mt-2">No returned radiology results available for creating new prescriptions.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($results->hasPages())
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                    {{ $results->appends($filters)->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

