@php
    $typeLbl = trim($medicine->displayMedicineTypeLabel());
    $avail = $avail ?? $medicine->stock_quantity;
    $cost = $medicine->actual_cost_per_unit ?? $medicine->average_purchase_price ?? $medicine->cost ?? 0;
    $sku = trim((string) ($medicine->sku ?? ''));
    $code = $sku !== '' ? $sku : ('#' . $medicine->id);
    $categoryName = $medicine->category?->name ?? '';
    $displayText = $typeLbl !== ''
        ? $medicine->name . ' · ' . $typeLbl . ' (Stock: ' . $avail . ') — $' . number_format((float) $cost, 2)
        : $medicine->name . ' (Stock: ' . $avail . ') — $' . number_format((float) $cost, 2);
    $selected = $selected ?? false;
@endphp
<option value="{{ $medicine->id }}"
        data-price="{{ $cost }}"
        data-cost="{{ $cost }}"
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
