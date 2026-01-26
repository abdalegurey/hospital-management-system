@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-2xl font-bold text-gray-800">Asset Details</h1>
                <a href="{{ route('accounting.assets.edit', $asset) }}" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm hover:bg-indigo-700">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
            </div>

            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="font-semibold text-gray-700">Asset Name</dt>
                    <dd class="text-gray-800">{{ $asset->name }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Category</dt>
                    <dd class="text-gray-800">{{ $asset->category }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Purchase Date</dt>
                    <dd class="text-gray-800">{{ optional($asset->purchase_date)->format('Y-m-d') }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Purchase Cost</dt>
                    <dd class="text-gray-800 font-mono">${{ number_format($asset->purchase_cost, 2) }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Useful Life</dt>
                    <dd class="text-gray-800">{{ $asset->useful_life_years }} years</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Salvage Value</dt>
                    <dd class="text-gray-800 font-mono">${{ number_format($asset->salvage_value ?? 0, 2) }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Status</dt>
                    <dd class="text-gray-800">{{ ucfirst($asset->status) }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Paid From Account</dt>
                    <dd class="text-gray-800">
                        @if($asset->financialAccount)
                            {{ $asset->financialAccount->account_name }}
                        @else
                            <span class="text-gray-500">Not linked</span>
                        @endif
                    </dd>
                </div>
            </dl>

            @php
                $asOf = now();
                $annualDep = $asset->getAnnualDepreciation();
                $accumDep = $asset->getAccumulatedDepreciation($asOf);
                $bookValue = $asset->getBookValue($asOf);
            @endphp

            <div class="mt-6 border-t pt-4">
                <h2 class="text-lg font-semibold text-gray-800 mb-2">Depreciation Summary (as of {{ $asOf->format('Y-m-d') }})</h2>
                <dl class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <dt class="font-semibold text-gray-700">Annual Depreciation</dt>
                        <dd class="text-gray-800 font-mono">${{ number_format($annualDep, 2) }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-700">Accumulated Depreciation</dt>
                        <dd class="text-gray-800 font-mono">${{ number_format($accumDep, 2) }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-700">Net Book Value</dt>
                        <dd class="text-gray-800 font-mono">${{ number_format($bookValue, 2) }}</dd>
                    </div>
                </dl>
            </div>

            @if($asset->notes)
            <div class="mt-6 border-t pt-4">
                <h2 class="text-lg font-semibold text-gray-800 mb-2">Notes</h2>
                <p class="text-sm text-gray-700 whitespace-pre-line">{{ $asset->notes }}</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
















