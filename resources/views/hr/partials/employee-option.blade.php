@php
    $userName = $user->hrStaff->full_name ?? $user->name ?? (trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: 'N/A');
    $userRole = $user->role ?? $user->hrStaff->role ?? 'N/A';
    $display = $userName . ' (' . $userRole . ')';
    $selected = $selected ?? false;
@endphp
<option value="{{ $user->id }}"
        data-employee-label="{{ $userName }}"
        data-display="{{ $display }}"
        data-role="{{ $userRole }}"
        data-email="{{ $user->email ?? '' }}"
        data-name="{{ strtolower(trim($userName . ' ' . $userRole . ' ' . ($user->email ?? ''))) }}"
        {{ $selected ? 'selected' : '' }}>
{{ $display }}
</option>
