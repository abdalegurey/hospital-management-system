@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Edit Admission</h1>
            <a href="{{ route('admissions.index') }}" class="text-blue-600 hover:text-blue-800">Back to Admissions</a>
        </div>

        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-xl" role="alert" id="success-message" style="animation: slideDown 0.5s ease-out;">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-4 text-green-500 text-2xl"></i>
                    <div class="flex-1">
                        <span class="font-bold text-lg block">{{ session('success') }}</span>
                    </div>
                </div>
            </div>
            <style>
                @keyframes slideDown {
                    from {
                        opacity: 0;
                        transform: translateY(-20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            </style>
            <script>
                // Scroll to top immediately to ensure message is visible
                window.scrollTo({ top: 0, behavior: 'smooth' });
                // Highlight the message
                setTimeout(function() {
                    const msg = document.getElementById('success-message');
                    if (msg) {
                        msg.style.transition = 'all 0.3s';
                        msg.style.boxShadow = '0 10px 25px rgba(34, 197, 94, 0.3)';
                    }
                }, 100);
            </script>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <div class="bg-white shadow rounded-lg p-6">
            @if ($errors->any())
                <div class="mb-4 rounded border border-red-200 bg-red-50 p-4 text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admissions.update', $admission) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Patient</label>
                        <select name="patient_id" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id', $admission->patient_id)==$patient->id)>{{ $patient->full_name ?? ($patient->first_name . ' ' . $patient->last_name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Doctor</label>
                        <select name="doctor_id" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            @foreach($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @selected(old('doctor_id', $admission->doctor_id)==$doctor->id)>Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Ward</label>
                        <select name="ward_id" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                            @foreach($wards as $ward)
                                <option value="{{ $ward->id }}" @selected(old('ward_id', $admission->ward_id)==$ward->id)>{{ $ward->name }} ({{ $ward->available_beds }} available)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Bed Number</label>
                        <input type="text" name="bed_number" value="{{ old('bed_number', $admission->bed_number) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Admission Date <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="admission_date" value="{{ old('admission_date', optional($admission->admission_date)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Expected Discharge Date</label>
                        <input type="datetime-local" name="expected_discharge_date" value="{{ old('expected_discharge_date', optional($admission->expected_discharge_date)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                        <p class="mt-1 text-xs text-gray-500">Patient will be automatically discharged on this date</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Actual Discharge Date</label>
                        <input type="datetime-local" name="discharge_date" value="{{ old('discharge_date', optional($admission->discharge_date)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Status</label>
                    <select name="status" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @php($statuses=['Admitted','Under Observation','Recovering','Ready for Discharge','Discharged','Early Discharge','Transferred'])
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', $admission->status)==$status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Admission Notes</label>
                        <textarea name="admission_notes" rows="4" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('admission_notes', $admission->admission_notes) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Discharge Notes</label>
                        <textarea name="discharge_notes" rows="4" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('discharge_notes', $admission->discharge_notes) }}</textarea>
                    </div>
                </div>

                <!-- Auto-calculated Cost Display (Hidden from Doctors - Only Receptionist and Admin) -->
                @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                <div class="mb-6 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 border border-blue-200" id="cost-calculation">
                    <h4 class="text-sm font-semibold text-gray-700 mb-3">Admission Cost (Auto-calculated)</h4>
                    @php
                        $ward = $admission->ward;
                        $pricePerDay = $ward->price_per_day ?? $admission->nightly_rate ?? 5.00;
                        $endDate = $admission->discharge_date ?? $admission->expected_discharge_date ?? now();
                        $days = max(1, $admission->admission_date->diffInDays($endDate));
                        $totalCost = $days * $pricePerDay;
                    @endphp
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-white rounded p-3 shadow-sm">
                            <div class="text-xs text-gray-500 mb-1">Price Per Day</div>
                            <div class="text-lg font-bold text-green-700">${{ number_format($pricePerDay, 2) }}</div>
                        </div>
                        <div class="bg-white rounded p-3 shadow-sm">
                            <div class="text-xs text-gray-500 mb-1">Number of Days</div>
                            <div class="text-lg font-bold text-gray-800">{{ $days }} {{ $days == 1 ? 'day' : 'days' }}</div>
                        </div>
                        <div class="bg-white rounded p-3 shadow-sm border-2 border-green-300">
                            <div class="text-xs text-gray-500 mb-1">Total Cost</div>
                            <div class="text-2xl font-bold text-green-700">${{ number_format($totalCost, 2) }}</div>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>
                        Cost will be automatically recalculated when you change admission/discharge dates and save.
                    </p>
                </div>
                @endif

                <!-- Follow-Up Section (OPTIONAL - Only for Doctors) -->
                @if(auth()->user()->role === 'Doctor')
                    @include('components.follow-up-form', [
                        'showByDefault' => ($admission->followUp && $admission->followUp->follow_up_days) ? true : false,
                        'helpText' => 'Set a follow-up date for post-discharge checkup. Patient receives free consultation if they return within the specified period.',
                        'followUpDays' => old('follow_up_days', $admission->followUp ? $admission->followUp->follow_up_days : null),
                        'followUpInstructions' => old('follow_up_instructions', $admission->followUp ? $admission->followUp->instructions : ''),
                    ])
                @endif

                <div class="pt-4">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Update Admission
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('admissions.destroy', $admission) }}" onsubmit="return confirm('Delete this admission?')" class="mt-4">
                @csrf
                @method('DELETE')
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">Delete Admission</button>
            </form>
        </div>
    </div>
</div>
@endsection


