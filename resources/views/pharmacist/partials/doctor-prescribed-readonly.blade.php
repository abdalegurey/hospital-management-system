@php
    $entry = $entry ?? null;
    $fallback = $fallback ?? null;
    $line = '';
    if (is_array($entry)) {
        $name = trim((string) ($entry['name'] ?? ''));
        $type = trim((string) ($entry['type_name'] ?? ''));
        $line = $name;
        if ($type !== '') {
            $line .= ' ('.$type.')';
        }
        $line .= ' — Qty: '.($entry['quantity'] ?? '');
        $line .= ' | Dosage: '.($entry['dosage'] ?? '');
        $line .= ' | Freq: '.($entry['frequency'] ?? '');
        if (! empty($entry['instructions'])) {
            $line .= ' — '.$entry['instructions'];
        }
        $line = trim($line);
    }
    if ($line === '' && $fallback !== null) {
        $line = $fallback;
    }
@endphp
<div class="mb-3">
    <label class="block text-xs font-medium text-gray-700 mb-1">
        Medicine as prescribed <span class="text-gray-400 font-normal">(read-only)</span>
    </label>
    <input type="text"
           readonly
           tabindex="-1"
           value="{{ $line }}"
           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-100 text-gray-900 cursor-default prescribed-medicine-readonly">
</div>
