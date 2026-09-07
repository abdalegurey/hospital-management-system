@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📊 Financial Report</h1>
                <p class="text-gray-600 mt-1">Report #{{ $accountingReport->report_number ?? $accountingReport->id }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('accounting.reports.pdf', $accountingReport) }}" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
                <a href="{{ route('accounting.reports.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Reports
                </a>
            </div>
        </div>

        <!-- Report Header -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <div class="text-sm font-medium text-gray-500">Report Type</div>
                    <div class="text-xl font-bold text-gray-800">{{ $accountingReport->report_type }}</div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Period</div>
                    <div class="text-xl font-bold text-gray-800">
                        {{ \Carbon\Carbon::parse($accountingReport->period_start)->format('M d, Y') }} - 
                        {{ \Carbon\Carbon::parse($accountingReport->period_end)->format('M d, Y') }}
                    </div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500">Generated</div>
                    <div class="text-xl font-bold text-gray-800">
                        {{ \Carbon\Carbon::parse($accountingReport->generated_at)->format('M d, Y H:i') }}
                    </div>
                    <div class="text-xs text-gray-500">By: {{ $accountingReport->generatedBy->name ?? 'System' }}</div>
                </div>
            </div>
        </div>

        <!-- Financial Summary -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Revenue</div>
                <div class="text-3xl font-bold text-green-600">${{ number_format(($computedReport['total_revenue'] ?? ($accountingReport->total_revenue ?? 0)), 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">Accrual basis (matches Income Statement)</div>
                @if(isset($computedReport['cash_collected']))
                <div class="text-xs text-blue-600 mt-1">Cash collected: ${{ number_format($computedReport['cash_collected'], 2) }}</div>
                @endif
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Expenses</div>
                <div class="text-3xl font-bold text-red-600">${{ number_format(($computedReport['total_expenses'] ?? ($accountingReport->total_expenses ?? 0)), 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Net Profit</div>
                <div class="text-3xl font-bold text-blue-600">${{ number_format(($computedReport['net_profit'] ?? ($accountingReport->net_profit ?? 0)), 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Accounts Receivable</div>
                <div class="text-3xl font-bold text-yellow-600">${{ number_format(($computedReport['accounts_receivable'] ?? $computedReport['outstanding_balance'] ?? ($accountingReport->outstanding_balance ?? 0)), 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">Unpaid patient &amp; on-account journal balances</div>
            </div>
        </div>

        <!-- Invoice Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Invoices</div>
                <div class="text-3xl font-bold text-blue-600">{{ $computedReport['total_invoices'] ?? ($accountingReport->total_invoices ?? 0) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Paid Invoices</div>
                <div class="text-3xl font-bold text-green-600">{{ $computedReport['paid_invoices'] ?? ($accountingReport->paid_invoices ?? 0) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Unpaid Invoices</div>
                <div class="text-3xl font-bold text-red-600">{{ $computedReport['unpaid_invoices'] ?? ($accountingReport->unpaid_invoices ?? 0) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Partial Invoices</div>
                <div class="text-3xl font-bold text-yellow-600">{{ $computedReport['partial_invoices'] ?? ($accountingReport->partial_invoices ?? 0) }}</div>
            </div>
        </div>

        <!-- Invoices, Revenue, and Expenses Tables -->
        @php
            $activeBreakdown = $computedReport['breakdown'] ?? $accountingReport->breakdown;
            $reportBreakdown = is_string($activeBreakdown) ? json_decode($activeBreakdown, true) : $activeBreakdown;
            $reportBreakdown = is_array($reportBreakdown) ? $reportBreakdown : [];
            $allInvoiceDetails = $reportBreakdown['invoice_details'] ?? [];
            
            // Invoice details already filtered by date in the service - just filter by status and sort
            // CRITICAL: Also filter out cancelled services from stored breakdown data
            $invoiceDetails = collect($allInvoiceDetails)
                ->filter(function($invoice) {
                    // Filter to show only Unpaid or Partially Paid invoices
                    if (!isset($invoice['status']) || !in_array($invoice['status'], ['Unpaid', 'Partially Paid'])) {
                        return false;
                    }
                    
                    // CRITICAL: Exclude cancelled services by checking the source record
                    // This handles cases where old reports contain cancelled services
                    $type = $invoice['type'] ?? '';
                    $id = $invoice['id'] ?? null;
                    
                    if ($id && in_array($type, ['Lab Request', 'Radiology Request', 'Surgery', 'Appointment for Transplant Hair'], true)) {
                        if ($type === 'Lab Request') {
                            $record = \App\Models\LabRequest::find($id);
                            if ($record && $record->status === \App\Models\LabRequest::STATUS_CANCELLED) {
                                return false; // Exclude cancelled lab request
                            }
                        } elseif ($type === 'Radiology Request') {
                            $record = \App\Models\RadiologyRequest::find($id);
                            if ($record && $record->status === \App\Models\RadiologyRequest::STATUS_CANCELLED) {
                                return false; // Exclude cancelled radiology request
                            }
                        } elseif ($type === 'Surgery') {
                            $record = \App\Models\Surgery::find($id);
                            if ($record && in_array($record->status, ['Cancelled', 'cancelled'])) {
                                return false; // Exclude cancelled surgery
                            }
                        } elseif ($type === 'Appointment for Transplant Hair') {
                            $record = \App\Models\TransplantAppointment::find($id);
                            if ($record && (($record->status ?? null) === \App\Models\TransplantAppointment::STATUS_CANCELLED || in_array(($record->payment_status ?? ''), ['Cancelled', 'Free'], true))) {
                                return false; // Exclude cancelled/free transplant appointment
                            }
                        }
                    }
                    
                    return true;
                })
                ->sortByDesc(function($invoice) {
                    return $invoice['invoice_date'] ?? '0000-00-00';
                })
                ->values()
                ->all();
            $revenueDetails = $reportBreakdown['revenue_details'] ?? [];
            $expenseDetails = $reportBreakdown['expense_details'] ?? [];
        @endphp

        <!-- Revenue Table -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-green-700">💰 All Revenue</h2>
            @if(!empty($revenueDetails))
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 border border-gray-300">
                    <thead class="bg-green-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Transaction #</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Type</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Description</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Source Type</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Customer</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Amount</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Payment Method</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Account</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($revenueDetails as $revenue)
                        <tr class="hover:bg-gray-50 border-b border-gray-200">
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-green-600 border-r border-gray-200">
                                {{ $revenue['transaction_number'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $revenue['type'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $revenue['transaction_date'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r border-gray-200">
                                {{ Str::limit($revenue['description'] ?? 'N/A', 40) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $revenue['source_type'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r border-gray-200">
                                {{ Str::limit($revenue['customer'] ?? 'N/A', 30) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-semibold text-green-600 border-r border-gray-200">
                                ${{ number_format($revenue['amount'] ?? 0, 2) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $revenue['payment_method'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $revenue['account'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                @php
                                    $status = $revenue['status'] ?? 'Completed';
                                    $statusColors = [
                                        'Paid' => 'bg-green-100 text-green-800',
                                        'Completed' => 'bg-green-100 text-green-800',
                                        'Partial' => 'bg-yellow-100 text-yellow-800',
                                        'Partially Paid' => 'bg-yellow-100 text-yellow-800',
                                        'Pending' => 'bg-yellow-100 text-yellow-800',
                                    ];
                                    $statusColor = $statusColors[$status] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusColor }}">
                                    {{ $status }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-green-50 border-t-2 border-gray-400">
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-sm font-bold text-right border-r border-gray-300">Total Revenue:</td>
                            <td class="px-4 py-3 text-sm font-bold text-right text-green-600 border-r border-gray-300">${{ number_format($computedReport['total_revenue'] ?? ($accountingReport->total_revenue ?? collect($revenueDetails)->sum('amount')), 2) }}</td>
                            <td colspan="3" class="px-4 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @else
            <div class="text-center py-8 text-gray-500">
                <p>No revenue found for this period.</p>
            </div>
            @endif
        </div>

        <!-- Invoices Table -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-xl font-bold text-blue-700">📋 Accounts Receivable (Unpaid &amp; Partially Paid)</h2>
                    <p class="text-sm text-gray-600 mt-1">
                        Same balances as Patient Debts — includes appointments, services, and journal entries on account.
                        <span class="font-semibold">{{ count($invoiceDetails) }}</span> outstanding
                        | Unpaid: <span class="font-semibold text-red-600">{{ collect($invoiceDetails)->where('status', 'Unpaid')->count() }}</span>
                        | Partially Paid: <span class="font-semibold text-yellow-600">{{ collect($invoiceDetails)->where('status', 'Partially Paid')->count() }}</span>
                    </p>
                </div>
                <span class="text-xs text-gray-500 bg-blue-50 px-3 py-1 rounded">
                    Period: {{ \Carbon\Carbon::parse($accountingReport->period_start)->format('M d, Y') }} - {{ \Carbon\Carbon::parse($accountingReport->period_end)->format('M d, Y') }}
                </span>
            </div>
            @if(!empty($invoiceDetails))
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 border border-gray-300">
                    <thead class="bg-blue-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Reference #</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Type</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Patient / Customer</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Total Amount</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Amount Paid</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Balance</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Status</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Approval Status</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Approved By</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Approved At</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($invoiceDetails as $invoice)
                        <tr class="hover:bg-blue-50 border-b border-gray-200 transition-colors duration-150">
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium border-r border-gray-200">
                                <a href="#" class="text-blue-600 hover:text-blue-800 hover:underline">
                                    {{ $invoice['invoice_number'] ?? 'N/A' }}
                                </a>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $invoice['type'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                @if(isset($invoice['invoice_date']))
                                    {{ \Carbon\Carbon::parse($invoice['invoice_date'])->format('M d, Y') }}
                                @else
                                    N/A
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r border-gray-200">
                                {{ $invoice['customer'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-semibold text-gray-900 border-r border-gray-200">
                                ${{ number_format($invoice['total_amount'] ?? 0, 2) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-semibold text-green-600 border-r border-gray-200">
                                ${{ number_format($invoice['amount_paid'] ?? 0, 2) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-semibold text-red-600 border-r border-gray-200">
                                ${{ number_format($invoice['remaining_balance'] ?? 0, 2) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center border-r border-gray-200">
                                @php
                                    $status = $invoice['status'] ?? 'Unpaid';
                                    $statusColors = [
                                        'Paid' => 'bg-green-100 text-green-800',
                                        'Partially Paid' => 'bg-yellow-100 text-yellow-800',
                                        'Unpaid' => 'bg-red-100 text-red-800',
                                    ];
                                    $statusColor = $statusColors[$status] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusColor }}">
                                    {{ $status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center border-r border-gray-200">
                                @if(in_array($invoice['type'] ?? '', ['Lab Request', 'Radiology Request']))
                                    @php
                                        $approvalStatus = $invoice['approval_status'] ?? 'Pending Approval';
                                        $approvalColors = [
                                            'Approved' => 'bg-green-100 text-green-800',
                                            'Pending Approval' => 'bg-yellow-100 text-yellow-800',
                                            'Rejected' => 'bg-red-100 text-red-800',
                                        ];
                                        $approvalColor = $approvalColors[$approvalStatus] ?? 'bg-gray-100 text-gray-800';
                                    @endphp
                                    <span class="px-2 py-1 rounded-full text-xs font-bold {{ $approvalColor }}">
                                        {{ $approvalStatus }}
                                    </span>
                                @else
                                    <span class="text-gray-400 text-xs">N/A</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                @if(in_array($invoice['type'] ?? '', ['Lab Request', 'Radiology Request']))
                                    {{ $invoice['approved_by'] ?? 'N/A' }}
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700">
                                @if(in_array($invoice['type'] ?? '', ['Lab Request', 'Radiology Request']))
                                    {{ $invoice['approved_at'] ?? 'N/A' }}
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-blue-50 border-t-2 border-gray-400">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-sm font-bold text-right border-r border-gray-300">Total:</td>
                            <td class="px-4 py-3 text-sm font-bold text-right border-r border-gray-300">${{ number_format(collect($invoiceDetails)->sum('total_amount'), 2) }}</td>
                            <td class="px-4 py-3 text-sm font-bold text-right text-green-600 border-r border-gray-300">${{ number_format(collect($invoiceDetails)->sum('amount_paid'), 2) }}</td>
                            <td class="px-4 py-3 text-sm font-bold text-right text-red-600 border-r border-gray-300">${{ number_format(collect($invoiceDetails)->sum('remaining_balance'), 2) }}</td>
                            <td colspan="4" class="px-4 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @else
            <div class="text-center py-8 text-gray-500">
                <p>No outstanding accounts receivable found.</p>
            </div>
            @endif
        </div>

        <!-- Expenses Table -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-red-700">💰 All Expenses</h2>
            @if(!empty($expenseDetails))
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 border border-gray-300">
                    <thead class="bg-red-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Expense #</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Type</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Description</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Expense Type</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Vendor</th>
                            <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Amount</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Payment Method</th>
                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase border-r border-gray-300">Account</th>
                            <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($expenseDetails as $expense)
                        <tr class="hover:bg-gray-50 border-b border-gray-200">
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-blue-600 border-r border-gray-200">
                                {{ $expense['expense_number'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $expense['type'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $expense['expense_date'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r border-gray-200">
                                {{ Str::limit($expense['description'] ?? 'N/A', 40) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $expense['expense_type'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $expense['vendor'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-semibold text-red-600 border-r border-gray-200">
                                ${{ number_format($expense['amount'] ?? 0, 2) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $expense['payment_method'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 border-r border-gray-200">
                                {{ $expense['account'] ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                @php
                                    $status = $expense['status'] ?? 'Pending';
                                    $statusColors = [
                                        'Approved' => 'bg-green-100 text-green-800',
                                        'Completed' => 'bg-green-100 text-green-800',
                                        'Pending' => 'bg-yellow-100 text-yellow-800',
                                        'Rejected' => 'bg-red-100 text-red-800',
                                    ];
                                    $statusColor = $statusColors[$status] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusColor }}">
                                    {{ $status }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-red-50 border-t-2 border-gray-400">
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-sm font-bold text-right border-r border-gray-300">Total:</td>
                            <td class="px-4 py-3 text-sm font-bold text-right text-red-600 border-r border-gray-300">${{ number_format(collect($expenseDetails)->sum('amount'), 2) }}</td>
                            <td colspan="3" class="px-4 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @else
            <div class="text-center py-8 text-gray-500">
                <p>No expenses found for this period.</p>
            </div>
            @endif
        </div>

        <!-- Breakdown Details -->
        @if(isset($accountingReport->breakdown) && is_array($accountingReport->breakdown))
        @php
            $breakdown = $reportBreakdown;
        @endphp
        @if(isset($breakdown['by_method']) && is_array($breakdown['by_method']))
        <!-- Payment Method Breakdown -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Revenue by Payment Method</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Method</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Percentage</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($breakdown['by_method'] as $method => $amount)
                        @if(is_numeric($amount))
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium">{{ ucfirst($method) }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-green-600">${{ number_format((float)$amount, 2) }}</td>
                            <td class="px-6 py-4 text-right text-gray-600">
                                {{ ($accountingReport->total_revenue ?? 0) > 0 ? number_format(((float)$amount / (float)$accountingReport->total_revenue) * 100, 2) : 0 }}%
                            </td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td class="px-6 py-4 font-bold">Total</td>
                            <td class="px-6 py-4 text-right font-bold text-green-600">${{ number_format($accountingReport->total_revenue ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-bold">100%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endif
        @if(isset($breakdown['by_status']) && is_array($breakdown['by_status']))
        <!-- Invoice Status Breakdown -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Invoices by Status</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($breakdown['by_status'] as $status => $count)
                <div class="p-4 bg-gray-50 rounded-lg">
                    <div class="text-sm font-medium text-gray-500 uppercase">{{ ucfirst($status) }}</div>
                    <div class="text-3xl font-bold text-blue-600">{{ is_numeric($count) ? $count : 0 }}</div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
        @if(!isset($breakdown['by_method']) && !isset($breakdown['by_status']))
        <!-- Simple Breakdown -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Revenue Breakdown</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Percentage</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($breakdown as $category => $amount)
                        @if(is_numeric($amount) && !is_array($amount))
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium">{{ ucfirst(str_replace('_', ' ', $category)) }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-green-600">${{ number_format((float)$amount, 2) }}</td>
                            <td class="px-6 py-4 text-right text-gray-600">
                                {{ ($accountingReport->total_revenue ?? 0) > 0 ? number_format(((float)$amount / (float)$accountingReport->total_revenue) * 100, 2) : 0 }}%
                            </td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td class="px-6 py-4 font-bold">Total</td>
                            <td class="px-6 py-4 text-right font-bold text-green-600">${{ number_format($accountingReport->total_revenue ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-bold">100%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endif
        @endif


        <!-- Profit/Loss Summary -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4">Profit & Loss Summary</h2>
            @php
                $displayTotalRevenue = $computedReport['total_revenue'] ?? ($accountingReport->total_revenue ?? 0);
                $displayTotalExpenses = $computedReport['total_expenses'] ?? ($accountingReport->total_expenses ?? 0);
                $displayNetProfit = $computedReport['net_profit'] ?? ($accountingReport->net_profit ?? 0);
            @endphp
            <div class="space-y-4">
                <div class="flex justify-between items-center p-4 bg-green-50 rounded-lg">
                    <span class="text-lg font-semibold text-gray-700">Total Revenue</span>
                    <span class="text-2xl font-bold text-green-600">${{ number_format($displayTotalRevenue, 2) }}</span>
                </div>
                <div class="flex justify-between items-center p-4 bg-red-50 rounded-lg">
                    <span class="text-lg font-semibold text-gray-700">Total Expenses</span>
                    <span class="text-2xl font-bold text-red-600">-${{ number_format($displayTotalExpenses, 2) }}</span>
                </div>
                <div class="flex justify-between items-center p-4 bg-blue-50 rounded-lg border-2 border-blue-500">
                    <span class="text-lg font-semibold text-gray-700">Net Profit/Loss</span>
                    <span class="text-2xl font-bold {{ ($displayNetProfit ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ ($displayNetProfit ?? 0) >= 0 ? '+' : '' }}${{ number_format($displayNetProfit ?? 0, 2) }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

