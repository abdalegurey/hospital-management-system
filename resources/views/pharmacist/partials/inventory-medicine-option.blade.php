@php
    $invType = trim($medicine->displayMedicineTypeLabel());
    $avail = $avail ?? ($medicine->effective_stock_for_edit ?? $medicine->stock_quantity);
    $sku = trim((string) ($medicine->sku ?? ''));
    $code = $sku !== '' ? $sku : ('#' . $medicine->id);
    $categoryName = $medicine->category?->name ?? '';
    $displayText = $invType !== ''
        ? $medicine->name . ' · ' . $invType . ' (Stock: ' . $avail . ') — $' . number_format((float) $medicine->unit_price, 2)
        : $medicine->name . ' (Stock: ' . $avail . ') — $' . number_format((float) $medicine->unit_price, 2);
    $isSelected = false;
    if (!empty($selected)) {
        $isSelected = true;
    } elseif (isset($selectedId) && $selectedId) {
        $isSelected = (int) $selectedId === (int) $medicine->id;
    } elseif (isset($selectedMedicineId) && $selectedMedicineId !== null && $selectedMedicineId !== '') {
        $isSelected = (int) $selectedMedicineId === (int) $medicine->id;
    }
@endphp
<option value="{{ $medicine->id }}"
        data-price="{{ $medicine->unit_price }}"
        data-stock="{{ $avail }}"
        data-name="{{ strtolower(trim($medicine->name . ' ' . $invType . ' ' . $sku . ' ' . $categoryName)) }}"
        data-medicine-label="{{ $medicine->name }}"
        data-code="{{ $code }}"
        data-type="{{ $invType }}"
        data-category="{{ $categoryName }}"
        data-display="{{ $displayText }}"
        @selected($isSelected)>
    {{ $displayText }}
</option>
