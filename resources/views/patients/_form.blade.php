@php
    $genderValue = old('gender', optional($patient)->gender);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="md:col-span-2">
        <label for="name" class="block text-sm font-semibold text-gray-700 mb-1">
            Full Name <span class="text-red-500">*</span>
        </label>
        <input type="text" name="name" id="name"
               value="{{ old('name', optional($patient)->name) }}"
               class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500"
               required>
        @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="age" class="block text-sm font-semibold text-gray-700 mb-1">
            Age <span class="text-red-500">*</span>
        </label>
        <input type="number" name="age" id="age" min="0" max="130"
               value="{{ old('age', optional($patient)->calculated_age) }}"
               class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500"
               required>
        @error('age') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="gender" class="block text-sm font-semibold text-gray-700 mb-1">
            Gender <span class="text-red-500">*</span>
        </label>
        <select name="gender" id="gender"
                class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500"
                required>
            <option value="">Select</option>
            <option value="Male" @selected($genderValue === 'Male')>Male</option>
            <option value="Female" @selected($genderValue === 'Female')>Female</option>
            <option value="Other" @selected($genderValue === 'Other')>Other</option>
        </select>
        @error('gender') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label for="address" class="block text-sm font-semibold text-gray-700 mb-1">
            Address <span class="text-red-500">*</span>
        </label>
        <textarea name="address" id="address" rows="3"
                  class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500"
                  required>{{ old('address', optional($patient)->address) }}</textarea>
        @error('address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="phone_number" class="block text-sm font-semibold text-gray-700 mb-1">
            Phone Number
        </label>
        <input type="text" name="phone_number" id="phone_number"
               value="{{ old('phone_number', optional($patient)->phone) }}"
               class="w-full rounded-lg border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
        @error('phone_number') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
</div>

