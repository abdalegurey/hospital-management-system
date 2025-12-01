@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Receptionist Payment Center</h1>
                <p class="text-gray-500 mt-1">Review and manage lab and surgery payments by status.</p>
            </div>
            @php
                $unreadCount = \App\Models\Notification::where('user_id', Auth::id())
                    ->where('is_read', false)
                    ->whereIn('type', [
                        \App\Models\Notification::TYPE_LAB_REQUEST_CREATED,
                        \App\Models\Notification::TYPE_SURGERY_PAYMENT,
                        \App\Models\Notification::TYPE_PAYMENT,
                    ])->count();
            @endphp
            @if($unreadCount > 0)
                <a href="{{ route('notifications.index') }}"
                   class="inline-flex items-center px-5 py-3 bg-yellow-600 text-white rounded-lg font-semibold shadow hover:bg-yellow-700 transition">
                    <i class="fas fa-bell mr-2"></i>{{ $unreadCount }} new alert{{ $unreadCount > 1 ? 's' : '' }}
                </a>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <form method="GET" action="{{ route('dashboard') }}"
                  class="p-4 flex flex-col md:flex-row md:items-end md:space-x-4 space-y-4 md:space-y-0">
                <div class="flex-1">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Payment Type</label>
                    <select name="payment_type" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="all" @selected(($paymentTypeFilter ?? 'all') === 'all')>Lab & Surgery</option>
                        <option value="lab" @selected(($paymentTypeFilter ?? 'all') === 'lab')>Lab Payments</option>
                        <option value="surgery" @selected(($paymentTypeFilter ?? 'all') === 'surgery')>Surgery Payments</option>
                    </select>
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="all" @selected(($paymentStatusFilter ?? 'all') === 'all')>All Statuses</option>
                        <option value="paid" @selected(($paymentStatusFilter ?? 'all') === 'paid')>Paid</option>
                        <option value="partial" @selected(($paymentStatusFilter ?? 'all') === 'partial')>Partial</option>
                        <option value="unpaid" @selected(($paymentStatusFilter ?? 'all') === 'unpaid')>Unpaid</option>
                    </select>
                </div>
                <div class="flex space-x-2">
                    <button type="submit"
                            class="px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold shadow hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i>Apply
                    </button>
                    <a href="{{ route('dashboard') }}"
                       class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg font-semibold shadow hover:bg-gray-300 transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        @php
            $paymentType = $paymentTypeFilter ?? 'all';
            $statusFilterValue = $paymentStatusFilter ?? 'all';
            $statusLabel = [
                'all' => 'All Payments',
                'paid' => 'Paid',
                'partial' => 'Partial',
                'unpaid' => 'Unpaid',
            ][$statusFilterValue] ?? 'All Payments';
        @endphp

        @if($paymentType === 'all' || $paymentType === 'lab')
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Lab Payments</h2>
                    <p class="text-sm text-gray-500">Showing {{ $statusLabel }} lab requests</p>
                </div>
                <a href="{{ route('lab-requests.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Manage all lab requests →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Request</th>
                            <th class="px-4 py-3 text-left">Patient & Tests</th>
                            <th class="px-4 py-3 text-left">Amount</th>
                            <th class="px-4 py-3 text-left">Payment Status</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-sm">
                        @forelse($labRequestsForReceptionist as $labRequest)
                            @php
                                $totalAmount = $labRequest->total_amount ?? 0;
                                $discount = $labRequest->discount ?? 0;
                                $paidAmount = $labRequest->paid_amount ?? 0;
                                $amountDue = max(0, ($totalAmount - $discount) - $paidAmount);
                                $statusKey = \Illuminate\Support\Str::of($labRequest->payment_status ?? 'Unpaid')->lower()->replace(' ', '_');
                                $statusKey = match ($statusKey) {
                                    'paid' => 'paid',
                                    'partial' => 'partial',
                                    default => 'unpaid',
                                };
                                $badge = [
                                    'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                    'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                    'unpaid' => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                ][$statusKey];
                                $testNames = collect($labRequest->tests ?? [])->pluck('test_name')->filter()->take(2)->implode(', ');
                                $extraTests = max(0, collect($labRequest->tests ?? [])->count() - 2);
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">#{{ $labRequest->id }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($labRequest->requested_at)->format('M d, Y h:i A') }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ optional($labRequest->patient)->first_name }} {{ optional($labRequest->patient)->last_name }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $testNames ?: ($labRequest->custom_test_name ?? 'N/A') }}
                                        @if($extraTests > 0)
                                            <span class="text-blue-600 font-semibold">+{{ $extraTests }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">₹{{ number_format($totalAmount - $discount, 2) }}</div>
                                    <div class="text-xs text-green-600">Paid: ₹{{ number_format($paidAmount, 2) }}</div>
                                    @if($amountDue > 0)
                                        <div class="text-xs text-red-600">Due: ₹{{ number_format($amountDue, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[0] }}">
                                        <i class="fas {{ $badge[1] }} mr-1"></i>{{ $badge[2] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center space-y-2">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('lab-requests.show', $labRequest) }}" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">View</a>
                                        <a href="{{ route('lab-requests.invoice-pdf', $labRequest) }}" target="_blank"
                                           class="text-red-600 hover:text-red-800 font-semibold text-xs flex items-center gap-1">
                                            <i class="fas fa-file-pdf"></i> PDF
                                        </a>
                                    </div>
                                    @if($statusKey !== 'paid')
                                        <a href="{{ route('lab-requests.show', $labRequest) }}"
                                           class="inline-flex items-center justify-center px-3 py-1 text-xs font-semibold bg-purple-600 text-white rounded hover:bg-purple-700 transition">
                                            <i class="fas fa-credit-card mr-1"></i>Collect Payment
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-inbox text-3xl mb-2"></i>
                                    <p>No lab requests match this filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($paymentType === 'all' || $paymentType === 'surgery')
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Surgery Payments</h2>
                    <p class="text-sm text-gray-500">Showing {{ $statusLabel }} surgery records</p>
                </div>
                <a href="{{ route('surgery-payments.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Manage all surgeries →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Surgery</th>
                            <th class="px-4 py-3 text-left">Patient & Doctor</th>
                            <th class="px-4 py-3 text-left">Amount</th>
                            <th class="px-4 py-3 text-left">Payment Status</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-sm">
                        @forelse($surgeryPaymentsForReceptionist as $surgery)
                            @php
                                $finalAmount = $surgery->final_amount ?? ($surgery->surgery_cost ?? 0);
                                $paidAmount = $surgery->amount_paid ?? 0;
                                $balance = max(0, $finalAmount - $paidAmount);
                                $statusKey = match ($surgery->payment_status ?? 'pending') {
                                    'paid' => 'paid',
                                    'partially_paid' => 'partial',
                                    default => 'unpaid',
                                };
                                $badge = [
                                    'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                    'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                    'unpaid' => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                ][$statusKey];
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ $surgery->surgery_type }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($surgery->created_at)->format('M d, Y') }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ optional($surgery->patient)->first_name }} {{ optional($surgery->patient)->last_name }}</div>
                                    <div class="text-xs text-gray-500">Dr. {{ optional($surgery->doctor)->first_name }} {{ optional($surgery->doctor)->last_name }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">₹{{ number_format($finalAmount, 2) }}</div>
                                    <div class="text-xs text-green-600">Paid: ₹{{ number_format($paidAmount, 2) }}</div>
                                    @if($balance > 0)
                                        <div class="text-xs text-red-600">Due: ₹{{ number_format($balance, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[0] }}">
                                        <i class="fas {{ $badge[1] }} mr-1"></i>{{ $badge[2] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center space-y-2">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('surgery-payments.show', $surgery) }}" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">View</a>
                                        <a href="{{ route('surgeries.invoice-pdf', $surgery) }}" target="_blank"
                                           class="text-red-600 hover:text-red-800 font-semibold text-xs flex items-center gap-1">
                                            <i class="fas fa-file-pdf"></i> Invoice PDF
                                        </a>
                                    </div>
                                    @if($statusKey !== 'paid')
                                        <a href="{{ route('surgery-payments.show', $surgery) }}"
                                           class="inline-flex items-center justify-center px-3 py-1 text-xs font-semibold bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                                            <i class="fas fa-credit-card mr-1"></i>Collect Payment
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-clipboard text-3xl mb-2"></i>
                                    <p>No surgery payments match this filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

