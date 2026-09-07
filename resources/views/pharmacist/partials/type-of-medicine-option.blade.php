@php
    $label = $type->type_name;
    $isSelected = false;
    if (!empty($selected)) {
        $isSelected = true;
    } elseif (isset($selectedId) && $selectedId !== null && $selectedId !== '') {
        $isSelected = (int) $selectedId === (int) $type->id;
    }
@endphp
<option value="{{ $type->id }}"
        data-type-label="{{ $label }}"
        data-display="{{ $label }}"
        data-name="{{ strtolower(trim($label)) }}"
        {{ $isSelected ? 'selected' : '' }}>
{{ $label }}
</option>
