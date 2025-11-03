@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Lab Tests</h1>
            @can('is_doctor')
                <a href="{{ route('lab-tests.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>Request Lab Test
                </a>
            @endcan
        </div>

        @if(auth()->user()->role === 'Lab Technician')
            <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-green-500 text-xl"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-green-800">Lab Technician View</h3>
                        <div class="mt-2 text-sm text-green-700">
                            <p>You are viewing <strong>PAID tests only</strong>. Tests that have not been paid are hidden from this view.</p>
                            <p class="mt-1">All tests shown here are ready for processing. You can perform the test and submit results.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Search & Filter Section -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('lab-tests.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Test name, patient..." 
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
                            <option value="In Progress" @selected(($filters['status'] ?? '') == 'In Progress')>In Progress</option>
                            <option value="Completed" @selected(($filters['status'] ?? '') == 'Completed')>Completed</option>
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
                    <a href="{{ route('lab-tests.index') }}" class="flex-1 text-center bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Lab Tests Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Test Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Requested</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($tests as $test)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm">{{ $test->patient->first_name }} {{ $test->patient->last_name }}</td>
                            <td class="px-6 py-4 text-sm">{{ $test->test_name }}</td>
                            <td class="px-6 py-4 text-sm">Dr. {{ $test->doctor->first_name }} {{ $test->doctor->last_name }}</td>
                            <td class="px-6 py-4 text-sm">{{ $test->requested_at->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-2 py-1 rounded-full text-xs font-medium
                                    @if($test->status === 'Requested') bg-yellow-100 text-yellow-800
                                    @elseif($test->status === 'In Progress') bg-blue-100 text-blue-800
                                    @elseif($test->status === 'Completed') bg-green-100 text-green-800
                                    @else bg-gray-100 text-gray-800
                                    @endif">
                                    {{ $test->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('lab-tests.show', $test) }}" class="text-blue-600 hover:text-blue-900">View</a>
                                <a href="{{ route('lab-tests.requestPdf', $test) }}" target="_blank" class="text-purple-600 hover:text-purple-900 ml-3" title="Download Lab Request Sheet">
                                    <i class="fas fa-file-pdf"></i> Request
                                </a>
                                @can('manage_lab')
                                    @if($test->status !== 'Completed')
                                        <button type="button" class="text-green-600 hover:text-green-900 ml-3" data-toggle-form="inline-form-{{ $test->id }}">Add Result</button>
                                    @endif
                                @endcan
                                @if($test->status === 'Completed')
                                    <a href="{{ route('lab-tests.resultPdf', $test) }}" target="_blank" class="text-green-600 hover:text-green-900 ml-3" title="Download Lab Results">
                                        <i class="fas fa-file-medical"></i> Results
                                    </a>
                                @endif
                            </td>
                        </tr>
                        @can('manage_lab')
                            @if($test->status !== 'Completed')
                                <tr id="inline-form-{{ $test->id }}" class="hidden bg-gray-50">
                                    <td colspan="6" class="px-6 py-4">
                                        <form method="POST" action="{{ route('lab-tests.status', $test) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                            @csrf
                                            <input type="hidden" name="status" value="Completed">
                                            <div class="md:col-span-4">
                                                <label class="block text-xs font-medium text-gray-700 mb-1">Result Summary</label>
                                                <textarea name="results" rows="2" class="w-full border rounded px-2 py-1" placeholder="Enter result summary..."></textarea>
                                            </div>
                                            <div class="md:col-span-3">
                                                <label class="block text-xs font-medium text-gray-700 mb-1">Notes</label>
                                                <input type="text" name="result_notes" class="w-full border rounded px-2 py-1" placeholder="Optional notes">
                                            </div>
                                            <div class="md:col-span-3">
                                                <label class="block text-xs font-medium text-gray-700 mb-1">Attachment</label>
                                                <input type="file" name="result_file" class="w-full" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.txt">
                                            </div>
                                            <div class="md:col-span-2 text-right">
                                                <button class="px-3 py-2 bg-green-600 text-white rounded">Submit</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No lab tests found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="mt-6">
            {{ $tests->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.Echo) {
        window.Echo.private('role.lab')
            .listen('.lab-test.requested', () => {
                window.location.reload();
            });
    }
    document.querySelectorAll('[data-toggle-form]').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-toggle-form');
            const row = document.getElementById(id);
            if (row) { row.classList.toggle('hidden'); }
        });
    });
});
</script>
@endpush

