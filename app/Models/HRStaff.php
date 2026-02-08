<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class HRStaff extends Model
{
    use HasFactory;

    protected $table = 'hr_staff';
    
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'employee_id',
        'full_name',
        'phone',
        'email',
        'date_of_birth',
        'gender',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'role',
        'department_id',
        'salary',
        'hire_date',
        'termination_date',
        'termination_reason',
        'annual_leave_balance',
        'sick_leave_balance',
        'casual_leave_balance',
        'status',
        'employment_type',
        'volunteer_amount',
        'approved_by',
        'approved_at',
        'created_by',
    ];

    protected $casts = [
        'salary' => 'decimal:2',
        'volunteer_amount' => 'decimal:2',
        'hire_date' => 'date',
        'date_of_birth' => 'date',
        'termination_date' => 'date',
        'approved_at' => 'datetime',
        'annual_leave_balance' => 'integer',
        'sick_leave_balance' => 'integer',
        'casual_leave_balance' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->employee_id)) {
                $year = date('Y');
                $deptCode = $model->department ? substr(strtoupper($model->department->name), 0, 3) : 'EMP';
                
                // Find the next available employee_id by checking existing IDs
                $prefix = $deptCode . '-' . $year . '-';
                $existingIds = static::where('employee_id', 'like', $prefix . '%')
                    ->whereNotNull('employee_id')
                    ->pluck('employee_id')
                    ->map(function($id) use ($prefix) {
                        // Extract the number part
                        $numberPart = str_replace($prefix, '', $id);
                        return (int) $numberPart;
                    })
                    ->filter()
                    ->toArray();
                
                // Find the next available number
                $nextNumber = 1;
                if (!empty($existingIds)) {
                    $maxNumber = max($existingIds);
                    $nextNumber = $maxNumber + 1;
                }
                
                $model->employee_id = $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
            }
            // Set default employment_type if not provided
            if (empty($model->employment_type)) {
                $model->employment_type = 'Salary';
            }
            // Set default status to pending if not provided
            if (empty($model->status)) {
                $model->status = 'pending';
            }
            // Set default leave balances
            if (!isset($model->annual_leave_balance)) {
                $model->annual_leave_balance = 30; // 30 days annual leave
            }
            if (!isset($model->sick_leave_balance)) {
                $model->sick_leave_balance = 10; // 10 days sick leave
            }
            if (!isset($model->casual_leave_balance)) {
                $model->casual_leave_balance = 7; // 7 days casual leave
            }
            // Set created_by if not set
            if (empty($model->created_by) && auth()->check()) {
                $model->created_by = auth()->id();
            }
        });
    }

    // Relationships
    public function attendance()
    {
        return $this->hasMany(EmployeeAttendance::class, 'hr_staff_id');
    }

    public function leaves()
    {
        return $this->hasMany(EmployeeLeave::class);
    }

    public function payrollRecords()
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public function salaryRecords()
    {
        return $this->hasMany(SalaryRecord::class, 'employee_id');
    }

    public function performanceReviews()
    {
        return $this->hasMany(EmployeePerformance::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeActiveOrApproved($query)
    {
        return $query->whereIn('status', ['active', 'approved']);
    }

    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isApproved()
    {
        return in_array($this->status, ['approved', 'active']);
    }

    public function canLogAttendance()
    {
        return $this->status === 'active';
    }

    public function canReceiveSalary()
    {
        return $this->status === 'active';
    }

    public function approve($approvedByUserId)
    {
        $this->update([
            'status' => 'approved',
            'approved_by' => $approvedByUserId,
            'approved_at' => now(),
        ]);
        
        // After approval, activate the employee
        $this->update(['status' => 'active']);
        
        return $this;
    }

    public function getFormattedSalaryAttribute()
    {
        return '$' . number_format($this->salary, 2);
    }

    public function getFormattedVolunteerAmountAttribute()
    {
        return $this->volunteer_amount ? '$' . number_format($this->volunteer_amount, 2) : null;
    }
}
