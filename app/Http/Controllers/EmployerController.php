<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployerController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if (!in_array($user->role, ['Admin', 'HR_Manager'], true)) {
                abort(403, 'Access denied. Only Admin and HR Managers can access this section.');
            }
            return $next($request);
        });
    }

    /**
     * Display all active employers (users)
     */
    public function index()
    {
        // Get all active users (status = active)
        // Load HRStaff relationship to get phone number if available
        $users = User::where('status', 'active')
            ->with('hrStaff')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('employers.index', compact('users'));
    }

    /**
     * Hard delete a user (permanently remove from database)
     */
    public function destroy(User $user)
    {
        $currentUser = Auth::user();

        // Prevent HR_Manager from deleting Admin users
        if ($currentUser->role === 'HR_Manager' && $user->role === 'Admin') {
            return back()->with('error', 'You do not have permission to delete Admin users.');
        }

        // Prevent deleting yourself
        if ($user->id === $currentUser->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        // Hard delete the user (permanently remove from database)
        $user->forceDelete();

        return redirect()->route('employers.index')
            ->with('success', 'User deleted successfully and removed from database.');
    }
}
