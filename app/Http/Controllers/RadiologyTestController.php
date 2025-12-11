<?php

namespace App\Http\Controllers;

use App\Models\RadiologyTest;
use App\Models\RadiologyDepartment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class RadiologyTestController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of radiology tests.
     */
    public function index(Request $request)
    {
        // Only Admin can manage radiology tests
        if (!Gate::allows('is_admin')) {
            abort(403, 'Only Admin can manage radiology tests.');
        }

        $query = RadiologyTest::with('department');

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('test_name', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('price_category', 'like', "%{$search}%");
            });
        }

        // Filter by department
        if ($request->has('department_id')) {
            $query->where('radiology_department_id', $request->department_id);
        }

        $tests = $query->orderBy('test_name')->paginate(20);
        $departments = RadiologyDepartment::orderBy('name')->get();

        return view('radiology.tests.index', [
            'tests' => $tests,
            'departments' => $departments,
            'filters' => $request->only(['search', 'department_id']),
        ]);
    }

    /**
     * Show the form for creating a new radiology test.
     */
    public function create()
    {
        if (!Gate::allows('is_admin')) {
            abort(403, 'Only Admin can create radiology tests.');
        }

        $departments = RadiologyDepartment::orderBy('name')->get();
        return view('radiology.tests.create', compact('departments'));
    }

    /**
     * Store a newly created radiology test.
     */
    public function store(Request $request)
    {
        if (!Gate::allows('is_admin')) {
            abort(403, 'Only Admin can create radiology tests.');
        }

        $validated = $request->validate([
            'radiology_department_id' => 'required|exists:radiology_departments,id',
            'test_name' => 'required|string|max:255',
            'price_category' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'code' => 'nullable|string|max:50|unique:radiology_tests,code',
            'description' => 'nullable|string',
            'preparation_instructions' => 'nullable|string',
            'duration_minutes' => 'nullable|integer|min:1',
            'requires_contrast' => 'boolean',
            'body_part' => 'nullable|in:Head,Neck,Chest,Abdomen,Pelvis,Spine,Extremities,Whole Body,Other',
            'is_active' => 'boolean',
        ]);

        // Set name and standard_price for backward compatibility
        $validated['name'] = $validated['test_name'];
        $validated['standard_price'] = $validated['price'];

        RadiologyTest::create($validated);

        return redirect()->route('radiology.tests.index')
            ->with('success', 'Radiology test created successfully.');
    }

    /**
     * Display the specified radiology test.
     */
    public function show(RadiologyTest $test)
    {
        if (!Gate::allows('is_admin')) {
            abort(403, 'Only Admin can view radiology tests.');
        }

        $test->load('department');
        return view('radiology.tests.show', compact('test'));
    }

    /**
     * Show the form for editing the specified radiology test.
     */
    public function edit(RadiologyTest $test)
    {
        if (!Gate::allows('is_admin')) {
            abort(403, 'Only Admin can edit radiology tests.');
        }

        $departments = RadiologyDepartment::orderBy('name')->get();
        return view('radiology.tests.edit', compact('test', 'departments'));
    }

    /**
     * Update the specified radiology test.
     */
    public function update(Request $request, RadiologyTest $test)
    {
        if (!Gate::allows('is_admin')) {
            abort(403, 'Only Admin can update radiology tests.');
        }

        $validated = $request->validate([
            'radiology_department_id' => 'required|exists:radiology_departments,id',
            'test_name' => 'required|string|max:255',
            'price_category' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'code' => 'nullable|string|max:50|unique:radiology_tests,code,' . $test->id,
            'description' => 'nullable|string',
            'preparation_instructions' => 'nullable|string',
            'duration_minutes' => 'nullable|integer|min:1',
            'requires_contrast' => 'boolean',
            'body_part' => 'nullable|in:Head,Neck,Chest,Abdomen,Pelvis,Spine,Extremities,Whole Body,Other',
            'is_active' => 'boolean',
        ]);

        // Set name and standard_price for backward compatibility
        $validated['name'] = $validated['test_name'];
        $validated['standard_price'] = $validated['price'];

        $test->update($validated);

        return redirect()->route('radiology.tests.index')
            ->with('success', 'Radiology test updated successfully.');
    }

    /**
     * Remove the specified radiology test.
     */
    public function destroy(RadiologyTest $test)
    {
        if (!Gate::allows('is_admin')) {
            abort(403, 'Only Admin can delete radiology tests.');
        }

        // Check if test has any requests
        if ($test->requests()->exists()) {
            return redirect()->route('radiology.tests.index')
                ->with('error', 'Cannot delete test that has existing requests.');
        }

        $test->delete();

        return redirect()->route('radiology.tests.index')
            ->with('success', 'Radiology test deleted successfully.');
    }
}
