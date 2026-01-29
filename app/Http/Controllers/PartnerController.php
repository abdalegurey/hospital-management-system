<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    /**
     * Store a newly created partner
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:partners,name',
            'email' => 'nullable|email|max:255', // Optional - only validates email format if provided
            'phone' => 'nullable|string|max:255', // Optional
            'address' => 'nullable|string', // Optional
            'notes' => 'nullable|string', // Optional
        ]);

        $partner = Partner::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'active',
            'created_by' => auth()->id(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'partner' => $partner,
                'message' => 'Partner created successfully!'
            ]);
        }

        return back()->with('success', 'Partner created successfully!');
    }
}
