@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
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

            <!-- Payment Calculation Section (Hidden from Doctors - Only Receptionist and Admin) -->
            @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                <div class="border-t pt-6 mt-6">
                    <h3 class="text-lg font-semibold mb-4 text-gray-800">Admission Payment Details</h3>
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-6 border border-blue-200">
                        @php
                            $ward = $admission->ward;
                            $pricePerDay = $ward->price_per_day ?? $admission->nightly_rate ?? 5.00;
                            $endDate = $admission->discharge_date ?? $admission->expected_discharge_date ?? now();
                            $days = max(1, $admission->admission_date->diffInDays($endDate));
                            $totalCost = $days * $pricePerDay;
                        @endphp
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div class="bg-white rounded-lg p-4 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase mb-1">Ward</div>
                                <div class="text-lg font-semibold text-gray-800">{{ $ward->name }}</div>
                            </div>
                            <div class="bg-white rounded-lg p-4 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase mb-1">Price Per Day</div>
                                <div class="text-lg font-semibold text-green-700">${{ number_format($pricePerDay, 2) }}</div>
                            </div>
                            <div class="bg-white rounded-lg p-4 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase mb-1">Admission Start Date</div>
                                <div class="text-lg font-semibold text-gray-800">{{ $admission->admission_date->format('M d, Y H:i') }}</div>
                            </div>
                            <div class="bg-white rounded-lg p-4 shadow-sm">
                                <div class="text-xs text-gray-500 uppercase mb-1">Expected Discharge Date</div>
                                <div class="text-lg font-semibold text-gray-800">
                                    {{ $admission->expected_discharge_date ? $admission->expected_discharge_date->format('M d, Y H:i') : 'N/A' }}
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg p-4 shadow-sm border-2 border-blue-300">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm text-gray-600">Number of Days:</span>
                                <span class="text-lg font-bold text-gray-800">{{ $days }} {{ $days == 1 ? 'day' : 'days' }}</span>
                            </div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm text-gray-600">Price Per Day:</span>
                                <span class="text-lg font-bold text-gray-800">${{ number_format($pricePerDay, 2) }}</span>
                            </div>
                            <div class="border-t pt-2 mt-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-base font-semibold text-gray-700">Total Admission Cost:</span>
                                    <span class="text-2xl font-bold text-green-700">${{ number_format($totalCost, 2) }}</span>
                                </div>
                            </div>
                            @if($admission->discount > 0)
                                <div class="flex justify-between items-center mt-2 text-red-600">
                                    <span class="text-sm">Discount:</span>
                                    <span class="text-sm font-semibold">-${{ number_format($admission->discount, 2) }}</span>
                                </div>
                                <div class="flex justify-between items-center mt-2 border-t pt-2">
                                    <span class="text-base font-semibold">Final Amount:</span>
                                    <span class="text-xl font-bold text-green-700">${{ number_format($totalCost - $admission->discount, 2) }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="mt-4 text-xs text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i>
                            This cost is automatically calculated based on ward price per day and admission duration.
                            @if($admission->discharge_date)
                                <span class="text-green-600 font-semibold">Final calculation based on actual discharge date.</span>
                            @else
                                <span class="text-yellow-600 font-semibold">Estimated cost based on expected discharge date.</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection



















