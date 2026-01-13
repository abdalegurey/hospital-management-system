@extends('layouts.app')

@section('content')
<div class="py-0">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- <div class="mb-1">
            <h1 class="text-3xl font-bold">Patient Services Summary</h1>
            <p class="text-gray-600 mt-2">Select services to include in the summary document</p>
        </div> -->

        <h1 class="text-3xl font-bold">Patient Services Summary</h1>

        @if(session('error'))
            <div class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <div class="mb-6">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Patient Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-gray-600">Patient Name</p>
                        <p class="text-lg font-bold text-gray-900">{{ $patient->first_name }} {{ $patient->last_name }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Patient ID / File No</p>
                        <p class="text-lg font-bold text-gray-900">{{ $patient->patient_id ?? $patient->id }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-sm text-gray-600">Global Appointment Code</p>
                        <p class="text-2xl font-bold text-red-600">{{ $globalAppointmentCode }}</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('patients.services-summary.generate', $patient) }}" id="services-form">
                @csrf
                <input type="hidden" name="global_appointment_code" value="{{ $globalAppointmentCode }}">

                <div class="mb-6">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Select Services to Include</h2>
                    
                    <div class="mb-4 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <label class="flex items-center cursor-pointer">
                            <input type="checkbox" id="select-all" class="mr-3 w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <span class="text-lg font-semibold text-blue-900">Select All Services</span>
                        </label>
                    </div>

                    <div class="space-y-3">
                        <div class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" name="services[]" value="appointment" class="service-checkbox mr-3 w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500" 
                                       @if($appointments > 0) checked @endif>
                                <div class="flex-1">
                                    <span class="text-lg font-semibold text-gray-900">Appointment</span>
                                    <span class="ml-2 text-sm text-gray-600">({{ $appointments }} {{ Str::plural('record', $appointments) }})</span>
                                </div>
                            </label>
                        </div>

                        <div class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" name="services[]" value="lab" class="service-checkbox mr-3 w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                                       @if($labRequests > 0) checked @endif>
                                <div class="flex-1">
                                    <span class="text-lg font-semibold text-gray-900">Lab Requests</span>
                                    <span class="ml-2 text-sm text-gray-600">({{ $labRequests }} {{ Str::plural('record', $labRequests) }})</span>
                                </div>
                            </label>
                        </div>

                        <div class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" name="services[]" value="radiology" class="service-checkbox mr-3 w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                                       @if($radiologyRequests > 0) checked @endif>
                                <div class="flex-1">
                                    <span class="text-lg font-semibold text-gray-900">Radiology Requests</span>
                                    <span class="ml-2 text-sm text-gray-600">({{ $radiologyRequests }} {{ Str::plural('record', $radiologyRequests) }})</span>
                                </div>
                            </label>
                        </div>

                        <div class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" name="services[]" value="surgery" class="service-checkbox mr-3 w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                                       @if($surgeries > 0) checked @endif>
                                <div class="flex-1">
                                    <span class="text-lg font-semibold text-gray-900">Surgery Requests</span>
                                    <span class="ml-2 text-sm text-gray-600">({{ $surgeries }} {{ Str::plural('record', $surgeries) }})</span>
                                </div>
                            </label>
                        </div>

                        <div class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" name="services[]" value="admission" class="service-checkbox mr-3 w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                                       @if($admissions > 0) checked @endif>
                                <div class="flex-1">
                                    <span class="text-lg font-semibold text-gray-900">Admissions</span>
                                    <span class="ml-2 text-sm text-gray-600">({{ $admissions }} {{ Str::plural('record', $admissions) }})</span>
                                </div>
                            </label>
                        </div>

                        <div class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" name="services[]" value="prescription" class="service-checkbox mr-3 w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                                       @if($prescriptions > 0) checked @endif>
                                <div class="flex-1">
                                    <span class="text-lg font-semibold text-gray-900">Prescriptions</span>
                                    <span class="ml-2 text-sm text-gray-600">({{ $prescriptions }} {{ Str::plural('record', $prescriptions) }})</span>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('patients.show', $patient) }}" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg font-semibold hover:bg-gray-300 transition">
                        Cancel
                    </a>
                    @if($canGenerate)
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold shadow hover:bg-blue-700 transition">
                            <i class="fas fa-file-pdf mr-2"></i>Generate PDF
                        </button>
                    @else
                        <button type="button" disabled class="px-6 py-2 bg-gray-400 text-white rounded-lg font-semibold cursor-not-allowed">
                            <i class="fas fa-lock mr-2"></i>View Only (No Generate Permission)
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAllCheckbox = document.getElementById('select-all');
    const serviceCheckboxes = document.querySelectorAll('.service-checkbox');
    
    // Handle "Select All" checkbox
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            serviceCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
    
    // Handle individual checkboxes - update "Select All" state
    serviceCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const allChecked = Array.from(serviceCheckboxes).every(cb => cb.checked);
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = allChecked;
            }
        });
    });
    
    // Form validation
    const form = document.getElementById('services-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const checkedServices = Array.from(serviceCheckboxes).filter(cb => cb.checked);
            if (checkedServices.length === 0) {
                e.preventDefault();
                alert('Please select at least one service to include in the summary.');
                return false;
            }
        });
    }
});
</script>
@endsection


