@php
    $fieldName = $fieldName ?? 'customer_id';
    $fieldId = $fieldId ?? 'customer-select';
    $customers = $customers ?? collect();
    $selectedId = $selectedId ?? old('customer_id');
    $required = $required ?? false;
    $placeholder = $placeholder ?? 'Search customer by name or phone...';
    $allLabel = $allLabel ?? '-- Select Existing Customer --';
    $theme = $theme ?? 'green';
    $focusRing = $theme === 'green' ? 'focus:ring-green-500 focus:border-green-500' : 'focus:ring-blue-500 focus:border-blue-500';
    $activeBg = $theme === 'green' ? '#ecfdf5' : '#eff6ff';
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
        max-height: 16rem;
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
        background: {{ $activeBg }};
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
    .customer-select.csc-native-select {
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
<script src="{{ asset('assets/js/customer-search-combobox.js') }}?v=1"></script>
@endonce

<div class="csc-picker customer-search-combobox w-full" data-theme="{{ $theme }}">
    <select name="{{ $fieldName }}"
            id="{{ $fieldId }}"
            class="customer-select csc-native-select"
            @if($required) required @endif
            tabindex="-1"
            aria-hidden="true">
        <option value="">{{ $allLabel }}</option>
        @foreach($customers as $customer)
            @php
                $name = $customer->name ?? 'Unnamed';
                $phone = $customer->phone ?? '';
                $display = trim($name . ($phone ? ' — ' . $phone : ''));
            @endphp
            <option value="{{ $customer->id }}"
                    data-name="{{ $name }}"
                    data-phone="{{ $phone }}"
                    data-customer-label="{{ $name }}"
                    data-display="{{ $display }}"
                    {{ $selectedId && (int) $selectedId === (int) $customer->id ? 'selected' : '' }}>
                {{ $display ?: 'Unnamed' }}
            </option>
        @endforeach
    </select>

    <div class="relative">
        <input type="text"
               class="csc-input csc-picker-input w-full px-4 py-2 border border-gray-300 rounded-md {{ $focusRing }} focus:ring-2 focus:outline-none bg-white"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               spellcheck="false"
               aria-label="Search customer"
               aria-autocomplete="list"
               role="combobox"
               aria-expanded="false">
        <button type="button"
                class="csc-picker-toggle"
                tabindex="-1"
                aria-label="Show customers">
            <i class="fas fa-chevron-down text-xs"></i>
        </button>
    </div>

    <ul class="csc-list csc-picker-list hidden" role="listbox"></ul>
</div>
