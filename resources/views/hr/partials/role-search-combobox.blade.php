@php
    $fieldName = $fieldName ?? 'role';
    $fieldId = $fieldId ?? $fieldName;
    $selectedValue = $selectedValue ?? null;
    $placeholder = $placeholder ?? 'Search role...';
    $allLabel = $allLabel ?? 'All Roles';
    $roles = $roles ?? [
        'Admin' => 'Admin',
        'Doctor' => 'Doctor',
        'Radiologist' => 'Radiologist',
        'Receptionist' => 'Receptionist',
        'Finance_Officer' => 'Finance Officer',
        'Pharmacist' => 'Pharmacist',
        'HR_Manager' => 'HR Manager',
        'Lab_Technician' => 'Lab Technician',
        'Nurse' => 'Nurse',
        'Accountant' => 'Accountant',
        'Guard' => 'Guard',
        'Security' => 'Security',
        'Watchman' => 'Watchman',
        'transplant_hear_doctor' => 'Transplant Hair Doctor',
        'User' => 'User',
        'Videographer' => 'Videographer',
        'Marketer' => 'Marketer',
        'Anesthesia_Technician' => 'Anesthesia Technician',
    ];
@endphp

@once
<style>
    .rsc-picker { position: relative; }
    .rsc-picker-input { padding-right: 2.25rem; }
    .rsc-picker-toggle {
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
    .rsc-picker-toggle:hover { color: #4b5563; }
    .rsc-picker-list {
        max-height: 14rem;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    }
    .rsc-picker-option {
        display: flex;
        width: 100%;
        text-align: left;
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
        border: none;
        background: transparent;
        cursor: pointer;
    }
    .rsc-picker-option:hover,
    .rsc-picker-option.is-active {
        background: #eff6ff;
    }
    .rsc-picker-option-name {
        color: #111827;
        font-weight: 600;
        line-height: 1.25;
    }
    .rsc-picker-empty {
        padding: 0.75rem;
        font-size: 0.875rem;
        color: #6b7280;
        text-align: center;
    }
    .rsc-picker mark {
        background: #fef08a;
        border-radius: 0.125rem;
        padding: 0 0.125rem;
    }
    .role-select.rsc-native-select {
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
<script src="{{ asset('assets/js/role-search-combobox.js') }}?v=1"></script>
@endonce

<div class="rsc-picker role-search-combobox w-full">
    <select name="{{ $fieldName }}"
            id="{{ $fieldId }}"
            class="role-select rsc-native-select"
            tabindex="-1"
            aria-hidden="true">
        <option value="">{{ $allLabel }}</option>
        @foreach($roles as $value => $label)
            @include('hr.partials.role-option', [
                'value' => $value,
                'label' => $label,
                'selected' => $selectedValue && (string) $selectedValue === (string) $value,
            ])
        @endforeach
    </select>

    <div class="relative">
        <input type="text"
               class="rsc-input rsc-picker-input w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none bg-white"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               spellcheck="false"
               aria-label="Search role"
               aria-autocomplete="list"
               role="combobox"
               aria-expanded="false">
        <button type="button"
                class="rsc-picker-toggle"
                tabindex="-1"
                aria-label="Show roles">
            <i class="fas fa-chevron-down text-xs"></i>
        </button>
    </div>

    <ul class="rsc-list rsc-picker-list hidden" role="listbox"></ul>
</div>
