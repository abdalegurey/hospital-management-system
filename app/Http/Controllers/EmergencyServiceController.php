<?php

namespace App\Http\Controllers;

use App\Models\EmergencyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmergencyServiceController extends Controller
{
    public function __construct()
    {
        // Enforce policy on all resource routes
        $this->authorizeResource(EmergencyService::class, 'emergency-service');
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $services = EmergencyService::with('creator')
            ->orderBy('service_name')
            ->paginate(15);

        return view('emergency-services.index', compact('services'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('emergency-services.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        EmergencyService::create([
            'service_name' => $validated['service_name'],
            'price' => $validated['price'],
            'status' => $validated['status'],
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('emergency-services.index')
            ->with('success', '✅ Emergency service created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(EmergencyService $emergencyService)
    {
        $emergencyService->load('creator');
        return view('emergency-services.show', compact('emergencyService'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(EmergencyService $emergencyService)
    {
        return view('emergency-services.edit', compact('emergencyService'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, EmergencyService $emergencyService)
    {
        $validated = $request->validate([
            'service_name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $emergencyService->update($validated);

        return redirect()->route('emergency-services.index')
            ->with('success', '✅ Emergency service updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(EmergencyService $emergencyService)
    {
        $emergencyService->delete();

        return redirect()->route('emergency-services.index')
            ->with('success', '✅ Emergency service deleted successfully!');
    }
}
