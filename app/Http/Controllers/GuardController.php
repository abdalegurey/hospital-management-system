<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GuardController extends Controller
{
    /**
     * Show restricted access page for Guard/Security/Watchman users
     * 
     * Guards are registered in the system but cannot perform any operations.
     * This page informs them that access is restricted.
     */
    public function restricted()
    {
        $user = Auth::user();
        $role = strtolower(trim($user->role ?? ''));
        
        // Double-check: Only Guard/Security/Watchman should see this page
        if (!in_array($role, ['guard', 'security', 'watchman'], true)) {
            return redirect()->route('dashboard');
        }
        
        return view('guard.restricted', compact('user'));
    }
}
