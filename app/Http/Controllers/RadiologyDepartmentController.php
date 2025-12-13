<?php

namespace App\Http\Controllers;

use App\Models\RadiologyDepartment;
use Illuminate\Http\Request;

class RadiologyDepartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $departments = RadiologyDepartment::orderBy('sort_order')->paginate(15);
        return view('radiology-departments.index', compact('departments'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('radiology-departments.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:radiology_departments,name',
            'code' => 'required|string|max:50|unique:radiology_departments,code',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        RadiologyDepartment::create($validated);

        return redirect()->route('radiology.radiology-departments.index')
            ->with('success', 'Radiology department created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(RadiologyDepartment $radiologyDepartment)
    {
        return view('radiology-departments.show', compact('radiologyDepartment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(RadiologyDepartment $radiologyDepartment)
    {
        return view('radiology-departments.edit', compact('radiologyDepartment'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, RadiologyDepartment $radiologyDepartment)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:radiology_departments,name,' . $radiologyDepartment->id,
            'code' => 'required|string|max:50|unique:radiology_departments,code,' . $radiologyDepartment->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $radiologyDepartment->update($validated);

        return redirect()->route('radiology.radiology-departments.index')
            ->with('success', 'Radiology department updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RadiologyDepartment $radiologyDepartment)
    {
        $radiologyDepartment->delete();

        return redirect()->route('radiology.radiology-departments.index')
            ->with('success', 'Radiology department deleted successfully!');
    }
}
