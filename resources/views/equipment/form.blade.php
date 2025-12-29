@csrf

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700">Equipment Name <span class="text-red-500">*</span></label>
        <input type="text" name="name" value="{{ old('name', $equipment->name ?? '') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Category / Type</label>
        <input type="text" name="category" value="{{ old('category', $equipment->category ?? '') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        @error('category') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Rental Price Type <span class="text-red-500">*</span></label>
        <select name="rental_price_type"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                required>
            @foreach($priceTypes as $value => $label)
                <option value="{{ $value }}" @selected(old('rental_price_type', $equipment->rental_price_type ?? 'per_day') === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('rental_price_type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Rental Price <span class="text-red-500">*</span></label>
        <input type="number" step="0.01" min="0" name="rental_price"
               value="{{ old('rental_price', $equipment->rental_price ?? 0) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
        @error('rental_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700">Status <span class="text-red-500">*</span></label>
        <select name="status"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                required>
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(old('status', $equipment->status ?? 'Available') === $status)>
                    {{ $status }}
                </option>
            @endforeach
        </select>
        @error('status') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm font-medium text-gray-700">Notes</label>
        <textarea name="notes" rows="3"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('notes', $equipment->notes ?? '') }}</textarea>
        @error('notes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
</div>

<div class="mt-6 flex justify-end gap-3">
    <a href="{{ route('equipment.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
        Cancel
    </a>
    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
        {{ $submitLabel }}
    </button>
</div>





