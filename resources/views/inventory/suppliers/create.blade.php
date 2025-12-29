@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('inventory.suppliers.index') }}" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left"></i> Back to Suppliers
                </a>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">➕ Add New Supplier</h1>
            <p class="text-gray-600 mt-1">Register a new supplier for inventory purchases</p>
        </div>

        <!-- Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('inventory.suppliers.store') }}">
                @csrf

                <div class="space-y-6">
                    <!-- Supplier Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Supplier Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               name="name" 
                               value="{{ old('name') }}"
                               required
                               class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Contact person name">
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
                               value="{{ old('company_name') }}"
                               class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Company or business name">
                        @error('company_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Contact Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Phone
                            </label>
                            <input type="text" 
                                   name="phone" 
                                   value="{{ old('phone') }}"
                                   class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Phone number">
                            @error('phone')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Email
                            </label>
                            <input type="email" 
                                   name="email" 
                                   value="{{ old('email') }}"
                                   class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Email address">
                            @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Location -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                City
                            </label>
                            <input type="text" 
                                   name="city" 
                                   value="{{ old('city') }}"
                                   class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="City">
                            @error('city')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Country
                            </label>
                            <input type="text" 
                                   name="country" 
                                   value="{{ old('country', 'Somalia') }}"
                                   class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            @error('country')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Address -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Address
                        </label>
                        <textarea name="address" 
                                  rows="2"
                                  class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Street address">{{ old('address') }}</textarea>
                        @error('address')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Notes
                        </label>
                        <textarea name="notes" 
                                  rows="3"
                                  class="w-full border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Additional notes about the supplier...">{{ old('notes') }}</textarea>
                        @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold">
                            <i class="fas fa-save mr-2"></i>Create Supplier
                        </button>
                        <a href="{{ route('inventory.suppliers.index') }}" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-semibold">
                            Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection








