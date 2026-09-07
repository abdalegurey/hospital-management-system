@extends('layouts.app')

@section('content')
@php
    $incomeDetailUrl = function (string $accountType, string $accountName, ?int $financialAccountId = null) use ($incomeStatement): string {
        $params = [
            'account_type' => $accountType,
            'account_name' => $accountName,
            'start_date' => $incomeStatement['start_date'],
            'end_date' => $incomeStatement['end_date'],
        ];
        if ($financialAccountId) {
            $params['financial_account_id'] = $financialAccountId;
        }

        return route('accounting.income-statement.details', $params);
    };
@endphp
<style>
    .income-statement-report,
    .income-statement-report div,
    .income-statement-report span,
    .income-statement-report h2,
    .income-statement-report h3 {
        font-size: 21px !important;
    }
</style>
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Navigation Tabs -->
        @include('accounting.income-statement-tabs')
        
        <!-- Unposted Journal Entries Alert -->
        @if($incomeStatement['has_unposted_entries'] ?? false)
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 mb-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-gray-700">
                        <strong>There are unposted Journal Entries prior or included in this period.</strong>
                    </p>
                </div>
            </div>
        </div>
        @endif
        
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📊 Profit and Loss (US)</h1>
                <p class="text-gray-600 mt-1">
                    Period: {{ \Carbon\Carbon::parse($incomeStatement['start_date'])->format('F d, Y') }} 
                    to {{ \Carbon\Carbon::parse($incomeStatement['end_date'])->format('F d, Y') }}
                </p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.income-statement.excel', ['start_date' => $incomeStatement['start_date'], 'end_date' => $incomeStatement['end_date']]) }}"
                   class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-file-excel mr-2"></i>Export Excel
                </a>
                <a href="{{ route('accounting.income-statement.pdf', ['start_date' => $incomeStatement['start_date'], 'end_date' => $incomeStatement['end_date']]) }}"
                   class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700"
                   target="_blank">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                <a href="{{ route('accounting.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <form method="GET" action="{{ route('accounting.income-statement') }}" class="flex items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" value="{{ $incomeStatement['start_date'] }}" 
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" value="{{ $incomeStatement['end_date'] }}" 
                           class="px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-sync mr-2"></i>Update
                </button>
            </form>
        </div>

        <!-- Income Statement -->
        <div class="bg-white rounded-lg shadow overflow-hidden income-statement-report">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-bold text-gray-800">Profit and Loss (US)</h2>
                    <div class="text-sm text-gray-600">
                        {{ \Carbon\Carbon::parse($incomeStatement['start_date'])->format('Y') }} | Balance
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <!-- INCOME SECTION (Collapsible) -->
                <div class="mb-4">
                    <button onclick="toggleSection('income')" class="w-full flex items-center justify-between text-left py-2 hover:bg-gray-50 rounded px-2">
                        <span class="font-semibold text-gray-800">
                            <span id="income-arrow">►</span> Income
                        </span>
                        <span class="text-gray-600"></span>
                    </button>
                    
                    <div id="income-section" class="hidden ml-6 mt-2 space-y-2">
                        @php
                            $paymentStatus = $incomeStatement['revenue']['payment_status'] ?? [];
                        @endphp
                        
                        <a href="{{ $incomeDetailUrl('Revenue', 'Surgeries') }}" class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <div class="flex-1">
                                <span>Surgeries</span>
                                @if(isset($paymentStatus['surgeries']))
                                @php
                                    $surgPaid = $paymentStatus['surgeries']['paid'] ?? 0;
                                    $surgUnpaid = $paymentStatus['surgeries']['unpaid'] ?? 0;
                                    $surgPartial = $paymentStatus['surgeries']['partial'] ?? 0;
                                    $surgTotal = $surgPaid + $surgUnpaid + $surgPartial;
                                @endphp
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Paid: ${{ number_format($surgPaid, 2) }} | 
                                    Unpaid: ${{ number_format($surgUnpaid, 2) }} | 
                                    Partial: ${{ number_format($surgPartial, 2) }}
                                </div>
                                @endif
                            </div>
                            <span class="font-mono">
                                @if(isset($paymentStatus['surgeries']))
                                    ${{ number_format($surgTotal, 2) }}
                                @else
                                    ${{ number_format($incomeStatement['revenue']['breakdown']['surgeries'], 2) }}
                                @endif
                            </span>
                        </a>
                        <a href="{{ $incomeDetailUrl('Revenue', 'Lab Services') }}" class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <div class="flex-1">
                                <span>Lab Services</span>
                                @if(isset($paymentStatus['lab']))
                                @php
                                    $labPaid = $paymentStatus['lab']['paid'] ?? 0;
                                    $labUnpaid = $paymentStatus['lab']['unpaid'] ?? 0;
                                    $labPartial = $paymentStatus['lab']['partial'] ?? 0;
                                    $labTotal = $labPaid + $labUnpaid + $labPartial;
                                @endphp
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Paid: ${{ number_format($labPaid, 2) }} | 
                                    Unpaid: ${{ number_format($labUnpaid, 2) }} | 
                                    Partial: ${{ number_format($labPartial, 2) }}
                                </div>
                                @endif
                            </div>
                            <span class="font-mono">
                                @if(isset($paymentStatus['lab']))
                                    ${{ number_format($labTotal, 2) }}
                                @else
                                    ${{ number_format($incomeStatement['revenue']['breakdown']['lab'], 2) }}
                                @endif
                            </span>
                        </a>
                        <a href="{{ $incomeDetailUrl('Revenue', 'Radiology Services') }}" class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <div class="flex-1">
                                <span>Radiology Services</span>
                                @if(isset($paymentStatus['radiology']))
                                @php
                                    $radPaid = $paymentStatus['radiology']['paid'] ?? 0;
                                    $radUnpaid = $paymentStatus['radiology']['unpaid'] ?? 0;
                                    $radPartial = $paymentStatus['radiology']['partial'] ?? 0;
                                    $radTotal = $radPaid + $radUnpaid + $radPartial;
                                @endphp
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Paid: ${{ number_format($radPaid, 2) }} | 
                                    Unpaid: ${{ number_format($radUnpaid, 2) }} | 
                                    Partial: ${{ number_format($radPartial, 2) }}
                                </div>
                                @endif
                            </div>
                            <span class="font-mono">
                                @if(isset($paymentStatus['radiology']))
                                    ${{ number_format($radTotal, 2) }}
                                @else
                                    ${{ number_format($incomeStatement['revenue']['breakdown']['radiology'], 2) }}
                                @endif
                            </span>
                        </a>
                        <a href="{{ $incomeDetailUrl('Revenue', 'Appointments') }}" class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <div class="flex-1">
                                <span>Appointments</span>
                                @if(isset($paymentStatus['appointments']))
                                @php
                                    $apptPaid = $paymentStatus['appointments']['paid'] ?? 0;
                                    $apptUnpaid = $paymentStatus['appointments']['unpaid'] ?? 0;
                                    $apptPartial = $paymentStatus['appointments']['partial'] ?? 0;
                                    $apptTotal = $apptPaid + $apptUnpaid + $apptPartial;
                                @endphp
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Paid: ${{ number_format($apptPaid, 2) }} | 
                                    Unpaid: ${{ number_format($apptUnpaid, 2) }} | 
                                    Partial: ${{ number_format($apptPartial, 2) }}
                                </div>
                                @endif
                            </div>
                            <span class="font-mono">
                                @if(isset($paymentStatus['appointments']))
                                    ${{ number_format($apptTotal, 2) }}
                                @else
                                    ${{ number_format($incomeStatement['revenue']['breakdown']['appointments'], 2) }}
                                @endif
                            </span>
                        </a>

                        <a href="{{ $incomeDetailUrl('Revenue', 'Appointment Transplant Hair Income') }}" class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <div class="flex-1">
                                <span>Appointment Transplant Hair Income</span>
                                @if(isset($paymentStatus['transplant_appointments']))
                                @php
                                    $txApptPaid = $paymentStatus['transplant_appointments']['paid'] ?? 0;
                                    $txApptUnpaid = $paymentStatus['transplant_appointments']['unpaid'] ?? 0;
                                    $txApptPartial = $paymentStatus['transplant_appointments']['partial'] ?? 0;
                                    $txApptTotal = $txApptPaid + $txApptUnpaid + $txApptPartial;
                                @endphp
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Paid: ${{ number_format($txApptPaid, 2) }} |
                                    Unpaid: ${{ number_format($txApptUnpaid, 2) }} |
                                    Partial: ${{ number_format($txApptPartial, 2) }}
                                </div>
                                @endif
                            </div>
                            <span class="font-mono">
                                @if(isset($paymentStatus['transplant_appointments']))
                                    ${{ number_format($txApptTotal, 2) }}
                                @else
                                    ${{ number_format($incomeStatement['revenue']['breakdown']['transplant_appointments'] ?? 0, 2) }}
                                @endif
                            </span>
                        </a>

                        <a href="{{ $incomeDetailUrl('Revenue', 'Services Transplant Hair Income') }}" class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <div class="flex-1">
                                <span>Services Transplant Hair Income</span>
                                @if(isset($paymentStatus['transplant_services']))
                                @php
                                    $txSvcPaid = $paymentStatus['transplant_services']['paid'] ?? 0;
                                    $txSvcUnpaid = $paymentStatus['transplant_services']['unpaid'] ?? 0;
                                    $txSvcPartial = $paymentStatus['transplant_services']['partial'] ?? 0;
                                    $txSvcTotal = $txSvcPaid + $txSvcUnpaid + $txSvcPartial;
                                @endphp
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Paid: ${{ number_format($txSvcPaid, 2) }} |
                                    Unpaid: ${{ number_format($txSvcUnpaid, 2) }} |
                                    Partial: ${{ number_format($txSvcPartial, 2) }}
                                </div>
                                @endif
                            </div>
                            <span class="font-mono">
                                @if(isset($paymentStatus['transplant_services']))
                                    ${{ number_format($txSvcTotal, 2) }}
                                @else
                                    ${{ number_format($incomeStatement['revenue']['breakdown']['transplant_services'] ?? 0, 2) }}
                                @endif
                            </span>
                        </a>

                        <a href="{{ $incomeDetailUrl('Revenue', 'Admissions') }}" class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <div class="flex-1">
                                <span>Admissions</span>
                                @if(isset($paymentStatus['admissions']))
                                @php
                                    $admPaid = $paymentStatus['admissions']['paid'] ?? 0;
                                    $admUnpaid = $paymentStatus['admissions']['unpaid'] ?? 0;
                                    $admPartial = $paymentStatus['admissions']['partial'] ?? 0;
                                    $admTotal = $admPaid + $admUnpaid + $admPartial;
                                @endphp
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Paid: ${{ number_format($admPaid, 2) }} | 
                                    Unpaid: ${{ number_format($admUnpaid, 2) }} | 
                                    Partial: ${{ number_format($admPartial, 2) }}
                                </div>
                                @endif
                            </div>
                            <span class="font-mono">
                                @if(isset($paymentStatus['admissions']))
                                    ${{ number_format($admTotal, 2) }}
                                @else
                                    ${{ number_format($incomeStatement['revenue']['breakdown']['admissions'], 2) }}
                                @endif
                            </span>
                        </a>
                        <a href="{{ $incomeDetailUrl('Revenue', 'Pharmacy Sales') }}" class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <div class="flex-1">
                                <span>Pharmacy Sales</span>
                                @if(isset($paymentStatus['pharmacy']))
                                @php
                                    $pharmPaid = $paymentStatus['pharmacy']['paid'] ?? 0;
                                    $pharmUnpaid = $paymentStatus['pharmacy']['unpaid'] ?? 0;
                                    $pharmPartial = $paymentStatus['pharmacy']['partial'] ?? 0;
                                    $pharmTotal = $pharmPaid + $pharmUnpaid + $pharmPartial;
                                @endphp
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Paid: ${{ number_format($pharmPaid, 2) }} | 
                                    Unpaid: ${{ number_format($pharmUnpaid, 2) }} | 
                                    Partial: ${{ number_format($pharmPartial, 2) }}
                                </div>
                                @endif
                            </div>
                            <span class="font-mono">
                                @if(isset($paymentStatus['pharmacy']))
                                    ${{ number_format($pharmTotal, 2) }}
                                @else
                                    ${{ number_format($incomeStatement['revenue']['breakdown']['pharmacy'], 2) }}
                                @endif
                            </span>
                        </a>
                        <a href="{{ $incomeDetailUrl('Revenue', 'Emergency Services') }}" class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <div class="flex-1">
                                <span>Emergency Services</span>
                                @if(isset($paymentStatus['emergency']))
                                @php
                                    $emergPaid = $paymentStatus['emergency']['paid'] ?? 0;
                                    $emergUnpaid = $paymentStatus['emergency']['unpaid'] ?? 0;
                                    $emergPartial = $paymentStatus['emergency']['partial'] ?? 0;
                                    $emergTotal = $emergPaid + $emergUnpaid + $emergPartial;
                                @endphp
                                <div class="text-xs text-gray-500 mt-0.5">
                                    Paid: ${{ number_format($emergPaid, 2) }} | 
                                    Unpaid: ${{ number_format($emergUnpaid, 2) }} | 
                                    Partial: ${{ number_format($emergPartial, 2) }}
                                </div>
                                @endif
                            </div>
                            <span class="font-mono">
                                @if(isset($paymentStatus['emergency']))
                                    ${{ number_format($emergTotal, 2) }}
                                @else
                                    ${{ number_format($incomeStatement['revenue']['breakdown']['emergency'] ?? 0, 2) }}
                                @endif
                            </span>
                        </a>
                    </div>
                    
                    <!-- Revenue Summary (Gross, Discounts, Net) -->
                    <div class="mt-3 space-y-1">
                        <div class="flex justify-between text-gray-700 px-2 py-1 rounded">
                            <span>Gross Revenue</span>
                            <span class="font-mono">${{ number_format($incomeStatement['revenue']['gross'] ?? $incomeStatement['revenue']['total'], 2) }}</span>
                        </div>
                        {{-- Sales Discount (Contra-Revenue) --}}
                        @if(($incomeStatement['revenue']['sales_discounts'] ?? 0) > 0)
                            <a href="{{ $incomeDetailUrl('Revenue', 'Sales Discount') }}"
                               class="flex justify-between text-red-700 hover:bg-red-50 px-2 py-1 rounded"
                               title="View Sales Discount details">
                                <span class="hover:underline">Less: Sales Discounts</span>
                                <span class="font-mono">-${{ number_format($incomeStatement['revenue']['sales_discounts'], 2) }}</span>
                            </a>
                        @endif
                        <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded">
                            <span>Net Revenue</span>
                            <span class="font-mono">${{ number_format($incomeStatement['revenue']['net'] ?? $incomeStatement['revenue']['total'], 2) }}</span>
                        </div>
                    </div>

                    <!-- Income Total -->
                    <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mt-2">
                        <span>Income</span>
                        <span class="font-mono">${{ number_format($incomeStatement['revenue']['total'], 2) }}</span>
                    </div>
                    
                    <!-- Cost of Sales -->
                    <a href="{{ $incomeDetailUrl('Cost of Sales', 'Cost of Goods Sold') }}"
                       class="flex justify-between text-blue-600 hover:text-blue-800 hover:bg-blue-50 px-2 py-1 rounded mt-2 transition-colors"
                       title="View Cost of Sales details">
                        <span class="hover:underline">Cost of Sales</span>
                        <span class="font-mono">${{ number_format($incomeStatement['cost_of_sales'], 2) }}</span>
                    </a>
                    
                    <!-- Gross Profit -->
                    <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mt-2">
                        <span>Gross Profit</span>
                        <span class="font-mono">${{ number_format($incomeStatement['gross_profit'], 2) }}</span>
                    </div>
                </div>
                
                <!-- EXPENSE SECTION (Collapsible) -->
                <div class="mb-4">
                    <button onclick="toggleSection('expense')" class="w-full flex items-center justify-between text-left py-2 hover:bg-gray-50 rounded px-2">
                        <span class="font-semibold text-gray-800">
                            <span id="expense-arrow">▼</span> Expense
                        </span>
                        <span class="text-gray-600"></span>
                    </button>
                    
                    <div id="expense-section" class="ml-6 mt-2 space-y-2">
                        <div>
                            <a href="{{ $incomeDetailUrl('Expense', 'General Expenses') }}"
                               class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                                <span class="font-semibold">General Expenses</span>
                                <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['breakdown']['expenses'], 2) }}</span>
                            </a>
                            @if(isset($incomeStatement['operating_expenses']['breakdown']['expense_details']) && count($incomeStatement['operating_expenses']['breakdown']['expense_details']) > 0)
                            <div class="ml-4 mt-1 space-y-1">
                                @foreach($incomeStatement['operating_expenses']['breakdown']['expense_details'] as $expense)
                                @php
                                    $expenseModalName = $expense['account_name'] ?? $expense['expense_type'] ?? ($expense['description'] ?? 'General Expenses');
                                @endphp
                                <a href="{{ $incomeDetailUrl('Expense', $expenseModalName, $expense['financial_account_id'] ?? null) }}"
                                   class="flex justify-between text-sm text-gray-600 px-2 py-0.5 hover:bg-gray-50 rounded">
                                    <span class="truncate cursor-pointer hover:underline text-blue-600 font-semibold expense-line-label" title="{{ $expense['description'] }}">
                                        @if(!empty($expense['account_name']))
                                            {{ $expense['account_name'] }}@if(($expense['line_count'] ?? 1) > 1)<span class="text-gray-400 text-xs font-normal"> · {{ $expense['line_count'] }} entries</span>@elseif(!empty($expense['expense_type']) && $expense['expense_type'] !== $expense['account_name'])<span class="text-gray-400 text-xs font-normal"> · {{ $expense['expense_type'] }}</span>@endif
                                        @elseif(isset($expense['expense_type']) && $expense['expense_type'])
                                            {{ $expense['expense_type'] }}@if(($expense['line_count'] ?? 1) > 1)<span class="text-gray-400 text-xs font-normal"> · {{ $expense['line_count'] }} entries</span>@elseif($expense['description'] && $expense['description'] !== $expense['expense_type']): {{ Str::limit($expense['description'], 30) }}@endif
                                        @else
                                            {{ Str::limit($expense['description'], 40) }}
                                        @endif
                                    </span>
                                    <span class="font-mono text-xs">-${{ number_format($expense['amount'], 2) }}</span>
                                </a>
                                @endforeach
                            </div>
                            @endif
                        </div>
                        @if($incomeStatement['operating_expenses']['breakdown']['salaries'] > 0)
                        <a href="{{ $incomeDetailUrl('Expense', 'Salaries') }}"
                           class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <span>Salaries & Wages</span>
                            <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['breakdown']['salaries'], 2) }}</span>
                        </a>
                        @endif
                        @if($incomeStatement['operating_expenses']['breakdown']['inventory_adjustment_loss'] > 0)
                        <a href="{{ $incomeDetailUrl('Expense', 'Inventory Adjustment Loss') }}"
                           class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <span>Inventory Adjustment Loss</span>
                            <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['breakdown']['inventory_adjustment_loss'], 2) }}</span>
                        </a>
                        @endif
                        @if($incomeStatement['operating_expenses']['depreciation'] > 0)
                        <a href="{{ $incomeDetailUrl('Expense', 'Depreciation') }}"
                           class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                            <span>Depreciation</span>
                            <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['depreciation'], 2) }}</span>
                        </a>
                        @endif
                        @if($incomeStatement['operating_expenses']['breakdown']['other'] > 0)
                        <div>
                            <a href="{{ $incomeDetailUrl('Expense', 'Other Expenses') }}"
                               class="flex justify-between text-gray-700 hover:bg-gray-50 px-2 py-1 rounded">
                                <span class="font-semibold">Other Expenses</span>
                                <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['breakdown']['other'], 2) }}</span>
                            </a>
                            @if(isset($incomeStatement['operating_expenses']['breakdown']['other_expense_details']) && count($incomeStatement['operating_expenses']['breakdown']['other_expense_details']) > 0)
                            <div class="ml-4 mt-1 space-y-1">
                                @foreach($incomeStatement['operating_expenses']['breakdown']['other_expense_details'] as $expense)
                                @php
                                    $expenseModalName = $expense['account_name'] ?? $expense['expense_type'] ?? ($expense['description'] ?? 'Other Expense');
                                @endphp
                                <a href="{{ $incomeDetailUrl('Expense', $expenseModalName, $expense['financial_account_id'] ?? null) }}"
                                   class="flex justify-between text-sm text-gray-600 px-2 py-0.5 hover:bg-gray-50 rounded">
                                    <span class="truncate cursor-pointer hover:underline expense-line-label" title="{{ $expense['description'] ?? '' }}">
                                        @if(!empty($expense['account_name']) || !empty($expense['expense_type']))
                                            <span class="font-semibold text-blue-600">{{ $expense['account_name'] ?? $expense['expense_type'] }}</span>
                                            @if(($expense['line_count'] ?? 1) > 1)
                                                <span class="text-gray-400 text-xs"> · {{ $expense['line_count'] }} entries</span>
                                            @elseif(!empty($expense['reference']))
                                                <span class="text-gray-400 text-xs"> · {{ $expense['reference'] }}</span>
                                            @endif
                                        @else
                                            {{ Str::limit($expense['description'], 40) }}
                                        @endif
                                    </span>
                                    <span class="font-mono text-xs">-${{ number_format($expense['amount'], 2) }}</span>
                                </a>
                                @endforeach
                            </div>
                            @endif
                        </div>
                        @endif
                    </div>
                    
                    <!-- Total Expense -->
                    <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mt-2">
                        <span>Total Expense</span>
                        <span class="font-mono">-${{ number_format($incomeStatement['operating_expenses']['total'], 2) }}</span>
                    </div>
                </div>
                
                <!-- NET OPERATING INCOME -->
                <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mb-4 {{ ($incomeStatement['net_operating_income'] ?? $incomeStatement['net_income']) < 0 ? 'text-red-600' : '' }}">
                    <span>Net Operating Income</span>
                    <span class="font-mono">${{ number_format($incomeStatement['net_operating_income'] ?? $incomeStatement['net_income'], 2) }}</span>
                </div>
                
                <!-- OTHER INCOME/EXPENSE -->
                <div class="mb-4">
                    <div class="flex justify-between text-gray-700 px-2 py-1">
                        <span>Other Income</span>
                        <span class="font-mono">${{ number_format($incomeStatement['other_income'] ?? 0, 2) }}</span>
                    </div>
                    @if(($incomeStatement['inventory_adjustment_gain'] ?? 0) > 0)
                    <a href="{{ $incomeDetailUrl('Other Income', 'Increase Adjustment') }}"
                       class="flex justify-between text-sm text-gray-600 hover:bg-gray-50 px-6 py-1 rounded">
                        <span>Increase Adjustment</span>
                        <span class="font-mono">${{ number_format($incomeStatement['inventory_adjustment_gain'], 2) }}</span>
                    </a>
                    @endif
                    <div class="flex justify-between text-gray-700 px-2 py-1">
                        <span>Other Expense</span>
                        <span class="font-mono">-${{ number_format($incomeStatement['other_expense'] ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded mt-2">
                        <span>Net Other Income</span>
                        <span class="font-mono">${{ number_format($incomeStatement['net_other_income'] ?? 0, 2) }}</span>
                    </div>
                </div>
                
                <!-- NET INCOME -->
                <div class="flex justify-between font-bold bg-gray-100 px-4 py-2 rounded {{ $incomeStatement['net_income'] < 0 ? 'text-red-600' : '' }}">
                    <span>Net Income</span>
                    <span class="font-mono">${{ number_format($incomeStatement['net_income'], 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Account Details -->
<div id="accountDetailsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full" style="z-index: 9999;">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Account Details</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="accountDetailsDateFilter" class="mb-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
            <form id="accountDetailsFilterForm" class="flex flex-wrap items-end gap-3" onsubmit="applyAccountDetailsDateFilter(event)">
                <div>
                    <label for="modalStartDate" class="block text-xs font-medium text-gray-600 mb-1">Start Date</label>
                    <input type="date" id="modalStartDate" name="start_date"
                           class="px-3 py-2 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label for="modalEndDate" class="block text-xs font-medium text-gray-600 mb-1">End Date</label>
                    <input type="date" id="modalEndDate" name="end_date"
                           class="px-3 py-2 border border-gray-300 rounded-md text-sm">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-sm rounded hover:bg-blue-700">
                    <i class="fas fa-search mr-1"></i>Search
                </button>
                <button type="button" onclick="resetAccountDetailsDateFilter()"
                        class="px-4 py-2 bg-gray-200 text-gray-700 text-sm rounded hover:bg-gray-300">
                    Reset
                </button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50" id="tableHeader">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                    </tr>
                </thead>
                <tbody id="transactionsTableBody" class="bg-white divide-y divide-gray-200">
                    <!-- Transactions will be loaded here -->
                </tbody>
                <tfoot class="bg-gray-50" id="tableFooter">
                    <tr>
                        <td colspan="3" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="totalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="totalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-4 flex justify-end">
            <button onclick="closeModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>

<script>
function toggleSection(section) {
    const sectionDiv = document.getElementById(section + '-section');
    const arrow = document.getElementById(section + '-arrow');
    
    if (sectionDiv.classList.contains('hidden')) {
        sectionDiv.classList.remove('hidden');
        arrow.textContent = '▼';
    } else {
        sectionDiv.classList.add('hidden');
        arrow.textContent = '►';
    }
}

let accountDetailsContext = {
    accountType: null,
    accountName: null,
    defaultStartDate: null,
    defaultEndDate: null,
};

function showExpenseLineDetail(expense, startDate, endDate) {
    if (!expense) {
        return;
    }
    if (expense.journal_entry_id && !expense.account_name && !expense.expense_type && typeof window.showJournalEntryDetails === 'function') {
        window.showJournalEntryDetails(parseInt(expense.journal_entry_id, 10));
        return;
    }
    const accountName = expense.account_name || expense.expense_type || 'General Expenses';
    showAccountDetails('Expense', accountName, startDate, endDate, expense.financial_account_id || null);
}

function showAccountDetails(accountType, accountName, startDate, endDate, financialAccountId) {
    const params = new URLSearchParams({
        account_type: accountType,
        account_name: accountName,
        start_date: startDate || '',
        end_date: endDate || '',
    });
    if (financialAccountId) {
        params.set('financial_account_id', String(financialAccountId));
    }
    window.location.href = '{{ route("accounting.income-statement.details") }}?' + params.toString();
}

function applyAccountDetailsDateFilter(event) {
    if (event) {
        event.preventDefault();
    }
    const startDate = document.getElementById('modalStartDate').value;
    const endDate = document.getElementById('modalEndDate').value;
    if (!startDate || !endDate) {
        alert('Please select both start and end dates.');
        return;
    }
    if (startDate > endDate) {
        alert('Start date cannot be after end date.');
        return;
    }
    fetchAccountDetails(startDate, endDate);
}

function resetAccountDetailsDateFilter() {
    if (!accountDetailsContext.defaultStartDate || !accountDetailsContext.defaultEndDate) {
        return;
    }
    document.getElementById('modalStartDate').value = accountDetailsContext.defaultStartDate;
    document.getElementById('modalEndDate').value = accountDetailsContext.defaultEndDate;
    fetchAccountDetails(accountDetailsContext.defaultStartDate, accountDetailsContext.defaultEndDate);
}

function fetchAccountDetails(startDate, endDate) {
    const accountType = accountDetailsContext.accountType;
    const accountName = accountDetailsContext.accountName;
    const tbody = document.getElementById('transactionsTableBody');

    resetAccountDetailsTable();
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4">Loading...</td></tr>';

    fetch('{{ route("accounting.account-details.api") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            account_type: accountType,
            account_name: accountName,
            start_date: startDate,
            end_date: endDate
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('HTTP error! status: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Account details response:', data); // Debug log
        
        if (data.success) {
            tbody.innerHTML = '';
            let totalDebitAmount = 0;
            let totalCreditAmount = 0;
            
            // Check if this is a Revenue breakdown (new format)
            if (data.breakdown && data.breakdown.total_revenue !== undefined) {
                // Display Paid/Unpaid breakdown for Revenue accounts
                const breakdown = data.breakdown;
                
                // Update table header for Revenue breakdown with Paid/Unpaid/Partial
                const tableHeader = document.getElementById('tableHeader');
                if (tableHeader) {
                    tableHeader.innerHTML = `
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Service Code</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Discount</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Paid</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Unpaid</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Partial</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                        </tr>
                    `;
                }
                
                // Summary row
                const summaryRow = document.createElement('tr');
                summaryRow.className = 'bg-blue-50 font-semibold border-b-2 border-blue-300';
                summaryRow.innerHTML = `
                    <td colspan="3" class="px-6 py-3 text-sm text-blue-800 font-bold">${accountName} Revenue Breakdown (Accrual Basis):</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-red-600 font-bold">$${parseFloat(breakdown.total_debit || 0).toFixed(2)}</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-green-600 font-bold">$${parseFloat(breakdown.total_credit || 0).toFixed(2)}</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-blue-800 font-bold">$${parseFloat(breakdown.total_revenue || 0).toFixed(2)}</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-purple-600 font-bold">$${parseFloat(breakdown.total_discount || 0).toFixed(2)}</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-green-600 font-bold">$${parseFloat(breakdown.total_paid || 0).toFixed(2)}</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-red-600 font-bold">$${parseFloat(breakdown.total_unpaid || 0).toFixed(2)}</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-orange-600 font-bold">$${parseFloat(breakdown.total_partial || 0).toFixed(2)}</td>
                    <td class="px-6 py-3 text-sm text-right font-mono text-gray-700 font-bold">$${parseFloat(breakdown.total_balance || 0).toFixed(2)}</td>
                `;
                tbody.appendChild(summaryRow);
                
                // Details rows
                if (breakdown.details && breakdown.details.length > 0) {
                    breakdown.details.forEach(detail => {
                        const row = document.createElement('tr');
                        row.className = 'hover:bg-gray-50 border-b border-gray-200';
                        
                        // Determine payment status badge
                        let statusBadge = '';
                        if (detail.payment_status === 'Paid') {
                            statusBadge = '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Paid</span>';
                        } else if (detail.payment_status === 'Partial') {
                            statusBadge = '<span class="px-2 py-1 text-xs rounded-full bg-orange-100 text-orange-800">Partial</span>';
                        } else {
                            statusBadge = '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Unpaid</span>';
                        }
                        
                        row.innerHTML = `
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-gray-900">${detail.date || 'N/A'}</td>
                            <td class="px-6 py-3 text-sm text-gray-900">
                                ${detail.patient_name || 'N/A'}
                                <div class="mt-1">${statusBadge}</div>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-500">${detail.service_code || 'N/A'}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono text-red-600">$${parseFloat(detail.debit || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono text-green-600">$${parseFloat(detail.credit || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono">$${parseFloat(detail.total || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono text-purple-600">$${parseFloat(detail.discount || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono text-green-600">$${parseFloat(detail.paid || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono text-red-600">$${parseFloat(detail.unpaid || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono text-orange-600">$${parseFloat(detail.partial || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-sm text-right font-mono text-gray-700">$${parseFloat(detail.balance || 0).toFixed(2)}</td>
                        `;
                        tbody.appendChild(row);
                    });
                } else {
                    const noDataRow = document.createElement('tr');
                    noDataRow.innerHTML = '<td colspan="11" class="px-6 py-4 text-center text-sm text-gray-500">No records found</td>';
                    tbody.appendChild(noDataRow);
                }
                
                // Update totals - for Revenue breakdown, show footer with 7 columns
                const footer = document.getElementById('tableFooter');
                if (footer) {
                    footer.innerHTML = `
                        <tr>
                            <td colspan="3" class="px-6 py-3 text-right font-bold">Totals:</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-red-600">$${parseFloat(breakdown.total_debit || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-green-600">$${parseFloat(breakdown.total_credit || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono">$${parseFloat(breakdown.total_revenue || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-purple-600">$${parseFloat(breakdown.total_discount || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-green-600">$${parseFloat(breakdown.total_paid || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-red-600">$${parseFloat(breakdown.total_unpaid || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-orange-600">$${parseFloat(breakdown.total_partial || 0).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold font-mono text-gray-700">$${parseFloat(breakdown.total_balance || 0).toFixed(2)}</td>
                        </tr>
                    `;
                }
                // Note: Don't fall back to totalDebit/totalCredit as they no longer exist after innerHTML replacement
            } else if (data.transactions && data.transactions.length > 0) {
                // Standard transaction format - ensure header is correct (5 columns)
                const tableHeader = document.getElementById('tableHeader');
                if (tableHeader) {
                    tableHeader.innerHTML = `
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                        </tr>
                    `;
                }
                
                // Show transactions
                data.transactions.forEach(transaction => {
                    if (transaction) {
                        totalDebitAmount += parseFloat(transaction.debit || 0);
                        totalCreditAmount += parseFloat(transaction.credit || 0);
                        
                        const row = document.createElement('tr');
                        row.className = 'hover:bg-gray-50';
                        
                        // Make reference clickable based on type
                        let referenceCell = transaction.reference || 'N/A';
                        const reference = String(transaction.reference || '');
                        
                        // Journal Entry links
                        if (transaction.journal_entry_id && reference) {
                            const jePattern = /^JE\/\d{4}\/\d{2}\/\d+$/;
                            if (jePattern.test(reference) || reference.includes('Journal:')) {
                                referenceCell = `<a href="#" 
                                    data-journal-entry-id="${transaction.journal_entry_id}" 
                                    class="text-blue-600 hover:text-blue-800 underline cursor-pointer"
                                    onclick="event.preventDefault(); if(typeof window.showJournalEntryDetails === 'function') { window.showJournalEntryDetails(${transaction.journal_entry_id}); } return false;">
                                    ${reference}
                                </a>`;
                            }
                        }
                        // Pharmacy Sale links (SALE-123)
                        else if (reference && reference.startsWith('SALE-')) {
                            const saleId = transaction.sale_id || reference.replace('SALE-', '');
                            if (saleId && saleId !== 'N/A') {
                                const saleUrl = `/inventory/sales/${saleId}`;
                                referenceCell = `<a href="${saleUrl}" 
                                    target="_blank"
                                    class="text-blue-600 hover:text-blue-800 underline cursor-pointer"
                                    title="View Sale Details">
                                    ${reference}
                                </a>`;
                            }
                        }
                        // Pharmacy Return links (RET-123)
                        else if (reference && reference.startsWith('RET-')) {
                            const debit = parseFloat(transaction.debit || 0).toFixed(2);
                            const credit = parseFloat(transaction.credit || 0).toFixed(2);
                            const description = (transaction.description || 'Pharmacy Return').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                            const date = transaction.date || 'N/A';
                            referenceCell = `<a href="#"
                                class="text-blue-600 hover:text-blue-800 underline cursor-pointer"
                                onclick="event.preventDefault(); showTransactionDetails('${reference.replace(/'/g, "\\'").replace(/"/g, '&quot;')}', '${description}', '${date}', ${debit}, ${credit}, ''); return false;"
                                title="Click to view return details">
                                ${reference}
                            </a>`;
                        }
                        // Other discount/revenue references (open details modal)
                        else if (reference && (
                            reference.startsWith('DISC-APPOINTMENT-') ||
                            reference.startsWith('REV-LABREQUEST-') ||
                            reference.startsWith('REV-RADIOLOGYREQUEST-') ||
                            reference.startsWith('REV-SURGERY-') ||
                            reference.startsWith('REV-ADMISSION-') ||
                            reference.startsWith('DISC-EMERGENCYBILLING-') ||
                            reference.startsWith('LEDGER-')
                        )) {
                            const debit = parseFloat(transaction.debit || 0).toFixed(2);
                            const credit = parseFloat(transaction.credit || 0).toFixed(2);
                            const description = (transaction.description || 'Transaction').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                            const date = transaction.date || 'N/A';
                            referenceCell = `<a href="#"
                                class="text-blue-600 hover:text-blue-800 underline cursor-pointer"
                                onclick="event.preventDefault(); showTransactionDetails('${reference.replace(/'/g, "\\'").replace(/"/g, '&quot;')}', '${description}', '${date}', ${debit}, ${credit}, ''); return false;"
                                title="Click to view details">
                                ${reference}
                            </a>`;
                        }
                        // Expense links (EXP-123 or EXP-2026-000001)
                        else if (reference && reference.startsWith('EXP-')) {
                            const expenseId = transaction.expense_id || transaction.source_id || null;
                            if (expenseId) {
                                const debit = parseFloat(transaction.debit || 0).toFixed(2);
                                const credit = parseFloat(transaction.credit || 0).toFixed(2);
                                const description = (transaction.description || 'Expense').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                                const date = transaction.date || 'N/A';
                                const expenseUrl = '/finance/expenses/' + expenseId;
                                // Create clickable link that shows details in a modal
                                referenceCell = `<a href="#" 
                                    class="text-blue-600 hover:text-blue-800 underline cursor-pointer"
                                    onclick="event.preventDefault(); showTransactionDetails('${reference.replace(/'/g, "\\'").replace(/"/g, '&quot;')}', '${description}', '${date}', ${debit}, ${credit}, '${expenseUrl}'); return false;"
                                    title="Click to view expense details">
                                    ${reference}
                                </a>`;
                            }
                        }
                        // Inventory Adjustment links (INV-ADJ-123)
                        else if (reference && reference.startsWith('INV-ADJ-')) {
                            const adjId = transaction.source_id || reference.replace('INV-ADJ-', '');
                            if (adjId && adjId !== 'N/A') {
                                const debit = parseFloat(transaction.debit || 0).toFixed(2);
                                const credit = parseFloat(transaction.credit || 0).toFixed(2);
                                const description = (transaction.description || 'Inventory Adjustment').replace(/'/g, "\\'");
                                const date = transaction.date || 'N/A';
                                const adjustmentUrl = '{{ route("pharmacist.inventory.adjustment") }}';
                                // Create clickable link that shows details in a modal
                                referenceCell = `<a href="#" 
                                    class="text-blue-600 hover:text-blue-800 underline cursor-pointer"
                                    onclick="event.preventDefault(); showTransactionDetails('${reference.replace(/'/g, "\\'")}', '${description}', '${date}', ${debit}, ${credit}, '${adjustmentUrl}'); return false;"
                                    title="Click to view details">
                                    ${reference}
                                </a>`;
                            }
                        }
                        
                        row.innerHTML = `
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${transaction.date || 'N/A'}</td>
                            <td class="px-6 py-4 text-sm text-gray-900">${transaction.description || 'N/A'}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">${referenceCell}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono ${transaction.debit > 0 ? 'text-red-600' : ''}">${transaction.journal_entry_id && transaction.debit > 0 ? createJournalEntryLink(transaction.debit, transaction.journal_entry_id, 'text-red-600 hover:text-red-800', '#dc2626') : (transaction.debit > 0 ? '$' + parseFloat(transaction.debit).toFixed(2) : '-')}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono ${transaction.credit > 0 ? 'text-green-600' : ''}">${transaction.journal_entry_id && transaction.credit > 0 ? createJournalEntryLink(transaction.credit, transaction.journal_entry_id, 'text-green-600 hover:text-green-800', '#16a34a') : (transaction.credit > 0 ? '$' + parseFloat(transaction.credit).toFixed(2) : '-')}</td>
                        `;
                        tbody.appendChild(row);
                    }
                });
                
                // Ensure footer has correct 5-column structure for transactions
                const footer = document.getElementById('tableFooter');
                if (footer && !document.getElementById('totalDebit')) {
                    // Footer was replaced by previous revenue breakdown, restore it
                    footer.innerHTML = `
                        <tr>
                            <td colspan="3" class="px-6 py-3 text-right font-bold">Total:</td>
                            <td id="totalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                            <td id="totalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        </tr>
                    `;
                }
                
                // Get fresh references to footer elements
                const footerDebit = document.getElementById('totalDebit');
                const footerCredit = document.getElementById('totalCredit');
                
                if (footerDebit) footerDebit.textContent = '$' + totalDebitAmount.toFixed(2);
                if (footerCredit) footerCredit.textContent = '$' + totalCreditAmount.toFixed(2);
            } else {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-gray-500">No transactions found</td></tr>';
                
                // Ensure footer has correct structure even for empty results
                const footer = document.getElementById('tableFooter');
                if (footer && !document.getElementById('totalDebit')) {
                    footer.innerHTML = `
                        <tr>
                            <td colspan="3" class="px-6 py-3 text-right font-bold">Total:</td>
                            <td id="totalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                            <td id="totalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        </tr>
                    `;
                }
            }
        } else {
            const errorMsg = data.message || 'Error loading transactions';
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-red-500">' + errorMsg + '</td></tr>';
            console.error('Error response:', data);
        }
    })
    .catch(error => {
        console.error('Error loading account details:', error);
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-red-500">Error loading transactions: ' + error.message + '</td></tr>';
    });
}

function closeModal() {
    document.getElementById('accountDetailsModal').classList.add('hidden');
    resetAccountDetailsTable();
}

function resetAccountDetailsTable() {
    const tableHeader = document.getElementById('tableHeader');
    if (tableHeader) {
        tableHeader.innerHTML = `
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
            </tr>
        `;
    }

    const footer = document.getElementById('tableFooter');
    if (footer) {
        footer.innerHTML = `
            <tr>
                <td colspan="3" class="px-6 py-3 text-right font-bold">Total:</td>
                <td id="totalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                <td id="totalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
            </tr>
        `;
    }
}

// Function to show transaction details (for inventory adjustments, sales, etc.)
function showTransactionDetails(reference, description, date, debit, credit, url) {
    // Create or get the details modal
    let detailsModal = document.getElementById('transactionDetailsModal');
    if (!detailsModal) {
        // Create the modal if it doesn't exist
        detailsModal = document.createElement('div');
        detailsModal.id = 'transactionDetailsModal';
        detailsModal.className = 'hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50';
        detailsModal.innerHTML = `
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-gray-900">Transaction Details</h3>
                        <button onclick="closeTransactionDetailsModal()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="mt-2 px-4 py-3 bg-gray-50 rounded-lg">
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-700">Reference:</span>
                                <span class="text-sm text-gray-900" id="transactionDetailsReference"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-700">Description:</span>
                                <span class="text-sm text-gray-900 text-right" id="transactionDetailsDescription"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-700">Date:</span>
                                <span class="text-sm text-gray-900" id="transactionDetailsDate"></span>
                            </div>
                            <div class="flex justify-between border-t pt-2 mt-2">
                                <span class="text-sm font-bold text-gray-700">Debit:</span>
                                <span class="text-sm font-bold font-mono text-red-600" id="transactionDetailsDebit"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-bold text-gray-700">Credit:</span>
                                <span class="text-sm font-bold font-mono text-green-600" id="transactionDetailsCredit"></span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end gap-2">
                        <button onclick="closeTransactionDetailsModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                            Close
                        </button>
                        <a href="#" id="transactionDetailsLink" target="_blank" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 hidden">
                            View Details
                        </a>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(detailsModal);
    }
    
    // Populate the modal with transaction details
    document.getElementById('transactionDetailsReference').textContent = reference;
    document.getElementById('transactionDetailsDescription').textContent = description;
    document.getElementById('transactionDetailsDate').textContent = date;
    document.getElementById('transactionDetailsDebit').textContent = '$' + parseFloat(debit).toFixed(2);
    document.getElementById('transactionDetailsCredit').textContent = '$' + parseFloat(credit).toFixed(2);
    
    // Show/hide and set the link if URL is provided
    const linkElement = document.getElementById('transactionDetailsLink');
    if (url) {
        linkElement.href = url;
        linkElement.classList.remove('hidden');
    } else {
        linkElement.classList.add('hidden');
    }
    
    // Show the modal
    detailsModal.classList.remove('hidden');
}

function closeTransactionDetailsModal() {
    const modal = document.getElementById('transactionDetailsModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

// Journal Entry Details Functions (similar to Balance Sheet)
function showJournalEntryDetails(journalEntryId) {
    const modal = document.getElementById('journalEntryDetailsModal');
    const content = document.getElementById('journalEntryDetailsContent');
    
    if (!modal || !content) {
        console.error('Journal entry modal elements not found');
        return;
    }
    
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    content.innerHTML = '<div class="text-center py-8"><p class="text-gray-500">Loading journal entry details...</p></div>';
    
    // Fetch journal entry data
    fetch(`{{ url('/accounting/journal-entries') }}/${journalEntryId}/json`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.journal_entry) {
            const entry = data.journal_entry;
            
            // Render the journal entry in the same format as the show page
            let itemsHtml = '';
            entry.items.forEach(item => {
                const debitBadge = item.debit > 0 
                    ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-sm font-semibold bg-blue-100 text-blue-800">
                         <i class="fas fa-arrow-up mr-1"></i>$${parseFloat(item.debit).toFixed(2)}
                       </span>`
                    : '<span class="text-gray-400">$0.00</span>';
                
                const creditBadge = item.credit > 0
                    ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-sm font-semibold bg-red-100 text-red-800">
                         <i class="fas fa-arrow-down mr-1"></i>$${parseFloat(item.credit).toFixed(2)}
                       </span>`
                    : '<span class="text-gray-400">$0.00</span>';
                
                itemsHtml += `
                    <tr class="hover:bg-blue-50 transition-colors duration-150">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <span class="font-semibold text-gray-900">${item.account_name}</span>
                                ${item.account_code ? `<span class="ml-2 text-xs text-gray-500">(${item.account_code})</span>` : ''}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-600">${item.partner || '—'}</td>
                        <td class="px-6 py-4 text-gray-600">${item.label || '—'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">${debitBadge}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">${creditBadge}</td>
                    </tr>
                `;
            });
            
            const balanceStatus = entry.is_balanced
                ? '<span class="text-xs text-green-600 font-semibold"><i class="fas fa-check-circle mr-1"></i>Entry is balanced</span>'
                : '<span class="text-xs text-red-600 font-semibold"><i class="fas fa-exclamation-triangle mr-1"></i>Entry is not balanced!</span>';
            
            content.innerHTML = `
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold">${entry.entry_number}</h1>
                        <p class="text-gray-600 mt-1">
                            ${entry.status === 'posted' ? 'Posted' : 'Draft'} - ${entry.accounting_date}
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ url('/accounting/journal-entries') }}/${journalEntryId}" target="_blank" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-external-link-alt mr-2"></i>Open in New Tab
                        </a>
                        <button type="button" onclick="window.closeJournalEntryDetailsModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                            <i class="fas fa-times mr-2"></i>Close
                        </button>
                    </div>
                </div>
                
                <!-- Entry Details -->
                <div class="bg-white rounded-lg shadow-lg p-6 mb-6 border-l-4 border-blue-500">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Reference</p>
                            <p class="text-lg font-bold text-gray-900">${entry.reference || '—'}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Journal Type</p>
                            <p class="text-lg font-semibold text-gray-900">${entry.journal_type}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Status</p>
                            ${entry.status === 'posted' 
                                ? '<span class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1"></i>Posted</span>'
                                : '<span class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full bg-yellow-100 text-yellow-800"><i class="fas fa-clock mr-1"></i>Draft</span>'
                            }
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Accounting Date</p>
                            <p class="text-base font-semibold text-gray-900">
                                <i class="fas fa-calendar mr-2 text-gray-400"></i>${entry.accounting_date}
                            </p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Created By</p>
                            <p class="text-base font-semibold text-gray-900">
                                <i class="fas fa-user mr-2 text-gray-400"></i>${entry.created_by}
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Journal Items -->
                <div class="bg-white rounded-lg shadow-lg p-6 border-l-4 border-purple-500">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-2xl font-bold text-gray-800">
                            <i class="fas fa-list-alt mr-2 text-purple-600"></i>Journal Items
                        </h2>
                        <div class="text-sm text-gray-600">
                            <span class="font-semibold">${entry.items.length}</span> items
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Account</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Partner</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Label</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Debit</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Credit</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                ${itemsHtml}
                            </tbody>
                            <tfoot class="bg-gradient-to-r from-gray-100 to-gray-200 border-t-2 border-gray-300">
                                <tr>
                                    <td colspan="3" class="px-6 py-4 text-right font-bold text-gray-800">Total:</td>
                                    <td class="px-6 py-4 text-right">
                                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-base font-bold bg-blue-200 text-blue-900">
                                            $${parseFloat(entry.total_debit).toFixed(2)}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-base font-bold bg-red-200 text-red-900">
                                            $${parseFloat(entry.total_credit).toFixed(2)}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="5" class="px-6 py-2 text-center">
                                        ${balanceStatus}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            `;
        } else {
            content.innerHTML = '<div class="text-center py-8 text-red-500"><p>Error loading journal entry details</p></div>';
        }
    })
    .catch(error => {
        console.error('Error loading journal entry:', error);
        content.innerHTML = '<div class="text-center py-8 text-red-500"><p>Error loading journal entry details: ' + error.message + '</p></div>';
    });
}

function closeJournalEntryDetailsModal() {
    const modal = document.getElementById('journalEntryDetailsModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
        // Clear iframe content
        const content = document.getElementById('journalEntryDetailsContent');
        if (content) {
            content.innerHTML = '<div class="text-center py-8"><p class="text-gray-500">Loading journal entry details...</p></div>';
        }
    }
}

function createJournalEntryLink(amount, journalEntryId, colorClass, colorStyle) {
    if (!journalEntryId) {
        return '$' + parseFloat(amount).toFixed(2);
    }
    
    const link = document.createElement('a');
    link.href = '#';
    link.className = colorClass + ' underline cursor-pointer';
    link.style.color = colorStyle;
    link.setAttribute('data-journal-entry-id', journalEntryId);
    link.textContent = '$' + parseFloat(amount).toFixed(2);
    link.onclick = function(e) {
        e.preventDefault();
        e.stopPropagation();
        if (typeof window.showJournalEntryDetails === 'function') {
            window.showJournalEntryDetails(parseInt(journalEntryId, 10));
        }
        return false;
    };
    
    return link.outerHTML;
}

// Make functions globally accessible
window.showJournalEntryDetails = showJournalEntryDetails;
window.closeJournalEntryDetailsModal = closeJournalEntryDetailsModal;
window.createJournalEntryLink = createJournalEntryLink;
window.showAccountDetails = showAccountDetails;
window.showExpenseLineDetail = showExpenseLineDetail;

// Click expense name/amount on Income Statement → navigate to detail page (links handle this directly)
document.addEventListener('click', function(e) {
    const link = e.target.closest('[data-journal-entry-id]');
    if (link) {
        e.preventDefault();
        e.stopPropagation();
        const journalEntryId = link.getAttribute('data-journal-entry-id');
        if (journalEntryId && typeof window.showJournalEntryDetails === 'function') {
            window.showJournalEntryDetails(parseInt(journalEntryId, 10));
        }
        return false;
    }
}, true); // Use capture phase to catch events early
</script>

<!-- Modal for Journal Entry Details -->
<div id="journalEntryDetailsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full" style="z-index: 9999;">
    <div class="relative top-10 mx-auto p-6 border w-11/12 md:w-4/5 lg:w-3/4 xl:w-2/3 shadow-lg rounded-md bg-gray-50 max-h-[90vh] overflow-y-auto">
        <div id="journalEntryDetailsContent">
            <div class="text-center py-8">
                <p class="text-gray-500">Loading journal entry details...</p>
            </div>
        </div>
    </div>
</div>
@endsection
