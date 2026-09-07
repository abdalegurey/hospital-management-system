@php
    $selected = $selected ?? false;
    $searchName = strtolower(str_replace('_', ' ', $value . ' ' . $label));
@endphp
<option value="{{ $value }}"
        data-role-label="{{ $label }}"
        data-display="{{ $label }}"
        data-name="{{ $searchName }}"
        {{ $selected ? 'selected' : '' }}>
{{ $label }}
</option>
