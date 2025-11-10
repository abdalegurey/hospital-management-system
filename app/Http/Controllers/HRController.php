<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\User;
use App\Models\HRStaff;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HRController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $userRole = Auth::user()->role;
            if (!in_array($userRole, ['HR_Manager', 'Admin', 'admin'])) {
                abort(403, 'Only HR Managers and Admins can access this section.');
            }
            return $next($request);
        });
    }

    /**
     * Display HR Dashboard
     */
    public function index(Request $request)
    {
        $filters = $request->only(['role', 'department_id', 'status', 'search']);
        
        $staff = HRStaff::with(['user', 'department'])
            ->when($filters['role'] ?? null, function ($query) use ($filters) {
                $query->where('role', $filters['role']);
            })
            ->when($filters['department_id'] ?? null, function ($query) use ($filters) {
                $query->where('department_id', $filters['department_id']);
            })
            ->when($filters['status'] ?? null, function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when($filters['search'] ?? null, function ($query) use ($filters) {
                $query->where('full_name', 'like', "%{$filters['search']}%")
                    ->orWhereHas('user', function ($q) use ($filters) {
                        $q->where('email', 'like', "%{$filters['search']}%");
                    });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $departments = Department::orderBy('name')->get();
        $pendingUsers = User::where('status', 'pending')->whereNull('role')->get();
        $doctors = Doctor::with('department')->orderBy('first_name')->get();
        
        $stats = [
            'total_staff' => HRStaff::count(),
            'active_staff' => HRStaff::where('status', 'active')->count(),
            'pending_approvals' => User::where('status', 'pending')->count(),
            'total_departments' => Department::count(),
        ];

        return view('hr.dashboard', compact('staff', 'departments', 'pendingUsers', 'filters', 'stats', 'doctors'));
    }

    /**
     * Show pending users for role assignment
     */
    public function pendingUsers()
    {
        $users = User::where('status', 'pending')
            ->whereNull('role')
            ->orderBy('created_at', 'desc')
            ->get();

        $departments = Department::orderBy('name')->get();

        return view('hr.pending-users', compact('users', 'departments'));
    }

    /**
     * Assign role to pending user
     */
    public function assignRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|in:Doctor,Receptionist,Finance_Officer,Pharmacist,HR_Manager,Lab_Technician,Nurse,Accountant',
            'department_id' => 'required_if:role,Doctor|nullable|exists:departments,id',
            'salary' => 'nullable|numeric|min:0',
            'full_name' => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            // Update user role and status
            $user->update([
                'role' => $validated['role'],
                'status' => 'active',
            ]);

            // Create HR staff record
            HRStaff::create([
                'user_id' => $user->id,
                'full_name' => $validated['full_name'],
                'role' => $validated['role'],
                'department_id' => $validated['department_id'] ?? null,
                'salary' => $validated['salary'] ?? 0,
                'hire_date' => now(),
                'status' => 'active',
            ]);

            // If role is Doctor, also create/update Doctor record
            if ($validated['role'] === 'Doctor' && $validated['department_id']) {
                $doctor = \App\Models\Doctor::where('user_id', $user->id)->first();
                if (!$doctor) {
                    \App\Models\Doctor::create([
                        'user_id' => $user->id,
                        'department_id' => $validated['department_id'],
                        'first_name' => explode(' ', $validated['full_name'])[0] ?? '',
                        'last_name' => implode(' ', array_slice(explode(' ', $validated['full_name']), 1)) ?? '',
                        'email' => $user->email,
                    ]);
                } else {
                    $doctor->update(['department_id' => $validated['department_id']]);
                }
            }

            DB::commit();

            return redirect()->route('hr.pending-users')
                ->with('success', 'Role assigned successfully. User can now access the system.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error assigning role: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Update staff information
     */
    public function updateStaff(Request $request, HRStaff $staff)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'role' => 'required|in:Doctor,Receptionist,Finance_Officer,Pharmacist,HR_Manager,Lab_Technician,Nurse,Accountant',
            'department_id' => 'required_if:role,Doctor|nullable|exists:departments,id',
            'salary' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,inactive,terminated,on_leave',
        ]);

        $staff->update($validated);

        return redirect()->route('hr.index')
            ->with('success', 'Staff information updated successfully.');
    }

    /**
     * Update doctor consultation fee (HR managed)
     */
    public function updateConsultationFee(Request $request, Doctor $doctor)
    {
        $validated = $request->validate([
            'consultation_fee' => 'required|numeric|min:0|max:999999.99',
        ]);

        $doctor->update([
            'consultation_fee' => $validated['consultation_fee'],
        ]);

        return redirect()->route('hr.index')
            ->with('success', 'Consultation fee updated successfully for Dr. ' . $doctor->full_name . '.');
    }

    /**
     * Create new department
     */
    public function createDepartment(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:departments,name',
            'description' => 'nullable|string',
        ]);

        Department::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('hr.index')
            ->with('success', 'Department created successfully.');
    }

    /**
     * Update department
     */
    public function updateDepartment(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:departments,name,' . $department->id,
            'description' => 'nullable|string',
        ]);

        $department->update($validated);

        return redirect()->route('hr.index')
            ->with('success', 'Department updated successfully.');
    }

    /**
     * Delete department
     */
    public function deleteDepartment(Department $department)
    {
        // Check if department has staff
        if ($department->staff()->count() > 0) {
            return back()->with('error', 'Cannot delete department with assigned staff.');
        }

        $department->delete();

        return redirect()->route('hr.index')
            ->with('success', 'Department deleted successfully.');
    }
}
