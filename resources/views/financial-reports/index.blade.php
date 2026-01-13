@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📊 Financial Reports</h1>
                <p class="text-gray-600 mt-1">Generate comprehensive financial reports and analytics</p>
            </div>
            <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('financial-reports.generate') }}">
                @csrf

                <div class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Start Date -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Start Date *</label>
                            <input type="date" name="start_date" value="{{ old('start_date', now()->startOfMonth()->format('Y-m-d')) }}" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            @error('start_date')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- End Date -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">End Date *</label>
                            <input type="date" name="end_date" value="{{ old('end_date', now()->format('Y-m-d')) }}" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            @error('end_date')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Account Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Account (Optional)</label>
                            <select name="account_id"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Accounts</option>
                                @foreach(\App\Models\FinancialAccount::where('status', 'active')->orderBy('account_name')->get() as $account)
                                <option value="{{ $account->id }}" @selected(old('account_id') == $account->id)>
                                    {{ $account->account_name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Module Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Module (Optional)</label>
                            <select name="module"
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Modules</option>
                                <option value="lab" @selected(old('module') === 'lab')>Lab Requests</option>
                                <option value="surgery" @selected(old('module') === 'surgery')>Surgery</option>
                                <option value="radiology" @selected(old('module') === 'radiology')>Radiology</option>
                                <option value="appointment" @selected(old('module') === 'appointment')>Appointments</option>
                                <option value="admission" @selected(old('module') === 'admission')>Admissions</option>
                                <option value="emergency" @selected(old('module') === 'emergency')>Emergency</option>
                                <option value="pharmacy" @selected(old('module') === 'pharmacy')>Pharmacy</option>
                                <option value="prescription" @selected(old('module') === 'prescription')>Prescriptions</option>
                                <option value="invoice" @selected(old('module') === 'invoice')>Invoices</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-chart-bar mr-2"></i>Generate Report
                    </button>
                    <a href="{{ route('accounting.dashboard') }}" class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                        Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Quick Links -->
        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
            <form action="{{ route('financial-reports.monthly-breakdown-pdf') }}" method="GET" class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition cursor-pointer">
                <input type="hidden" name="year" value="{{ now()->year }}">
                <button type="submit" class="w-full text-left">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-lg">Monthly Breakdown</h3>
                            <p class="text-gray-600 text-sm">Generate monthly report for {{ now()->year }}</p>
                        </div>
                        <i class="fas fa-file-pdf text-3xl text-red-600"></i>
                    </div>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

