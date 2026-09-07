<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Services\DoctorProfileService;
use App\Models\User;
use App\Models\HRStaff;
use App\Models\Department;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeLeave;
use App\Models\PayrollRecord;
use App\Models\EmployeePerformance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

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
        
        // Get staff - ensure unique by user_id since each user should only have one HRStaff record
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
                $query->where(function($q) use ($filters) {
                    $q->where('full_name', 'like', "%{$filters['search']}%")
                      ->orWhere('employee_id', 'like', "%{$filters['search']}%")
                      ->orWhereHas('user', function ($subQ) use ($filters) {
                          $subQ->where('email', 'like', "%{$filters['search']}%");
                      });
                });
            })
            ->orderBy('created_at', 'desc')
            ->get()
            ->unique('user_id') // Ensure unique by user_id (one user = one staff record)
            ->values(); // Re-index the collection after unique()

        // Paginate manually after unique filter
        $currentPage = request()->get('page', 1);
        $perPage = 15;
        $currentItems = $staff->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $staff = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentItems,
            $staff->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        $departments = Department::orderBy('name')->get();
        $pendingUsers = User::where('status', 'pending')->whereNull('role')->get();
        
        // Get unique doctors - only show doctors who are also in HRStaff (HR-managed doctors)
        // Use HRStaff department as source of truth to ensure consistency between tables
        $doctors = Doctor::with(['department', 'user.hrStaff.department'])
            ->whereHas('user.hrStaff', function($query) {
                $query->where('role', 'Doctor');
            })
            ->orderBy('created_at', 'desc')
            ->get()
            ->unique('user_id') // Ensure unique by user_id
            ->map(function($doctor) {
                // Override department with HRStaff department (source of truth for HR dashboard)
                if ($doctor->user && $doctor->user->hrStaff && $doctor->user->hrStaff->department) {
                    // Create a temporary relation to HRStaff department
                    $doctor->setRelation('department', $doctor->user->hrStaff->department);
                }
                return $doctor;
            })
            ->filter(function($doctor) {
                // Only include doctors that have HRStaff records
                return $doctor->user && $doctor->user->hrStaff;
            })
            ->sortBy(function($doctor) {
                return strtolower($doctor->first_name . ' ' . $doctor->last_name);
            })
            ->values(); // Re-index the collection
        
        // Enhanced statistics for HR Dashboard
        $today = Carbon::today()->format('Y-m-d');
        $thisMonth = Carbon::now()->startOfMonth();
        
        $stats = [
            'total_staff' => HRStaff::count(),
            'active_staff' => HRStaff::where('status', 'active')->count(),
            'pending_approvals' => User::where('status', 'pending')->count(),
            'total_departments' => Department::count(),
            'today_present' => EmployeeAttendance::where('attendance_date', $today)->where('status', 'Present')->count(),
            'today_absent' => EmployeeAttendance::where('attendance_date', $today)->where('status', 'Absent')->count(),
            'pending_leaves' => EmployeeLeave::where('status', 'Pending')->count(),
            'this_month_payroll' => PayrollRecord::whereBetween('pay_period_start', [$thisMonth, Carbon::now()])->where('status', 'Paid')->sum('net_salary') ?? 0,
            'total_pending_leaves' => EmployeeLeave::where('status', 'Pending')->count(),
            'active_payrolls' => PayrollRecord::where('status', 'Pending')->count(),
        ];

        // Get transplant hair doctors (users with role = transplant_hear_doctor)
        $transplantDoctors = User::where('role', 'transplant_hear_doctor')
            ->where('status', 'active')
            ->with('hrStaff.department')
            ->orderBy('name')
            ->get()
            ->map(function($user) {
                // Get department from HRStaff if available
                $department = null;
                if ($user->hrStaff && $user->hrStaff->department) {
                    $department = $user->hrStaff->department;
                }
                $user->department = $department;
                return $user;
            });

        return view('hr.dashboard', compact('staff', 'departments', 'pendingUsers', 'filters', 'stats', 'doctors', 'transplantDoctors'));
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
            'role' => 'required|in:Doctor,Radiologist,Receptionist,Finance_Officer,Pharmacist,HR_Manager,Lab_Technician,Nurse,Accountant,Guard,Security,Watchman,transplant_hear_doctor,User,Videographer,Marketer,Anesthesia_Technician,Admin',
            'department_id' => 'required_if:role,Doctor,Radiologist,transplant_hear_doctor|nullable|exists:departments,id',
            'salary' => 'nullable|numeric|min:0',
            'full_name' => 'required|string|max:255',
            'employment_type' => 'nullable|in:Salary,Volunteer',
        ]);

        DB::beginTransaction();
        try {
            // Validate department requirement for Doctors and Radiologists (linked to doctors table)
            if (in_array($validated['role'], ['Doctor', 'Radiologist', 'transplant_hear_doctor'], true) && empty($validated['department_id'])) {
                return back()->with('error', 'Department is required for Doctor, Radiologist, and Transplant Doctor roles.')
                    ->withInput();
            }

            // Check if role is Guard, Security, Watchman, or non-login roles - auto-approve these roles
            $nonLoginRoles = ['User', 'Videographer', 'Marketer', 'Anesthesia_Technician'];
            $isGuardRole = in_array($validated['role'], ['Guard', 'Security', 'Watchman'], true);
            $isNonLoginRole = in_array($validated['role'], $nonLoginRoles, true);
            $autoApprove = $isGuardRole || $isNonLoginRole;

            // Update user role and set status
            // Guard/Security/Watchman and non-login roles are auto-approved (active status)
            // Other roles require Admin approval (pending status)
            $updateData = [
                'role' => $validated['role'],
                'status' => $autoApprove ? 'active' : 'pending', // Auto-approve Guard and non-login roles
            ];
            
            // Also update name if provided
            if (!empty($validated['full_name'])) {
                $updateData['name'] = $validated['full_name'];
            }
            
            $user->update($updateData);

            // Set default employment_type if not provided
            $employmentType = $validated['employment_type'] ?? 'Salary';

            // Check if HRStaff record already exists, update or create
            $hrStaff = HRStaff::where('user_id', $user->id)->first();
            if ($hrStaff) {
                $hrStaff->update([
                    'full_name' => $validated['full_name'],
                    'role' => $validated['role'],
                    'department_id' => $validated['department_id'] ?? null,
                    'salary' => $validated['salary'] ?? 0,
                    'volunteer_amount' => ($employmentType === 'Volunteer' && isset($validated['volunteer_amount'])) ? $validated['volunteer_amount'] : null,
                    'employment_type' => $employmentType,
                    'status' => $autoApprove ? 'active' : 'pending', // Auto-approve Guard and non-login roles
                    'created_by' => Auth::id(),
                ]);
            } else {
                HRStaff::create([
                    'user_id' => $user->id,
                    'full_name' => $validated['full_name'],
                    'role' => $validated['role'],
                    'department_id' => $validated['department_id'] ?? null,
                    'salary' => $validated['salary'] ?? 0,
                    'volunteer_amount' => ($employmentType === 'Volunteer' && isset($validated['volunteer_amount'])) ? $validated['volunteer_amount'] : null,
                    'employment_type' => $employmentType,
                    'hire_date' => now(),
                    'status' => $autoApprove ? 'active' : 'pending', // Auto-approve Guard and non-login roles
                    'created_by' => Auth::id(),
                ]);
            }

            // If role is Doctor or Radiologist, also create/update Doctor record (radiology module keys off doctor id)
            if (in_array($validated['role'], ['Doctor', 'Radiologist'], true) && $validated['department_id']) {
                $doctor = Doctor::where('user_id', $user->id)->first();
                if (!$doctor) {
                    Doctor::create([
                        'user_id' => $user->id,
                        'department_id' => $validated['department_id'],
                        'first_name' => explode(' ', $validated['full_name'])[0] ?? '',
                        'last_name' => implode(' ', array_slice(explode(' ', $validated['full_name']), 1)) ?? '',
                        'email' => $user->email,
                    ]);
                } else {
                    $doctor->update(['department_id' => $validated['department_id']]);
                }
            } elseif ($validated['role'] === 'transplant_hear_doctor') {
                $user->refresh();
                app(DoctorProfileService::class)->ensureDoctorProfile($user, [
                    'department_id' => (int) ($validated['department_id'] ?? app(DoctorProfileService::class)->resolveTransplantDepartmentId()),
                    'consultation_fee' => (float) ($user->consultation_fee ?? 0),
                ]);
            }

            DB::commit();

            // Different success message for auto-approved roles vs other roles (pending approval)
            if ($isGuardRole) {
                return redirect()->route('hr.pending-users')
                    ->with('success', 'Role assigned successfully. Guard user is now active and can login (with restricted access).');
            } elseif ($isNonLoginRole) {
                return redirect()->route('hr.pending-users')
                    ->with('success', 'Role assigned successfully. User is now active but cannot log in to the system (non-login role).');
            } else {
                return redirect()->route('hr.pending-users')
                    ->with('success', 'Role assigned successfully. Employee is now pending Admin approval.');
            }
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            \Log::error('Error assigning role: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'role' => $validated['role'] ?? null,
                'exception' => $e
            ]);
            return back()->with('error', 'Database error: ' . $e->getMessage())->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error assigning role: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'role' => $validated['role'] ?? null,
                'exception' => $e
            ]);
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
            'role' => 'required|in:Doctor,Radiologist,Receptionist,Finance_Officer,Pharmacist,HR_Manager,Lab_Technician,Nurse,Accountant,Guard,Security,Watchman,transplant_hear_doctor,User,Videographer,Marketer,Anesthesia_Technician,Admin',
            'department_id' => 'required_if:role,Doctor,Radiologist,transplant_hear_doctor|nullable|exists:departments,id',
            'salary' => 'nullable|numeric|min:0',
            'status' => 'required|in:pending,approved,active,inactive,terminated,on_leave',
            'employment_type' => 'required|in:Salary,Volunteer',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
        ]);

        DB::beginTransaction();
        try {
            if (in_array($validated['role'], ['Doctor', 'Radiologist', 'transplant_hear_doctor'], true) && empty($validated['department_id'])) {
                return back()->with('error', 'Department is required for Doctor, Radiologist, and Transplant Doctor roles.')
                    ->withInput();
            }

            // Ensure employment_type has a default value if not provided
            if (empty($validated['employment_type'])) {
                $validated['employment_type'] = 'Salary';
            }
            
            // Ensure status is properly quoted and valid
            // Explicitly set status to ensure it's properly handled
            $updateData = $validated;
            $updateData['status'] = (string) $validated['status']; // Ensure it's a string
            
            $staff->update($updateData);
            
            // Also update user record if needed
            if ($staff->user) {
                $userUpdate = [];
                if (!empty($validated['full_name'])) {
                    $userUpdate['name'] = $validated['full_name'];
                }
                if (!empty($validated['email'])) {
                    $userUpdate['email'] = $validated['email'];
                }
                if (!empty($validated['role'])) {
                    $userUpdate['role'] = $validated['role'];
                }
                if (!empty($userUpdate)) {
                    $staff->user->update($userUpdate);
                }

                if (isset($validated['role']) && in_array($validated['role'], ['Doctor', 'Radiologist'], true) && ! empty($validated['department_id'])) {
                    $doctor = Doctor::where('user_id', $staff->user_id)->first();
                    $full = $validated['full_name'] ?? $staff->full_name;
                    if (! $doctor) {
                        Doctor::create([
                            'user_id' => $staff->user_id,
                            'department_id' => $validated['department_id'],
                            'first_name' => explode(' ', $full)[0] ?? '',
                            'last_name' => implode(' ', array_slice(explode(' ', $full), 1)) ?: '',
                            'email' => $staff->user->email,
                        ]);
                    } else {
                        $doctor->update(['department_id' => $validated['department_id']]);
                    }
                } elseif (isset($validated['role']) && $validated['role'] === 'transplant_hear_doctor') {
                    $staff->user->refresh();
                    app(DoctorProfileService::class)->ensureDoctorProfile($staff->user, [
                        'department_id' => (int) ($validated['department_id'] ?? $staff->department_id ?? app(DoctorProfileService::class)->resolveTransplantDepartmentId()),
                        'consultation_fee' => (float) ($staff->user->consultation_fee ?? 0),
                    ]);
                }
            }

            DB::commit();

            return redirect()->route('hr.index')
                ->with('success', 'Staff information updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error updating staff: ' . $e->getMessage(), [
                'staff_id' => $staff->id,
                'validated' => $validated,
                'exception' => $e
            ]);
            return back()->with('error', 'Error updating staff: ' . $e->getMessage())->withInput();
        }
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
     * Update transplant doctor consultation fee (HR managed)
     */
    public function updateTransplantDoctorFee(Request $request, User $user)
    {
        // Verify user is a transplant doctor
        if ($user->role !== 'transplant_hear_doctor') {
            abort(403, 'User is not a transplant hair doctor.');
        }

        $validated = $request->validate([
            'consultation_fee' => 'required|numeric|min:0|max:999999.99',
        ]);

        $user->update([
            'consultation_fee' => $validated['consultation_fee'],
        ]);

        app(DoctorProfileService::class)->ensureDoctorProfile($user->fresh(), [
            'consultation_fee' => (float) $validated['consultation_fee'],
        ]);

        return redirect()->route('hr.index')
            ->with('success', 'Consultation fee updated successfully for ' . $user->name . '.');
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

    // ==================== ATTENDANCE MANAGEMENT ====================

    /**
     * Display attendance management page
     */
    public function attendance(Request $request)
    {
        $filters = $request->only(['user_id', 'date', 'status', 'start_date', 'end_date', 'search']);
        
        $query = EmployeeAttendance::with(['user', 'hrStaff.department', 'markedBy']);
        
        // Filter by user
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'LIKE', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%")
                            ->orWhere('role', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('hrStaff', function ($hrQuery) use ($search) {
                        $hrQuery->where('full_name', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%");
                    });
            });
        }
        
        // Date filtering logic - prioritize specific date, then date range, then individual dates
        $hasDateFilter = !empty($filters['date']) || !empty($filters['start_date']) || !empty($filters['end_date']);
        $hasEmployeeFilter = !empty($filters['search']) || !empty($filters['user_id']);
        
        if ($hasDateFilter) {
            if (!empty($filters['date'])) {
                // Specific date filter takes priority
                $query->whereDate('attendance_date', $filters['date']);
            } elseif (!empty($filters['start_date']) && !empty($filters['end_date'])) {
                // Date range filter (both dates provided)
                $query->whereBetween('attendance_date', [$filters['start_date'], $filters['end_date']]);
            } elseif (!empty($filters['start_date'])) {
                // Only start date - show from start date onwards
                $query->whereDate('attendance_date', '>=', $filters['start_date']);
            } elseif (!empty($filters['end_date'])) {
                // Only end date - show up to end date
                $query->whereDate('attendance_date', '<=', $filters['end_date']);
            }
        } elseif (!$hasEmployeeFilter) {
            // No filters provided - default to showing today's records
            $query->whereDate('attendance_date', Carbon::today());
        }
        
        // Filter by status
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        
        $attendance = $query->orderByDesc('attendance_date')->orderByDesc('check_in')->paginate(20)->withQueryString();
        
        // Get ALL active employees - include ALL active users regardless of HRStaff status
        // This ensures Guards, Security, Watchman, Doctors, Pharmacists, and all other active users are displayed
        // Also include users who have active HRStaff records (even if user status is different)
        $staff = User::where(function($query) {
                // Users with active status and roles
                $query->whereNotNull('role')
                    ->where('role', '!=', 'Patient')
                    ->where('status', 'active');
            })
            ->orWhereHas('hrStaff', function($q) {
                // Users who have active HRStaff records (regardless of user status)
                $q->where('status', 'active');
            })
            ->with(['hrStaff', 'doctor.department'])
            ->get()
            ->filter(function($user) {
                // Exclude Patient role
                if ($user->role === 'Patient') {
                    return false;
                }
                // Include if user is active OR has active HRStaff record
                return $user->status === 'active' || ($user->hrStaff && $user->hrStaff->status === 'active');
            })
            ->sortBy(function($user) {
                $name = $user->name ?? (trim($user->first_name . ' ' . $user->last_name) ?: 'N/A');
                return strtolower($name);
            })
            ->values();
        
        // Statistics
        $today = Carbon::today();
        $stats = [
            'today_present' => EmployeeAttendance::whereDate('attendance_date', $today)->where('status', 'Present')->count(),
            'today_absent' => EmployeeAttendance::whereDate('attendance_date', $today)->where('status', 'Absent')->count(),
            'today_late' => EmployeeAttendance::whereDate('attendance_date', $today)->where('status', 'Late')->count(),
            'today_half_day' => EmployeeAttendance::whereDate('attendance_date', $today)->where('status', 'Half Day')->count(),
            'today_leave' => EmployeeAttendance::whereDate('attendance_date', $today)->where('status', 'Leave')->count(),
            'today_holiday' => EmployeeAttendance::whereDate('attendance_date', $today)->where('status', 'Holiday')->count(),
            'month_present' => EmployeeAttendance::whereMonth('attendance_date', Carbon::now()->month)
                ->whereYear('attendance_date', Carbon::now()->year)
                ->where('status', 'Present')->count(),
            'month_half_day' => EmployeeAttendance::whereMonth('attendance_date', Carbon::now()->month)
                ->whereYear('attendance_date', Carbon::now()->year)
                ->where('status', 'Half Day')->count(),
            'month_leave' => EmployeeAttendance::whereMonth('attendance_date', Carbon::now()->month)
                ->whereYear('attendance_date', Carbon::now()->year)
                ->where('status', 'Leave')->count(),
            'month_holiday' => EmployeeAttendance::whereMonth('attendance_date', Carbon::now()->month)
                ->whereYear('attendance_date', Carbon::now()->year)
                ->where('status', 'Holiday')->count(),
        ];
        
        return view('hr.attendance.index', compact('attendance', 'staff', 'filters', 'stats'));
    }

    /**
     * Mark attendance for an employee
     */
    public function markAttendance(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'attendance_date' => 'required|date',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i|after:check_in',
            'status' => 'required|in:Present,Absent,Late,Half Day,Leave,Holiday',
            'notes' => 'nullable|string|max:500',
            'check_in_location' => 'nullable|string|max:255',
            'check_out_location' => 'nullable|string|max:255',
        ]);

        if ($validated['status'] === 'Half Day' && (empty($validated['check_in']) || empty($validated['check_out']))) {
            return back()->with('error', 'Half Day requires both check-in and check-out times.')->withInput();
        }

        $hrStaff = HRStaff::where('user_id', $validated['user_id'])->first();
        
        if (!$hrStaff) {
            return back()->with('error', 'Employee record not found. Please assign role first.');
        }

        // STRICT RULE: Only active employees can log attendance
        if (!$hrStaff->canLogAttendance()) {
            return back()->with('error', 'Cannot record attendance for inactive or unapproved employees. Employee status: ' . $hrStaff->status);
        }

        DB::beginTransaction();
        try {
            // Check if attendance already exists for this date
            $existing = EmployeeAttendance::where('user_id', $validated['user_id'])
                ->whereDate('attendance_date', $validated['attendance_date'])
                ->first();
            
            if ($existing) {
                // Update existing attendance
                $data = [
                    'status' => $validated['status'],
                    'notes' => $validated['notes'] ?? null,
                ];

                // Leave/Holiday should not carry time punches.
                if (in_array($validated['status'], ['Leave', 'Holiday'], true)) {
                    $data['check_in'] = null;
                    $data['check_out'] = null;
                    $data['check_in_location'] = null;
                    $data['check_out_location'] = null;
                } else {
                    if ($validated['check_in'] ?? null) {
                        $data['check_in'] = $validated['check_in'];
                        $data['check_in_location'] = $validated['check_in_location'] ?? null;
                    }

                    if ($validated['check_out'] ?? null) {
                        $data['check_out'] = $validated['check_out'];
                        $data['check_out_location'] = $validated['check_out_location'] ?? null;
                    }
                }
                
                $existing->update($data);
                $attendance = $existing;
            } else {
                // Create new attendance
                $attendance = EmployeeAttendance::create([
                    'user_id' => $validated['user_id'],
                    'hr_staff_id' => $hrStaff->id,
                    'attendance_date' => $validated['attendance_date'],
                    'check_in' => in_array($validated['status'], ['Leave', 'Holiday'], true) ? null : ($validated['check_in'] ?? null),
                    'check_out' => in_array($validated['status'], ['Leave', 'Holiday'], true) ? null : ($validated['check_out'] ?? null),
                    'status' => $validated['status'],
                    'notes' => $validated['notes'] ?? null,
                    'check_in_location' => in_array($validated['status'], ['Leave', 'Holiday'], true) ? null : ($validated['check_in_location'] ?? null),
                    'check_out_location' => in_array($validated['status'], ['Leave', 'Holiday'], true) ? null : ($validated['check_out_location'] ?? null),
                    'marked_by' => Auth::id(),
                ]);
            }
            
            // Calculate hours worked if check-in and check-out are provided
            if ($attendance->check_in && $attendance->check_out) {
                $attendance->calculateHoursWorked();
            }
            
            DB::commit();
            
            return redirect()->route('hr.attendance')
                ->with('success', 'Attendance marked successfully for ' . $hrStaff->full_name);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error marking attendance: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Update an attendance record
     */
    public function updateAttendance(Request $request, EmployeeAttendance $attendance)
    {
        $validated = $request->validate([
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i|after:check_in',
            'status' => 'required|in:Present,Absent,Late,Half Day,Leave,Holiday',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validated['status'] === 'Half Day' && (empty($validated['check_in']) || empty($validated['check_out']))) {
            return back()->with('error', 'Half Day requires both check-in and check-out times.')->withInput();
        }

        $updateData = [
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ];

        if (in_array($validated['status'], ['Leave', 'Holiday'], true)) {
            $updateData['check_in'] = null;
            $updateData['check_out'] = null;
            $updateData['check_in_location'] = null;
            $updateData['check_out_location'] = null;
            $updateData['hours_worked'] = 0;
        } else {
            $updateData['check_in'] = $validated['check_in'] ?? null;
            $updateData['check_out'] = $validated['check_out'] ?? null;
        }

        $attendance->update($updateData);

        if (!in_array($validated['status'], ['Leave', 'Holiday'], true) && $attendance->check_in && $attendance->check_out) {
            $attendance->calculateHoursWorked();
        } elseif (!in_array($validated['status'], ['Leave', 'Holiday'], true) && (!$attendance->check_in || !$attendance->check_out)) {
            $attendance->update(['hours_worked' => 0]);
        }

        return redirect()->route('hr.attendance')->with('success', 'Attendance record updated successfully.');
    }

    /**
     * Delete an attendance record
     */
    public function deleteAttendance(EmployeeAttendance $attendance)
    {
        $attendance->delete();

        return redirect()->route('hr.attendance')->with('success', 'Attendance record deleted successfully.');
    }

    // ==================== LEAVE MANAGEMENT ====================

    /**
     * Display leave management page
     */
    public function leaves(Request $request)
    {
        $filters = $request->only(['user_id', 'status', 'leave_type', 'start_date', 'end_date']);
        
        $query = EmployeeLeave::with(['user', 'hrStaff.department', 'approvedBy', 'appliedBy']);
        
        if ($filters['user_id'] ?? null) {
            $query->where('user_id', $filters['user_id']);
        }
        
        if ($filters['status'] ?? null) {
            $query->where('status', $filters['status']);
        }
        
        if ($filters['leave_type'] ?? null) {
            $query->where('leave_type', $filters['leave_type']);
        }
        
        if ($filters['start_date'] ?? null && $filters['end_date'] ?? null) {
            $query->byDateRange($filters['start_date'], $filters['end_date']);
        }
        
        $leaves = $query->orderByDesc('created_at')->paginate(20);
        
        // Get all users with roles (not just HRStaff)
        $staff = User::whereNotNull('role')
            ->where('role', '!=', 'Patient')
            ->with(['hrStaff', 'doctor'])
            ->orderBy('name')
            ->get();
        
        // Statistics
        $stats = [
            'pending_leaves' => EmployeeLeave::where('status', 'Pending')->count(),
            'approved_leaves' => EmployeeLeave::where('status', 'Approved')->count(),
            'rejected_leaves' => EmployeeLeave::where('status', 'Rejected')->count(),
            'this_month_leaves' => EmployeeLeave::whereMonth('start_date', Carbon::now()->month)
                ->whereYear('start_date', Carbon::now()->year)
                ->where('status', 'Approved')->sum('total_days'),
        ];
        
        return view('hr.leaves.index', compact('leaves', 'staff', 'filters', 'stats'));
    }

    /**
     * Approve or reject a leave request
     */
    public function processLeave(Request $request, EmployeeLeave $leave)
    {
        // Only process if status is Pending
        if ($leave->status !== 'Pending') {
            return back()->with('error', 'This leave request has already been processed.');
        }

        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'rejection_reason' => 'required_if:action,reject|nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            if ($validated['action'] === 'approve') {
                // Check leave balance
                $hrStaff = $leave->hrStaff;
                if ($hrStaff) {
                    $leaveType = strtolower($leave->leave_type);
                    $balanceField = $leaveType . '_leave_balance';
                    
                    if ($leaveType === 'annual') {
                        $balanceField = 'annual_leave_balance';
                    } elseif ($leaveType === 'sick') {
                        $balanceField = 'sick_leave_balance';
                    } elseif ($leaveType === 'casual') {
                        $balanceField = 'casual_leave_balance';
                    }
                    
                    $currentBalance = $hrStaff->$balanceField ?? 0;
                    
                    if ($currentBalance < $leave->total_days && $leaveType !== 'unpaid') {
                        DB::rollBack();
                        return back()->with('error', 'Insufficient leave balance. Available: ' . $currentBalance . ' days');
                    }
                    
                    // Deduct leave balance if not unpaid
                    if ($leaveType !== 'unpaid' && isset($hrStaff->$balanceField)) {
                        $hrStaff->$balanceField = max(0, $currentBalance - $leave->total_days);
                        $hrStaff->save();
                    }
                }
                
                $leave->approve(Auth::id());
            } else {
                // Reject the leave
                $leave->reject(Auth::id(), $validated['rejection_reason'] ?? 'No reason provided');
            }
            
            DB::commit();
            
            $action = $validated['action'] === 'approve' ? 'approved' : 'rejected';
            return redirect()->route('hr.leaves')
                ->with('success', 'Leave request ' . $action . ' successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error processing leave: ' . $e->getMessage(), [
                'leave_id' => $leave->id,
                'action' => $validated['action'] ?? null,
                'exception' => $e
            ]);
            return back()->with('error', 'Error processing leave: ' . $e->getMessage());
        }
    }

    // ==================== PAYROLL MANAGEMENT ====================

    /**
     * Display payroll management page
     */
    public function payroll(Request $request)
    {
        $filters = $request->only(['user_id', 'status', 'pay_period_start', 'pay_period_end']);
        
        $query = PayrollRecord::with(['user', 'hrStaff.department', 'processedBy', 'approvedBy']);
        
        if ($filters['user_id'] ?? null) {
            $query->where('user_id', $filters['user_id']);
        }
        
        if ($filters['status'] ?? null) {
            $query->where('status', $filters['status']);
        }
        
        if ($filters['pay_period_start'] ?? null && $filters['pay_period_end'] ?? null) {
            $query->byPeriod($filters['pay_period_start'], $filters['pay_period_end']);
        }
        
        $payrolls = $query->orderByDesc('pay_period_start')->paginate(20);
        
        // Get all users with roles (not just HRStaff)
        $staff = User::whereNotNull('role')
            ->where('role', '!=', 'Patient')
            ->with(['hrStaff', 'doctor'])
            ->orderBy('name')
            ->get();
        
        // Statistics
        $thisMonth = Carbon::now()->startOfMonth();
        $stats = [
            'pending_payrolls' => PayrollRecord::where('status', 'Pending')->count(),
            'approved_payrolls' => PayrollRecord::where('status', 'Approved')->count(),
            'paid_payrolls' => PayrollRecord::where('status', 'Paid')->count(),
            'this_month_total' => PayrollRecord::whereBetween('pay_period_start', [$thisMonth, Carbon::now()])
                ->where('status', 'Paid')->sum('net_salary'),
            'total_pending_amount' => PayrollRecord::where('status', 'Pending')->sum('net_salary'),
        ];
        
        return view('hr.payroll.index', compact('payrolls', 'staff', 'filters', 'stats'));
    }

    /**
     * Generate payroll for an employee
     */
    public function generatePayroll(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'pay_period_start' => 'required|date',
            'pay_period_end' => 'required|date|after_or_equal:pay_period_start',
            'base_salary' => 'required|numeric|min:0',
            'overtime_hours' => 'nullable|numeric|min:0',
            'overtime_rate' => 'nullable|numeric|min:0',
            'allowances' => 'nullable|numeric|min:0',
            'bonuses' => 'nullable|numeric|min:0',
            'incentives' => 'nullable|numeric|min:0',
            'tax_deduction' => 'nullable|numeric|min:0',
            'insurance_deduction' => 'nullable|numeric|min:0',
            'loan_deduction' => 'nullable|numeric|min:0',
            'other_deductions' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $hrStaff = HRStaff::where('user_id', $validated['user_id'])->first();
        
        if (!$hrStaff) {
            return back()->with('error', 'Employee record not found.');
        }

        DB::beginTransaction();
        try {
            // Check if payroll already exists for this period
            $existing = PayrollRecord::where('user_id', $validated['user_id'])
                ->where('pay_period_start', $validated['pay_period_start'])
                ->where('pay_period_end', $validated['pay_period_end'])
                ->first();
            
            if ($existing) {
                return back()->with('error', 'Payroll already exists for this period.');
            }
            
            // Get attendance and leaves for the period
            $attendance = EmployeeAttendance::where('user_id', $validated['user_id'])
                ->whereBetween('attendance_date', [$validated['pay_period_start'], $validated['pay_period_end']])
                ->get();
            
            $leaves = EmployeeLeave::where('user_id', $validated['user_id'])
                ->byDateRange($validated['pay_period_start'], $validated['pay_period_end'])
                ->where('status', 'Approved')
                ->get();
            
            // Calculate overtime pay
            $overtimePay = 0;
            if ($validated['overtime_hours'] ?? 0 > 0 && $validated['overtime_rate'] ?? 0 > 0) {
                $overtimePay = $validated['overtime_hours'] * $validated['overtime_rate'];
            }
            
            // Calculate leave deductions
            $leaveDeduction = 0;
            $totalLeaves = $leaves->sum('total_days');
            if ($totalLeaves > 0) {
                $daysInPeriod = Carbon::parse($validated['pay_period_start'])->diffInDays(Carbon::parse($validated['pay_period_end'])) + 1;
                $dailyRate = $validated['base_salary'] / 30; // Assuming 30 days per month
                $leaveDeduction = $totalLeaves * $dailyRate;
            }
            
            // Create payroll record
            $payroll = PayrollRecord::create([
                'user_id' => $validated['user_id'],
                'hr_staff_id' => $hrStaff->id,
                'pay_period_start' => $validated['pay_period_start'],
                'pay_period_end' => $validated['pay_period_end'],
                'days_worked' => $attendance->where('status', 'Present')->count(),
                'days_present' => $attendance->where('status', 'Present')->count(),
                'days_absent' => $attendance->where('status', 'Absent')->count(),
                'leaves_taken' => $totalLeaves,
                'base_salary' => $validated['base_salary'],
                'overtime_hours' => $validated['overtime_hours'] ?? 0,
                'overtime_pay' => $overtimePay,
                'allowances' => $validated['allowances'] ?? 0,
                'bonuses' => $validated['bonuses'] ?? 0,
                'incentives' => $validated['incentives'] ?? 0,
                'tax_deduction' => $validated['tax_deduction'] ?? 0,
                'insurance_deduction' => $validated['insurance_deduction'] ?? 0,
                'loan_deduction' => $validated['loan_deduction'] ?? 0,
                'leave_deduction' => $leaveDeduction,
                'other_deductions' => $validated['other_deductions'] ?? 0,
                'status' => 'Pending',
                'processed_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);
            
            DB::commit();
            
            return redirect()->route('hr.payroll')
                ->with('success', 'Payroll generated successfully. Payroll Number: ' . $payroll->payroll_number);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error generating payroll: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Approve payroll
     */
    public function approvePayroll(PayrollRecord $payroll)
    {
        $payroll->approve(Auth::id());
        
        return redirect()->route('hr.payroll')
            ->with('success', 'Payroll approved successfully.');
    }

    /**
     * Mark payroll as paid
     */
    public function markPayrollPaid(Request $request, PayrollRecord $payroll)
    {
        $validated = $request->validate([
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:Bank Transfer,Cash,Cheque,Online',
            'payment_reference' => 'nullable|string|max:255',
        ]);

        $payroll->markAsPaid(
            $validated['payment_date'],
            $validated['payment_method'],
            $validated['payment_reference'] ?? null
        );
        
        return redirect()->route('hr.payroll')
            ->with('success', 'Payroll marked as paid successfully.');
    }

    // ==================== PERFORMANCE MANAGEMENT ====================

    /**
     * Display performance reviews page
     */
    public function performance(Request $request)
    {
        $filters = $request->only(['user_id', 'status', 'review_period']);
        
        $query = EmployeePerformance::with(['user', 'hrStaff.department', 'reviewedBy']);
        
        if ($filters['user_id'] ?? null) {
            $query->where('user_id', $filters['user_id']);
        }
        
        if ($filters['status'] ?? null) {
            $query->where('status', $filters['status']);
        }
        
        if ($filters['review_period'] ?? null) {
            $query->where('review_period', $filters['review_period']);
        }
        
        $reviews = $query->orderByDesc('review_date')->paginate(20);
        
        // Get all users with roles (not just HRStaff)
        $staff = User::whereNotNull('role')
            ->where('role', '!=', 'Patient')
            ->with(['hrStaff', 'doctor'])
            ->orderBy('name')
            ->get();
        
        // Statistics
        $stats = [
            'total_reviews' => EmployeePerformance::count(),
            'completed_reviews' => EmployeePerformance::where('status', 'Completed')->count(),
            'under_review' => EmployeePerformance::where('status', 'Under Review')->count(),
            'average_rating' => EmployeePerformance::where('status', 'Completed')
                ->whereNotNull('overall_rating')
                ->avg('overall_rating'),
        ];
        
        return view('hr.performance.index', compact('reviews', 'staff', 'filters', 'stats'));
    }

    /**
     * Create or update performance review
     */
    public function savePerformanceReview(Request $request, EmployeePerformance $performance = null)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'review_period' => 'required|in:Monthly,Quarterly,Annual',
            'review_date' => 'required|date',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'quality_of_work' => 'nullable|integer|min:1|max:5',
            'productivity' => 'nullable|integer|min:1|max:5',
            'communication' => 'nullable|integer|min:1|max:5',
            'teamwork' => 'nullable|integer|min:1|max:5',
            'punctuality' => 'nullable|integer|min:1|max:5',
            'problem_solving' => 'nullable|integer|min:1|max:5',
            'initiative' => 'nullable|integer|min:1|max:5',
            'adaptability' => 'nullable|integer|min:1|max:5',
            'strengths' => 'nullable|string|max:1000',
            'areas_for_improvement' => 'nullable|string|max:1000',
            'goals' => 'nullable|string|max:1000',
            'comments' => 'nullable|string|max:1000',
            'status' => 'required|in:Draft,Under Review,Completed,Acknowledged',
        ]);

        $hrStaff = HRStaff::where('user_id', $validated['user_id'])->first();
        
        if (!$hrStaff) {
            return back()->with('error', 'Employee record not found.');
        }

        DB::beginTransaction();
        try {
            if ($performance) {
                // Update existing review
                $performance->update(array_merge($validated, [
                    'hr_staff_id' => $hrStaff->id,
                    'reviewed_by' => Auth::id(),
                ]));
                $message = 'Performance review updated successfully.';
            } else {
                // Create new review
                EmployeePerformance::create(array_merge($validated, [
                    'hr_staff_id' => $hrStaff->id,
                    'reviewed_by' => Auth::id(),
                ]));
                $message = 'Performance review created successfully.';
            }
            
            DB::commit();
            
            return redirect()->route('hr.performance')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error saving performance review: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show employee details
     */
    public function showEmployee(HRStaff $employee)
    {
        // Check authorization - HR_Manager and Admin can view
        if (!in_array(Auth::user()->role, ['HR_Manager', 'Admin', 'admin'])) {
            abort(403, 'This action is unauthorized.');
        }

        $employee->load(['user', 'department', 'createdBy', 'approvedBy', 'attendance', 'leaves', 'salaryRecords', 'performanceReviews']);

        return view('hr.employees.show', compact('employee'));
    }

    /**
     * Show form to edit employee
     */
    public function editEmployee(HRStaff $employee)
    {
        // Check authorization - HR_Manager and Admin can edit
        if (!in_array(Auth::user()->role, ['HR_Manager', 'Admin', 'admin'])) {
            abort(403, 'This action is unauthorized.');
        }

        return view('hr.employees.edit', compact('employee'));
    }

    /**
     * Update employee
     */
    public function updateEmployee(Request $request, HRStaff $employee)
    {
        // Check authorization - HR_Manager and Admin can update
        if (!in_array(Auth::user()->role, ['HR_Manager', 'Admin', 'admin'])) {
            abort(403, 'This action is unauthorized.');
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'role' => 'required|in:Doctor,Radiologist,Receptionist,Finance_Officer,Pharmacist,HR_Manager,Lab_Technician,Nurse,Accountant,Guard,Security,Watchman,transplant_hear_doctor,User,Videographer,Marketer,Anesthesia_Technician,Admin',
            'department_id' => 'nullable|exists:departments,id',
            'salary' => 'nullable|numeric|min:0',
            'volunteer_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:pending,approved,active,inactive,terminated,on_leave',
            'employment_type' => 'required|in:Salary,Volunteer',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
        ]);

        DB::beginTransaction();
        try {
            // Omit department_id when not submitted so hr_staff keeps its current department linkage
            $employeeFields = collect($validated)->except('department_id')->all();
            if ($request->filled('department_id')) {
                $employeeFields['department_id'] = $validated['department_id'];
            }

            $employee->update($employeeFields);

            // Also update user record if needed
            if ($employee->user) {
                $userUpdate = [];
                if (!empty($validated['full_name'])) {
                    $userUpdate['name'] = $validated['full_name'];
                }
                if (!empty($validated['email'])) {
                    $userUpdate['email'] = $validated['email'];
                }
                // Sync user status with HRStaff status
                if (isset($validated['status'])) {
                    // Map HRStaff status to User status
                    // HRStaff: pending, approved, active, inactive, terminated, on_leave
                    // User: active, inactive, pending
                    $statusMapping = [
                        'active' => 'active',
                        'approved' => 'active',
                        'inactive' => 'inactive',
                        'terminated' => 'inactive',
                        'on_leave' => 'active', // Keep user active even if on leave
                        'pending' => 'pending',
                    ];
                    $userUpdate['status'] = $statusMapping[$validated['status']] ?? 'active';
                }
                // Sync user role with HRStaff role
                if (isset($validated['role'])) {
                    $userUpdate['role'] = $validated['role'];
                }
                if (!empty($userUpdate)) {
                    $employee->user->update($userUpdate);
                }

                // Prefer submitted department when present; empty/null means keep HR row's linkage
                $doctorDeptRaw = ! empty($validated['department_id'])
                    ? (int) $validated['department_id']
                    : $employee->department_id;

                if (in_array($validated['role'], ['Doctor', 'Radiologist'], true)) {
                    $doctorDeptId = $this->resolveDoctorDepartmentForProfile($doctorDeptRaw);
                    // doctors.department_id is NOT NULL — backfill HR when there was none
                    if ($employee->department_id === null) {
                        $employee->department_id = $doctorDeptId;
                        $employee->save();
                    }

                    $full = $validated['full_name'] ?? $employee->full_name;
                    $doctor = Doctor::where('user_id', $employee->user_id)->first();
                    if (! $doctor) {
                        Doctor::create([
                            'user_id' => $employee->user_id,
                            'department_id' => $doctorDeptId,
                            'first_name' => explode(' ', $full)[0] ?? '',
                            'last_name' => implode(' ', array_slice(explode(' ', $full), 1)) ?: '',
                            'email' => $employee->user->email,
                        ]);
                    } else {
                        $doctor->update(['department_id' => $doctorDeptId]);
                    }
                } elseif ($validated['role'] === 'transplant_hear_doctor') {
                    $employee->user->refresh();
                    $transplantDeptId = $doctorDeptRaw
                        ? (int) $doctorDeptRaw
                        : app(DoctorProfileService::class)->resolveTransplantDepartmentId();

                    if ($employee->department_id === null) {
                        $employee->department_id = $transplantDeptId;
                        $employee->save();
                    }

                    app(DoctorProfileService::class)->ensureDoctorProfile($employee->user, [
                        'department_id' => $transplantDeptId,
                        'consultation_fee' => (float) ($employee->user->consultation_fee ?? 0),
                    ]);
                }
            }

            DB::commit();

            return redirect()->route('hr.reports.employee-list')
                ->with('success', 'Employee information updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error updating employee: ' . $e->getMessage(), [
                'employee_id' => $employee->id,
                'validated' => $validated,
                'exception' => $e
            ]);
            return back()->with('error', 'Error updating employee: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Delete employee
     */
    public function destroyEmployee(HRStaff $employee)
    {
        // Check authorization - Only Admin can delete
        if (!in_array(Auth::user()->role, ['Admin', 'admin'])) {
            abort(403, 'This action is unauthorized.');
        }

        DB::beginTransaction();
        try {
            $employeeName = $employee->full_name;
            $employee->delete();

            DB::commit();

            return redirect()->route('hr.reports.employee-list')
                ->with('success', 'Employee ' . $employeeName . ' has been deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error deleting employee: ' . $e->getMessage(), [
                'employee_id' => $employee->id,
                'exception' => $e
            ]);
            return back()->with('error', 'Error deleting employee: ' . $e->getMessage());
        }
    }

    /**
     * Show employee details by user (creates HR staff record if needed)
     */
    public function showEmployeeByUser(User $user)
    {
        // Check authorization first - HR_Manager and Admin can view
        if (!in_array(Auth::user()->role, ['HR_Manager', 'Admin'])) {
            abort(403, 'This action is unauthorized.');
        }

        $hrStaff = $user->hrStaff;
        
        // Create HR staff record if it doesn't exist
        if (!$hrStaff) {
            $hrStaff = $this->createHRStaffFromUser($user);
        }

        $hrStaff->load(['user', 'department', 'createdBy', 'approvedBy', 'attendance', 'leaves', 'salaryRecords', 'performanceReviews']);

        return view('hr.employees.show', ['employee' => $hrStaff]);
    }

    /**
     * Show form to edit employee by user (creates HR staff record if needed)
     */
    public function editEmployeeByUser(User $user)
    {
        // Check authorization first - HR_Manager and Admin can edit
        if (!in_array(Auth::user()->role, ['HR_Manager', 'Admin'])) {
            abort(403, 'This action is unauthorized.');
        }

        $hrStaff = $user->hrStaff;
        
        // Create HR staff record if it doesn't exist
        if (!$hrStaff) {
            $hrStaff = $this->createHRStaffFromUser($user);
        }

        return view('hr.employees.edit', ['employee' => $hrStaff]);
    }

    /**
     * Update employee by user
     */
    public function updateEmployeeByUser(Request $request, User $user)
    {
        $hrStaff = $user->hrStaff;
        
        // Create HR staff record if it doesn't exist
        if (!$hrStaff) {
            $hrStaff = $this->createHRStaffFromUser($user);
        }

        $this->authorize('update', $hrStaff);

        return $this->updateEmployee($request, $hrStaff);
    }

    /**
     * Delete employee by user
     */
    public function destroyEmployeeByUser(User $user)
    {
        $hrStaff = $user->hrStaff;
        
        if ($hrStaff) {
            return $this->destroyEmployee($hrStaff);
        } else {
            // If no HR staff record, just update user status
            DB::beginTransaction();
            try {
                $userName = $user->name;
                $user->update(['status' => 'inactive', 'role' => null]);
                
                DB::commit();
                
                return redirect()->route('hr.reports.employee-list')
                    ->with('success', 'User ' . $userName . ' has been deactivated successfully.');
            } catch (\Exception $e) {
                DB::rollBack();
                return back()->with('error', 'Error deactivating user: ' . $e->getMessage());
            }
        }
    }

    /**
     * Create HR staff record from user
     */
    private function createHRStaffFromUser(User $user)
    {
        // Check if HR staff already exists
        $existingHRStaff = HRStaff::where('user_id', $user->id)->first();
        if ($existingHRStaff) {
            return $existingHRStaff;
        }

        $doctor = $user->doctor;
        $departmentId = null;
        
        // Get department from doctor if exists
        if ($doctor && $doctor->department_id) {
            $departmentId = $doctor->department_id;
        }
        
        // Determine employment type (default to Salary)
        $employmentType = 'Salary';
        
        // Determine status - if user is active, set to active, otherwise pending
        $status = ($user->status === 'active') ? 'active' : 'pending';
        
        DB::beginTransaction();
        try {
            $hrStaff = HRStaff::create([
                'user_id' => $user->id,
                'full_name' => $user->name,
                'role' => $user->role,
                'department_id' => $departmentId,
                'salary' => 0,
                'employment_type' => $employmentType,
                'hire_date' => $user->created_at ?? now(),
                'status' => $status,
                'created_by' => Auth::id(),
            ]);

            DB::commit();
            
            return $hrStaff;
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error creating HR staff from user: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e
            ]);
            throw $e;
        }
    }

    /**
     * doctors.department_id is required (NOT NULL). Use a default department when HR has none.
     */
    private function resolveDoctorDepartmentForProfile(?int $preferred): int
    {
        if ($preferred !== null && $preferred > 0) {
            return $preferred;
        }

        return Department::firstOrCreate(
            ['name' => 'General'],
            ['description' => 'Default department for clinical staff without an assigned department.']
        )->id;
    }
}

