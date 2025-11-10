<?php

namespace App\Http\Controllers;

use App\Models\LabTestManagement;
use Illuminate\Http\Request;

class LabTestManagementController extends Controller
{
    public function __construct()
    {
        // Only Lab Technician and Admin can manage lab tests
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            $allowedColumnRoles = ['Lab Technician', 'Lab_Technician', 'Admin', 'admin'];

            $hasAllowedSpatieRole = method_exists($user, 'hasAnyRole')
                ? $user->hasAnyRole(['Lab_Technician', 'Admin'])
                : false;

            if (
                !($user && (
                    ($user->role && in_array($user->role, $allowedColumnRoles, true)) ||
                    $hasAllowedSpatieRole
                ))
            ) {
                abort(403, 'Unauthorized access. Only Lab Technicians can manage lab tests.');
            }
            return $next($request);
        });
    }

    /**
     * Display a listing of lab tests
     */
    public function index(Request $request)
    {
        $query = LabTestManagement::query();

        // Search filter
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('test_name', 'like', "%{$request->search}%")
                  ->orWhere('category', 'like', "%{$request->search}%");
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Status filter
        if ($request->filled('status')) {
            $isActive = $request->status === 'active';
            $query->where('is_active', $isActive);
        }

        $tests = $query->orderBy('category')->orderBy('test_name')->paginate(20);
        $categories = LabTestManagement::getCategories();
        $filters = $request->only(['search', 'category', 'status']);

        return view('lab-tests-management.index', compact('tests', 'categories', 'filters'));
    }

    /**
     * Show the form for creating a new lab test
     */
    public function create()
    {
        $categories = LabTestManagement::getCategories();
        return view('lab-tests-management.create', compact('categories'));
    }

    /**
     * Store a newly created lab test
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'test_name' => 'required|string|max:255|unique:lab_tests_management,test_name',
            'category' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        LabTestManagement::create($validated);

        return redirect()->route('lab-tests-management.index')
            ->with('success', 'Lab test created successfully!');
    }

    /**
     * Display the specified lab test
     */
    public function show(LabTestManagement $labTestsManagement)
    {
        return view('lab-tests-management.show', ['test' => $labTestsManagement]);
    }

    /**
     * Show the form for editing the specified lab test
     */
    public function edit(LabTestManagement $labTestsManagement)
    {
        $categories = LabTestManagement::getCategories();
        return view('lab-tests-management.edit', ['test' => $labTestsManagement, 'categories' => $categories]);
    }

    /**
     * Update the specified lab test
     */
    public function update(Request $request, LabTestManagement $labTestsManagement)
    {
        $validated = $request->validate([
            'test_name' => 'required|string|max:255|unique:lab_tests_management,test_name,' . $labTestsManagement->id,
            'category' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $labTestsManagement->update($validated);

        return redirect()->route('lab-tests-management.index')
            ->with('success', 'Lab test updated successfully!');
    }

    /**
     * Remove the specified lab test
     */
    public function destroy(LabTestManagement $labTestsManagement)
    {
        // Check if test is used in any lab requests
        $usageCount = \DB::table('lab_requests')
            ->whereRaw("JSON_CONTAINS(selected_tests, '\"" . $labTestsManagement->id . "\"')")
            ->count();

        if ($usageCount > 0) {
            return redirect()->back()
                ->with('error', 'Cannot delete this test. It has been used in ' . $usageCount . ' lab request(s).');
        }

        $labTestsManagement->delete();

        return redirect()->route('lab-tests-management.index')
            ->with('success', 'Lab test deleted successfully!');
    }
}
