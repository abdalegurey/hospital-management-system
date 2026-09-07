@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Medicine Categories</h1>
            <p class="text-gray-600 mt-1">Create and manage medicine category names used in pharmacy.</p>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">Add Category</h2>
                <form method="POST" action="{{ route('medicine-categories.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-md"
                               placeholder="e.g. Pharmacy">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-md"
                                  placeholder="Optional">{{ old('description') }}</textarea>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Add Category
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-xl font-bold">Category List</h2>
                    <span class="text-sm text-gray-500">{{ $categories->count() }} total</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Description</th>
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Medicines</th>
                                <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($categories as $category)
                                <tr>
                                    <td class="px-6 py-4 font-semibold">{{ $category->name }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $category->description ?: '-' }}</td>
                                    <td class="px-6 py-4 text-right">{{ $category->medicines_count }}</td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @php
                                            $editCategoryPayload = [
                                                'id' => $category->id,
                                                'name' => $category->name,
                                                'description' => $category->description ?? '',
                                            ];
                                        @endphp
                                        <button
                                            type="button"
                                            class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded hover:bg-blue-200 text-xs font-semibold edit-category-btn"
                                            data-category='@json($editCategoryPayload)'>
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </button>
                                        <form method="POST" action="{{ route('medicine-categories.destroy', $category) }}" class="inline-block ml-1"
                                              onsubmit="return confirm('Delete this category?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center px-3 py-1.5 bg-red-100 text-red-700 rounded hover:bg-red-200 text-xs font-semibold {{ $category->medicines_count > 0 ? 'opacity-50 cursor-not-allowed' : '' }}"
                                                    {{ $category->medicines_count > 0 ? 'disabled' : '' }}>
                                                <i class="fas fa-trash mr-1"></i>Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-gray-500">No categories found</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div id="editCategoryModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-lg w-full">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold">Edit Category</h3>
            <button type="button" onclick="closeCategoryModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form method="POST" id="editCategoryForm" action="">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category Name *</label>
                    <input type="text" name="name" id="edit_category_name" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" id="edit_category_description" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-md"></textarea>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" onclick="closeCategoryModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-save mr-1"></i>Update
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function closeCategoryModal() {
    const modal = document.getElementById('editCategoryModal');
    if (modal) modal.classList.add('hidden');
}

document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('editCategoryModal');
    const form = document.getElementById('editCategoryForm');

    document.querySelectorAll('.edit-category-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const raw = this.getAttribute('data-category');
            if (!raw || !form || !modal) return;

            let category;
            try {
                category = JSON.parse(raw);
            } catch (e) {
                console.error('Invalid category payload', e);
                return;
            }

            form.action = '{{ route("medicine-categories.update", ":id") }}'.replace(':id', category.id);
            document.getElementById('edit_category_name').value = category.name || '';
            document.getElementById('edit_category_description').value = category.description || '';
            modal.classList.remove('hidden');
        });
    });

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeCategoryModal();
        });
    }
});
</script>
@endsection

