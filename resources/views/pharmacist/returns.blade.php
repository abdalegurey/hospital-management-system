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
                <h1 class="text-3xl font-bold text-gray-900">🔄 Returns & Refunds</h1>
                <p class="text-gray-600 mt-1">Track all medicine returns and refunds</p>
            </div>
            <a href="{{ route('pharmacist.dashboard') }}" 
               class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 shadow-lg transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Summary Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm font-medium">Total Returns</p>
                        <p class="text-3xl font-bold mt-2">{{ $totalReturns ?? 0 }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-undo text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium">Total Refunded</p>
                        <p class="text-3xl font-bold mt-2">₹{{ number_format($totalRefunded ?? 0, 2) }}</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-money-bill-wave text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-100 text-sm font-medium">Today's Returns</p>
                        <p class="text-3xl font-bold mt-2">{{ $todayReturns ?? 0 }}</p>
                        <p class="text-xs mt-1 text-yellow-100">₹{{ number_format($todayRefunded ?? 0, 2) }} refunded</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-day text-3xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">This Month</p>
                        <p class="text-3xl font-bold mt-2">{{ $monthReturns ?? 0 }}</p>
                        <p class="text-xs mt-1 text-purple-100">₹{{ number_format($monthRefunded ?? 0, 2) }} refunded</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-alt text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" action="{{ route('pharmacist.returns') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="Return #, medicine, patient..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500">
                </div>
                <div class="md:col-span-3 flex items-end gap-2">
                    <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-2 rounded-lg transition flex-1">
                        <i class="fas fa-search mr-2"></i>Filter
                    </button>
                    <a href="{{ route('pharmacist.returns') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Returns Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900">
                    <i class="fas fa-list text-orange-600 mr-2"></i>
                    Return History ({{ $returns->total() }})
                </h2>
                @if($returns->count() > 0)
                    <span class="text-sm text-gray-500">
                        Showing {{ $returns->firstItem() }}-{{ $returns->lastItem() }} of {{ $returns->total() }} returns
                    </span>
                @endif
            </div>

            @if($returns->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Return #</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date & Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Medicine</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient/Customer</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Refund Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Processed By</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($returns as $return)
                                <tr class="hover:bg-orange-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm font-bold text-orange-600">{{ $return->return_number }}</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        @if($return->returned_at)
                                            {{ $return->returned_at->format('M d, Y h:i A') }}
                                        @else
                                            {{ $return->created_at->format('M d, Y h:i A') }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <div class="font-medium text-gray-900">{{ $return->medicine_name }}</div>
                                        <div class="flex items-center gap-2 mt-1">
                                            @if($return->medicine && $return->medicine->category)
                                                <span class="px-2 py-0.5 text-xs rounded-full {{ $return->medicine->category->name === 'Pharmacy' ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700' }}">
                                                    {{ $return->medicine->category->name }}
                                                </span>
                                            @endif
                                            @if($return->typeOfMedicine)
                                                <span class="text-xs text-gray-500">{{ $return->typeOfMedicine->type_name }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        @if($return->medicine && $return->medicine->category)
                                            <span class="px-2 py-1 rounded-full text-xs font-medium {{ $return->medicine->category->name === 'Pharmacy' ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700' }}">
                                                {{ $return->medicine->category->name }}
                                            </span>
                                        @else
                                            <span class="text-gray-400 text-xs">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        @if($return->patient)
                                            <div class="font-medium">{{ $return->patient->first_name }} {{ $return->patient->last_name }}</div>
                                            @if($return->patient->phone)
                                                <div class="text-xs text-gray-500">{{ $return->patient->phone }}</div>
                                            @endif
                                        @elseif($return->sale && $return->sale->customer_name)
                                            <div class="font-medium">{{ $return->sale->customer_name }}</div>
                                            @if($return->sale->customer_phone)
                                                <div class="text-xs text-gray-500">{{ $return->sale->customer_phone }}</div>
                                            @endif
                                        @else
                                            <span class="text-gray-400">Walk-in Customer</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-gray-900">
                                        <span class="px-2 py-1 bg-red-100 text-red-700 rounded">{{ $return->quantity }} units</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold text-red-600">
                                        <div>₹{{ number_format($return->total_amount, 2) }}</div>
                                        @if(isset($return->profit) && $return->profit > 0)
                                            <div class="text-xs text-gray-500 font-normal">Profit Reversed: -₹{{ number_format($return->profit, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        @if($return->financialAccount)
                                            <span class="px-2 py-1 bg-indigo-100 text-indigo-800 rounded text-xs font-medium">
                                                <i class="fas fa-wallet mr-1"></i>{{ $return->financialAccount->account_name }}
                                            </span>
                                        @else
                                            <span class="text-gray-400 text-xs">No refund</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <div class="max-w-xs">
                                            <span title="{{ $return->reason }}">{{ \Illuminate\Support\Str::limit($return->reason, 50) }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-user-circle text-gray-400"></i>
                                            <span>{{ $return->processedBy->name ?? 'System' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <div class="flex items-center gap-2">
                                            <a href="#" 
                                               onclick="showReturnDetails({{ $return->id }})"
                                               class="text-blue-600 hover:text-blue-800 font-medium"
                                               title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-right font-bold text-gray-900">Total Refunded (This Page):</td>
                                <td colspan="5" class="px-6 py-4 font-bold text-red-600">
                                    ₹{{ number_format($returns->sum(function($return) { return $return->total_amount ?? 0; }), 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Pagination -->
                @if($returns->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $returns->links() }}
                </div>
                @endif
            @else
                <div class="p-12 text-center">
                    <i class="fas fa-undo text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg font-semibold mb-2">No returns found</p>
                    <p class="text-gray-400 text-sm mb-4">
                        @if(request()->has('search') || request()->has('from_date') || request()->has('to_date'))
                            No returns match your search criteria. Try adjusting your filters.
                        @else
                            There are no return records in the system yet. Returns will appear here after processing customer returns.
                        @endif
                    </p>
                    @if(!request()->has('search') && !request()->has('from_date') && !request()->has('to_date'))
                        <div class="mt-4">
                            <p class="text-sm text-gray-600 mb-2">To create a return:</p>
                            <a href="{{ route('pharmacist.walk-in-sale') }}" class="inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                                <i class="fas fa-shopping-cart mr-2"></i>Go to Sales
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Return Details Modal -->
<div id="returnDetailsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-xl font-bold text-gray-900">Return Details</h3>
                <button onclick="closeReturnModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="returnDetailsContent" class="p-6">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
function showReturnDetails(returnId) {
    // Fetch return details via AJAX
    fetch(`{{ url('/pharmacy/returns') }}/${returnId}/details`)
        .then(response => response.json())
        .then(data => {
            const content = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Return Number</label>
                            <p class="mt-1 text-sm text-gray-900 font-bold">${data.return_number}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Date & Time</label>
                            <p class="mt-1 text-sm text-gray-900">${data.returned_at}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Medicine</label>
                            <p class="mt-1 text-sm text-gray-900 font-medium">${data.medicine_name}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Quantity</label>
                            <p class="mt-1 text-sm text-gray-900">${data.quantity} units</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Refund Amount</label>
                            <p class="mt-1 text-sm text-red-600 font-bold">₹${data.total_amount}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Account</label>
                            <p class="mt-1 text-sm text-gray-900">${data.account || 'N/A'}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Reason</label>
                        <p class="mt-1 text-sm text-gray-900">${data.reason || 'N/A'}</p>
                    </div>
                    ${data.notes ? `
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <p class="mt-1 text-sm text-gray-900">${data.notes}</p>
                    </div>
                    ` : ''}
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Processed By</label>
                        <p class="mt-1 text-sm text-gray-900">${data.processed_by}</p>
                    </div>
                </div>
            `;
            document.getElementById('returnDetailsContent').innerHTML = content;
            document.getElementById('returnDetailsModal').classList.remove('hidden');
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load return details');
        });
}

function closeReturnModal() {
    document.getElementById('returnDetailsModal').classList.add('hidden');
}
</script>
@endsection




