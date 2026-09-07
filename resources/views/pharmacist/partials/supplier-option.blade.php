@php
    $display = $supplier->name . ($supplier->company_name ? ' - ' . $supplier->company_name : '');
    $phone = trim((string) ($supplier->phone ?? ''));
    $email = trim((string) ($supplier->email ?? ''));
    $company = trim((string) ($supplier->company_name ?? ''));
    $code = $phone !== '' ? $phone : ('#' . $supplier->id);
    $selected = $selected ?? false;
@endphp
<option value="{{ $supplier->id }}"
        data-supplier-label="{{ $supplier->name }}"
        data-display="{{ $display }}"
        data-code="{{ $code }}"
        data-company="{{ $company }}"
        data-phone="{{ $phone }}"
        data-email="{{ $email }}"
        data-name="{{ strtolower(trim($supplier->name . ' ' . $company . ' ' . $phone . ' ' . $email)) }}"
        {{ $selected ? 'selected' : '' }}>
{{ $display }}
</option>
