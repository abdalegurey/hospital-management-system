@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Admission (After Returned Radiology)</h1>
                <p class="text-gray-600 mt-1">Create admissions based on returned radiology results</p>
            </div>
            <div>
                <a href="{{ route('doctor.returned-radiology-results') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Returned Radiology Results
                </a>
            </div>
        </div>

        <!-- Info Alert -->
        <div class="bg-orange-50 border-l-4 border-orange-500 p-4 mb-6 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-orange-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-orange-700">
                        <strong>Based on Returned Radiology Result:</strong> These patients have returned radiology results that require in-patient care. 
                        When creating an admission, the system will automatically link it to the returned radiology result.
                    </p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.admissions-after-radiology') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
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
                <a href="{{ route('doctor.admissions-after-radiology') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Existing Admissions Section -->
        @if(isset($admissions) && $admissions->count() > 0)
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="bg-orange-50 px-6 py-4 border-b border-orange-200">
                <h2 class="text-lg font-semibold text-orange-900">
                    <i class="fas fa-hospital mr-2"></i>Existing Admissions ({{ $admissions->total() }})
                </h2>
                <p class="text-sm text-orange-700 mt-1">Admissions already created from returned radiology results</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Radiology Result</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Ward & Bed</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Admission Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Discharge Date</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($admissions as $admission)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $admission->id }}</span>
                                @if($admission->global_appointment_code)
                                    <div class="text-xs text-gray-500">{{ $admission->global_appointment_code }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($admission->returnedRadiologyResult)
                                    <span class="font-semibold text-gray-900">#{{ $admission->returnedRadiologyResult->id }}</span>
                                    @if($admission->returnedRadiologyResult->request)
                                        <div class="text-xs text-gray-500">Request: #{{ $admission->returnedRadiologyResult->request->id }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($admission->patient)
                                    <div class="font-semibold text-gray-900">{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $admission->patient_id }}</div>
                                    <div class="text-xs text-blue-600 mt-1">
                                        <i class="fas fa-phone-alt mr-1"></i>{{ $admission->patient->phone }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($admission->ward)
                                    <div class="font-medium text-gray-900">{{ $admission->ward->name }}</div>
                                    @if($admission->bed_number)
                                        <div class="text-xs text-gray-500">Bed: {{ $admission->bed_number }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($admission->admission_date)
                                    <div class="font-medium">{{ $admission->admission_date->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $admission->admission_date->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($admission->discharge_date)
                                    <div class="font-medium text-green-600">{{ $admission->discharge_date->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $admission->discharge_date->format('h:i A') }}</div>
                                @else
                                    <span class="text-gray-400">Not discharged</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $admission->status === 'Discharged' ? 'bg-green-100 text-green-800' : 
                                       ($admission->status === 'Recovering' ? 'bg-blue-100 text-blue-800' : 
                                       ($admission->status === 'Under Observation' ? 'bg-yellow-100 text-yellow-800' : 
                                       ($admission->status === 'Ready for Discharge' ? 'bg-purple-100 text-purple-800' : 'bg-orange-100 text-orange-800'))) }}">
                                    {{ $admission->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $admission->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : 
                                       ($admission->payment_status === 'Partial' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                    {{ $admission->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <div class="font-medium">{{ $admission->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $admission->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('admissions.show', $admission) }}" 
                                       class="px-3 py-1 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition" 
                                       title="View Admission">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('admissions.edit', $admission) }}" 
                                       class="px-3 py-1 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700 transition" 
                                       title="Edit Admission">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="{{ route('admissions.pdf', $admission) }}" 
                                       target="_blank"
                                       class="px-3 py-1 bg-purple-600 text-white text-xs font-medium rounded hover:bg-purple-700 transition" 
                                       title="View PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    <form action="{{ route('admissions.destroy', $admission) }}" 
                                          method="POST" 
                                          class="inline"
                                          onsubmit="return confirm('Are you sure you want to delete this admission? This action cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="px-3 py-1 bg-red-600 text-white text-xs font-medium rounded hover:bg-red-700 transition" 
                                                title="Delete Admission">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($admissions->hasPages())
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                    {{ $admissions->appends($filters)->links() }}
                </div>
            @endif
        </div>
        @endif

        <!-- Radiology Results Section (for creating new admissions) -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-x-ray mr-2"></i>Radiology Results Available for Admission ({{ $results->total() }})
                </h2>
                <p class="text-sm text-gray-700 mt-1">Create new admissions based on returned radiology results</p>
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
                                    <a href="{{ route('admissions.create', ['patient_id' => $result->request->patient_id, 'doctor_id' => auth()->user()->doctor->id, 'returned_radiology_result_id' => $result->id]) }}" 
                                       class="px-4 py-2 bg-orange-600 text-white text-sm font-medium rounded hover:bg-orange-700 transition" 
                                       title="Create Admission Based on This Radiology Result">
                                        <i class="fas fa-hospital mr-1"></i>Create Admission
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
                                    <p class="text-sm mt-2">No returned radiology results available for creating new admissions.</p>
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

