<?php

namespace App\Http\Controllers;

use App\Models\TypeOfMedicine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TypeOfMedicineController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Only Admin, Pharmacist, and Doctor can manage type of medicines
        $this->middleware(function ($request, $next) {
            $userRole = Auth::user()->role;
            $allowedRoles = ['Admin', 'admin', 'Pharmacist', 'pharmacist', 'Doctor', 'doctor'];
            
            if (!in_array($userRole, $allowedRoles, true)) {
                abort(403, 'Unauthorized access. Only Admin, Pharmacist, and Doctor can manage medicine types.');
            }
            return $next($request);
        });
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = TypeOfMedicine::with('creator');

        // Search filter
        if ($request->has('search') && $request->search) {
            $query->where('type_name', 'like', '%' . $request->search . '%');
        }

        // Status filter
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        $types = $query->orderBy('type_name')->paginate(15);

        return view('type-of-medicines.index', compact('types'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('type-of-medicines.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type_name' => 'required|string|max:255|unique:type_of_medicines,type_name',
            'status' => 'required|in:active,inactive',
        ]);

        TypeOfMedicine::create([
            'type_name' => $validated['type_name'],
            'status' => $validated['status'],
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('type-of-medicines.index')
            ->with('success', 'Type of medicine created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(TypeOfMedicine $typeOfMedicine)
    {
        $typeOfMedicine->load(['creator', 'medicines', 'pharmacySales']);
        return view('type-of-medicines.show', compact('typeOfMedicine'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TypeOfMedicine $typeOfMedicine)
    {
        return view('type-of-medicines.edit', compact('typeOfMedicine'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TypeOfMedicine $typeOfMedicine)
    {
        $validated = $request->validate([
            'type_name' => 'required|string|max:255|unique:type_of_medicines,type_name,' . $typeOfMedicine->id,
            'status' => 'required|in:active,inactive',
        ]);

        $typeOfMedicine->update([
            'type_name' => $validated['type_name'],
            'status' => $validated['status'],
        ]);

        return redirect()->route('type-of-medicines.index')
            ->with('success', 'Type of medicine updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TypeOfMedicine $typeOfMedicine)
    {
        // Check if type is being used
        if ($typeOfMedicine->medicines()->count() > 0) {
            return redirect()->route('type-of-medicines.index')
                ->with('error', 'Cannot delete this type. It is being used by ' . $typeOfMedicine->medicines()->count() . ' medicine(s).');
        }

        if ($typeOfMedicine->pharmacySales()->count() > 0) {
            return redirect()->route('type-of-medicines.index')
                ->with('error', 'Cannot delete this type. It is being used by ' . $typeOfMedicine->pharmacySales()->count() . ' sale(s).');
        }

        $typeOfMedicine->delete();

        return redirect()->route('type-of-medicines.index')
            ->with('success', 'Type of medicine deleted successfully.');
    }
}
