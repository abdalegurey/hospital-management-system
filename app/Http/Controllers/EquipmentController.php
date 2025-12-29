<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\Request;

class EquipmentController extends Controller
{
    public function __construct()
    {
        // Enforce policy on all resource routes
        $this->authorizeResource(Equipment::class, 'equipment');
    }

    public function index()
    {
        $equipment = Equipment::orderBy('name')->paginate(15);

        return view('equipment.index', compact('equipment'));
    }

    public function create()
    {
        $priceTypes = Equipment::priceTypeOptions();
        $statuses = Equipment::statusOptions();

        return view('equipment.create', compact('priceTypes', 'statuses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'rental_price_type' => ['required', 'in:per_day,per_hour'],
            'rental_price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:Available,In Use,Maintenance'],
            'notes' => ['nullable', 'string'],
        ]);

        Equipment::create($validated);

        return redirect()->route('equipment.index')
            ->with('success', 'Equipment created successfully.');
    }

    public function show(Equipment $equipment)
    {
        return view('equipment.show', compact('equipment'));
    }

    public function edit(Equipment $equipment)
    {
        $priceTypes = Equipment::priceTypeOptions();
        $statuses = Equipment::statusOptions();

        return view('equipment.edit', compact('equipment', 'priceTypes', 'statuses'));
    }

    public function update(Request $request, Equipment $equipment)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'rental_price_type' => ['required', 'in:per_day,per_hour'],
            'rental_price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:Available,In Use,Maintenance'],
            'notes' => ['nullable', 'string'],
        ]);

        $equipment->update($validated);

        return redirect()->route('equipment.index')
            ->with('success', 'Equipment updated successfully.');
    }

    public function destroy(Equipment $equipment)
    {
        $equipment->delete();

        return redirect()->route('equipment.index')
            ->with('success', 'Equipment deleted successfully.');
    }
}





