@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white shadow-xl rounded-xl overflow-hidden">
            <div class="px-6 py-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="h-16 w-16 flex items-center justify-center rounded-full bg-blue-100 text-blue-600 text-2xl font-bold">
                        {{ strtoupper(substr($patient->name, 0, 1)) }}
                    </span>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">{{ $patient->name }}</h1>
                        <p class="text-gray-500">Registered on {{ optional($patient->created_at)->format('M d, Y') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    @can('patients.manage')
                        <a href="{{ route('patients.edit', $patient) }}"
                           class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                            <i class="fas fa-edit mr-2"></i>Edit
                        </a>
                    @endcan
                    @can('patients.manage')
                        @if($patient->hasServiceRecords())
                            <span class="inline-flex items-center px-4 py-2 border border-gray-200 text-gray-400 rounded-lg cursor-not-allowed"
                                  title="Cannot delete — patient has {{ $patient->serviceRecordsCount() }} linked service record(s).">
                                <i class="fas fa-trash mr-2"></i>Delete
                            </span>
                        @else
                            <form action="{{ route('patients.destroy', $patient) }}" method="POST" onsubmit="return confirm('Delete this patient record? This action cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50">
                                    <i class="fas fa-trash mr-2"></i>Delete
                                </button>
                            </form>
                        @endif
                    @endcan
                    @can('patients.manage')
                        <a href="{{ route('patients.pdf', $patient) }}"
                           class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                            <i class="fas fa-file-pdf mr-2"></i>Download PDF
                        </a>
                    @endcan
                    @if(in_array(auth()->user()->role, ['Receptionist', 'Admin', 'Doctor', 'Accountant']))
                        <a href="{{ route('patients.services-summary', $patient) }}"
                           class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                            <i class="fas fa-file-alt mr-2"></i>Patient Services Summary
                        </a>
                        <a href="{{ route('patients.unified-services', $patient) }}"
                           class="inline-flex items-center px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                            <i class="fas fa-list-alt mr-2"></i>All Services
                        </a>
                    @endif
                </div>
            </div>

            <div class="px-6 py-6 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="col-span-1 md:col-span-2 space-y-4">
                    <div class="bg-gray-50 rounded-xl p-5">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4">Patient Information</h2>
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm text-gray-600">
                            <div>
                                <dt class="font-semibold text-gray-700">Age</dt>
                                <dd>{{ $patient->calculated_age ?? '—' }} years</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-gray-700">Gender</dt>
                                <dd>{{ $patient->gender }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="font-semibold text-gray-700">Address</dt>
                                <dd>{{ $patient->address ?? 'Not provided' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-gray-700">Phone</dt>
                                <dd>{{ $patient->phone ?? 'Not provided' }}</dd>
                            </div>
                            @if($patient->email)
                            <div>
                                <dt class="font-semibold text-gray-700">Email</dt>
                                <dd>{{ $patient->email }}</dd>
                            </div>
                            @endif
                        </dl>
                    </div>

                    <div class="bg-gray-50 rounded-xl p-5">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4">Recent Activity</h2>
                        <div class="space-y-3 text-sm text-gray-600">
                            <p><strong>Appointments:</strong> {{ $patient->appointments->count() }}</p>
                            <p><strong>Transplant Appointments:</strong> {{ $patient->transplantAppointments->count() }}</p>
                            <p><strong>Prescriptions:</strong> {{ $patient->prescriptions->count() }}</p>
                            <p><strong>Lab Requests:</strong> {{ $patient->labRequests->count() }}</p>
                            <p><strong>Radiology Requests:</strong> {{ $patient->radiologyRequests->count() }}</p>
                            <p><strong>Surgeries:</strong> {{ $patient->surgeries->count() }}</p>
                            <p><strong>Admissions:</strong> {{ $patient->admissions->count() }}</p>
                            <p><strong>Emergency Billings:</strong> {{ $patient->emergencyBillings->count() }}</p>
                            <p><strong>Transplant Services:</strong> {{ $patient->transplantServiceRecords->count() }}</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="bg-blue-50 border border-blue-100 rounded-xl p-5 space-y-3">
                        <h3 class="text-md font-semibold text-blue-700">Next Actions</h3>
                        <p class="text-sm text-blue-600">Select one of the quick actions to continue managing this patient.</p>
                        <div class="space-y-2">
                            <a href="{{ route('appointments.create', ['patient_id' => $patient->id]) }}"
                               class="w-full inline-flex items-center justify-between px-4 py-3 bg-white text-blue-700 border border-blue-100 rounded-lg hover:bg-blue-100">
                                Schedule Appointment
                                <i class="fas fa-calendar-plus ml-2"></i>
                            </a>
                            @php
                                $latestAppointment = $patient->appointments()->orderBy('appointment_date', 'desc')->first();
                                $appointmentParams = ['patient_id' => $patient->id];
                                if ($latestAppointment) {
                                    $appointmentParams['appointment_id'] = $latestAppointment->id;
                                }

                                $latestTxAppointment = $patient->transplantAppointments()
                                    ->orderBy('appointment_date', 'desc')
                                    ->first();
                                $txParams = ['patient_id' => $patient->id];
                                if ($latestTxAppointment) {
                                    $txParams['transplant_appointment_id'] = $latestTxAppointment->id;
                                }
                            @endphp
                            <a href="{{ route('lab-requests.create', $appointmentParams) }}"
                               class="w-full inline-flex items-center justify-between px-4 py-3 bg-white text-blue-700 border border-blue-100 rounded-lg hover:bg-blue-100">
                                Create Lab Request
                                <i class="fas fa-flask ml-2"></i>
                            </a>
                            <a href="{{ route('radiology.requests.create', ['patient_id' => $patient->id]) }}"
                               class="w-full inline-flex items-center justify-between px-4 py-3 bg-white text-blue-700 border border-blue-100 rounded-lg hover:bg-blue-100">
                                Create Radiology Request
                                <i class="fas fa-x-ray ml-2"></i>
                            </a>
                            @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                            <a href="{{ route('emergency-billings.create', ['patient_id' => $patient->id]) }}"
                               class="w-full inline-flex items-center justify-between px-4 py-3 bg-white text-blue-700 border border-blue-100 rounded-lg hover:bg-blue-100">
                                Create Emergency Billing
                                <i class="fas fa-ambulance ml-2"></i>
                            </a>
                            <a href="{{ route('transplant-appointments.create', ['patient_id' => $patient->id]) }}"
                               class="w-full inline-flex items-center justify-between px-4 py-3 bg-white text-blue-700 border border-blue-100 rounded-lg hover:bg-blue-100">
                                Appointment for Transplant Hair Doctor
                                <i class="fas fa-user-md ml-2"></i>
                            </a>
                            <a href="{{ route('transplant-service-records.create', $txParams) }}"
                               class="w-full inline-flex items-center justify-between px-4 py-3 bg-white text-blue-700 border border-blue-100 rounded-lg hover:bg-blue-100">
                                Direct Transplant Hair Services
                                <i class="fas fa-procedures ml-2"></i>
                            </a>
                            @endif
                        </div>
                    </div>

                    <div class="bg-white border border-gray-100 rounded-xl p-5">
                        <h3 class="text-md font-semibold text-gray-800 mb-3">Quick Reference</h3>
                        <dl class="space-y-2 text-sm text-gray-600">
                            <div class="flex justify-between">
                                <dt>Created By</dt>
                                <dd>{{ optional($patient->createdBy)->name ?? 'System' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>Last Updated</dt>
                                <dd>{{ optional($patient->updated_at)->diffForHumans() }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>Record Status</dt>
                                <dd>
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-700">
                                        Active
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white shadow rounded-xl p-5">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-calendar-check text-blue-500"></i>
                    Upcoming Appointments
                </h2>
                <div class="space-y-4">
                    @forelse($patient->appointments->take(5) as $appointment)
                        <div class="border border-gray-100 rounded-lg p-4">
                            <p class="font-semibold text-gray-800">
                                {{ optional($appointment->appointment_date)->format('M d, Y h:i A') ?? 'Pending schedule' }}
                            </p>
                            <p class="text-sm text-gray-500">
                                Doctor: {{ optional($appointment->doctor)->full_name ?? 'TBD' }}
                            </p>
                            <p class="text-sm text-gray-500">Status: {{ $appointment->status }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No appointments recorded yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white shadow rounded-xl p-5">
                <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-history text-purple-500"></i>
                    Recent Activity
                </h2>
                <div class="space-y-4">
                    @php
                        $recentLabRequests = $patient->labRequests->take(5);
                        $recentRadiologyRequests = $patient->radiologyRequests->take(5);
                        $recentSurgeries = $patient->surgeries->take(5);
                        $recentAdmissions = $patient->admissions->take(5);
                        $recentTransplantAppointments = $patient->transplantAppointments->take(5);
                        $recentTransplantServiceRecords = $patient->transplantServiceRecords->take(5);
                        $allActivities = collect();
                        
                        // Add lab requests
                        foreach ($recentLabRequests as $labRequest) {
                            $allActivities->push([
                                'type' => 'lab',
                                'item' => $labRequest,
                                'date' => $labRequest->created_at,
                            ]);
                        }
                        
                        // Add radiology requests
                        foreach ($recentRadiologyRequests as $radiologyRequest) {
                            $allActivities->push([
                                'type' => 'radiology',
                                'item' => $radiologyRequest,
                                'date' => $radiologyRequest->created_at ?? $radiologyRequest->requested_at,
                            ]);
                        }
                        
                        // Add surgeries
                        foreach ($recentSurgeries as $surgery) {
                            $allActivities->push([
                                'type' => 'surgery',
                                'item' => $surgery,
                                'date' => $surgery->created_at ?? $surgery->surgery_date,
                            ]);
                        }
                        
                        // Add admissions
                        foreach ($recentAdmissions as $admission) {
                            $allActivities->push([
                                'type' => 'admission',
                                'item' => $admission,
                                'date' => $admission->created_at ?? $admission->admission_date,
                            ]);
                        }

                        // Add transplant appointments
                        foreach ($recentTransplantAppointments as $txAppointment) {
                            $allActivities->push([
                                'type' => 'tx_appointment',
                                'item' => $txAppointment,
                                'date' => $txAppointment->appointment_date ?? $txAppointment->created_at,
                            ]);
                        }

                        // Add transplant service records
                        foreach ($recentTransplantServiceRecords as $txServiceRecord) {
                            $allActivities->push([
                                'type' => 'tx_service',
                                'item' => $txServiceRecord,
                                'date' => $txServiceRecord->created_at ?? $txServiceRecord->payment_date,
                            ]);
                        }
                        
                        // Sort by date (most recent first) and take top 5
                        $allActivities = $allActivities->sortByDesc('date')->take(5);
                    @endphp
                    
                    @forelse($allActivities as $activity)
                        @if($activity['type'] === 'lab')
                            @php $labRequest = $activity['item']; @endphp
                            <a href="{{ route('lab-requests.show', $labRequest) }}" 
                               class="block border border-gray-100 rounded-lg p-4 hover:border-purple-500 hover:bg-purple-50 transition cursor-pointer">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-800 flex items-center gap-2">
                                            <i class="fas fa-flask text-purple-500"></i>
                                            @if($labRequest->selected_tests && is_array($labRequest->selected_tests))
                                                {{ count($labRequest->selected_tests) }} Test(s)
                                            @else
                                                Lab Request #{{ $labRequest->id }}
                                            @endif
                                        </p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            Requested {{ optional($labRequest->created_at)->diffForHumans() }}
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            Status: <span class="font-medium">{{ ucfirst($labRequest->lab_status ?? $labRequest->status ?? 'pending') }}</span>
                                        </p>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400 mt-1"></i>
                                </div>
                            </a>
                        @elseif($activity['type'] === 'radiology')
                            @php $radiologyRequest = $activity['item']; @endphp
                            <a href="{{ route('radiology.requests.show', $radiologyRequest) }}" 
                               class="block border border-gray-100 rounded-lg p-4 hover:border-blue-500 hover:bg-blue-50 transition cursor-pointer">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-800 flex items-center gap-2">
                                            <i class="fas fa-x-ray text-blue-500"></i>
                                            @if($radiologyRequest->radiologyTests && $radiologyRequest->radiologyTests->count() > 0)
                                                {{ $radiologyRequest->radiologyTests->count() }} Radiology Test(s)
                                            @else
                                                Radiology Request #{{ $radiologyRequest->id }}
                                            @endif
                                        </p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            Requested {{ optional($radiologyRequest->created_at ?? $radiologyRequest->requested_at)->diffForHumans() }}
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            Status: <span class="font-medium">{{ ucfirst($radiologyRequest->status ?? 'pending') }}</span>
                                        </p>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400 mt-1"></i>
                                </div>
                            </a>
                        @elseif($activity['type'] === 'surgery')
                            @php $surgery = $activity['item']; @endphp
                            <a href="{{ route('surgeries.show', $surgery) }}" 
                               class="block border border-gray-100 rounded-lg p-4 hover:border-green-500 hover:bg-green-50 transition cursor-pointer">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-800 flex items-center gap-2">
                                            <i class="fas fa-procedures text-green-500"></i>
                                            Surgery: {{ $surgery->surgery_type ?? 'Surgery #' . $surgery->id }}
                                        </p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            @if($surgery->surgery_date)
                                                Scheduled {{ optional($surgery->surgery_date)->diffForHumans() }}
                                            @else
                                                Created {{ optional($surgery->created_at)->diffForHumans() }}
                                            @endif
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            Status: <span class="font-medium">{{ ucfirst($surgery->status ?? 'pending') }}</span>
                                        </p>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400 mt-1"></i>
                                </div>
                            </a>
                        @elseif($activity['type'] === 'admission')
                            @php $admission = $activity['item']; @endphp
                            <a href="{{ route('admissions.show', $admission) }}" 
                               class="block border border-gray-100 rounded-lg p-4 hover:border-orange-500 hover:bg-orange-50 transition cursor-pointer">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-800 flex items-center gap-2">
                                            <i class="fas fa-hospital-user text-orange-500"></i>
                                            Admission: {{ $admission->ward->name ?? 'Ward #' . ($admission->ward_id ?? 'N/A') }}
                                        </p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            @if($admission->admission_date)
                                                Admitted {{ optional($admission->admission_date)->diffForHumans() }}
                                            @else
                                                Created {{ optional($admission->created_at)->diffForHumans() }}
                                            @endif
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            Status: <span class="font-medium">{{ ucfirst($admission->status ?? 'active') }}</span>
                                        </p>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400 mt-1"></i>
                                </div>
                            </a>
                        @elseif($activity['type'] === 'tx_appointment')
                            @php $txAppointment = $activity['item']; @endphp
                            <a href="{{ route('transplant-appointments.show', $txAppointment) }}"
                               class="block border border-gray-100 rounded-lg p-4 hover:border-indigo-500 hover:bg-indigo-50 transition cursor-pointer">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-800 flex items-center gap-2">
                                            <i class="fas fa-user-md text-indigo-600"></i>
                                            Transplant Appointment #{{ $txAppointment->id }}
                                            @if(!is_null($txAppointment->daily_number))
                                                <span class="text-xs font-semibold px-2 py-1 rounded-full bg-indigo-100 text-indigo-700">
                                                    Daily No: {{ $txAppointment->daily_number }}
                                                </span>
                                            @endif
                                        </p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            {{ optional($txAppointment->appointment_date ?? $txAppointment->created_at)->diffForHumans() }}
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            Status: <span class="font-medium">{{ ucfirst($txAppointment->status ?? 'scheduled') }}</span>
                                        </p>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400 mt-1"></i>
                                </div>
                            </a>
                        @elseif($activity['type'] === 'tx_service')
                            @php $txServiceRecord = $activity['item']; @endphp
                            <a href="{{ route('transplant-service-records.show', $txServiceRecord) }}"
                               class="block border border-gray-100 rounded-lg p-4 hover:border-teal-500 hover:bg-teal-50 transition cursor-pointer">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-800 flex items-center gap-2">
                                            <i class="fas fa-notes-medical text-teal-600"></i>
                                            Transplant Services Record #{{ $txServiceRecord->id }}
                                        </p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            Created {{ optional($txServiceRecord->created_at)->diffForHumans() }}
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            Payment: <span class="font-medium">{{ ucfirst($txServiceRecord->payment_status ?? 'unpaid') }}</span>
                                        </p>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400 mt-1"></i>
                                </div>
                            </a>
                        @endif
                    @empty
                        <p class="text-sm text-gray-500">No activity history yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

