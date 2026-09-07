@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Transfer Money</h1>
                <p class="text-gray-600 mt-1">Transfer money between financial accounts</p>
                <p class="text-sm text-amber-700 mt-2">
                    <i class="fas fa-info-circle mr-1"></i>
                    New transfers are saved as <strong>Pending</strong>. Account balances update when you mark the transfer as Completed.
                </p>
            </div>
            <a href="{{ route('account-transfers.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('account-transfers.store') }}">
                @csrf

                <div class="space-y-6">
                    <!-- From Account -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">From Account *</label>
                        <select name="from_account_id" id="from_account_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Source Account</option>
                            @foreach($accounts as $account)
                            <option value="{{ $account->id }}" 
                                data-balance="{{ $account->current_balance }}"
                                @selected(old('from_account_id') == $account->id)>
                                {{ $account->account_name }} - Balance: ${{ number_format($account->current_balance, 2) }}
                            </option>
                            @endforeach
                        </select>
                        @error('from_account_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                        <p id="from_balance" class="text-sm text-gray-500 mt-1"></p>
                    </div>

                    <!-- To Account -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">To Account *</label>
                        <select name="to_account_id" id="to_account_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Destination Account</option>
                            @foreach($accounts as $account)
                            <option value="{{ $account->id }}" 
                                data-balance="{{ $account->current_balance }}"
                                @selected(old('to_account_id') == $account->id)>
                                {{ $account->account_name }} - Balance: ${{ number_format($account->current_balance, 2) }}
                            </option>
                            @endforeach
                        </select>
                        @error('to_account_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                        <p id="to_balance" class="text-sm text-gray-500 mt-1"></p>
                    </div>

                    <!-- Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Amount *</label>
                        <input type="number" name="amount" id="amount" value="{{ old('amount') }}" step="0.01" min="0.01" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('amount')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                        <p id="amount_error" class="text-sm text-red-500 mt-1 hidden"></p>
                    </div>

                    <!-- Transfer Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Transfer Date</label>
                        <input type="datetime-local" name="transfer_date" value="{{ old('transfer_date', now()->format('Y-m-d\TH:i')) }}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('transfer_date')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Reason -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reason *</label>
                        <input type="text" name="reason" value="{{ old('reason') }}" required
                            placeholder="e.g., Cash deposit to bank account"
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('reason')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                        <textarea name="notes" rows="3"
                            class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-exchange-alt mr-2"></i>Transfer Money
                    </button>
                    <a href="{{ route('account-transfers.index') }}" class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fromSelect = document.getElementById('from_account_id');
    const toSelect = document.getElementById('to_account_id');
    const amountInput = document.getElementById('amount');
    const fromBalance = document.getElementById('from_balance');
    const toBalance = document.getElementById('to_balance');
    const amountError = document.getElementById('amount_error');

    function updateBalances() {
        const fromOption = fromSelect.options[fromSelect.selectedIndex];
        const toOption = toSelect.options[toSelect.selectedIndex];
        
        if (fromOption && fromOption.value) {
            const balance = parseFloat(fromOption.dataset.balance);
            fromBalance.textContent = `Available Balance: $${balance.toFixed(2)}`;
        } else {
            fromBalance.textContent = '';
        }

        if (toOption && toOption.value) {
            const balance = parseFloat(toOption.dataset.balance);
            toBalance.textContent = `Current Balance: $${balance.toFixed(2)}`;
        } else {
            toBalance.textContent = '';
        }

        validateAmount();
    }

    function validateAmount() {
        const fromOption = fromSelect.options[fromSelect.selectedIndex];
        const amount = parseFloat(amountInput.value);

        if (fromOption && fromOption.value && amount) {
            const availableBalance = parseFloat(fromOption.dataset.balance);
            if (amount > availableBalance) {
                amountError.textContent = `Insufficient balance. Available: $${availableBalance.toFixed(2)}`;
                amountError.classList.remove('hidden');
                amountInput.classList.add('border-red-500');
            } else {
                amountError.classList.add('hidden');
                amountInput.classList.remove('border-red-500');
            }
        } else {
            amountError.classList.add('hidden');
            amountInput.classList.remove('border-red-500');
        }
    }

    fromSelect.addEventListener('change', updateBalances);
    toSelect.addEventListener('change', updateBalances);
    amountInput.addEventListener('input', validateAmount);
    
    // Prevent same account selection
    fromSelect.addEventListener('change', function() {
        if (toSelect.value === fromSelect.value) {
            toSelect.value = '';
        }
    });
    
    toSelect.addEventListener('change', function() {
        if (fromSelect.value === toSelect.value) {
            fromSelect.value = '';
        }
    });
});
</script>
@endsection















