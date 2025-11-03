@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Edit Admission</h1>
            <a href="{{ route('admissions.index') }}" class="text-blue-600 hover:text-blue-800">Back to Admissions</a>
        </div>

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
                        <label class="block text-sm font-medium text-gray-700">Admission Date</label>
                        <input type="datetime-local" name="admission_date" value="{{ old('admission_date', optional($admission->admission_date)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Discharge Date</label>
                        <input type="datetime-local" name="discharge_date" value="{{ old('discharge_date', optional($admission->discharge_date)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Status</label>
                    <select name="status" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @php($statuses=['Admitted','Under Observation','Recovering','Ready for Discharge','Discharged','Transferred'])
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

                <div class="pt-4">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Update Admission</button>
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


