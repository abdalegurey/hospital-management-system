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

        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">🛒 Walk-in Sales (Cash)</h2>
                <p class="text-gray-600 mt-1">All walk-in cash sales - no invoice required</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('pharmacist.walk-in-sale.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                    <i class="fas fa-plus mr-2"></i>New Walk-in Sale
                </a>
                <a href="{{ route('pharmacist.dashboard') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Dashboard
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">Today's Walk-in Sales</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($dailyTotal, 2) }}</p>
                        <p class="text-xs mt-2 text-blue-100">{{ $dailyCount }} sales</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-shopping-cart text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">This Month</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($monthlyTotal, 2) }}</p>
                        <p class="text-xs mt-2 text-green-100">{{ $monthlyCount }} sales</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-alt text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">Total Walk-in Sales</p>
                        <p class="text-3xl font-bold mt-2">${{ number_format($totalSales, 2) }}</p>
                        <p class="text-xs mt-2 text-purple-100">All time</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-chart-line text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('pharmacist.walk-in-sale') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Medicine name..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('pharmacist.walk-in-sale') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        @if($fromDate && $toDate)
            <div class="bg-gradient-to-br from-amber-500 to-orange-600 text-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <p class="text-amber-100 text-sm font-medium">Filtered Period</p>
                        <p class="text-lg font-semibold mt-1">
                            {{ \Carbon\Carbon::parse($fromDate)->format('M d, Y') }}
                            &mdash;
                            {{ \Carbon\Carbon::parse($toDate)->format('M d, Y') }}
                        </p>
                    </div>
                    <div class="flex gap-8">
                        <div>
                            <p class="text-amber-100 text-sm font-medium">Total Income</p>
                            <p class="text-3xl font-bold mt-1">${{ number_format($filteredIncome, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-amber-100 text-sm font-medium">Sales</p>
                            <p class="text-3xl font-bold mt-1">{{ number_format($filteredCount) }}</p>
                        </div>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4 self-start md:self-center">
                        <i class="fas fa-calendar-check text-3xl"></i>
                    </div>
                </div>
            </div>
        @endif

        <!-- Walk-in Sales Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Medicine</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Quantity</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Unit Price</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Subtotal</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Purchase Cost</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total COGS</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Profit</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Discount</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Paid Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Pharmacist</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($sales as $batch)
                        @php
                            $returnedQty = (int) ($batch->returned_quantity ?? 0);
                            $netQuantity = (int) ($batch->net_quantity ?? 0);
                            $originalQuantity = (int) ($batch->quantity ?? 0);
                            $netSubtotal = (float) ($batch->net_subtotal ?? 0);
                            $originalSubtotal = (float) ($batch->line_subtotal_gross ?? 0);
                            $totalCostGross = (float) ($batch->total_cost ?? 0);
                            $netCost = (float) ($batch->net_cost ?? 0);
                            $netPaidAmount = (float) ($batch->net_amount ?? 0);
                            $originalPaidAmount = (float) ($batch->total_amount ?? 0);
                            $profitGross = (float) ($batch->profit ?? 0);
                            $netProfit = (float) ($batch->net_profit ?? $batch->adjusted_net_profit ?? 0);
                            $cogsModalId = $batch->cogs_leader_id ?? $batch->leader_id;
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $batch->sold_at->format('M d, Y') }}
                                <div class="text-xs text-gray-500">{{ $batch->sold_at->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900">{{ $batch->medicine_name }}</div>
                                @if($batch->lines->count() > 1)
                                    <div class="text-xs text-gray-500">{{ $batch->lines->count() }} items in one sale</div>
                                @endif
                                @if($batch->notes)
                                    <div class="text-xs text-gray-500">{{ Str::limit($batch->notes, 30) }}</div>
                                @endif
                                @if($returnedQty > 0)
                                    <div class="text-xs text-orange-600 mt-1">
                                        <i class="fas fa-undo mr-1"></i>Returned: {{ $returnedQty }} units
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                @if($returnedQty > 0)
                                    <div class="text-gray-700">{{ $netQuantity }}</div>
                                    <div class="text-xs text-gray-400 line-through">{{ $originalQuantity }}</div>
                                    <div class="text-xs text-orange-600">-{{ $returnedQty }}</div>
                                @else
                                    <div class="text-gray-700">{{ $netQuantity }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                @if($batch->unit_price_label)
                                    <span class="text-gray-500">{{ $batch->unit_price_label }}</span>
                                @else
                                    ${{ number_format((float) $batch->unit_price, 2) }}
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                @if($returnedQty > 0)
                                    <div class="text-gray-700">${{ number_format($netSubtotal, 2) }}</div>
                                    <div class="text-xs text-gray-400 line-through">${{ number_format($originalSubtotal, 2) }}</div>
                                @else
                                    <div class="text-gray-700">${{ number_format($netSubtotal, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                @if($batch->purchase_price_label)
                                    <div class="text-blue-600 font-medium text-sm">{{ $batch->purchase_price_label }}</div>
                                    <div class="text-xs text-gray-500">per unit varies</div>
                                @else
                                    @php $purchasePrice = (float) ($batch->purchase_price ?? 0); @endphp
                                    <div class="text-blue-600 font-medium">${{ number_format($purchasePrice, 2) }}</div>
                                    <div class="text-xs text-gray-500">per unit</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                @if($returnedQty > 0)
                                    <div class="text-blue-600 font-medium">${{ number_format($netCost, 2) }}</div>
                                    <div class="text-xs text-gray-400 line-through">${{ number_format($totalCostGross, 2) }}</div>
                                @else
                                    <div class="text-blue-600 font-medium">${{ number_format($totalCostGross, 2) }}</div>
                                @endif
                                @if($batch->lines->contains(fn ($l) => ! empty($l->cogs_breakdown)))
                                    <button type="button" onclick="showCOGSBreakdown({{ $cogsModalId }})" class="text-xs text-indigo-600 hover:text-indigo-800 mt-1 underline">
                                        <i class="fas fa-info-circle mr-1"></i>View Breakdown
                                    </button>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                @if($returnedQty > 0)
                                    <div class="font-bold text-green-600">${{ number_format($netProfit, 2) }}</div>
                                    <div class="text-xs text-gray-400 line-through">${{ number_format($profitGross, 2) }}</div>
                                @else
                                    <div class="font-bold text-green-600">${{ number_format($netProfit, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($batch->discount && $batch->discount > 0)
                                    <span class="font-semibold text-red-600">-${{ number_format($batch->discount, 2) }}</span>
                                @else
                                    <span class="text-gray-400">$0.00</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if($returnedQty > 0)
                                    <div class="font-bold text-green-600">${{ number_format($netPaidAmount, 2) }}</div>
                                    <div class="text-xs text-gray-400 line-through">${{ number_format($originalPaidAmount, 2) }}</div>
                                @else
                                    <span class="font-bold text-green-600">${{ number_format($netPaidAmount, 2) }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($batch->financialAccount)
                                    <span class="px-2 py-1 bg-indigo-100 text-indigo-800 rounded text-xs">
                                        {{ $batch->financialAccount->account_name }}
                                    </span>
                                @else
                                    <span class="text-gray-400 text-xs">Not recorded</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $batch->pharmacist->name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if(!empty($batch->accounting_sale))
                                    @include('accounting.partials.journal-ref', ['model' => $batch->accounting_sale])
                                @else
                                    <span class="text-gray-400 text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex justify-center gap-2">
                                    <button type="button" onclick="viewSale({{ $batch->leader_id }})" class="text-blue-600 hover:text-blue-900" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="{{ route('pharmacist.walk-in-sale.receipt', $batch->leader_id) }}" class="text-indigo-600 hover:text-indigo-900" title="Receipt">
                                        <i class="fas fa-receipt"></i>
                                    </a>
                                    <a href="{{ route('pharmacist.walk-in-sale.edit', $batch->leader_id) }}" class="text-yellow-600 hover:text-yellow-900" title="Edit first line">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @if(!empty($batch->can_return))
                                        <a href="{{ route('pharmacist.sales.return', $batch->leader_id) }}" class="text-orange-600 hover:text-orange-900" title="Return/Refund">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                    @elseif($returnedQty > 0)
                                        <span class="text-gray-300 cursor-not-allowed" title="Fully returned">
                                            <i class="fas fa-undo"></i>
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="14" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-shopping-cart text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 text-lg">No walk-in sales found</p>
                                    <p class="text-gray-400 text-sm mt-2">Start by creating a new walk-in sale</p>
                                    <a href="{{ route('pharmacist.walk-in-sale.create') }}" class="mt-4 px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                        <i class="fas fa-plus mr-2"></i>New Walk-in Sale
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($sales->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $sales->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- View Sale Modal -->
<div id="viewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-8 border w-full max-w-3xl shadow-2xl rounded-lg bg-white">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-gray-900">💵 Walk-in Sale Details</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <div id="modalContent"></div>
    </div>
</div>

<!-- COGS Breakdown Modal -->
<div id="cogsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-8 border w-full max-w-2xl shadow-2xl rounded-lg bg-white">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-indigo-900"><i class="fas fa-layer-group mr-2"></i>COGS Breakdown</h3>
            <button onclick="closeCOGSModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        <div id="cogsModalContent"></div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<script>
const walkInSaleViewUrlTemplate = @json(route('pharmacist.walk-in-sale.view', ['sale' => '__SALE_ID__']));
const walkInSaleDeleteUrlTemplate = @json(route('pharmacist.walk-in-sale.delete', ['sale' => '__SALE_ID__']));

function buildWalkInSaleUrl(template, saleId) {
    return template.replace('__SALE_ID__', saleId);
}

function viewSale(saleId) {
    const url = buildWalkInSaleUrl(walkInSaleViewUrlTemplate, saleId) + '?batch=1';
    fetch(url, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => {
            if (!response.ok) {
                throw new Error(`Request failed (${response.status})`);
            }
            return response.json();
        })
        .then(data => {
            let breakdownHtml = '';
            const renderLineBreakdown = (line) => {
                if (!line.cogs_breakdown || !line.cogs_breakdown.length) return '';
                return `
                    <div class="bg-indigo-50 p-3 rounded mt-2">
                        <h5 class="font-semibold text-indigo-900 text-sm mb-1">${line.medicine_name} — COGS (${line.valuation_method || 'N/A'})</h5>
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-indigo-200">
                                    <th class="text-left py-1 text-indigo-700">Purchase Date</th>
                                    <th class="text-right py-1 text-indigo-700">Qty</th>
                                    <th class="text-right py-1 text-indigo-700">Unit Cost</th>
                                    <th class="text-right py-1 text-indigo-700">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${line.cogs_breakdown.map(batch => `
                                    <tr class="border-b border-indigo-100">
                                        <td class="py-1 text-gray-700">${batch.purchase_date || 'N/A'}</td>
                                        <td class="py-1 text-right text-gray-700">${parseFloat(batch.quantity).toFixed(2)}</td>
                                        <td class="py-1 text-right text-blue-600">$${parseFloat(batch.unit_cost).toFixed(4)}</td>
                                        <td class="py-1 text-right font-semibold text-indigo-600">$${parseFloat(batch.subtotal).toFixed(4)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                `;
            };

            if (data.batch && Array.isArray(data.lines)) {
                const linesHtml = data.lines.map(line => {
                    const sub = (parseFloat(line.quantity) || 0) * (parseFloat(line.unit_price) || 0);
                    const paid = (parseFloat(line.total_amount) || 0) - (parseFloat(line.discount) || 0);
                    return `
                        <div class="border border-gray-200 rounded p-3 mb-3 bg-white">
                            <p class="text-sm font-semibold text-gray-900">${line.medicine_name}</p>
                            <p class="text-xs text-gray-600">Qty ${line.quantity} × $${parseFloat(line.unit_price).toFixed(2)} → Subtotal $${sub.toFixed(2)}</p>
                            ${line.discount > 0 ? `<p class="text-xs text-red-600">Discount -$${parseFloat(line.discount).toFixed(2)}</p>` : ''}
                            <p class="text-sm text-green-700 font-bold">Paid $${paid.toFixed(2)} · COGS $${parseFloat(line.total_cost || 0).toFixed(2)} · Profit $${parseFloat(line.profit || 0).toFixed(2)}</p>
                            ${renderLineBreakdown(line)}
                        </div>
                    `;
                }).join('');
                document.getElementById('modalContent').innerHTML = `
                    <div class="space-y-3">
                        <p class="text-sm text-gray-700"><strong>Date:</strong> ${data.sold_at}</p>
                        <p class="text-sm text-gray-700"><strong>Medicines:</strong> ${data.medicine_name}</p>
                        <div class="max-h-96 overflow-y-auto">${linesHtml}</div>
                        ${data.notes ? `<p class="text-sm text-gray-600"><strong>Notes:</strong> ${data.notes}</p>` : ''}
                        <p class="text-sm text-gray-600"><strong>Pharmacist:</strong> ${data.pharmacist}</p>
                        ${data.account ? `<p class="text-sm text-gray-600"><strong>Account:</strong> ${data.account}</p>` : ''}
                    </div>
                `;
                document.getElementById('viewModal').classList.remove('hidden');
                return;
            }

            if (data.cogs_breakdown && data.cogs_breakdown.length > 0) {
                breakdownHtml = `
                    <div class="bg-indigo-50 p-4 rounded mt-4">
                        <h4 class="font-bold text-indigo-900 mb-2"><i class="fas fa-layer-group mr-2"></i>COGS Breakdown (${data.valuation_method || 'N/A'})</h4>
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-indigo-200">
                                    <th class="text-left py-2 text-indigo-700">Purchase Date</th>
                                    <th class="text-right py-2 text-indigo-700">Quantity</th>
                                    <th class="text-right py-2 text-indigo-700">Unit Cost</th>
                                    <th class="text-right py-2 text-indigo-700">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${data.cogs_breakdown.map(batch => `
                                    <tr class="border-b border-indigo-100">
                                        <td class="py-1 text-gray-700">${batch.purchase_date || 'N/A'}</td>
                                        <td class="py-1 text-right text-gray-700">${parseFloat(batch.quantity).toFixed(2)}</td>
                                        <td class="py-1 text-right text-blue-600">$${parseFloat(batch.unit_cost).toFixed(4)}</td>
                                        <td class="py-1 text-right font-semibold text-indigo-600">$${parseFloat(batch.subtotal).toFixed(4)}</td>
                                    </tr>
                                `).join('')}
                                <tr class="bg-indigo-100 font-bold">
                                    <td colspan="3" class="py-2 text-right text-indigo-900">Total COGS:</td>
                                    <td class="py-2 text-right text-indigo-900">$${parseFloat(data.total_cost || 0).toFixed(2)}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                `;
            }
            
            document.getElementById('modalContent').innerHTML = `
                <div class="space-y-4">
                    <div class="bg-blue-50 p-4 rounded">
                        <p class="text-sm text-gray-700"><strong>Date:</strong> ${data.sold_at}</p>
                        <p class="text-sm text-gray-700"><strong>Medicine:</strong> ${data.medicine_name}</p>
                        <p class="text-sm text-gray-700"><strong>Quantity:</strong> ${data.quantity}</p>
                        <p class="text-sm text-gray-700"><strong>Unit Price:</strong> $${parseFloat(data.unit_price).toFixed(2)}</p>
                        <p class="text-sm text-gray-700"><strong>Subtotal:</strong> $${(data.quantity * data.unit_price).toFixed(2)}</p>
                        ${data.purchase_price ? `<p class="text-sm text-blue-600"><strong>Purchase Cost:</strong> $${parseFloat(data.purchase_price).toFixed(2)} per unit</p>` : ''}
                        ${data.total_cost ? `<p class="text-sm text-blue-600"><strong>Total COGS:</strong> $${parseFloat(data.total_cost).toFixed(2)}</p>` : ''}
                        ${data.profit !== undefined ? `<p class="text-sm text-green-600 font-bold"><strong>Profit:</strong> $${parseFloat(data.profit).toFixed(2)}</p>` : ''}
                        ${data.discount && data.discount > 0 ? `<p class="text-sm text-red-600"><strong>Discount:</strong> -$${parseFloat(data.discount).toFixed(2)}</p>` : ''}
                        <p class="text-lg font-bold text-green-600 mt-2">Paid Amount: $${(data.total_amount - (data.discount || 0)).toFixed(2)}</p>
                    </div>
                    ${breakdownHtml}
                    ${data.notes ? `<p class="text-sm text-gray-600"><strong>Notes:</strong> ${data.notes}</p>` : ''}
                    <p class="text-sm text-gray-600"><strong>Pharmacist:</strong> ${data.pharmacist}</p>
                    ${data.account ? `<p class="text-sm text-gray-600"><strong>Account:</strong> ${data.account}</p>` : ''}
                </div>
            `;
            document.getElementById('viewModal').classList.remove('hidden');
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load sale details. Please refresh and try again.');
        });
}

function closeModal() {
    document.getElementById('viewModal').classList.add('hidden');
}

function showCOGSBreakdown(saleId) {
    fetch(buildWalkInSaleUrl(walkInSaleViewUrlTemplate, saleId), {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.json())
        .then(data => {
            if (data.cogs_breakdown && data.cogs_breakdown.length > 0) {
                let breakdownHtml = `
                    <div class="mb-4">
                        <p class="text-sm text-gray-600 mb-2"><strong>Valuation Method:</strong> <span class="font-bold text-indigo-600">${data.valuation_method || 'N/A'}</span></p>
                        <p class="text-sm text-gray-600 mb-2"><strong>Medicine:</strong> ${data.medicine_name}</p>
                        <p class="text-sm text-gray-600 mb-2"><strong>Quantity Sold:</strong> ${data.quantity} units</p>
                    </div>
                    <div class="bg-indigo-50 p-4 rounded">
                        <h4 class="font-bold text-indigo-900 mb-3">Purchase Batch Details</h4>
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-indigo-200">
                                    <th class="text-left py-2 text-indigo-700">Purchase Date</th>
                                    <th class="text-right py-2 text-indigo-700">Quantity</th>
                                    <th class="text-right py-2 text-indigo-700">Unit Cost</th>
                                    <th class="text-right py-2 text-indigo-700">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${data.cogs_breakdown.map((batch, index) => `
                                    <tr class="border-b border-indigo-100 ${index % 2 === 0 ? 'bg-white' : ''}">
                                        <td class="py-2 text-gray-700">${batch.purchase_date || 'N/A'}</td>
                                        <td class="py-2 text-right text-gray-700">${parseFloat(batch.quantity).toFixed(2)}</td>
                                        <td class="py-2 text-right text-blue-600 font-medium">$${parseFloat(batch.unit_cost).toFixed(4)}</td>
                                        <td class="py-2 text-right font-semibold text-indigo-600">$${parseFloat(batch.subtotal).toFixed(4)}</td>
                                    </tr>
                                `).join('')}
                                <tr class="bg-indigo-100 font-bold">
                                    <td colspan="3" class="py-3 text-right text-indigo-900 text-base">Total COGS:</td>
                                    <td class="py-3 text-right text-indigo-900 text-base">$${parseFloat(data.total_cost || 0).toFixed(2)}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                `;
                document.getElementById('cogsModalContent').innerHTML = breakdownHtml;
                document.getElementById('cogsModal').classList.remove('hidden');
            } else {
                alert('No COGS breakdown available for this sale.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load COGS breakdown. Please try again.');
        });
}

function closeCOGSModal() {
    document.getElementById('cogsModal').classList.add('hidden');
}

// Close modals on outside click
document.getElementById('cogsModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeCOGSModal();
    }
});

function confirmDelete(saleId) {
    if (confirm('⚠️ Are you sure you want to delete this walk-in sale? This action cannot be undone.')) {
        const form = document.getElementById('deleteForm');
        form.action = buildWalkInSaleUrl(walkInSaleDeleteUrlTemplate, saleId);
        form.submit();
    }
}

// Close modal on outside click
document.getElementById('viewModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});
</script>
@endsection




