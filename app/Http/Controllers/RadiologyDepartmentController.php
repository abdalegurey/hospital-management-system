<?php

namespace App\Http\Controllers;

use App\Models\RadiologyDepartment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RadiologyDepartmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (! Gate::allows('manage_radiology_catalog')) {
                abort(403, 'You are not authorized to manage radiology departments.');
            }

            return $next($request);
        });
    }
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
    public function show(RadiologyDepartment $department)
    {
        return view('radiology-departments.show', ['radiologyDepartment' => $department]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(RadiologyDepartment $department)
    {
        return view('radiology-departments.edit', ['radiologyDepartment' => $department]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, RadiologyDepartment $department)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:radiology_departments,name,' . $department->id,
            'code' => 'required|string|max:50|unique:radiology_departments,code,' . $department->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $department->update($validated);

        return redirect()->route('radiology.radiology-departments.index')
            ->with('success', 'Radiology department updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RadiologyDepartment $department)
    {
        $department->delete();

        return redirect()->route('radiology.radiology-departments.index')
            ->with('success', 'Radiology department deleted successfully!');
    }
}
