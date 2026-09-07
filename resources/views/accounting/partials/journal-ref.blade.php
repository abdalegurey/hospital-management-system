@php
    $ref = $ref ?? (method_exists($model, 'journalEntryDisplay') ? $model->journalEntryDisplay() : null);
    $url = $url ?? (method_exists($model, 'journalEntryUrl') ? $model->journalEntryUrl() : null);
@endphp
@if($ref)
    @if($url)
        <a href="{{ $url }}" class="text-indigo-600 hover:text-indigo-800 font-mono text-xs" title="View journal entry">
            {{ $ref }}
        </a>
    @else
        <span class="font-mono text-xs text-gray-700" title="Accounting transaction reference">{{ $ref }}</span>
    @endif
@else
    <span class="text-gray-400 text-xs">—</span>
@endif
