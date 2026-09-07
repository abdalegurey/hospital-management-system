@php
    $fieldName = $fieldName ?? 'type_of_medicine_id';
    $fieldId = $fieldId ?? null;
    $types = $types ?? $typeOfMedicines ?? collect();
    $selectedId = $selectedId ?? null;
    $placeholder = $placeholder ?? 'Search type...';
    $emptyLabel = $emptyLabel ?? 'Select type';
    $required = $required ?? false;
    $compact = $compact ?? false;
    $theme = $theme ?? 'blue';
    $inputPad = $compact ? 'px-3 py-2 text-sm' : 'px-4 py-2';
    $ringClass = ($theme ?? 'blue') === 'green' ? 'focus:ring-green-500 focus:border-green-500' : 'focus:ring-blue-500 focus:border-blue-500';
@endphp

@once
<style>
    .tomsc-picker { position: relative; }
    .tomsc-picker-input { padding-right: 2.25rem; }
    .tomsc-picker-toggle {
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
    .tomsc-picker-toggle:hover { color: #4b5563; }
    .tomsc-picker-list {
        max-height: 14rem;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    }
    .tomsc-picker-option {
        display: block;
        width: 100%;
        text-align: left;
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
        border: none;
        background: transparent;
        cursor: pointer;
    }
    .tomsc-picker-option:hover,
    .tomsc-picker-option.is-active {
        background: #eff6ff;
    }
    .tomsc-picker-option-name {
        color: #111827;
        font-weight: 600;
        line-height: 1.25;
    }
    .tomsc-picker-empty {
        padding: 0.75rem;
        font-size: 0.875rem;
        color: #6b7280;
        text-align: center;
    }
    .tomsc-picker mark {
        background: #fef08a;
        border-radius: 0.125rem;
        padding: 0 0.125rem;
    }
    .tom-select.tomsc-native-select {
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
<script src="{{ asset('assets/js/type-of-medicine-search-combobox.js') }}?v=1"></script>
@endonce

<div class="tomsc-picker type-of-medicine-search-combobox w-full">
    <select name="{{ $fieldName }}"
            @if($fieldId) id="{{ $fieldId }}" @endif
            class="tom-select tomsc-native-select"
            tabindex="-1"
            aria-hidden="true"
            @if($required) required @endif>
        <option value="">{{ $emptyLabel }}</option>
        @foreach($types as $type)
            @include('pharmacist.partials.type-of-medicine-option', [
                'type' => $type,
                'selectedId' => $selectedId,
            ])
        @endforeach
    </select>

    <div class="relative">
        <input type="text"
               class="tomsc-input tomsc-picker-input w-full border border-gray-300 rounded-lg {{ $inputPad }} {{ $ringClass }} focus:outline-none bg-white"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               spellcheck="false"
               aria-label="Search type of medicine"
               aria-autocomplete="list"
               role="combobox"
               aria-expanded="false">
        <button type="button"
                class="tomsc-picker-toggle"
                tabindex="-1"
                aria-label="Show medicine types">
            <i class="fas fa-chevron-down text-xs"></i>
        </button>
    </div>

    <ul class="tomsc-list tomsc-picker-list hidden" role="listbox"></ul>
</div>
