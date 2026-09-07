@php
    $typeLbl = trim($medicine->displayMedicineTypeLabel());
    $avail = $avail ?? $medicine->stock_quantity;
    $availLabel = $availLabel ?? 'Stock';
    $selected = $selected ?? false;
    $sku = trim((string) ($medicine->sku ?? ''));
    $code = $sku !== '' ? $sku : ('#' . $medicine->id);
    $categoryName = $medicine->category?->name ?? '';
    $displayText = $typeLbl !== ''
        ? $medicine->name . ' · ' . $typeLbl . ' (' . $availLabel . ': ' . $avail . ')'
        : $medicine->name . ' (' . $availLabel . ': ' . $avail . ')';
@endphp
<option value="{{ $medicine->id }}"
        data-price="{{ $medicine->unit_price }}"
        data-stock="{{ $avail }}"
        data-name="{{ strtolower(trim($medicine->name . ' ' . $typeLbl . ' ' . $sku . ' ' . $categoryName)) }}"
        data-medicine-label="{{ $medicine->name }}"
        data-code="{{ $code }}"
        data-type="{{ $typeLbl }}"
        data-category="{{ $categoryName }}"
        data-display="{{ $displayText }}"
        {{ $selected ? 'selected' : '' }}>
{{ $displayText }}
</option>
