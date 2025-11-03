@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Lab Test Details</h1>
            <div class="flex gap-3">
                <a href="{{ route('lab-tests-management.edit', $test) }}" 
                   class="bg-yellow-600 text-white px-5 py-2 rounded-lg hover:bg-yellow-700 shadow">
                    <i class="fas fa-edit mr-2"></i>Edit
                </a>
                <a href="{{ route('lab-tests-management.index') }}" 
                   class="text-blue-600 hover:text-blue-900 px-5 py-2">
                    ← Back to List
                </a>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-lg p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Test ID -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500 uppercase">Test ID</h3>
                    <p class="mt-2 text-2xl font-bold text-gray-900">#{{ $test->id }}</p>
                </div>

                <!-- Test Name -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500 uppercase">Test Name</h3>
                    <p class="mt-2 text-xl font-semibold text-gray-900">{{ $test->test_name }}</p>
                </div>

                <!-- Category -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500 uppercase">Category</h3>
                    <p class="mt-2">
                        <span class="px-4 py-2 bg-purple-100 text-purple-800 rounded-full text-sm font-bold">
                            {{ $test->category }}
                        </span>
                    </p>
                </div>

                <!-- Price -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500 uppercase">Price</h3>
                    <p class="mt-2 text-3xl font-bold text-green-600">${{ number_format($test->price, 2) }}</p>
                </div>

                <!-- Description -->
                @if($test->description)
                <div class="md:col-span-2">
                    <h3 class="text-sm font-medium text-gray-500 uppercase">Description</h3>
                    <p class="mt-2 text-gray-700 leading-relaxed">{{ $test->description }}</p>
                </div>
                @endif

                <!-- Status -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500 uppercase">Status</h3>
                    <p class="mt-2">
                        @if($test->is_active)
                            <span class="px-4 py-2 bg-green-100 text-green-800 rounded-full text-sm font-bold">
                                <i class="fas fa-check-circle"></i> Active
                            </span>
                        @else
                            <span class="px-4 py-2 bg-gray-100 text-gray-800 rounded-full text-sm font-bold">
                                <i class="fas fa-ban"></i> Inactive
                            </span>
                        @endif
                    </p>
                </div>

                <!-- Created At -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500 uppercase">Created</h3>
                    <p class="mt-2 text-sm text-gray-600">{{ $test->created_at->format('M d, Y H:i') }}</p>
                </div>

                <!-- Updated At -->
                <div>
                    <h3 class="text-sm font-medium text-gray-500 uppercase">Last Updated</h3>
                    <p class="mt-2 text-sm text-gray-600">{{ $test->updated_at->format('M d, Y H:i') }}</p>
                </div>
            </div>
        </div>

        <!-- Delete Button -->
        <div class="mt-6">
            <form action="{{ route('lab-tests-management.destroy', $test) }}" method="POST" 
                  onsubmit="return confirm('Are you sure you want to delete this lab test? This action cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 shadow-lg">
                    <i class="fas fa-trash mr-2"></i>Delete Lab Test
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

