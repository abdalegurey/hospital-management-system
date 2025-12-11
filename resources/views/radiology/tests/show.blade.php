@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold">Radiology Test Details</h1>
                <p class="text-gray-600 mt-1">View radiology test information</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('radiology.tests.edit', $test) }}" 
                   class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                <a href="{{ route('radiology.tests.index') }}" 
                   class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to List
                </a>
            </div>
        </div>

        <!-- Test Details Card -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Test Name -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Test Name</label>
                    <p class="text-lg font-bold text-gray-900">{{ $test->test_name ?? $test->name }}</p>
                </div>

                <!-- Test Code -->
                @if($test->code)
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Test Code</label>
                    <p class="text-lg font-semibold text-gray-900">{{ $test->code }}</p>
                </div>
                @endif

                <!-- Department -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Department</label>
                    @if($test->department)
                        <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">
                            {{ $test->department->name }}
                        </span>
                    @else
                        <p class="text-gray-400">N/A</p>
                    @endif
                </div>

                <!-- Price Category -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Price Category</label>
                    @if($test->price_category)
                        <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full text-sm font-semibold">
                            {{ $test->price_category }}
                        </span>
                    @else
                        <p class="text-gray-400">N/A</p>
                    @endif
                </div>

                <!-- Price -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Price</label>
                    <p class="text-2xl font-bold text-green-600">${{ number_format($test->price ?? $test->standard_price, 2) }}</p>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Status</label>
                    @if($test->is_active)
                        <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                            Active
                        </span>
                    @else
                        <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-semibold">
                            Inactive
                        </span>
                    @endif
                </div>

                <!-- Created At -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Created At</label>
                    <p class="text-sm text-gray-900">{{ $test->created_at->format('M d, Y h:i A') }}</p>
                </div>

                <!-- Updated At -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Last Updated</label>
                    <p class="text-sm text-gray-900">{{ $test->updated_at->format('M d, Y h:i A') }}</p>
                </div>
            </div>

            <!-- Description -->
            @if($test->description)
            <div class="mt-6 pt-6 border-t border-gray-200">
                <label class="block text-sm font-medium text-gray-500 mb-2">Description</label>
                <p class="text-gray-700">{{ $test->description }}</p>
            </div>
            @endif
        </div>

        <!-- Statistics Card -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h2 class="text-xl font-bold mb-4">Test Statistics</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <p class="text-sm text-gray-600">Total Requests</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $test->requests()->count() }}</p>
                </div>
                <div class="bg-green-50 p-4 rounded-lg">
                    <p class="text-sm text-gray-600">Completed</p>
                    <p class="text-2xl font-bold text-green-600">{{ $test->requests()->whereHas('result')->count() }}</p>
                </div>
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <p class="text-sm text-gray-600">Pending</p>
                    <p class="text-2xl font-bold text-yellow-600">{{ $test->requests()->whereDoesntHave('result')->count() }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

