@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold">Lab Request #{{ $labRequest->id }}</h1>
                <p class="text-gray-600 mt-1">Detailed view of lab test request</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('lab-requests.index') }}" 
                   class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 shadow">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
                <a href="{{ route('lab-requests.request-pdf', $labRequest) }}" target="_blank"
                   class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 shadow">
                    <i class="fas fa-file-pdf mr-2"></i>Download PDF
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @php
            $user = auth()->user();
            $hasSpatieTop = method_exists($user, 'hasRole');
            $isLabTechTop = in_array($user->role, ['Lab Technician','Lab_Technician'], true)
                || ($hasSpatieTop && ($user->hasRole('Lab Technician') || $user->hasRole('Lab_Technician')));
            $canViewTransactionsTop =
                in_array($user->role, ['Admin','Receptionist','Accountant','Finance'], true) ||
                ($hasSpatieTop && ($user->hasRole('Admin') || $user->hasRole('Receptionist') || $user->hasRole('Accountant') || $user->hasRole('Finance')));
            // Force-hide prices for lab technicians even if they hold additional roles
            if ($isLabTechTop) {
                $canViewTransactionsTop = false;
            }
        @endphp

        <!-- Status Banner -->
        <div class="mb-6">
            @if($labRequest->status === 'Pending Payment')
                <div class="bg-yellow-100 border-l-4 border-yellow-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-clock text-3xl text-yellow-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-yellow-900">Pending Payment</h3>
                            <p class="text-yellow-800">This request is awaiting payment confirmation from the Receptionist.</p>
                        </div>
                    </div>
                </div>
            @elseif($labRequest->status === \App\Models\LabRequest::STATUS_IN_PROGRESS)
                <div class="bg-blue-100 border-l-4 border-blue-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-spinner fa-spin text-3xl text-blue-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-blue-900">In Progress</h3>
                            <p class="text-blue-800">Lab Technician is currently working on this request.</p>
                        </div>
                    </div>
                </div>
            @elseif($labRequest->status === \App\Models\LabRequest::STATUS_CANCELLED)
                <div class="bg-red-100 border-l-4 border-red-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-ban text-3xl text-red-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-red-900">Cancelled</h3>
                            <p class="text-red-800">This request has been cancelled and will not be processed.</p>
                        </div>
                    </div>
                </div>
            @elseif($labRequest->status === \App\Models\LabRequest::STATUS_SCHEDULED)
                <div class="bg-purple-100 border-l-4 border-purple-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-calendar-alt text-3xl text-purple-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-purple-900">Scheduled</h3>
                            <p class="text-purple-800">This lab request is scheduled and awaiting payment or processing.</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-green-100 border-l-4 border-green-500 p-6 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-3xl text-green-600 mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg text-green-900">Completed</h3>
                            <p class="text-green-800">All test results have been submitted and are ready for review.</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Patient & Doctor Info -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Patient Card -->
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="font-bold text-xl mb-4 text-blue-600 flex items-center">
                    <i class="fas fa-user-injured mr-2"></i>Patient Information
                </h2>
                <div class="space-y-3">
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Name:</span>
                        <span class="font-bold">{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Patient ID:</span>
                        <span class="font-bold">#{{ $labRequest->patient->id }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Gender:</span>
                        <span class="font-bold">{{ $labRequest->patient->gender }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Contact:</span>
                        <span class="font-bold">{{ $labRequest->patient->phone }}</span>
                    </div>
                </div>
            </div>

            <!-- Doctor Card -->
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="font-bold text-xl mb-4 text-green-600 flex items-center">
                    <i class="fas fa-user-md mr-2"></i>Doctor Information
                </h2>
                <div class="space-y-3">
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Name:</span>
                        <span class="font-bold">
                            @if($labRequest->doctor)
                                Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}
                            @else
                                —
                            @endif
                        </span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Specialization:</span>
                        <span class="font-bold">{{ optional($labRequest->doctor)->specialization ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-gray-600 font-medium">Requested On:</span>
                        <span class="font-bold">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</span>
                    </div>
                    @if($labRequest->creator)
                        <div class="flex justify-between border-b pb-2">
                            <span class="text-gray-600 font-medium">Created By:</span>
                            <span class="font-bold text-gray-800">{{ $labRequest->creator->name }} ({{ $labRequest->creator->role }})</span>
                        </div>
                    @endif
                    @if($labRequest->completed_at)
                        <div class="flex justify-between border-b pb-2">
                            <span class="text-gray-600 font-medium">Completed On:</span>
                            <span class="font-bold text-green-600">{{ $labRequest->completed_at->format('M d, Y h:i A') }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Clinical Notes -->
        @if($labRequest->doctor_notes)
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="font-bold text-xl mb-4 text-purple-600 flex items-center">
                    <i class="fas fa-notes-medical mr-2"></i>Clinical Notes
                </h2>
                <div class="bg-purple-50 p-4 rounded-lg">
                    <p class="text-gray-800">{{ $labRequest->doctor_notes }}</p>
                </div>
            </div>
        @endif

        <!-- Tests Requested -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="font-bold text-xl mb-4 text-blue-600 flex items-center">
                <i class="fas fa-flask mr-2"></i>Tests Requested
            </h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                            @if($canViewTransactionsTop)
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Price</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($labRequest->tests as $test)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $test->test_name }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    @if(property_exists($test, 'category') && $test->category)
                                        <span class="px-2 py-1 bg-indigo-100 text-indigo-800 rounded-full text-xs font-semibold">
                                            {{ $test->category }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">Custom</span>
                                    @endif
                                </td>
                                @if($canViewTransactionsTop)
                                    <td class="px-6 py-4 text-sm text-right font-bold text-green-600">₹{{ number_format($test->price ?? $labRequest->total_amount, 2) }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canViewTransactionsTop ? 3 : 2 }}" class="px-6 py-4 text-sm text-gray-500">
                                    No predefined tests selected. Custom test: <strong>{{ $labRequest->custom_test_name }}</strong>
                                </td>
                            </tr>
                        @endforelse
                        @if($canViewTransactionsTop)
                            <tr class="bg-green-50 font-bold">
                                <td colspan="2" class="px-6 py-4 text-right text-gray-900">Total Amount:</td>
                                <td class="px-6 py-4 text-right text-green-600 text-lg">₹{{ number_format($labRequest->total_amount, 2) }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment Details (restricted visibility) -->
        @php
            $hasSpatie = method_exists($user, 'hasRole');
            $isLabTech = in_array($user->role, ['Lab Technician','Lab_Technician'], true)
                || ($hasSpatie && ($user->hasRole('Lab Technician') || $user->hasRole('Lab_Technician')));
            $canViewTransactions =
                in_array($user->role, ['Admin','Receptionist','Accountant','Finance'], true) ||
                ($hasSpatie && ($user->hasRole('Admin') || $user->hasRole('Receptionist') || $user->hasRole('Accountant') || $user->hasRole('Finance')));
            if ($isLabTech) {
                $canViewTransactions = false;
            }
        @endphp
        @if($canViewTransactions)
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="font-bold text-xl mb-4 text-orange-600 flex items-center">
                    <i class="fas fa-receipt mr-2"></i>Payment Details
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-orange-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-orange-900">Payment Status</p>
                        <p class="text-lg font-bold {{ $labRequest->payment_status === 'Paid' ? 'text-green-600' : 'text-yellow-600' }}">
                            {{ $labRequest->payment_status === 'Paid' ? 'Paid' : 'Pending' }}
                        </p>
                        @if($labRequest->paid_at)
                            <p class="text-xs text-orange-700 mt-2">Paid on {{ $labRequest->paid_at->format('M d, Y h:i A') }}</p>
                        @endif
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-gray-700">Payment Method</p>
                        <p class="text-lg font-bold text-gray-900">{{ $labRequest->payment_method ?? '—' }}</p>
                        @if($labRequest->receptionist)
                            <p class="text-xs text-gray-500 mt-2">Handled by {{ $labRequest->receptionist->name }}</p>
                        @elseif($labRequest->paymentReceiver)
                            <p class="text-xs text-gray-500 mt-2">Received by {{ $labRequest->paymentReceiver->name }}</p>
                        @endif
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-gray-700">Amount Paid</p>
                        <p class="text-lg font-bold text-green-600">₹{{ number_format($labRequest->paid_amount, 2) }}</p>
                        @if($labRequest->discount > 0)
                            <p class="text-xs text-gray-500 mt-2">Discount applied: ₹{{ number_format($labRequest->discount, 2) }}</p>
                        @endif
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm font-medium text-gray-700">Payment Notes</p>
                        <p class="text-sm text-gray-600">{{ $labRequest->payment_notes ?? '—' }}</p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Lab Results (if completed) -->
        @if($labRequest->status === 'Completed' && $labRequest->labResults->count() > 0)
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-bold text-xl text-green-600 flex items-center">
                        <i class="fas fa-microscope mr-2"></i>Lab Results
                    </h2>
                    <a href="{{ route('lab-requests.results-pdf', $labRequest) }}" target="_blank"
                       class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 shadow text-sm">
                        <i class="fas fa-file-pdf mr-2"></i>Download Results PDF
                    </a>
                </div>
                
                @foreach($labRequest->labResults as $result)
                    <div class="border-2 border-gray-200 rounded-lg p-6 mb-4 last:mb-0">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="font-bold text-lg text-gray-900">{{ $result->labTest->test_name }}</h3>
                                <p class="text-sm text-gray-500">{{ $result->labTest->category }}</p>
                            </div>
                            @if($result->status)
                                <span class="px-3 py-1 rounded-full text-xs font-bold
                                    {{ $result->status === 'Normal' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $result->status === 'Abnormal' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                    {{ $result->status === 'Critical' ? 'bg-red-100 text-red-800' : '' }}">
                                    {{ $result->status }}
                                </span>
                            @endif
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <p class="text-sm font-medium text-blue-900 mb-1">Result Value:</p>
                                <p class="font-bold text-lg text-blue-700">{{ $result->result_value }}</p>
                            </div>
                            @if($result->normal_range)
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <p class="text-sm font-medium text-gray-700 mb-1">Normal Range:</p>
                                    <p class="font-bold text-gray-800">{{ $result->normal_range }}</p>
                                </div>
                            @endif
                        </div>
                        
                        @if($result->notes)
                            <div class="bg-yellow-50 p-4 rounded-lg">
                                <p class="text-sm font-medium text-yellow-900 mb-1">Technician Notes:</p>
                                <p class="text-gray-700">{{ $result->notes }}</p>
                            </div>
                        @endif
                        
                        <div class="mt-4 text-xs text-gray-500 flex justify-between">
                            <span>Performed by: {{ $result->technician->name ?? 'Lab Technician' }}</span>
                            <span>{{ $result->created_at->format('M d, Y h:i A') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($labRequest->result_summary || $labRequest->result_file_path)
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="font-bold text-xl mb-4 text-indigo-600 flex items-center">
                    <i class="fas fa-file-medical-alt mr-2"></i>Technician Summary
                </h2>
                @if($labRequest->result_summary)
                    <div class="bg-indigo-50 p-4 rounded-lg text-gray-700 whitespace-pre-line">
                        {{ $labRequest->result_summary }}
                    </div>
                @endif
                @if($labRequest->result_file_path)
                    <div class="mt-4">
                        <a href="{{ route('lab-results.download-attachment', $labRequest) }}"
                           class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 shadow">
                            <i class="fas fa-download mr-2"></i>Download Attached Report
                        </a>
                        @if($labRequest->result_uploaded_at)
                            <p class="text-xs text-gray-500 mt-2">Uploaded {{ $labRequest->result_uploaded_at->diffForHumans() }}</p>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <!-- Actions -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h2 class="font-bold text-xl mb-4 text-gray-800">Actions</h2>
            <div class="flex flex-wrap gap-3">
                @if(auth()->user()->role === 'Receptionist' && $labRequest->status === 'Pending Payment')
                    <form method="POST" action="{{ route('lab-requests.mark-paid', $labRequest) }}" class="inline">
                        @csrf
                        <button type="submit" 
                                class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 font-bold shadow-lg"
                                onclick="return confirm('Confirm payment received for this lab request?')">
                            <i class="fas fa-check-circle mr-2"></i>Mark as Paid
                        </button>
                    </form>
                @endif
                
                @if(in_array(auth()->user()->role, ['Lab Technician', 'Lab_Technician']) && $labRequest->status === \App\Models\LabRequest::STATUS_IN_PROGRESS)
                    <a href="{{ route('lab-results.create', $labRequest) }}" 
                       class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 font-bold shadow-lg inline-block">
                        <i class="fas fa-flask mr-2"></i>Enter Test Results
                    </a>
                @endif
                
                @if($labRequest->status === 'Completed')
                    <a href="{{ route('lab-requests.results-pdf', $labRequest) }}" target="_blank"
                       class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 font-bold shadow-lg inline-block">
                        <i class="fas fa-file-medical mr-2"></i>View Results PDF
                    </a>
                @endif

                @can('lab_request.update_status')
                    <form method="POST" action="{{ route('lab-requests.status', $labRequest) }}" class="w-full md:w-auto mt-4 md:mt-0 md:ml-auto flex flex-col md:flex-row md:items-center gap-2">
                        @csrf
                        <label for="lab-request-status" class="text-sm font-semibold text-gray-700">Update Status</label>
                        <select name="status" id="lab-request-status" class="px-3 py-2 border border-gray-300 rounded-md">
                            @foreach(\App\Models\LabRequest::statusOptionsForSelect() as $value => $label)
                                <option value="{{ $value }}" @selected($labRequest->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 font-semibold">
                            Save
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        <!-- Doctor's Medical Decisions (After Lab Results Completed) -->
        @if(auth()->user()->role === 'Doctor' && $labRequest->status === 'Completed')
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg shadow-lg p-6 border-2 border-blue-200">
                <div class="flex items-center mb-4">
                    <i class="fas fa-stethoscope text-3xl text-blue-600 mr-3"></i>
                    <div>
                        <h2 class="font-bold text-xl text-gray-900">Medical Decisions</h2>
                        <p class="text-sm text-gray-600">Based on lab results, take the next medical action</p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                    <!-- Write Prescription -->
                    <a href="{{ route('prescriptions.create', ['patient_id' => $labRequest->patient_id, 'doctor_id' => optional($labRequest->doctor)->id]) }}" 
                       class="bg-purple-600 hover:bg-purple-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-prescription-bottle text-3xl mb-2"></i>
                        <p class="font-bold">Write Prescription</p>
                        <p class="text-xs mt-1 opacity-90">Prescribe medication</p>
                    </a>
                    
                    <!-- Request Another Lab Test -->
                    <a href="{{ route('lab-requests.create', ['patient_id' => $labRequest->patient_id]) }}" 
                       class="bg-green-600 hover:bg-green-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-flask text-3xl mb-2"></i>
                        <p class="font-bold">Request Lab Test</p>
                        <p class="text-xs mt-1 opacity-90">Order more tests</p>
                    </a>
                    
                    <!-- Schedule Surgery -->
                    <a href="{{ route('surgeries.create', ['patient_id' => $labRequest->patient_id, 'doctor_id' => optional($labRequest->doctor)->id]) }}" 
                       class="bg-red-600 hover:bg-red-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-procedures text-3xl mb-2"></i>
                        <p class="font-bold">Schedule Surgery</p>
                        <p class="text-xs mt-1 opacity-90">Plan operation</p>
                    </a>
                    
                    <!-- Admit Patient -->
                    <a href="{{ route('admissions.create', ['patient_id' => $labRequest->patient_id, 'doctor_id' => optional($labRequest->doctor)->id]) }}" 
                       class="bg-orange-600 hover:bg-orange-700 text-white p-4 rounded-lg shadow-lg transition transform hover:scale-105 text-center">
                        <i class="fas fa-hospital-user text-3xl mb-2"></i>
                        <p class="font-bold">Admit Patient</p>
                        <p class="text-xs mt-1 opacity-90">In-patient care</p>
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

