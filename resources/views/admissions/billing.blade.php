@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">💳 Admission Billing</h1>
            <p class="text-gray-600 mt-1">Manage payments and billing for admission #{{ $admission->id }}</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admissions.show', $admission) }}" 
               class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Admission
            </a>
            <a href="{{ route('receptionist.admissions') }}" 
               class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-list mr-2"></i>All Admissions
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
        </div>
    @endif

    <!-- Patient & Admission Info -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <!-- Patient Info Card -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-user text-blue-600 mr-2"></i>Patient Information
            </h3>
            <div class="space-y-2 text-sm">
                <div><strong>Name:</strong> {{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</div>
                <div><strong>Age:</strong> {{ \Carbon\Carbon::parse($admission->patient->date_of_birth)->age }} years</div>
                <div><strong>Gender:</strong> {{ $admission->patient->gender }}</div>
                <div><strong>Phone:</strong> {{ $admission->patient->phone_number }}</div>
            </div>
        </div>

        <!-- Admission Details Card -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-hospital text-green-600 mr-2"></i>Admission Details
            </h3>
            <div class="space-y-2 text-sm">
                <div><strong>Ward:</strong> {{ $admission->ward->name ?? 'N/A' }}</div>
                <div><strong>Bed:</strong> {{ $admission->bed_number }}</div>
                <div><strong>Doctor:</strong> Dr. {{ $admission->doctor->first_name ?? '' }} {{ $admission->doctor->last_name ?? '' }}</div>
                <div><strong>Admitted:</strong> {{ \Carbon\Carbon::parse($admission->admission_date)->format('M d, Y H:i') }}</div>
                @if($admission->discharge_date)
                    <div><strong>Discharged:</strong> {{ \Carbon\Carbon::parse($admission->discharge_date)->format('M d, Y H:i') }}</div>
                @else
                    <div class="text-green-600"><strong>Status:</strong> Currently Admitted</div>
                @endif
            </div>
        </div>

        <!-- Billing Summary Card -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-6 text-white">
            <h3 class="text-lg font-bold mb-4 flex items-center">
                <i class="fas fa-file-invoice-dollar mr-2"></i>Billing Summary
            </h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span>Nights:</span>
                    <strong>{{ $billing['nights'] }}</strong>
                </div>
                <div class="flex justify-between">
                    <span>Rate/Night:</span>
                    <strong>₹{{ number_format($billing['nightly_rate'], 2) }}</strong>
                </div>
                <div class="flex justify-between">
                    <span>Subtotal:</span>
                    <strong>₹{{ number_format($billing['subtotal'], 2) }}</strong>
                </div>
                @if($billing['discount'] > 0)
                    <div class="flex justify-between text-green-200">
                        <span>Discount:</span>
                        <strong>-₹{{ number_format($billing['discount'], 2) }}</strong>
                    </div>
                @endif
                <div class="flex justify-between border-t border-purple-400 pt-2">
                    <span>Total Bill:</span>
                    <strong class="text-xl">₹{{ number_format($billing['total_bill_amount'], 2) }}</strong>
                </div>
                <div class="flex justify-between">
                    <span>Paid:</span>
                    <strong class="text-green-300">₹{{ number_format($billing['amount_paid'], 2) }}</strong>
                </div>
                <div class="flex justify-between border-t border-purple-400 pt-2">
                    <span>Balance Due:</span>
                    <strong class="text-xl {{ $billing['balance_due'] > 0 ? 'text-red-300' : 'text-green-300' }}">
                        ₹{{ number_format($billing['balance_due'], 2) }}
                    </strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Section -->
    @if($billing['balance_due'] > 0)
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-money-bill-wave text-green-600 mr-2"></i>Make Payment
        </h3>
        
        <form action="{{ route('admissions.billing.store', $admission) }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Amount -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Payment Amount <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           name="amount" 
                           step="0.01" 
                           min="0.01" 
                           max="{{ $billing['balance_due'] }}"
                           value="{{ $billing['balance_due'] }}"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"
                           required>
                    <p class="text-xs text-gray-500 mt-1">Max: ₹{{ number_format($billing['balance_due'], 2) }}</p>
                </div>

                <!-- Payment Method -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Payment Method <span class="text-red-500">*</span>
                    </label>
                    <select name="payment_method" 
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"
                            required>
                        <option value="">Select Method</option>
                        <option value="Cash">Cash</option>
                        <option value="Card">Debit/Credit Card</option>
                        <option value="UPI">UPI</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Insurance">Insurance</option>
                    </select>
                </div>

                <!-- Payment For Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Payment For Date
                    </label>
                    <input type="date" 
                           name="payment_for_date" 
                           value="{{ today()->format('Y-m-d') }}"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <!-- Notes -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Payment Notes</label>
                <textarea name="notes" 
                          rows="2" 
                          class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"
                          placeholder="Any additional notes about this payment..."></textarea>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end">
                <button type="submit" 
                        class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition font-bold shadow-lg">
                    <i class="fas fa-check mr-2"></i>Process Payment
                </button>
            </div>
        </form>
    </div>
    @else
    <div class="bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-lg mb-6">
        <div class="flex items-center">
            <i class="fas fa-check-circle text-3xl mr-4"></i>
            <div>
                <h3 class="font-bold text-lg">Fully Paid</h3>
                <p>This admission has been fully paid. No outstanding balance.</p>
            </div>
        </div>
    </div>
    @endif

    <!-- Apply Discount Section -->
    @if($billing['balance_due'] > 0)
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-tag text-orange-600 mr-2"></i>Apply Discount
        </h3>
        
        <form action="{{ route('admissions.billing.discount', $admission) }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Discount Amount <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           name="discount" 
                           step="0.01" 
                           min="0" 
                           max="{{ $billing['total_bill_amount'] - $billing['discount'] }}"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"
                           required>
                    <p class="text-xs text-gray-500 mt-1">Current discount: ₹{{ number_format($billing['discount'], 2) }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Discount</label>
                    <input type="text" 
                           name="reason" 
                           class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"
                           placeholder="E.g., Medical hardship, senior citizen discount">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" 
                        class="bg-orange-600 text-white px-6 py-3 rounded-lg hover:bg-orange-700 transition font-bold shadow-lg">
                    <i class="fas fa-percent mr-2"></i>Apply Discount
                </button>
            </div>
        </form>
    </div>
    @endif

    <!-- Payment History -->
    <div class="bg-white rounded-lg shadow-lg p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-history text-blue-600 mr-2"></i>Payment History
        </h3>
        
        @if($admission->payments->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">#</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">For Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Method</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Received By</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($admission->payments as $index => $payment)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $index + 1 }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ \Carbon\Carbon::parse($payment->payment_date)->format('M d, Y H:i') }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ $payment->payment_for_date ? \Carbon\Carbon::parse($payment->payment_for_date)->format('M d, Y') : 'N/A' }}
                                </td>
                                <td class="px-6 py-4 text-sm font-bold text-green-600">
                                    ₹{{ number_format($payment->amount, 2) }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $payment->payment_method }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ $payment->receivedBy->name ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    {{ $payment->notes ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-sm font-bold text-gray-900">Total Paid:</td>
                            <td class="px-6 py-4 text-sm font-bold text-green-600">
                                ₹{{ number_format($billing['amount_paid'], 2) }}
                            </td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-inbox text-4xl mb-4"></i>
                <p>No payments recorded yet.</p>
            </div>
        @endif
    </div>
</div>
@endsection















