<?php

namespace App\Http\Controllers;

use App\Models\Ward;
use Illuminate\Http\Request;

class WardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $wards = Ward::orderBy('created_at', 'desc')->paginate(10);
        return view('wards.index', compact('wards'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('wards.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:100',
            'capacity' => 'required|integer|min:0',
            'occupied_beds' => 'nullable|integer|min:0',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        if (!isset($validated['occupied_beds'])) {
            $validated['occupied_beds'] = 0;
        }

        $validated['is_active'] = $request->boolean('is_active');

        Ward::create($validated);

        return redirect()->route('wards.index')
            ->with('success', 'Ward created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Ward $ward)
    {
        return view('wards.show', compact('ward'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ward $ward)
    {
        return view('wards.edit', compact('ward'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Ward $ward)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:100',
            'capacity' => 'required|integer|min:0',
            'occupied_beds' => 'nullable|integer|min:0',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        if (!isset($validated['occupied_beds'])) {
            $validated['occupied_beds'] = $ward->occupied_beds;
        }

        // Prevent setting occupied_beds greater than capacity
        $validated['occupied_beds'] = min((int) $validated['occupied_beds'], (int) $validated['capacity']);

        $validated['is_active'] = $request->boolean('is_active');

        $ward->update($validated);

        return redirect()->route('wards.index')
            ->with('success', 'Ward updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Ward $ward)
    {
        if ((int) $ward->occupied_beds > 0) {
            return redirect()->route('wards.index')
                ->with('error', 'Cannot delete a ward with occupied beds');
        }

        $ward->delete();

        return redirect()->route('wards.index')
            ->with('success', 'Ward deleted successfully');
    }
}
