@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">🚑 Emergency Service Details</h1>
                <p class="text-gray-600 mt-1">View emergency service information</p>
            </div>
            <div class="flex space-x-2">
                @can('update', $emergencyService)
                <a href="{{ route('emergency-services.edit', $emergencyService) }}" class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                @endcan
                <a href="{{ route('emergency-services.index') }}" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">
                    <i class="fas fa-arrow-left mr-2"></i>Back to List
                </a>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Service Name</label>
                    <p class="text-lg font-semibold text-gray-900">{{ $emergencyService->service_name }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Price</label>
                    <p class="text-lg font-semibold text-green-600">${{ number_format($emergencyService->price, 2) }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Status</label>
                    @php
                        $statusBadge = $emergencyService->status === 'active' 
                            ? ['bg-green-100 text-green-800', 'fa-check-circle', 'Active']
                            : ['bg-red-100 text-red-800', 'fa-times-circle', 'Inactive'];
                    @endphp
                    <span class="px-3 py-1 text-sm font-semibold rounded-full {{ $statusBadge[0] }}">
                        <i class="fas {{ $statusBadge[1] }} mr-1"></i>{{ $statusBadge[2] }}
                    </span>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Created By</label>
                    <p class="text-gray-900">{{ $emergencyService->creator->name ?? 'System' }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Created At</label>
                    <p class="text-gray-900">{{ $emergencyService->created_at->format('M d, Y h:i A') }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Last Updated</label>
                    <p class="text-gray-900">{{ $emergencyService->updated_at->format('M d, Y h:i A') }}</p>
                </div>
            </div>

            @if($emergencyService->status === 'inactive')
            <div class="mt-6 bg-yellow-50 border-l-4 border-yellow-500 p-4 rounded">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-yellow-500 mr-3"></i>
                    <div>
                        <p class="font-semibold text-yellow-800">Service is Inactive</p>
                        <p class="text-sm text-yellow-700 mt-1">This service will not appear in emergency billing forms until it is set to Active.</p>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection




















