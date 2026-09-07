<?php

namespace App\Http\Controllers;

use App\Models\Ward;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WardController extends Controller
{
    private const WARD_DELETE_ROLES = ['Admin', 'HR_Manager', 'Accountant'];

    public function __construct()
    {
        // Only Admin can delete all wards
        $this->middleware(function ($request, $next) {
            if ($request->routeIs('wards.delete-all') && Auth::user()->role !== 'Admin') {
                abort(403, 'Only Admin can delete all wards.');
            }
            return $next($request);
        });
    }

    private function canDeleteWards(): bool
    {
        return in_array(Auth::user()->role, self::WARD_DELETE_ROLES, true);
    }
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
        // Load admissions for this ward
        $admissions = $ward->admissions()->with(['patient', 'doctor'])->orderBy('admission_date', 'desc')->get();
        return view('wards.edit', compact('ward', 'admissions'));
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
            'price_per_day' => 'required|numeric|min:0',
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
        if (! $this->canDeleteWards()) {
            abort(403, 'You are not authorized to delete wards.');
        }

        if ((int) $ward->occupied_beds > 0) {
            return redirect()->route('wards.index')
                ->with('error', 'Cannot delete a ward with occupied beds');
        }

        if ($ward->admissions()->exists()) {
            return redirect()->route('wards.index')
                ->with('error', 'Cannot delete a ward that has admission records. Discharge or remove admissions first.');
        }

        $ward->delete();

        return redirect()->route('wards.index')
            ->with('success', 'Ward deleted successfully');
    }

    /**
     * Delete ALL wards and admissions (RESET FEATURE - Admin Only)
     */
    public function deleteAll()
    {
        if (Auth::user()->role !== 'Admin') {
            abort(403, 'Only Admin can delete all wards and admissions.');
        }

        DB::beginTransaction();
        try {
            // Delete all admissions first (to avoid foreign key constraints)
            DB::table('admissions')->delete();
            
            // Reset all ward capacities
            DB::table('wards')->update(['occupied_beds' => 0]);
            
            // Delete all wards
            DB::table('wards')->delete();

            DB::commit();

            return redirect()->route('wards.index')
                ->with('success', '✅ All wards and admissions have been deleted. All capacity data has been reset.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('wards.index')
                ->with('error', 'Failed to delete all wards: ' . $e->getMessage());
        }
    }
}
