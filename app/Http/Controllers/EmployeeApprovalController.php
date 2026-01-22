<?php

namespace App\Http\Controllers;

use App\Models\HRStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployeeApprovalController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $userRole = Auth::user()->role;
            if (!in_array($userRole, ['Admin', 'admin'])) {
                abort(403, 'Only Admins can approve employees.');
            }
            return $next($request);
        });
    }

    /**
     * Display pending employees for approval
     */
    public function index()
    {
        $pendingEmployees = HRStaff::with(['user', 'department', 'createdBy'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('hr.approvals.index', compact('pendingEmployees'));
    }

    /**
     * Approve an employee
     */
    public function approve(HRStaff $employee)
    {
        // Check authorization
        if (!in_array(Auth::user()->role, ['Admin', 'admin'])) {
            abort(403, 'Only Admins can approve employees.');
        }

        // Validate employee is pending
        if ($employee->status !== 'pending') {
            return back()->with('error', 'This employee is not pending approval.');
        }

        // Validate department requirement for Doctors
        if ($employee->role === 'Doctor' && !$employee->department_id) {
            return back()->with('error', 'Cannot approve Doctor without a department assignment.');
        }

        $employee->approve(Auth::id());

        // Update user status to active
        if ($employee->user) {
            $employee->user->update(['status' => 'active']);
        }

        return redirect()->route('hr.approvals.index')
            ->with('success', 'Employee ' . $employee->full_name . ' has been approved and activated.');
    }

    /**
     * Reject an employee
     */
    public function reject(Request $request, HRStaff $employee)
    {
        $this->authorize('update', $employee);

        $validated = $request->validate([
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        $employee->update([
            'status' => 'inactive',
        ]);

        return redirect()->route('hr.approvals.index')
            ->with('success', 'Employee ' . $employee->full_name . ' has been rejected.');
    }
}
