<?php

namespace App\Http\Controllers;

use App\Models\MedicineCategory;
use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MedicineCategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $userRole = Auth::user()->role;
            $allowedRoles = ['Admin', 'admin', 'Pharmacist', 'pharmacist', 'Accountant', 'accountant'];

            if (!in_array($userRole, $allowedRoles, true)) {
                abort(403, 'Unauthorized access.');
            }

            return $next($request);
        });
    }

    public function index()
    {
        $categories = MedicineCategory::query()
            ->whereNotNull('name')
            ->whereRaw("TRIM(name) <> ''")
            ->orderBy('name')
            ->get()
            ->map(function (MedicineCategory $category) {
                // Real live count from medicines table by foreign key.
                $category->medicines_count = Medicine::where('category_id', $category->id)->count();
                return $category;
            });

        return view('medicine-categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:medicine_categories,name',
            'description' => 'nullable|string|max:500',
        ]);

        MedicineCategory::create($validated);

        return redirect()->route('medicine-categories.index')
            ->with('success', 'Medicine category added successfully.');
    }

    public function update(Request $request, MedicineCategory $medicineCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:medicine_categories,name,' . $medicineCategory->id,
            'description' => 'nullable|string|max:500',
        ]);

        $medicineCategory->update($validated);

        return redirect()->route('medicine-categories.index')
            ->with('success', 'Medicine category updated successfully.');
    }

    public function destroy(MedicineCategory $medicineCategory)
    {
        $usageCount = $medicineCategory->medicines()->count();
        if ($usageCount > 0) {
            return redirect()->route('medicine-categories.index')
                ->with('error', "Cannot delete category. It is used by {$usageCount} medicine(s).");
        }

        $medicineCategory->delete();

        return redirect()->route('medicine-categories.index')
            ->with('success', 'Medicine category deleted successfully.');
    }
}

