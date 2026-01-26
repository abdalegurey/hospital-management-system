@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Pay Salary</h1>
            <p class="text-gray-600 mt-1">Process payment for {{ $salary->employee->full_name }}</p>
        </div>

        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-lg font-semibold mb-4">Salary Details</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-gray-500">Employee</label>
                    <p class="font-medium">{{ $salary->employee->full_name }}</p>
                </div>
                <div>
                    <label class="text-sm text-gray-500">Period</label>
                    <p class="font-medium">{{ $salary->month_name }} {{ $salary->year }}</p>
                </div>
                <div>
                    <label class="text-sm text-gray-500">Amount</label>
                    <p class="font-medium text-green-600">${{ number_format($salary->amount, 2) }}</p>
                </div>
                <div>
                    <label class="text-sm text-gray-500">Type</label>
                    <p class="font-medium">{{ $salary->employee->employment_type }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('hr.salaries.process-payment', $salary) }}">
                @csrf

                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Financial Account *</label>
                        <select name="financial_account_id" required class="w-full border-gray-300 rounded-md @error('financial_account_id') border-red-500 @enderror">
                            <option value="">Select Account</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->id }}" {{ old('financial_account_id') == $account->id ? 'selected' : '' }}>
                                    {{ $account->account_name }} - Balance: ${{ number_format($account->current_balance, 2) }}
                                </option>
                            @endforeach
                        </select>
                        @error('financial_account_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date *</label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required class="w-full border-gray-300 rounded-md">
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('hr.salaries.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700" onclick="return confirm('Are you sure you want to process this payment? This will record a financial transaction.')">
                        <i class="fas fa-money-bill-wave mr-2"></i>Process Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection






