<?php

namespace App\Http\Controllers;

use App\Models\TransplantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransplantServiceController extends Controller
{
    public function __construct()
    {
        // Only Admin, HR_Manager, Accountant can access
        $this->middleware(function ($request, $next) {
            if (!in_array(Auth::user()->role, ['Admin', 'HR_Manager', 'Accountant'])) {
                abort(403, 'Only Admin, HR_Manager, and Accountant can manage transplant services.');
            }
            return $next($request);
        });
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $services = TransplantService::with('creator')
            ->orderBy('service_name')
            ->paginate(15);

        return view('transplant-services.index', compact('services'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('transplant-services.create');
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

        TransplantService::create([
            'service_name' => $validated['service_name'],
            'price' => $validated['price'],
            'status' => $validated['status'],
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('transplant-services.index')
            ->with('success', '✅ Transplant service created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(TransplantService $transplantService)
    {
        $transplantService->load('creator');
        return view('transplant-services.show', compact('transplantService'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TransplantService $transplantService)
    {
        return view('transplant-services.edit', compact('transplantService'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TransplantService $transplantService)
    {
        $validated = $request->validate([
            'service_name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $transplantService->update($validated);

        return redirect()->route('transplant-services.index')
            ->with('success', '✅ Transplant service updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TransplantService $transplantService)
    {
        $transplantService->delete();

        return redirect()->route('transplant-services.index')
            ->with('success', '✅ Transplant service deleted successfully!');
    }
}
