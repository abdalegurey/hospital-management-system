@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Lab Test Details #{{ $labTest->id }}</h1>
            <div class="flex gap-2">
                <a href="{{ route('lab-tests.requestPdf', $labTest) }}" target="_blank" class="bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700">
                    <i class="fas fa-file-pdf mr-2"></i>Download Request Sheet
                </a>
                @if($labTest->status === 'Completed' && ($labTest->payment_status === 'Paid' || auth()->user()->role === 'Admin'))
                    <a href="{{ route('lab-tests.resultPdf', $labTest) }}" target="_blank" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                        <i class="fas fa-file-medical mr-2"></i>Download Results
                    </a>
                @endif
                <a href="{{ route('lab-tests.index') }}" class="text-blue-600 hover:text-blue-900 px-4 py-2">← Back to Tests</a>
            </div>
        </div>

        @if(auth()->user()->role === 'Doctor' && $labTest->payment_status !== 'Paid' && $labTest->status === 'Completed')
            <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800">Payment Required</h3>
                        <div class="mt-2 text-sm text-red-700">
                            <p><strong>This lab test has not been paid.</strong></p>
                            <p class="mt-1">Lab results cannot be viewed until payment is completed. Please direct the patient to the reception desk for payment processing.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if(auth()->user()->role === 'Doctor' && $labTest->payment_status !== 'Paid' && $labTest->status !== 'Completed')
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-yellow-500 text-xl"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-yellow-800">Payment Pending</h3>
                        <div class="mt-2 text-sm text-yellow-700">
                            <p>This lab test is awaiting payment. Please direct the patient to reception to complete payment before the test can be processed.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow p-6">
            <div class="grid grid-cols-2 gap-6">
                <!-- Patient Info -->
                <div>
                    <h2 class="text-lg font-semibold mb-4">Patient Information</h2>
                    <p class="text-gray-600"><strong>Name:</strong> {{ $labTest->patient->first_name }} {{ $labTest->patient->last_name }}</p>
                    <p class="text-gray-600"><strong>Patient ID:</strong> {{ $labTest->patient->id }}</p>
                    <p class="text-gray-600"><strong>Email:</strong> {{ $labTest->patient->email }}</p>
                    <p class="text-gray-600"><strong>Phone:</strong> {{ $labTest->patient->phone }}</p>
                </div>

                <!-- Test Info -->
                <div>
                    <h2 class="text-lg font-semibold mb-4">Test Information</h2>
                    <p class="text-gray-600"><strong>Test Name:</strong> {{ $labTest->test_name }}</p>
                    <p class="text-gray-600"><strong>Doctor:</strong> Dr. {{ $labTest->doctor->first_name }} {{ $labTest->doctor->last_name }}</p>
                    <p class="text-gray-600"><strong>Requested:</strong> {{ $labTest->requested_at->format('M d, Y H:i') }}</p>
                    <p class="text-gray-600"><strong>Status:</strong> 
                        <span class="px-2 py-1 rounded-full text-xs font-medium
                            @if($labTest->status === 'Pending') bg-yellow-100 text-yellow-800
                            @elseif($labTest->status === 'In Progress') bg-blue-100 text-blue-800
                            @elseif($labTest->status === 'Completed') bg-green-100 text-green-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ $labTest->status }}
                        </span>
                    </p>
                </div>
            </div>

            <!-- Requested Tests List -->
            @if($labTest->requestItems && $labTest->requestItems->count() > 0)
                <div class="mt-6">
                    <h3 class="text-lg font-semibold mb-3 text-blue-600">📋 Requested Tests</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($labTest->requestItems as $item)
                            <div class="flex justify-between items-center p-3 bg-gray-50 rounded border border-gray-200">
                                <div>
                                    <span class="font-medium">{{ $item->testCategory->test_name }}</span>
                                    @if($item->testCategory->test_code)
                                        <span class="text-xs text-gray-500">({{ $item->testCategory->test_code }})</span>
                                    @endif
                                    <br>
                                    <span class="text-xs text-gray-500">{{ $item->testCategory->category_name }}</span>
                                </div>
                                <span class="text-green-700 font-bold">${{ number_format($item->test_price, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-3 text-right">
                        <strong>Total Test Fee:</strong> <span class="text-xl text-green-700 font-bold">${{ number_format($labTest->test_fee, 2) }}</span>
                    </div>
                </div>
            @endif

            <!-- Test Description -->
            @if($labTest->test_description)
                <div class="mt-6">
                    <h3 class="text-lg font-semibold mb-2">Clinical Notes</h3>
                    <p class="text-gray-600">{{ $labTest->test_description }}</p>
                </div>
            @endif

            <!-- Special Instructions -->
            @if($labTest->special_instructions)
                <div class="mt-6">
                    <h3 class="text-lg font-semibold mb-2">Special Instructions</h3>
                    <p class="text-gray-600">{{ $labTest->special_instructions }}</p>
                </div>
            @endif

            <!-- Test Results -->
            @if($labTest->results || $labTest->result_file)
                <div class="mt-6">
                    <h3 class="text-lg font-semibold mb-2">Test Results</h3>
                    @if($labTest->results)
                        <p class="text-gray-700 whitespace-pre-line">{{ $labTest->results }}</p>
                    @endif
                    @if($labTest->result_notes)
                        <p class="text-gray-600 mt-2"><strong>Notes:</strong> {{ $labTest->result_notes }}</p>
                    @endif
                    @if($labTest->result_file)
                        <p class="mt-2"><a class="text-blue-600 hover:underline" href="{{ route('lab-tests.resultFile', $labTest) }}" target="_blank">View Attachment</a></p>
                    @endif
                </div>
            @endif

            <!-- Action Buttons -->
            <div class="mt-8 flex gap-2 flex-wrap">
                @can('is_lab_technician')
                    @if($labTest->status !== 'Completed')
                        <form method="POST" action="{{ route('lab-tests.status', $labTest) }}" class="inline">
                            @csrf
                            <input type="hidden" name="status" value="In Progress">
                            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                                Mark as In Progress
                            </button>
                        </form>
                    @endif
                    
                    <button class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700" data-toggle-form="upload-form">
                        Upload Results
                    </button>
                @endcan

                @can('is_doctor')
                    @if(auth()->user()->doctor && auth()->user()->doctor->id === $labTest->doctor_id && $labTest->status === 'Completed')
                        <a href="{{ route('prescriptions.create', ['appointment_id' => $labTest->appointment_id, 'patient_id' => $labTest->patient_id, 'doctor_id' => $labTest->doctor_id]) }}" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700">Prescribe Medicine</a>
                        <a href="{{ route('lab-requests.create', ['patient_id' => $labTest->patient_id, 'appointment_id' => $labTest->appointment_id]) }}" class="bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700">Request Lab Test</a>
                        <a href="{{ route('admissions.create', ['patient_id' => $labTest->patient_id, 'doctor_id' => $labTest->doctor_id, 'appointment_id' => $labTest->appointment_id]) }}" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Admit Patient</a>
                        <a href="{{ route('surgeries.create', ['patient_id' => $labTest->patient_id, 'doctor_id' => $labTest->doctor_id, 'appointment_id' => $labTest->appointment_id]) }}" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">Recommend Surgery</a>
                    @endif
                @endcan
            </div>

            <!-- Upload Results Form -->
            @can('is_lab_technician')
                <div id="upload-form" class="hidden mt-6">
                    <h3 class="text-lg font-semibold mb-4">Upload Test Results</h3>
                    <form method="POST" action="{{ route('lab-tests.uploadResult', $labTest) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Result File</label>
                            <input type="file" name="result_file" accept=".pdf,.doc,.docx,.txt">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Test Results (Text)</label>
                            <textarea name="results" rows="4" placeholder="Enter test results..."></textarea>
                        </div>

                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                            Submit Results
                        </button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('[data-toggle-form]').forEach(btn => {
        btn.addEventListener('click', function() {
            const formId = this.getAttribute('data-toggle-form');
            const form = document.getElementById(formId);
            form.classList.toggle('hidden');
        });
    });
</script>
@endsection

