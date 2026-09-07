@php
    $fieldName = $fieldName ?? 'medicine_id';
    $medicines = $medicines ?? $availableMedicines ?? collect();
    $optionsPartial = $optionsPartial ?? 'pharmacist.partials.medicine-sale-option';
    $availLabel = $availLabel ?? 'Stock';
    $selectedId = $selectedId ?? null;
    $theme = $theme ?? 'blue';
    $compact = $compact ?? false;
    $medicineNameField = $medicineNameField ?? null;
    $medicineNameValue = $medicineNameValue ?? '';
    $required = $required ?? true;
    $emptyOptionLabel = $emptyOptionLabel ?? '-- Select Medicine --';
    $placeholder = $placeholder ?? 'Search medicine by name...';
    $focusRing = $theme === 'green' ? 'focus:ring-green-500 focus:border-green-500' : 'focus:ring-indigo-500 focus:border-indigo-500';
    $inputSize = $compact ? 'text-sm py-1.5' : 'text-sm py-2';
@endphp

@once
<style>
    .msc-picker { position: relative; }
    .msc-picker-input { padding-right: 2.25rem; }
    .msc-picker-toggle {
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
    .msc-picker-toggle:hover { color: #4b5563; }
    .msc-picker-list {
        max-height: 16rem;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    }
    .msc-picker-option {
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
    .msc-picker-option:hover,
    .msc-picker-option.is-active {
        background: #eef2ff;
    }
    .msc-picker-option-code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.75rem;
        color: #4f46e5;
        font-weight: 600;
    }
    .msc-picker-option-name {
        color: #111827;
        font-weight: 600;
        line-height: 1.25;
    }
    .msc-picker-option-meta {
        font-size: 0.6875rem;
        color: #6b7280;
    }
    .msc-picker-empty {
        padding: 0.75rem;
        font-size: 0.875rem;
        color: #6b7280;
        text-align: center;
    }
    .msc-picker mark {
        background: #fef08a;
        border-radius: 0.125rem;
        padding: 0 0.125rem;
    }
    .medicine-select.msc-native-select {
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
<script src="{{ asset('assets/js/medicine-search-combobox.js') }}?v=6"></script>
@endonce

<div class="msc-picker medicine-search-combobox w-full" data-theme="{{ $theme }}" @if(!$required) data-allow-empty="true" @endif>
    <select name="{{ $fieldName }}"
            class="medicine-select msc-native-select"
            @if($required) required @endif
            tabindex="-1"
            aria-hidden="true">
        <option value="">{{ $emptyOptionLabel }}</option>
        @foreach($medicines as $medicine)
            @php
                $itemAvail = $medicine->effective_stock_for_edit ?? $medicine->stock_quantity;
            @endphp
            @include($optionsPartial, [
                'medicine' => $medicine,
                'avail' => $itemAvail,
                'availLabel' => $availLabel,
                'selected' => $selectedId && (int) $selectedId === (int) $medicine->id,
                'selectedMedicineId' => $selectedId,
            ])
        @endforeach
    </select>

    <div class="relative">
        <input type="text"
               class="msc-input msc-picker-input w-full px-3 {{ $inputSize }} border border-gray-300 rounded-md {{ $focusRing }} focus:ring-2 focus:outline-none bg-white"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               spellcheck="false"
               aria-label="Search medicine"
               aria-autocomplete="list"
               role="combobox"
               aria-expanded="false">
        <button type="button"
                class="msc-picker-toggle"
                tabindex="-1"
                aria-label="Show medicines">
            <i class="fas fa-chevron-down text-xs"></i>
        </button>
    </div>

    <ul class="msc-list msc-picker-list hidden" role="listbox"></ul>

    @if($medicineNameField)
        <input type="hidden"
               name="{{ $medicineNameField }}"
               class="medicine-name-hidden"
               value="{{ $medicineNameValue }}">
    @endif
</div>
