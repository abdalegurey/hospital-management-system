@extends('layouts.app')

@section('content')
<div class="py-8">
    @php
        $normalizedRole = strtolower(trim(auth()->user()->role ?? ''));
        $canManageTxAppointments = in_array($normalizedRole, ['receptionist', 'admin', 'hr_manager'], true);
        $canSeeMoney = in_array($normalizedRole, ['receptionist', 'admin', 'hr_manager'], true);
        $canCollectPayment = in_array($normalizedRole, ['receptionist', 'admin'], true);
        $isAdmin = $normalizedRole === 'admin';
        $tableColspan = 7 + ($canSeeMoney ? 3 : 0) + ($canCollectPayment ? 1 : 0);
    @endphp
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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

        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Transplant Appointments</h1>
                <p class="text-sm text-gray-500">Manage transplant hair doctor appointments.</p>
            </div>

            @if($canManageTxAppointments)
                <a href="{{ route('transplant-appointments.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 transition">
                    <i class="fas fa-plus mr-2"></i>New Appointment
                </a>
            @endif
        </div>

        <!-- Filters -->
        <div class="bg-white shadow rounded-xl p-4 mb-4">
            <form method="GET" action="{{ route('transplant-appointments.index') }}"
                  class="grid grid-cols-1 md:grid-cols-7 gap-3 items-end">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? request('date_from') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? request('date_to') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Patient Name / Phone</label>
                    <input type="text" name="q" placeholder="Search name or phone..."
                           value="{{ $filters['q'] ?? request('q') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        @php $st = $filters['status'] ?? request('status'); @endphp
                        <option value="">All</option>
                        <option value="scheduled" @selected($st === 'scheduled')>Scheduled</option>
                        <option value="in_progress" @selected($st === 'in_progress')>In Progress</option>
                        <option value="completed" @selected($st === 'completed')>Completed</option>
                        <option value="cancelled" @selected($st === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Payment</label>
                    <select name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        @php $ps = $filters['payment_status'] ?? request('payment_status'); @endphp
                        <option value="">All</option>
                        <option value="Paid" @selected($ps === 'Paid')>Paid</option>
                        <option value="Partial" @selected($ps === 'Partial')>Partial</option>
                        <option value="Unpaid" @selected($ps === 'Unpaid')>Unpaid</option>
                        <option value="Free" @selected($ps === 'Free')>Free</option>
                        <option value="Cancelled" @selected($ps === 'Cancelled')>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Doctor</label>
                    <select name="transplant_doctor_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                            @if(auth()->user()->role === 'transplant_hear_doctor') disabled @endif>
                        @php $docId = $filters['transplant_doctor_id'] ?? request('transplant_doctor_id'); @endphp
                        <option value="">All</option>
                        @foreach($transplantDoctors as $doc)
                            <option value="{{ $doc->id }}" @selected((string) $docId === (string) $doc->id)>
                                {{ $doc->name }}
                            </option>
                        @endforeach
                    </select>
                    @if(auth()->user()->role === 'transplant_hear_doctor')
                        <input type="hidden" name="transplant_doctor_id" value="{{ auth()->id() }}">
                    @endif
                </div>

                <div class="md:col-span-7 flex gap-2 justify-end">
                    <a href="{{ route('transplant-appointments.index') }}"
                       class="px-4 py-2 border border-gray-300 rounded-lg text-sm hover:bg-gray-50">
                        Reset
                    </a>
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Summary Boxes (filtered results) -->
        @php
            $summary = $summary ?? [
                'total' => 0,
                'paid' => 0,
                'partial' => 0,
                'unpaid' => 0,
                'free' => 0,
                'cancelled' => 0,
                'total_collected' => 0,
            ];
            $canSeeMoney = $canSeeMoney ?? in_array($normalizedRole, ['receptionist', 'admin', 'hr_manager'], true);
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-6 gap-3 mb-4">
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Results</div>
                <div class="text-2xl font-bold text-gray-900">{{ $summary['total'] }}</div>
                <div class="text-xs text-gray-500 mt-1">Filtered</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Paid</div>
                <div class="text-2xl font-bold text-green-600">{{ $summary['paid'] }}</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Partial</div>
                <div class="text-2xl font-bold text-yellow-600">{{ $summary['partial'] }}</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Unpaid</div>
                <div class="text-2xl font-bold text-red-600">{{ $summary['unpaid'] }}</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Free</div>
                <div class="text-2xl font-bold text-indigo-600">{{ $summary['free'] }}</div>
            </div>
            <div class="bg-white shadow rounded-xl p-4">
                <div class="text-xs font-medium text-gray-500 uppercase">Collected</div>
                @if($canSeeMoney)
                    <div class="text-2xl font-bold text-blue-700">${{ number_format((float)$summary['total_collected'], 2) }}</div>
                    <div class="text-xs text-gray-500 mt-1">Sum of Amount Paid</div>
                @else
                    <div class="text-sm text-gray-400 mt-2">—</div>
                    <div class="text-xs text-gray-400">Hidden</div>
                @endif
            </div>
        </div>

        @include('accounting.partials.manual-journal-invoices-section', ['manualJournalInvoices' => $manualJournalInvoices ?? collect()])

        <div class="bg-white shadow rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Daily No</th>
                            @if($canSeeMoney)
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fee</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Financial Account</th>
                            @endif
                            @if($canCollectPayment)
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Services Payment</th>
                            @endif
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Journal Entry</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($appointments as $appointment)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $appointment->patient->first_name ?? '' }} {{ $appointment->patient->last_name ?? '' }}
                                    </div>
                                    @if(!empty($appointment->patient?->phone))
                                        <div class="text-xs text-gray-500">{{ $appointment->patient->phone }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $appointment->transplantDoctor->name ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if($appointment->appointment_date)
                                        <div>{{ $appointment->appointment_date->format('M d, Y') }}</div>
                                        <div class="text-xs text-gray-500">{{ $appointment->appointment_date->format('H:i') }}</div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if(!empty($appointment->daily_number))
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-indigo-100 text-indigo-800">
                                            Daily No: {{ $appointment->daily_number }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                @if($canSeeMoney)
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        ${{ number_format((float)($appointment->consultation_fee ?? 0), 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full
                                            {{ ($appointment->payment_status ?? 'Unpaid') === 'Paid' ? 'bg-green-100 text-green-800' :
                                               (($appointment->payment_status ?? 'Unpaid') === 'Partial' ? 'bg-yellow-100 text-yellow-800' :
                                               (($appointment->payment_status ?? 'Unpaid') === 'Cancelled' ? 'bg-gray-100 text-gray-800' : 'bg-red-100 text-red-800')) }}">
                                            {{ $appointment->payment_status ?? 'Unpaid' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        @if(in_array($appointment->payment_status ?? 'Unpaid', ['Paid', 'Partial'], true) && $appointment->financialAccount)
                                            <div class="text-sm font-medium text-gray-900">
                                                {{ $appointment->financialAccount->account_name ?? '-' }}
                                            </div>
                                            @if($appointment->financialAccount->account_number)
                                                <div class="text-xs text-gray-500">
                                                    #{{ $appointment->financialAccount->account_number }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                @endif

                                @if($canCollectPayment)
                                    @php
                                        $records = $appointment->serviceRecords ?? collect();
                                        $unpaidRecords = $records->filter(fn($r) => in_array($r->payment_status ?? 'Unpaid', ['Unpaid', 'Partial'], true));
                                        $unpaidCount = $unpaidRecords->count();
                                        $unpaidBalance = (float) $unpaidRecords->sum(fn($r) => (float)($r->remaining_balance ?? 0));
                                        $firstUnpaid = $unpaidRecords->first();
                                    @endphp
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @if($records->count() === 0)
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">
                                                No services
                                            </span>
                                        @elseif($unpaidCount > 0)
                                            <div class="flex flex-col gap-1">
                                                <span class="inline-flex items-center gap-2 px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800 w-fit">
                                                    Unpaid/Partial
                                                    <span class="px-2 py-0.5 rounded-full bg-red-200 text-red-900">{{ $unpaidCount }}</span>
                                                </span>
                                                <span class="text-xs text-gray-500">
                                                    Balance: ${{ number_format($unpaidBalance, 2) }}
                                                </span>
                                            </div>
                                        @else
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                Paid
                                            </span>
                                        @endif
                                    </td>
                                @endif
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @include('accounting.partials.journal-ref', ['model' => $appointment])
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                        {{ $appointment->status === 'scheduled' ? 'bg-blue-100 text-blue-800' :
                                           ($appointment->status === 'in_progress' ? 'bg-yellow-100 text-yellow-800' :
                                           ($appointment->status === 'completed' ? 'bg-green-100 text-green-800' :
                                           ($appointment->status === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'))) }}">
                                        {{ str_replace('_', ' ', ucfirst($appointment->status ?? 'scheduled')) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('transplant-appointments.show', $appointment) }}"
                                           class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50">
                                            View
                                        </a>

                                        @if($canCollectPayment)
                                            @if(!empty($firstUnpaid))
                                                <a href="{{ route('transplant-service-records.show', $firstUnpaid) }}"
                                                   class="px-3 py-1.5 bg-green-600 text-white rounded-lg hover:bg-green-700">
                                                    Collect Payment
                                                </a>
                                                <a href="{{ route('transplant-service-records.index', ['transplant_appointment_id' => $appointment->id, 'payment_status' => 'Unpaid,Partial']) }}"
                                                   class="px-3 py-1.5 border border-green-300 text-green-700 rounded-lg hover:bg-green-50">
                                                    All Services
                                                </a>
                                            @endif
                                        @endif

                                        @if($canManageTxAppointments)
                                            <a href="{{ route('transplant-appointments.edit', $appointment) }}"
                                               class="px-3 py-1.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                                Edit
                                            </a>
                                        @endif

                                        @if($isAdmin)
                                            <form action="{{ route('transplant-appointments.destroy', $appointment) }}" method="POST"
                                                  onsubmit="return confirm('Delete this transplant appointment?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 bg-red-600 text-white rounded-lg hover:bg-red-700">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $tableColspan }}" class="px-6 py-10 text-center text-sm text-gray-500">
                                    No transplant appointments found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100">
                {{ $appointments->links() }}
            </div>
        </div>
    </div>
</div>
@endsection


