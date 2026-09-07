@php
    $empId = data_get($emp, 'id') ?? data_get($emp, 'user_id') ?? '';
    $empName = data_get($emp, 'full_name', 'N/A');
    $empRole = data_get($emp, 'role', '');
    $employmentType = data_get($emp, 'employment_type', '');
    $display = $empRole ? $empName . ' (' . $empRole . ')' : $empName;
    $selected = $selected ?? false;
@endphp
<option value="{{ $empId }}"
        data-employee-label="{{ $empName }}"
        data-display="{{ $display }}"
        data-role="{{ $empRole }}"
        data-employment-type="{{ $employmentType }}"
        data-name="{{ strtolower(trim($empName . ' ' . $empRole . ' ' . $employmentType)) }}"
        {{ $selected ? 'selected' : '' }}>
{{ $display }}
</option>
