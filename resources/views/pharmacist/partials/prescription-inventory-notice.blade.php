@php
    $alert = $alert ?? ['status' => 'available', 'message' => ''];
    $status = $alert['status'] ?? 'available';
@endphp
@if($status !== 'available')
    <div class="prescription-inventory-notice mt-2 rounded-md border px-3 py-2 text-xs leading-relaxed {{ $status === 'out_of_stock' ? 'border-amber-400 bg-amber-50 text-amber-900' : 'border-red-400 bg-red-50 text-red-900' }}"
         role="alert">
        <p class="font-semibold">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            @if($status === 'out_of_stock')
                Out of stock
            @else
                Not in inventory
            @endif
        </p>
        <p class="mt-1">{{ $alert['message'] }}</p>
        @if($status === 'not_found')
            <p class="mt-1">
                <a href="{{ route('pharmacist.purchases.create') }}" class="font-semibold underline hover:no-underline">Add new purchase</a>
                or pick a substitute from inventory.
            </p>
        @elseif($status === 'out_of_stock')
            <p class="mt-1">
                <a href="{{ route('pharmacist.purchases.create') }}" class="font-semibold underline hover:no-underline">Restock this medicine</a>
                or select another item.
            </p>
        @endif
    </div>
@endif
