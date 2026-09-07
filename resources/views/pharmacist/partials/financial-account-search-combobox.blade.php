@php
    $accounts = $accounts ?? $financialAccounts ?? collect();
    $fieldName = $fieldName ?? 'financial_account_id';
    $pickerKey = $pickerKey ?? 'walk-in-financial-account';
    $selectedId = $selectedId ?? old($fieldName);
    $placeholder = $placeholder ?? 'Search account by name or number...';
    $helpText = $helpText ?? 'Select which account will receive this payment';
    $required = $required ?? true;
    $inputClass = $inputClass ?? 'finance-searchable-picker-input w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500';

    $accountPickerItems = $accounts->map(function ($account) {
        $number = $account->account_number ? '#' . $account->account_number : null;
        $metaParts = array_filter([
            $number,
            $account->account_type ?? null,
        ]);

        return [
            'id' => $account->id,
            'label' => $account->account_name,
            'meta' => implode(' · ', $metaParts),
        ];
    })->values();

    $valueId = $pickerKey . '-value';
    $searchId = $pickerKey . '-search';
    $listId = $pickerKey . '-list';
    $toggleId = $pickerKey . '-toggle';
@endphp

@include('finance.partials.searchable-combobox')

<div class="finance-searchable-picker">
    <input type="hidden"
           name="{{ $fieldName }}"
           id="{{ $valueId }}"
           value="{{ $selectedId }}"
           @if($required) required @endif>
    <div class="relative">
        <input type="text"
               id="{{ $searchId }}"
               class="{{ $inputClass }}"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               role="combobox"
               aria-expanded="false"
               aria-controls="{{ $listId }}">
        <button type="button"
                id="{{ $toggleId }}"
                class="finance-searchable-picker-toggle"
                tabindex="-1"
                aria-label="Show accounts">
            <i class="fas fa-chevron-down text-xs"></i>
        </button>
    </div>
    <ul id="{{ $listId }}" class="finance-searchable-picker-list hidden" role="listbox"></ul>
</div>

@if($accounts->isEmpty())
    <p class="text-xs text-red-600 mt-1">Please create a financial account first.</p>
@else
    <p class="text-xs text-gray-500 mt-1">{{ $helpText }}</p>
@endif

<script>
(function () {
    const cfg = {
        key: @json($pickerKey),
        hiddenInput: document.getElementById(@json($valueId)),
        searchInput: document.getElementById(@json($searchId)),
        listEl: document.getElementById(@json($listId)),
        toggleBtn: document.getElementById(@json($toggleId)),
        items: @json($accountPickerItems),
        selectedId: @json($selectedId),
    };

    function bootFinancialAccountPicker() {
        if (!cfg.hiddenInput || !cfg.searchInput || !cfg.listEl || typeof initFinanceSearchablePicker !== 'function') {
            return;
        }
        initFinanceSearchablePicker(cfg);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootFinancialAccountPicker);
    } else {
        bootFinancialAccountPicker();
    }
})();
</script>
