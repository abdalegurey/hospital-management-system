@php
    $fieldName = $fieldName ?? 'category';
    $fieldId = $fieldId ?? $fieldName;
    $categories = $categories ?? collect();
    $selectedValue = $selectedValue ?? null;
    $valueKey = $valueKey ?? 'name';
    $placeholder = $placeholder ?? 'Search category...';
    $allLabel = $allLabel ?? 'All Categories';
@endphp

@once
<style>
    .csc-picker { position: relative; }
    .csc-picker-input { padding-right: 2.25rem; }
    .csc-picker-toggle {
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
    .csc-picker-toggle:hover { color: #4b5563; }
    .csc-picker-list {
        max-height: 14rem;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    }
    .csc-picker-option {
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
    .csc-picker-option:hover,
    .csc-picker-option.is-active {
        background: #eff6ff;
    }
    .csc-picker-option-name {
        color: #111827;
        font-weight: 600;
        line-height: 1.25;
    }
    .csc-picker-option-meta {
        font-size: 0.6875rem;
        color: #6b7280;
    }
    .csc-picker-empty {
        padding: 0.75rem;
        font-size: 0.875rem;
        color: #6b7280;
        text-align: center;
    }
    .csc-picker mark {
        background: #fef08a;
        border-radius: 0.125rem;
        padding: 0 0.125rem;
    }
    .category-select.csc-native-select {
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
<script src="{{ asset('assets/js/category-search-combobox.js') }}?v=2"></script>
@endonce

<div class="csc-picker category-search-combobox w-full" data-allow-empty="true">
    <select name="{{ $fieldName }}"
            id="{{ $fieldId }}"
            class="category-select csc-native-select"
            tabindex="-1"
            aria-hidden="true">
        <option value="">{{ $allLabel }}</option>
        @foreach($categories as $category)
            @include('pharmacist.partials.category-option', [
                'category' => $category,
                'valueKey' => $valueKey,
                'selected' => $selectedValue && (string) $selectedValue === (string) $category->{$valueKey},
            ])
        @endforeach
    </select>

    <div class="relative">
        <input type="text"
               class="csc-input csc-picker-input w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none bg-white"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               spellcheck="false"
               aria-label="Search category"
               aria-autocomplete="list"
               role="combobox"
               aria-expanded="false">
        <button type="button"
                class="csc-picker-toggle"
                tabindex="-1"
                aria-label="Show categories">
            <i class="fas fa-chevron-down text-xs"></i>
        </button>
    </div>

    <ul class="csc-list csc-picker-list hidden" role="listbox"></ul>
</div>
