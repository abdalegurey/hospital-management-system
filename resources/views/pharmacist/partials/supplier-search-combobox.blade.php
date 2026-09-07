@php
    $fieldName = $fieldName ?? 'supplier_id';
    $fieldId = $fieldId ?? $fieldName;
    $suppliers = $suppliers ?? collect();
    $selectedId = $selectedId ?? null;
    $required = $required ?? true;
    $inputClass = $inputClass ?? '';
    $theme = $theme ?? 'blue';
    $inputBorderClass = $theme === 'green'
        ? 'border border-gray-300 rounded-md focus:ring-2 focus:ring-green-500 focus:border-green-500'
        : 'border-2 border-blue-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500';
@endphp

@once
<style>
    .ssc-picker { position: relative; }
    .ssc-picker-input { padding-right: 2.25rem; }
    .ssc-picker-toggle {
        position: absolute;
        right: 0.5rem;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
        padding: 0.25rem;
        line-height: 1;
        background: transparent;
        border: none;
        cursor: pointer;
    }
    .ssc-picker-toggle:hover { color: #4b5563; }
    .ssc-picker-list {
        max-height: 16rem;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 0.375rem;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
    }
    .ssc-picker-option {
        display: flex;
        flex-direction: column;
        gap: 0.125rem;
        width: 100%;
        text-align: left;
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
        border: none;
        background: transparent;
        cursor: pointer;
    }
    .ssc-picker-option:hover,
    .ssc-picker-option.is-active {
        background: #e5e7eb;
    }
    .ssc-picker-option-name {
        color: #111827;
        font-weight: 600;
        line-height: 1.25;
    }
    .ssc-picker-option-meta {
        font-size: 0.6875rem;
        color: #6b7280;
    }
    .ssc-picker-empty {
        padding: 0.75rem;
        font-size: 0.875rem;
        color: #6b7280;
        text-align: center;
    }
    .ssc-picker mark {
        background: #fef08a;
        border-radius: 0.125rem;
        padding: 0 0.125rem;
    }
    .supplier-select.ssc-native-select {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }
</style>
<script src="{{ asset('assets/js/supplier-search-combobox.js') }}?v=2"></script>
@endonce

<div class="ssc-picker supplier-search-combobox w-full">
    <select name="{{ $fieldName }}"
            id="{{ $fieldId }}"
            class="supplier-select ssc-native-select @error($fieldName) border-red-500 @enderror"
            @if($required) required @endif
            tabindex="-1"
            aria-hidden="true">
        <option value="">-- Select Supplier --</option>
        @foreach($suppliers as $supplier)
            @include('pharmacist.partials.supplier-option', [
                'supplier' => $supplier,
                'selected' => $selectedId && (int) $selectedId === (int) $supplier->id,
            ])
        @endforeach
    </select>

    <div class="relative">
        <input type="text"
               class="ssc-input ssc-picker-input w-full px-4 py-2 {{ $inputBorderClass }} focus:outline-none bg-white {{ $inputClass }}"
               placeholder="Search supplier by name, company, or phone..."
               autocomplete="off"
               spellcheck="false"
               aria-label="Search supplier"
               aria-autocomplete="list"
               role="combobox"
               aria-expanded="false">
        <button type="button"
                class="ssc-picker-toggle"
                tabindex="-1"
                aria-label="Show suppliers">
            <i class="fas fa-chevron-down text-xs"></i>
        </button>
    </div>

    <ul class="ssc-list ssc-picker-list hidden" role="listbox"></ul>
</div>
