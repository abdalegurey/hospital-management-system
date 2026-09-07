@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <a href="{{ route('transplant-doctor.appointments') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                <i class="fas fa-arrow-left mr-1"></i> Back to My Appointments
            </a>
        </div>

        <div class="bg-white shadow rounded-xl p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Make Action</h1>
            <p class="text-sm text-gray-500 mt-1">Choose a service to create for this appointment.</p>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div class="rounded-lg bg-gray-50 px-4 py-3">
                    <span class="text-gray-500 block text-xs uppercase tracking-wide">Patient</span>
                    <span class="font-semibold text-gray-900">
                        {{ $appointment->patient->first_name ?? '' }} {{ $appointment->patient->last_name ?? '' }}
                    </span>
                </div>
                <div class="rounded-lg bg-gray-50 px-4 py-3">
                    <span class="text-gray-500 block text-xs uppercase tracking-wide">Reference</span>
                    <span class="font-semibold text-gray-900">{{ $reference }}</span>
                </div>
                <div class="rounded-lg bg-gray-50 px-4 py-3">
                    <span class="text-gray-500 block text-xs uppercase tracking-wide">Date & Time</span>
                    <span class="font-semibold text-gray-900">
                        @if($appointment->appointment_date)
                            {{ $appointment->appointment_date->format('M d, Y H:i') }}
                        @else
                            —
                        @endif
                    </span>
                </div>
                <div class="rounded-lg bg-gray-50 px-4 py-3 flex items-end">
                    <a href="{{ $showRoute }}" class="text-blue-600 hover:text-blue-800 font-medium">
                        View appointment details <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-white shadow rounded-xl p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Available Services</h2>
            @include('transplant-doctor.partials.consultation-action-links', array_merge($actionParams, ['mode' => 'grid']))
        </div>
    </div>
</div>
@endsection
