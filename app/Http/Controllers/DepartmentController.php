<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use PDF; // barryvdh/laravel-dompdf already used elsewhere

class DepartmentController extends Controller
{
    public function index()
    {
        $departments = Department::orderBy('name')->paginate(15);
        return view('departments.index', compact('departments'));
    }

    public function create()
    {
        return view('departments.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:departments,name',
            'description' => 'nullable|string',
        ]);

        Department::create($validated);

        return redirect()->route('departments.index')->with('success', 'Department created successfully.');
    }

    public function edit(Department $department)
    {
        return view('departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:departments,name,' . $department->id,
            'description' => 'nullable|string',
        ]);

        $department->update($validated);

        return redirect()->route('departments.index')->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department)
    {
        // Optionally add checks for related doctors/appointments
        $department->delete();
        return redirect()->route('departments.index')->with('success', 'Department deleted successfully.');
    }

    public function pdf()
    {
        $departments = Department::orderBy('name')->get();

        $pdf = PDF::loadView('departments.pdf', compact('departments'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('departments-' . now()->format('Ymd_His') . '.pdf');
    }
}



