@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('inventory.suppliers.show', $supplier) }}" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left"></i> Back to Supplier
                </a>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">✏️ Edit Supplier</h1>
            <p class="text-gray-600 mt-1">{{ $supplier->name }}</p>
        </div>

        <!-- Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('inventory.suppliers.update', $supplier) }}">
                @csrf
                @method('PUT')

                <div class="space-y-6">
                    <!-- Supplier Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Supplier Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               name="name" 
                               value="{{ old('name', $supplier->name) }}"
                               required
                               class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Company Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Company Name
                        </label>
                        <input type="text" 
                               name="company_name" 
                               value="{{ old('company_name', $supplier->company_name) }}"
                               class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        @error('company_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Contact Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                            <input type="text" 
                                   name="phone" 
                                   value="{{ old('phone', $supplier->phone) }}"
                                   class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            @error('phone')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" 
                                   name="email" 
                                   value="{{ old('email', $supplier->email) }}"
                                   class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Location -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">City</label>
                            <input type="text" 
                                   name="city" 
                                   value="{{ old('city', $supplier->city) }}"
                                   class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            @error('city')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Country</label>
                            <input type="text" 
                                   name="country" 
                                   value="{{ old('country', $supplier->country) }}"
                                   class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            @error('country')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Address -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                        <textarea name="address" 
                                  rows="2"
                                  class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">{{ old('address', $supplier->address) }}</textarea>
                        @error('address')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status <span class="text-red-500">*</span></label>
                        <select name="status" 
                                required
                                class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            <option value="active" {{ old('status', $supplier->status) == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status', $supplier->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        @error('status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea name="notes" 
                                  rows="3"
                                  class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">{{ old('notes', $supplier->notes) }}</textarea>
                        @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold">
                            <i class="fas fa-save mr-2"></i>Update Supplier
                        </button>
                        <a href="{{ route('inventory.suppliers.show', $supplier) }}" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold">
                            Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection








