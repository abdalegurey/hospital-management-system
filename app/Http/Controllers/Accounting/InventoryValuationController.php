<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\InventoryValuationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryValuationController extends Controller
{
    public function __construct()
    {
        // Admin, Accountant, and Pharmacist can view; only Admin and Accountant can update
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if (!$user) {
                abort(403, 'Access denied. Please log in.');
            }
            
            $userRole = strtolower(trim($user->role ?? ''));
            $allowedRoles = ['admin', 'accountant', 'pharmacist'];
            
            if (!in_array($userRole, $allowedRoles)) {
                abort(403, 'Access denied. Only Admin, Accountant, and Pharmacist can access inventory valuation methods. Your role: ' . ($user->role ?? 'None'));
            }
            return $next($request);
        });
    }

    /**
     * Show inventory valuation method settings
     */
    public function index()
    {
        $currentMethod = InventoryValuationService::getValuationMethod();
        $availableMethods = InventoryValuationService::getAvailableMethods();
        $currentValue = (new InventoryValuationService())->calculateInventoryValue();

        return view('accounting.inventory-valuation', compact(
            'currentMethod',
            'availableMethods',
            'currentValue'
        ));
    }

    /**
     * Update inventory valuation method
     * Only Admin and Accountant can update
     */
    public function update(Request $request)
    {
        // Check if user has permission to update
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Access denied. Please log in.');
        }
        
        $userRole = strtolower(trim($user->role ?? ''));
        if (!in_array($userRole, ['admin', 'accountant'])) {
            abort(403, 'Access denied. Only Admin and Accountant can update inventory valuation methods. Your role: ' . ($user->role ?? 'None'));
        }

        $request->validate([
            'valuation_method' => 'required|in:' . implode(',', array_keys(InventoryValuationService::getAvailableMethods())),
        ]);

        try {
            InventoryValuationService::setValuationMethod($request->valuation_method);
            
            // Recalculate inventory value with new method
            $newValue = (new InventoryValuationService())->calculateInventoryValue();
            
            return back()->with('success', 'Inventory valuation method updated successfully. New inventory value: $' . number_format($newValue, 2));
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to update valuation method: ' . $e->getMessage()]);
        }
    }
}
