@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Edit Type of Medicine</h1>
            <p class="text-gray-600 mt-2">Update medicine type information</p>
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

        <!-- Form -->
        <div class="bg-white rounded-lg shadow">
            <form method="POST" action="{{ route('type-of-medicines.update', $typeOfMedicine) }}" class="p-6">
                @csrf
                @method('PUT')

                <!-- Type Name -->
                <div class="mb-6">
                    <label for="type_name" class="block text-sm font-medium text-gray-700 mb-2">
                        Type Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="type_name" id="type_name" required 
                           value="{{ old('type_name', $typeOfMedicine->type_name) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('type_name') border-red-500 @enderror"
                           placeholder="e.g., Tablets, Syrups, Injections, Capsules">
                    @error('type_name')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Status -->
                <div class="mb-6">
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select name="status" id="status" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('status') border-red-500 @enderror">
                        <option value="">-- Select Status --</option>
                        <option value="active" @selected(old('status', $typeOfMedicine->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $typeOfMedicine->status) === 'inactive')>Inactive</option>
                    </select>
                    @error('status')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Info Box -->
                <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-blue-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-700">
                                <strong>Created by:</strong> {{ $typeOfMedicine->creator ? $typeOfMedicine->creator->name : 'System' }}<br>
                                <strong>Created at:</strong> {{ $typeOfMedicine->created_at->format('M d, Y h:i A') }}<br>
                                <strong>Medicines using this type:</strong> {{ $typeOfMedicine->medicines()->count() }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex justify-end gap-4">
                    <a href="{{ route('type-of-medicines.index') }}" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i>Update Type
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection











