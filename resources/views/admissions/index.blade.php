@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Patient Admissions</h1>
            <div class="flex gap-3">
                @if(auth()->user()->role === 'Admin')
                    <form action="{{ route('admissions.delete-all') }}" method="POST" onsubmit="return confirm('⚠️ WARNING: This will delete ALL admissions. Ward capacities will be reset. This action cannot be undone. Are you absolutely sure?');">
                        @csrf
                        <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
                            <i class="fas fa-trash mr-2"></i>Delete All (Reset)
                        </button>
                    </form>
                @endif
                <a href="{{ route('admissions.export-pdf') }}" 
                   class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700"
                   target="_blank">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                @if(in_array(auth()->user()->role, ['Doctor', 'Admin']))
                    <a href="{{ route('admissions.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Admit Patient
                    </a>
                @endif
            </div>
        </div>

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ward</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bed #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Admission Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expected Discharge</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment</th>
                        @endif
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($admissions as $admission)
                    @php
                        $ward = $admission->ward;
                        $pricePerDay = $ward->price_per_day ?? $admission->nightly_rate ?? 5.00;
                        $endDate = $admission->discharge_date ?? $admission->expected_discharge_date ?? now();
                        $daysAdmitted = max(1, $admission->admission_date->diffInDays($endDate));
                        $totalAmount = $daysAdmitted * $pricePerDay;
                        $amountPaid = $admission->amount_paid ?? 0;
                    @endphp
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">Dr. {{ $admission->doctor->first_name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $admission->ward->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $admission->bed_number ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $admission->admission_date->format('M d, Y') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            @if($admission->expected_discharge_date)
                                <span class="{{ $admission->isDischargeDateReached() && $admission->isActive() ? 'text-red-600 font-semibold' : 'text-gray-700' }}">
                                    {{ $admission->expected_discharge_date->format('M d, Y') }}
                                </span>
                                @if($admission->isDischargeDateReached() && $admission->isActive())
                                    <span class="ml-1 text-xs text-red-600">(Due)</span>
                                @endif
                            @else
                                <span class="text-gray-400">Not set</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @php
                                $statusColors = [
                                    'Admitted' => 'bg-blue-100 text-blue-800',
                                    'Under Observation' => 'bg-yellow-100 text-yellow-800',
                                    'Recovering' => 'bg-green-100 text-green-800',
                                    'Ready for Discharge' => 'bg-purple-100 text-purple-800',
                                    'Discharged' => 'bg-gray-100 text-gray-800',
                                    'Early Discharge' => 'bg-orange-100 text-orange-800',
                                    'Transferred' => 'bg-indigo-100 text-indigo-800',
                                ];
                                $colorClass = $statusColors[$admission->status] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="px-2 py-1 text-xs leading-5 font-semibold rounded-full {{ $colorClass }}">
                                {{ $admission->status }}
                            </span>
                        </td>
                        @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']))
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <div class="flex flex-col">
                                <span class="font-semibold text-gray-900">${{ number_format($amountPaid, 2) }} / ${{ number_format($totalAmount, 2) }}</span>
                                <span class="mt-1 px-2 py-0.5 text-xs font-semibold rounded-full inline-flex items-center w-fit
                                    @if($admission->payment_status === 'Paid') bg-green-100 text-green-800
                                    @elseif($admission->payment_status === 'Partial') bg-yellow-100 text-yellow-800
                                    @else bg-red-100 text-red-800
                                    @endif">
                                    @if($admission->payment_status === 'Paid')
                                        <i class="fas fa-check-circle mr-1"></i>
                                    @elseif($admission->payment_status === 'Partial')
                                        <i class="fas fa-exclamation-circle mr-1"></i>
                                    @else
                                        <i class="fas fa-times-circle mr-1"></i>
                                    @endif
                                    {{ $admission->payment_status }}
                                </span>
                            </div>
                        </td>
                        @endif
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admissions.show', $admission) }}" class="text-blue-600 hover:text-blue-900">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                @if(in_array(auth()->user()->role, ['Doctor', 'Admin']))
                                    <a href="{{ route('admissions.edit', $admission) }}" class="text-green-600 hover:text-green-900">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                @endif
                                <a href="{{ route('admissions.pdf', $admission) }}" 
                                   class="text-red-600 hover:text-red-900"
                                   target="_blank"
                                   title="Download PDF">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </a>
                                @if(auth()->user()->role === 'Receptionist' && $admission->payment_status !== 'Paid')
                                    <a href="{{ route('admissions.payment', $admission) }}" class="text-indigo-600 hover:text-indigo-900">
                                        <i class="fas fa-dollar-sign mr-1"></i>Collect Payment
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-6 py-4 text-center text-gray-500">No admissions found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $admissions->links() }}</div>
    </div>
</div>
@endsection























