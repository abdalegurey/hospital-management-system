@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Lab Test Details</h1>
            <div class="flex gap-2">
                <a href="{{ route('lab-test-categories.edit', $labTestCategory) }}" class="bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                <a href="{{ route('lab-test-categories.index') }}" class="text-blue-600 hover:text-blue-900 px-4 py-2">
                    ← Back to List
                </a>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Test ID -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500">Test ID</h3>
                    <p class="mt-1 text-lg font-semibold">#{{ $labTestCategory->id }}</p>
                </div>

                <!-- Category -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500">Category</h3>
                    <p class="mt-1">
                        <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-medium">
                            {{ $labTestCategory->category_name }}
                        </span>
                    </p>
                </div>

                <!-- Test Name -->
                <div class="md:col-span-2">
                    <h3 class="text-sm font-medium text-gray-500">Test Name</h3>
                    <p class="mt-1 text-lg font-semibold">{{ $labTestCategory->test_name }}</p>
                </div>

                <!-- Test Code -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500">Test Code</h3>
                    <p class="mt-1 text-lg">{{ $labTestCategory->test_code ?? 'N/A' }}</p>
                </div>

                <!-- Price -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500">Default Price</h3>
                    <p class="mt-1 text-2xl font-bold text-green-600">${{ number_format($labTestCategory->default_price, 2) }}</p>
                </div>

                <!-- Description -->
                @if($labTestCategory->description)
                <div class="md:col-span-2">
                    <h3 class="text-sm font-medium text-gray-500">Description</h3>
                    <p class="mt-1 text-gray-700">{{ $labTestCategory->description }}</p>
                </div>
                @endif

                <!-- Status -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500">Status</h3>
                    <p class="mt-1">
                        @if($labTestCategory->is_active)
                            <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                <i class="fas fa-check-circle"></i> Active
                            </span>
                        @else
                            <span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-sm font-semibold">
                                <i class="fas fa-ban"></i> Inactive
                            </span>
                        @endif
                    </p>
                </div>

                <!-- Sort Order -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500">Sort Order</h3>
                    <p class="mt-1 text-lg">{{ $labTestCategory->sort_order }}</p>
                </div>

                <!-- Created At -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500">Created</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ $labTestCategory->created_at->format('M d, Y H:i') }}</p>
                </div>

                <!-- Updated At -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500">Last Updated</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ $labTestCategory->updated_at->format('M d, Y H:i') }}</p>
                </div>
            </div>
        </div>

        <!-- Delete Button -->
        <div class="mt-6">
            <form action="{{ route('lab-test-categories.destroy', $labTestCategory) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this lab test? This action cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700">
                    <i class="fas fa-trash mr-2"></i>Delete Lab Test
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

