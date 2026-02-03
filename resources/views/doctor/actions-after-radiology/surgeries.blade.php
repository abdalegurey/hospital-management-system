@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Surgery (After Returned Radiology)</h1>
                <p class="text-gray-600 mt-1">Plan surgeries based on returned radiology results</p>
            </div>
            <div>
                <a href="{{ route('doctor.returned-radiology-results') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Returned Radiology Results
                </a>
            </div>
        </div>

        <!-- Info Alert -->
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-red-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700">
                        <strong>Based on Returned Radiology Result:</strong> These patients have returned radiology results that require surgical intervention. 
                        When creating a surgery, the system will automatically link it to the returned radiology result.
                    </p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <form action="{{ route('doctor.surgeries-after-radiology') }}" method="GET" class="bg-white shadow rounded-lg p-4 mb-6">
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
                <a href="{{ route('doctor.surgeries-after-radiology') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-redo mr-1"></i>Reset
                </a>
            </div>
        </form>

        <!-- Existing Surgeries Section -->
        @if(isset($surgeries) && $surgeries->count() > 0)
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="bg-red-50 px-6 py-4 border-b border-red-200">
                <h2 class="text-lg font-semibold text-red-900">
                    <i class="fas fa-procedures mr-2"></i>Existing Surgeries ({{ $surgeries->total() }})
                </h2>
                <p class="text-sm text-red-700 mt-1">Surgeries already created from returned radiology results</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Radiology Result</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Operation Room</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Created</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($surgeries as $surgery)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-900">#{{ $surgery->id }}</span>
                                @if($surgery->global_appointment_code)
                                    <div class="text-xs text-gray-500">{{ $surgery->global_appointment_code }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($surgery->returnedRadiologyResult)
                                    <span class="font-semibold text-gray-900">#{{ $surgery->returnedRadiologyResult->id }}</span>
                                    @if($surgery->returnedRadiologyResult->request)
                                        <div class="text-xs text-gray-500">Request: #{{ $surgery->returnedRadiologyResult->request->id }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($surgery->patient)
                                    <div class="font-semibold text-gray-900">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</div>
                                    <div class="text-xs text-gray-500">ID: #{{ $surgery->patient_id }}</div>
                                    <div class="text-xs text-blue-600 mt-1">
                                        <i class="fas fa-phone-alt mr-1"></i>{{ $surgery->patient->phone }}
                                    </div>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900">{{ $surgery->surgery_type ?? 'N/A' }}</div>
                                @if($surgery->surgery_description)
                                    <div class="text-xs text-gray-500 mt-1 max-w-xs truncate" title="{{ $surgery->surgery_description }}">
                                        {{ \Illuminate\Support\Str::limit($surgery->surgery_description, 50) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($surgery->surgery_date)
                                    <div class="font-medium">{{ $surgery->surgery_date->format('M d, Y') }}</div>
                                    @if($surgery->scheduled_time)
                                        <div class="text-xs text-gray-400">{{ $surgery->scheduled_time }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">Not scheduled</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($surgery->operation_room)
                                    <span class="font-medium text-gray-900">{{ $surgery->operation_room }}</span>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $surgery->status === 'Completed' ? 'bg-green-100 text-green-800' : 
                                       ($surgery->status === 'In Progress' ? 'bg-blue-100 text-blue-800' : 
                                       ($surgery->status === 'Cancelled' ? 'bg-red-100 text-red-800' : 
                                       ($surgery->status === 'Scheduled' ? 'bg-purple-100 text-purple-800' : 'bg-yellow-100 text-yellow-800'))) }}">
                                    {{ $surgery->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold
                                    {{ $surgery->payment_status === 'Paid' ? 'bg-green-100 text-green-800' : 
                                       ($surgery->payment_status === 'Partial' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                    {{ $surgery->payment_status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <div class="font-medium">{{ $surgery->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $surgery->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center gap-2 flex-wrap">
                                    <a href="{{ route('surgeries.show', $surgery) }}" 
                                       class="px-3 py-1 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition" 
                                       title="View Surgery">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('surgeries.edit', $surgery) }}" 
                                       class="px-3 py-1 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700 transition" 
                                       title="Edit Surgery">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="{{ route('surgeries.patient-letter-pdf', $surgery) }}" 
                                       target="_blank"
                                       class="px-3 py-1 bg-purple-600 text-white text-xs font-medium rounded hover:bg-purple-700 transition" 
                                       title="Patient Consent Letter PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    <a href="{{ route('surgeries.receptionist-invoice-pdf', $surgery) }}" 
                                       target="_blank"
                                       class="px-3 py-1 bg-orange-600 text-white text-xs font-medium rounded hover:bg-orange-700 transition" 
                                       title="Surgery Invoice PDF">
                                        <i class="fas fa-file-invoice"></i>
                                    </a>
                                    <form action="{{ route('surgeries.destroy', $surgery) }}" 
                                          method="POST" 
                                          class="inline"
                                          onsubmit="return confirm('Are you sure you want to delete this surgery? This action cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="px-3 py-1 bg-red-600 text-white text-xs font-medium rounded hover:bg-red-700 transition" 
                                                title="Delete Surgery">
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
            @if($surgeries->hasPages())
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200">
                    {{ $surgeries->appends($filters)->links() }}
                </div>
            @endif
        </div>
        @endif

        <!-- Radiology Results Section (for creating new surgeries) -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-x-ray mr-2"></i>Radiology Results Available for Surgery ({{ $results->total() }})
                </h2>
                <p class="text-sm text-gray-700 mt-1">Create new surgeries based on returned radiology results</p>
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
                                    <a href="{{ route('surgeries.create', ['patient_id' => $result->request->patient_id, 'doctor_id' => auth()->user()->doctor->id, 'returned_radiology_result_id' => $result->id]) }}" 
                                       class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded hover:bg-red-700 transition" 
                                       title="Create Surgery Based on This Radiology Result">
                                        <i class="fas fa-procedures mr-1"></i>Plan Surgery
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
                                    <p class="text-sm mt-2">No returned radiology results available for creating new surgeries.</p>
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

