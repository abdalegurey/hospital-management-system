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
        // Get all active users (status = active) with roles
        // Also include users who have active HRStaff records (even if user status is different)
        // Exclude Patient role, include all other roles including Pharmacist
        // Load HRStaff relationship to get phone number if available
        $users = User::where(function($query) {
                // Users with active status and roles
                $query->where('status', 'active')
                    ->whereNotNull('role')
                    ->where('role', '!=', 'Patient');
            })
            ->orWhereHas('hrStaff', function($q) {
                // Users who have active HRStaff records (regardless of user status)
                $q->where('status', 'active');
            })
            ->with('hrStaff')
            ->get()
            ->filter(function($user) {
                // Exclude Patient role
                if ($user->role === 'Patient') {
                    return false;
                }
                // Include if user is active OR has active HRStaff record
                return $user->status === 'active' || ($user->hrStaff && $user->hrStaff->status === 'active');
            })
            ->sortByDesc('created_at')
            ->values();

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
