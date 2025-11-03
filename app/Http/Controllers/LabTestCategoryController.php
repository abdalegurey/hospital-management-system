<?php

namespace App\Http\Controllers;

use App\Models\LabTestCategory;
use Illuminate\Http\Request;

class LabTestCategoryController extends Controller
{
    public function __construct()
    {
        // Only Lab Technician and Admin can manage lab test categories
        $this->middleware(function ($request, $next) {
            if (!in_array(auth()->user()->role, ['Lab Technician', 'Admin'])) {
                abort(403, 'Unauthorized access');
            }
            return $next($request);
        });
    }

    /**
     * Display a listing of lab tests
     */
    public function index(Request $request)
    {
        $query = LabTestCategory::query();

        // Search filter
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('test_name', 'like', "%{$request->search}%")
                  ->orWhere('category_name', 'like', "%{$request->search}%")
                  ->orWhere('test_code', 'like', "%{$request->search}%");
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category_name', $request->category);
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $tests = $query->orderBy('category_name')
                       ->orderBy('sort_order')
                       ->paginate(50);

        $categories = LabTestCategory::distinct()
                                     ->pluck('category_name')
                                     ->sort();

        $filters = $request->only(['search', 'category', 'status']);

        return view('lab-test-categories.index', compact('tests', 'categories', 'filters'));
    }

    /**
     * Show the form for creating a new lab test
     */
    public function create()
    {
        $categories = LabTestCategory::getCategories();
        return view('lab-test-categories.create', compact('categories'));
    }

    /**
     * Store a newly created lab test
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_name' => 'required|string|max:255',
            'test_name' => 'required|string|max:255',
            'test_code' => 'nullable|string|max:50',
            'default_price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        // Get the max sort_order for this category
        $maxSort = LabTestCategory::where('category_name', $validated['category_name'])
                                   ->max('sort_order') ?? 0;

        $validated['sort_order'] = $maxSort + 1;
        $validated['is_active'] = $request->has('is_active');

        LabTestCategory::create($validated);

        return redirect()->route('lab-test-categories.index')
                        ->with('success', 'Lab test created successfully!');
    }

    /**
     * Display the specified lab test
     */
    public function show(LabTestCategory $labTestCategory)
    {
        return view('lab-test-categories.show', compact('labTestCategory'));
    }

    /**
     * Show the form for editing the specified lab test
     */
    public function edit(LabTestCategory $labTestCategory)
    {
        $categories = LabTestCategory::getCategories();
        return view('lab-test-categories.edit', compact('labTestCategory', 'categories'));
    }

    /**
     * Update the specified lab test
     */
    public function update(Request $request, LabTestCategory $labTestCategory)
    {
        $validated = $request->validate([
            'category_name' => 'required|string|max:255',
            'test_name' => 'required|string|max:255',
            'test_code' => 'nullable|string|max:50',
            'default_price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $labTestCategory->update($validated);

        return redirect()->route('lab-test-categories.index')
                        ->with('success', 'Lab test updated successfully!');
    }

    /**
     * Remove the specified lab test
     */
    public function destroy(LabTestCategory $labTestCategory)
    {
        // Check if this test is used in any lab test requests
        if ($labTestCategory->labTests()->count() > 0) {
            return redirect()->back()
                           ->with('error', 'Cannot delete this test as it has been used in lab test requests.');
        }

        $labTestCategory->delete();

        return redirect()->route('lab-test-categories.index')
                        ->with('success', 'Lab test deleted successfully!');
    }
}
