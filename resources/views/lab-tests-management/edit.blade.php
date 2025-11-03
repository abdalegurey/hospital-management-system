@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">✏️ Edit Lab Test</h1>
            <p class="text-gray-600 mt-2">Update laboratory test information</p>
        </div>

        @if ($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <h3 class="font-bold">Please fix the following errors:</h3>
                <ul class="list-disc list-inside mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow-lg p-8">
            <form method="POST" action="{{ route('lab-tests-management.update', $test) }}">
                @csrf
                @method('PUT')

                <!-- Test Name -->
                <div class="mb-6">
                    <label for="test_name" class="block text-sm font-bold text-gray-700 mb-2">
                        Test Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="test_name" id="test_name" value="{{ old('test_name', $test->test_name) }}" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>

                <!-- Category -->
                <div class="mb-6">
                    <label for="category" class="block text-sm font-bold text-gray-700 mb-2">
                        Category <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="category" id="category" value="{{ old('category', $test->category) }}" 
                           list="category-list" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <datalist id="category-list">
                        @foreach($categories as $category)
                            <option value="{{ $category }}">
                        @endforeach
                        <option value="Biochemistry">
                        <option value="Hematology">
                        <option value="Serology">
                        <option value="Microbiology">
                        <option value="Immunology">
                        <option value="Pathology">
                        <option value="Radiology">
                    </datalist>
                </div>

                <!-- Price -->
                <div class="mb-6">
                    <label for="price" class="block text-sm font-bold text-gray-700 mb-2">
                        Price (USD) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-4 top-3 text-gray-500 text-lg font-bold">$</span>
                        <input type="number" name="price" id="price" value="{{ old('price', $test->price) }}" 
                               min="0" step="0.01" required
                               class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-lg">
                    </div>
                </div>

                <!-- Description -->
                <div class="mb-6">
                    <label for="description" class="block text-sm font-bold text-gray-700 mb-2">
                        Description (Optional)
                    </label>
                    <textarea name="description" id="description" rows="4"
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">{{ old('description', $test->description) }}</textarea>
                </div>

                <!-- Active Status -->
                <div class="mb-8">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $test->is_active))
                               class="h-5 w-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="ml-3 text-sm font-medium text-gray-700">
                            Active (Available for doctors to request)
                        </span>
                    </label>
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-4 justify-end border-t pt-6">
                    <a href="{{ route('lab-tests-management.index') }}" 
                       class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 font-medium shadow">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                    <button type="submit" 
                            class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium shadow-lg">
                        <i class="fas fa-save mr-2"></i>Update Lab Test
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

