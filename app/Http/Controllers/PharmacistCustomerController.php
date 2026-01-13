<?php

namespace App\Http\Controllers;

use App\Models\PharmacyCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PharmacistCustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = PharmacyCustomer::with('creator');

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('name')->paginate(20);

        return view('pharmacist.customers.index', compact('customers'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('pharmacist.customers.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string',
            'guarantor' => 'nullable|string',
        ]);

        $validated['created_by'] = Auth::id();

        PharmacyCustomer::create($validated);

        return redirect()->route('pharmacist.customers.index')
            ->with('success', 'Customer created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(PharmacyCustomer $customer)
    {
        $customer->load(['creator', 'invoices.pharmacist']);
        return view('pharmacist.customers.show', compact('customer'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PharmacyCustomer $customer)
    {
        return view('pharmacist.customers.edit', compact('customer'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PharmacyCustomer $customer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string',
            'guarantor' => 'nullable|string',
        ]);

        $customer->update($validated);

        return redirect()->route('pharmacist.customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PharmacyCustomer $customer)
    {
        // Check if customer has invoices
        if ($customer->invoices()->count() > 0) {
            return redirect()->route('pharmacist.customers.index')
                ->with('error', 'Cannot delete customer with existing invoices.');
        }

        $customer->delete();

        return redirect()->route('pharmacist.customers.index')
            ->with('success', 'Customer deleted successfully.');
    }
}
