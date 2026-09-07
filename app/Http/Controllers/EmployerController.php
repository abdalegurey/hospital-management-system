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
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $role = $request->input('role');

        $query = User::with('hrStaff')
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->where('status', 'active')
                        ->whereNotNull('role')
                        ->where('role', '!=', 'Patient');
                })->orWhereHas('hrStaff', function ($q) {
                    $q->where('status', 'active');
                });
            });

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhereHas('hrStaff', function ($hr) use ($search) {
                        $hr->where('phone', 'LIKE', "%{$search}%")
                            ->orWhere('full_name', 'LIKE', "%{$search}%");
                    });

                if (ctype_digit($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        $users = $query->get()
            ->filter(function ($user) {
                if ($user->role === 'Patient') {
                    return false;
                }

                return $user->status === 'active'
                    || ($user->hrStaff && $user->hrStaff->status === 'active');
            })
            ->sortByDesc('created_at')
            ->values();

        $filters = [
            'search' => $search,
            'role' => $role,
        ];

        return view('employers.index', compact('users', 'filters'));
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
