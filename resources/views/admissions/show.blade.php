@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Admission Details</h1>
            <div>
                <a href="{{ route('admissions.edit', $admission) }}" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Edit</a>
                <a href="{{ route('admissions.index') }}" class="ml-3 text-blue-600 hover:text-blue-800">Back</a>
            </div>
        </div>

        <div class="bg-white shadow rounded-lg p-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="text-sm text-gray-500">Patient</div>
                    <div class="text-base font-medium">{{ $admission->patient->full_name ?? ($admission->patient->first_name . ' ' . $admission->patient->last_name) }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Doctor</div>
                    <div class="text-base font-medium">Dr. {{ $admission->doctor->first_name }} {{ $admission->doctor->last_name }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Ward</div>
                    <div class="text-base font-medium">{{ $admission->ward->name }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Bed Number</div>
                    <div class="text-base font-medium">{{ $admission->bed_number ?? 'N/A' }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded bg-blue-50 p-4 text-blue-800">
                    <div class="text-xs uppercase">Admission Date</div>
                    <div class="text-lg font-semibold">{{ optional($admission->admission_date)->format('M d, Y H:i') }}</div>
                </div>
                <div class="rounded bg-gray-50 p-4 text-gray-800">
                    <div class="text-xs uppercase">Discharge Date</div>
                    <div class="text-lg font-semibold">{{ optional($admission->discharge_date)->format('M d, Y H:i') ?? 'N/A' }}</div>
                </div>
                <div class="rounded bg-green-50 p-4 text-green-800">
                    <div class="text-xs uppercase">Status</div>
                    <div class="text-lg font-semibold">{{ $admission->status }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="text-sm text-gray-500">Admission Notes</div>
                    <div class="text-base">{{ $admission->admission_notes ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Discharge Notes</div>
                    <div class="text-base">{{ $admission->discharge_notes ?? '-' }}</div>
                </div>
            </div>

            <div class="pt-2 text-sm text-gray-500">
                <div>Admitted by: {{ optional($admission->admittedBy)->name ?? '-' }}</div>
                <div>Discharged by: {{ optional($admission->dischargedBy)->name ?? '-' }}</div>
            </div>
        </div>
    </div>
</div>
@endsection



















