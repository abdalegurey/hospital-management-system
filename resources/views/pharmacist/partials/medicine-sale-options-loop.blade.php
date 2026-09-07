@foreach($medicines as $medicine)
    @php
        $itemAvail = $medicine->effective_stock_for_edit ?? $medicine->stock_quantity;
    @endphp
    @include('pharmacist.partials.medicine-sale-option', [
        'medicine' => $medicine,
        'avail' => $itemAvail,
        'availLabel' => $availLabel ?? 'Stock',
    ])
@endforeach
