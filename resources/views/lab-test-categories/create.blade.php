@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Add New Lab Test</h1>
            <p class="text-gray-600 mt-2">Create a new laboratory test with pricing</p>
        </div>

        @if ($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <h3 class="font-bold">Please fix the following errors:</h3>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('lab-test-categories.store') }}">
                @csrf

                <!-- Category -->
                <div class="mb-6">
                    <label for="category_name" class="block text-sm font-medium text-gray-700 mb-2">
                        Category <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="category_name" id="category_name" value="{{ old('category_name') }}" 
                           list="category-list" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                           placeholder="e.g., Biochemistry, Hematology, Serology">
                    <datalist id="category-list">
                        @foreach($categories as $category)
                            <option value="{{ $category }}">
                        @endforeach
                    </datalist>
                    <p class="text-xs text-gray-500 mt-1">Type a new category or select from existing ones</p>
                </div>

                <!-- Test Name -->
                <div class="mb-6">
                    <label for="test_name" class="block text-sm font-medium text-gray-700 mb-2">
                        Test Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="test_name" id="test_name" value="{{ old('test_name') }}" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                           placeholder="e.g., Complete Blood Count (CBC)">
                </div>

                <!-- Test Code -->
                <div class="mb-6">
                    <label for="test_code" class="block text-sm font-medium text-gray-700 mb-2">
                        Test Code (Optional)
                    </label>
                    <input type="text" name="test_code" id="test_code" value="{{ old('test_code') }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                           placeholder="e.g., CBC, LFT, RFT">
                </div>

                <!-- Price -->
                <div class="mb-6">
                    <label for="default_price" class="block text-sm font-medium text-gray-700 mb-2">
                        Default Price (USD) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-2 text-gray-500">$</span>
                        <input type="number" name="default_price" id="default_price" value="{{ old('default_price') }}" 
                               min="0" step="0.01" required
                               class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                               placeholder="0.00">
                    </div>
                </div>

                <!-- Description -->
                <div class="mb-6">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        Description (Optional)
                    </label>
                    <textarea name="description" id="description" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                              placeholder="Brief description of the test...">{{ old('description') }}</textarea>
                </div>

                <!-- Active Status -->
                <div class="mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))
                               class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-2 text-sm text-gray-700">Active (Available for doctors to request)</span>
                    </label>
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-3 justify-end">
                    <a href="{{ route('lab-test-categories.index') }}" class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Create Lab Test
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

