@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-red-600">⚠️ Reset / Delete All Transactions (Testing)</h1>
                    <p class="text-gray-600 mt-1">This action will permanently delete ALL financial transactions and reset account balances to zero.</p>
                </div>
                <a href="{{ route('financial-accounts.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Accounts
                </a>
            </div>
        </div>

        <!-- Warning Alert -->
        <div class="bg-red-50 border-l-4 border-red-500 p-6 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-red-400 text-2xl"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-lg font-bold text-red-800">⚠️ DANGER: Irreversible Action</h3>
                    <div class="mt-2 text-sm text-red-700">
                        <ul class="list-disc list-inside space-y-1">
                            <li>This will <strong>permanently delete</strong> ALL financial transactions</li>
                            <li>All account balances will be reset to <strong>$0.00</strong></li>
                            <li>All payment records from Lab Requests, Appointments, Radiology, Surgery, Admissions, and Pharmacy will be cleared</li>
                            <li>Account definitions (Cash, Sahal, EVC Plus, etc.) will be <strong>preserved</strong></li>
                            <li>This action is <strong>logged for audit purposes</strong></li>
                            <li><strong>This action cannot be undone!</strong></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Current Statistics -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Current System Status - Records to be Deleted</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                <div class="bg-red-50 p-4 rounded border-l-4 border-red-500">
                    <div class="text-sm font-medium text-gray-600">Financial Transactions</div>
                    <div class="text-2xl font-bold text-red-600">{{ number_format($stats['financial_transactions']) }}</div>
                </div>
                <div class="bg-red-50 p-4 rounded border-l-4 border-red-500">
                    <div class="text-sm font-medium text-gray-600">Account Transfers</div>
                    <div class="text-2xl font-bold text-red-600">{{ number_format($stats['account_transfers']) }}</div>
                </div>
                <div class="bg-red-50 p-4 rounded border-l-4 border-red-500">
                    <div class="text-sm font-medium text-gray-600">Lab Test Payments</div>
                    <div class="text-2xl font-bold text-red-600">{{ number_format($stats['lab_test_payments']) }}</div>
                </div>
                <div class="bg-red-50 p-4 rounded border-l-4 border-red-500">
                    <div class="text-sm font-medium text-gray-600">Admission Payments</div>
                    <div class="text-2xl font-bold text-red-600">{{ number_format($stats['admission_payments']) }}</div>
                </div>
                <div class="bg-red-50 p-4 rounded border-l-4 border-red-500">
                    <div class="text-sm font-medium text-gray-600">Invoice Payments</div>
                    <div class="text-2xl font-bold text-red-600">{{ number_format($stats['invoice_payments']) }}</div>
                </div>
                <div class="bg-red-50 p-4 rounded border-l-4 border-red-500">
                    <div class="text-sm font-medium text-gray-600">Pharmacy Sales</div>
                    <div class="text-2xl font-bold text-red-600">{{ number_format($stats['pharmacy_sales']) }}</div>
                </div>
                <div class="bg-red-50 p-4 rounded border-l-4 border-red-500">
                    <div class="text-sm font-medium text-gray-600">Revenue Records</div>
                    <div class="text-2xl font-bold text-red-600">{{ number_format($stats['revenues']) }}</div>
                </div>
                <div class="bg-blue-50 p-4 rounded border-l-4 border-blue-500">
                    <div class="text-sm font-medium text-gray-600">Total Accounts</div>
                    <div class="text-2xl font-bold text-blue-600">{{ number_format($stats['total_accounts']) }}</div>
                    <div class="text-xs text-gray-500 mt-1">(Will be preserved)</div>
                </div>
                <div class="bg-yellow-50 p-4 rounded border-l-4 border-yellow-500">
                    <div class="text-sm font-medium text-gray-600">Total Balance</div>
                    <div class="text-2xl font-bold text-yellow-600">${{ number_format($stats['total_balance'], 2) }}</div>
                    <div class="text-xs text-gray-500 mt-1">(Will be reset to $0.00)</div>
                </div>
            </div>

            @if($transactionsBySource->count() > 0)
            <div class="mt-6 pt-6 border-t">
                <h3 class="text-lg font-semibold mb-3">Financial Transactions by Source Module</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    @foreach($transactionsBySource as $sourceType => $count)
                    <div class="bg-blue-50 p-3 rounded">
                        <div class="text-xs font-medium text-gray-600">
                            {{ str_replace('App\\Models\\', '', $sourceType) ?: 'Other' }}
                        </div>
                        <div class="text-lg font-bold text-blue-700">{{ number_format($count) }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <!-- Reset Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4 text-red-600">⚠️ Confirm Reset / Delete All Transactions</h2>
            
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-circle text-yellow-400 text-xl"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-bold text-yellow-800">What Will Be Deleted:</h3>
                        <ul class="mt-2 text-sm text-yellow-700 list-disc list-inside space-y-1">
                            <li><strong>Lab Requests</strong> - All payment transactions</li>
                            <li><strong>Appointments</strong> - All payment records</li>
                            <li><strong>Surgery Payments</strong> - All payment transactions</li>
                            <li><strong>Radiology Requests</strong> - All payment records</li>
                            <li><strong>Admissions</strong> - All payment transactions</li>
                            <li><strong>Pharmacy Sales</strong> - All walk-in, prescription, and invoice sales</li>
                            <li><strong>Financial Transactions</strong> - All transaction logs</li>
                            <li><strong>Account Transfers</strong> - All transfer records</li>
                            <li><strong>Revenue Records</strong> - All revenue entries</li>
                        </ul>
                        <p class="mt-3 text-sm font-semibold text-yellow-800">
                            ⚠️ All account balances will be reset to <strong>$0.00</strong>
                        </p>
                    </div>
                </div>
            </div>

            <p class="text-gray-700 mb-6">
                To confirm this action, type <strong class="text-red-600 font-mono">DELETE_ALL_TRANSACTIONS</strong> in the field below.
            </p>

            <form method="POST" action="{{ route('financial-reset.reset') }}" id="resetForm">
                @csrf

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Type "DELETE_ALL_TRANSACTIONS" to confirm: <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="confirmation_text" 
                           id="confirmation_text"
                           value="{{ old('confirmation_text') }}"
                           class="w-full px-4 py-2 border-2 border-gray-300 rounded-md focus:ring-red-500 focus:border-red-500 font-mono"
                           placeholder="DELETE_ALL_TRANSACTIONS"
                           required
                           autocomplete="off">
                    @error('confirmation_text')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex gap-3">
                    <button type="submit" 
                            id="submitBtn"
                            class="px-6 py-3 bg-red-600 text-white rounded hover:bg-red-700 font-bold disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        <i class="fas fa-trash-alt mr-2"></i>Reset / Delete All Transactions (Testing Only)
                    </button>
                    <a href="{{ route('financial-accounts.index') }}" 
                       class="px-6 py-3 bg-gray-300 text-gray-700 rounded hover:bg-gray-400 transition-colors">
                        Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Audit Info -->
        <div class="mt-6 bg-blue-50 border-l-4 border-blue-500 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-blue-700">
                        <strong>Audit Logging:</strong> This action will be logged with your user information (ID: {{ auth()->id() }}, Name: {{ auth()->user()->name }}, Role: {{ auth()->user()->role }}) and timestamp for audit purposes.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const confirmationInput = document.getElementById('confirmation_text');
    const submitBtn = document.getElementById('submitBtn');
    const resetForm = document.getElementById('resetForm');
    const requiredText = 'DELETE_ALL_TRANSACTIONS';

    function validateConfirmation() {
        if (confirmationInput.value.trim() === requiredText) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        } else {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }
    }

    confirmationInput.addEventListener('input', validateConfirmation);
    validateConfirmation(); // Initial check

    resetForm.addEventListener('submit', function(e) {
        if (confirmationInput.value.trim() !== requiredText) {
            e.preventDefault();
            alert('⚠️ Please type "DELETE_ALL_TRANSACTIONS" exactly to confirm.');
            return false;
        }

        // Final confirmation with detailed warning
        const warningMessage = 
            '⚠️ FINAL WARNING: RESET / DELETE ALL TRANSACTIONS (TESTING ONLY)\n\n' +
            'This will PERMANENTLY DELETE:\n' +
            '• All Lab Request payments\n' +
            '• All Appointment payments\n' +
            '• All Surgery payments\n' +
            '• All Radiology Request payments\n' +
            '• All Admission payments\n' +
            '• All Pharmacy Sales (walk-in, prescriptions, invoices)\n' +
            '• All Financial Transaction logs\n' +
            '• All Account Transfer records\n' +
            '• All Revenue records\n\n' +
            'All account balances will be reset to $0.00\n\n' +
            '⚠️ THIS ACTION CANNOT BE UNDONE!\n\n' +
            'Are you absolutely sure you want to proceed?';
        
        if (!confirm(warningMessage)) {
            e.preventDefault();
            return false;
        }

        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Deleting All Transactions...';
    });
});
</script>
@endsection

