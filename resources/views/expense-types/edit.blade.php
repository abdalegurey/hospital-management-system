@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Edit Expense Type</h1>
            <a href="{{ route('expense-types.index') }}"
               class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-arrow-left mr-1"></i> Back
            </a>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('expense-types.update', $expenseType) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Expense Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="expense_name" value="{{ old('expense_name', $expenseType->expense_name) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('expense_name') border-red-500 @enderror">
                    @error('expense_name')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Category
                    </label>
                    <div class="flex gap-2">
                        <select name="category" id="category_select"
                                class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('category') border-red-500 @enderror">
                            <option value="">-- Select Category --</option>
                            @foreach($allCategories as $cat)
                                <option value="{{ $cat }}" {{ old('category', $expenseType->category ?? 'operational') === $cat ? 'selected' : '' }}>
                                    {{ ucfirst(str_replace('_', ' ', $cat)) }}
                                </option>
                            @endforeach
                            <option value="__new__">+ Create New Category</option>
                        </select>
                        <input type="text" name="" id="category_custom"
                               value="{{ old('category_custom') }}"
                               class="hidden flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                               placeholder="Enter new category name">
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        <a href="#" id="create_category_link" class="text-blue-600 hover:text-blue-800 underline">
                            <i class="fas fa-plus-circle mr-1"></i>Create new category
                        </a>
                    </p>
                    @error('category')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const categorySelect = document.getElementById('category_select');
                        const categoryCustom = document.getElementById('category_custom');
                        const createCategoryLink = document.getElementById('create_category_link');
                        const form = document.querySelector('form');
                        
                        // Handle select change
                        categorySelect.addEventListener('change', function() {
                            if (this.value === '__new__') {
                                this.classList.add('hidden');
                                categoryCustom.classList.remove('hidden');
                                categoryCustom.focus();
                                categorySelect.name = ''; // Remove name so it's not submitted
                                categoryCustom.name = 'category_custom'; // Ensure custom has name
                            } else {
                                categoryCustom.classList.add('hidden');
                                this.classList.remove('hidden');
                                categoryCustom.value = '';
                                categorySelect.name = 'category'; // Restore name
                                categoryCustom.name = ''; // Remove custom name
                            }
                        });
                        
                        // Handle create category link click
                        createCategoryLink.addEventListener('click', function(e) {
                            e.preventDefault();
                            categorySelect.value = '__new__';
                            categorySelect.dispatchEvent(new Event('change'));
                        });
                    });
                </script>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Affected Account
                    </label>
                    <select name="affected_account_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('affected_account_id') border-red-500 @enderror">
                        <option value="">-- Select Account --</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" 
                                    {{ old('affected_account_id', $expenseType->affected_account_id) == $account->id ? 'selected' : '' }}>
                                {{ $account->account_name }} 
                                @if($account->account_number)(#{{ $account->account_number }})@endif 
                                ({{ $account->account_type }})
                            </option>
                        @endforeach
                    </select>
                    @error('affected_account_id')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select name="status"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="active" {{ old('status', $expenseType->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $expenseType->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                    <a href="{{ route('expense-types.index') }}"
                       class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-1"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection












