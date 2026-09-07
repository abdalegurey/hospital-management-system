@php
    $typeLbl = trim($medicine->displayMedicineTypeLabel());
    $avail = $avail ?? $medicine->stock_quantity;
    $availLabel = $availLabel ?? 'Stock';
    $selected = $selected ?? false;
    $sku = trim((string) ($medicine->sku ?? ''));
    $code = $sku !== '' ? $sku : ('#' . $medicine->id);
    $categoryName = $medicine->category?->name ?? '';
    $lastPurchaseDate = $medicine->last_purchase_date ?? null;
    $purchaseLabel = $lastPurchaseDate ? \Carbon\Carbon::parse($lastPurchaseDate)->format('M d, Y') : null;
    $displayText = $typeLbl !== ''
        ? $medicine->name . ' · ' . $typeLbl . ' (' . $availLabel . ': ' . $avail . ')'
        : $medicine->name . ' (' . $availLabel . ': ' . $avail . ')';
@endphp
<option value="{{ $medicine->id }}"
        data-price="{{ $medicine->unit_price }}"
        data-stock="{{ $avail }}"
        data-name="{{ strtolower(trim($medicine->name . ' ' . $typeLbl . ' ' . $sku . ' ' . $categoryName . ' ' . ($purchaseLabel ?? ''))) }}"
        data-medicine-label="{{ $medicine->name }}"
        data-code="{{ $code }}"
        data-type="{{ $typeLbl }}"
        data-category="{{ $categoryName }}"
        data-last-purchase-date="{{ $lastPurchaseDate ? \Carbon\Carbon::parse($lastPurchaseDate)->format('Y-m-d') : '' }}"
        data-last-purchase-label="{{ $purchaseLabel ?? '' }}"
        data-display="{{ $displayText }}"
        {{ $selected ? 'selected' : '' }}>
{{ $displayText }}
</option>
