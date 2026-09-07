@php
    $valueKey = $valueKey ?? 'name';
    $label = $category->name;
    $value = $category->{$valueKey};
    $description = trim((string) ($category->description ?? ''));
    $selected = $selected ?? false;
@endphp
<option value="{{ $value }}"
        data-category-label="{{ $label }}"
        data-display="{{ $label }}"
        data-description="{{ $description }}"
        data-name="{{ strtolower(trim($label . ' ' . $description)) }}"
        {{ $selected ? 'selected' : '' }}>
{{ $label }}
</option>
