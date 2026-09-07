@php
    $fieldName = $fieldName ?? 'user_id';
    $fieldId = $fieldId ?? $fieldName;
    $staff = $staff ?? collect();
    $employees = $employees ?? null;
    $selectedId = $selectedId ?? null;
    $required = $required ?? false;
    $placeholder = $placeholder ?? 'Search employee by name or role...';
    $allLabel = $allLabel ?? 'All Employees';
    $inputClass = $inputClass ?? '';
    $useSalaryEmployees = $employees !== null;
@endphp

@once
<style>
    .esc-picker { position: relative; }
    .esc-picker-input { padding-right: 2.25rem; }
    .esc-picker-toggle {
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
    .esc-picker-toggle:hover { color: #4b5563; }
    .esc-picker-list {
        max-height: 16rem;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    }
    .esc-picker-option {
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
    .esc-picker-option:hover,
    .esc-picker-option.is-active {
        background: #eff6ff;
    }
    .esc-picker-option-name {
        color: #111827;
        font-weight: 600;
        line-height: 1.25;
    }
    .esc-picker-option-meta {
        font-size: 0.6875rem;
        color: #6b7280;
    }
    .esc-picker-empty {
        padding: 0.75rem;
        font-size: 0.875rem;
        color: #6b7280;
        text-align: center;
    }
    .esc-picker mark {
        background: #fef08a;
        border-radius: 0.125rem;
        padding: 0 0.125rem;
    }
    .employee-select.esc-native-select {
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
<script src="{{ asset('assets/js/employee-search-combobox.js') }}?v=1"></script>
@endonce

<div class="esc-picker employee-search-combobox w-full">
    <select name="{{ $fieldName }}"
            id="{{ $fieldId }}"
            class="employee-select esc-native-select {{ $inputClass }}"
            @if($required) required @endif
            tabindex="-1"
            aria-hidden="true">
        <option value="">{{ $allLabel }}</option>
        @if($useSalaryEmployees)
            @foreach($employees as $emp)
                @if(!data_get($emp, 'id'))
                    @continue
                @endif
                @php
                    $empId = data_get($emp, 'id') ?? data_get($emp, 'user_id') ?? '';
                    $isSelected = $selectedId && (
                        (string) $selectedId === (string) data_get($emp, 'id') ||
                        (string) $selectedId === (string) data_get($emp, 'user_id')
                    );
                @endphp
                @include('hr.partials.salary-employee-option', [
                    'emp' => $emp,
                    'selected' => $isSelected,
                ])
            @endforeach
        @else
            @foreach($staff as $user)
                @include('hr.partials.employee-option', [
                    'user' => $user,
                    'selected' => $selectedId && (int) $selectedId === (int) $user->id,
                ])
            @endforeach
        @endif
    </select>

    <div class="relative">
        <input type="text"
               class="esc-input esc-picker-input w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none bg-white"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               spellcheck="false"
               aria-label="Search employee"
               aria-autocomplete="list"
               role="combobox"
               aria-expanded="false">
        <button type="button"
                class="esc-picker-toggle"
                tabindex="-1"
                aria-label="Show employees">
            <i class="fas fa-chevron-down text-xs"></i>
        </button>
    </div>

    <ul class="esc-list esc-picker-list hidden" role="listbox"></ul>
</div>
