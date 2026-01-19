@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">📦 Inventory Valuation Method</h1>
                <p class="text-gray-600 mt-1">Configure how inventory assets are valued in the Balance Sheet</p>
            </div>
            <div>
                <a href="{{ route('accounting.balance-sheet') }}" 
                   class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Balance Sheet
                </a>
            </div>
        </div>

        @if(session('success'))
        <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            {{ session('success') }}
        </div>
        @endif

        @if($errors->any())
        <div class="mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <ul>
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Current Status Card -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Current Configuration</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Current Method</label>
                    <div class="text-2xl font-bold text-blue-600">
                        {{ $availableMethods[$currentMethod] ?? 'Unknown' }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Current Inventory Value</label>
                    <div class="text-2xl font-bold text-green-600">
                        ${{ number_format($currentValue, 2) }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Valuation Method Selection -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4">Select Valuation Method</h2>
            
            <form method="POST" action="{{ route('accounting.inventory-valuation.update') }}">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    @foreach($availableMethods as $method => $label)
                    <div class="border rounded-lg p-4 hover:bg-gray-50 transition {{ $currentMethod === $method ? 'border-blue-500 bg-blue-50' : 'border-gray-200' }}">
                        <label class="flex items-start {{ in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'accountant']) ? 'cursor-pointer' : 'cursor-not-allowed' }}">
                            <input type="radio" 
                                   name="valuation_method" 
                                   value="{{ $method }}" 
                                   {{ $currentMethod === $method ? 'checked' : '' }}
                                   {{ in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'accountant']) ? '' : 'disabled' }}
                                   class="mt-1 mr-3">
                            <div class="flex-1">
                                <div class="font-semibold text-lg">{{ $label }}</div>
                                <div class="text-sm text-gray-600 mt-1">
                                    @if($method === 'weighted_average')
                                        Uses the average purchase price across all purchases. Simple and commonly used method.
                                    @elseif($method === 'fifo')
                                        First In, First Out - Assumes oldest inventory is sold first. Remaining stock valued at most recent purchase prices.
                                    @elseif($method === 'lifo')
                                        Last In, First Out - Assumes newest inventory is sold first. Remaining stock valued at oldest purchase prices.
                                    @elseif($method === 'specific_identification')
                                        Uses actual purchase prices for each item. Requires individual item tracking (falls back to weighted average if not available).
                                    @endif
                                </div>
                            </div>
                        </label>
                    </div>
                    @endforeach
                </div>

                <div class="mt-6 flex justify-end">
                    @if(in_array(strtolower(auth()->user()->role ?? ''), ['admin', 'accountant']))
                    <button type="submit" 
                            class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Save Changes
                    </button>
                    @else
                    <div class="px-6 py-2 bg-gray-400 text-white rounded cursor-not-allowed" title="Only Admin and Accountant can update">
                        <i class="fas fa-lock mr-2"></i>View Only
                    </div>
                    @endif
                </div>
            </form>
        </div>

        <!-- Information Card -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
            <h3 class="text-lg font-semibold text-blue-900 mb-2">
                <i class="fas fa-info-circle mr-2"></i>About Inventory Valuation Methods
            </h3>
            <div class="text-sm text-blue-800 space-y-2">
                <p>
                    <strong>Weighted Average Cost (WAC):</strong> Most common method. Calculates average cost per unit based on all purchases. Simple and easy to maintain.
                </p>
                <p>
                    <strong>FIFO:</strong> Better reflects current market prices in inventory value. Often results in higher inventory values during inflation.
                </p>
                <p>
                    <strong>LIFO:</strong> May result in lower inventory values and higher cost of goods sold. Not allowed in some jurisdictions (e.g., IFRS).
                </p>
                <p>
                    <strong>Specific Identification:</strong> Most accurate but requires tracking individual items. Best for high-value or unique items.
                </p>
                <p class="mt-4 font-semibold">
                    ⚠️ Changing the valuation method will affect the Balance Sheet inventory value and may impact financial statements.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

