<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Partner;

class PartnerController extends Controller
{
    /**
     * Store a newly created partner
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:50',
        ]);

        try {
            $partner = Partner::create([
                'name' => $validated['name'],
                'type' => $validated['type'] ?? 'other',
            ]);

            return response()->json([
                'success' => true,
                'partner' => $partner,
                'message' => 'Partner created successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create partner: ' . $e->getMessage(),
            ], 500);
        }
    }
}
