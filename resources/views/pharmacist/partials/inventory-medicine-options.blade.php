@foreach($availableMedicines as $medicine)
    @include('pharmacist.partials.inventory-medicine-option', [
        'medicine' => $medicine,
        'avail' => $medicine->effective_stock_for_edit ?? $medicine->stock_quantity,
        'selectedMedicineId' => $selectedMedicineId ?? null,
    ])
@endforeach
