<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class EmployeeAttendance extends Model
{
    use HasFactory;

    protected $table = 'employee_attendance';

    protected $fillable = [
        'user_id',
        'hr_staff_id',
        'attendance_date',
        'check_in',
        'check_out',
        'hours_worked',
        'status',
        'notes',
        'check_in_location',
        'check_out_location',
        'marked_by',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'hours_worked' => 'decimal:2',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function hrStaff()
    {
        return $this->belongsTo(HRStaff::class, 'hr_staff_id');
    }

    public function markedBy()
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    // Scopes
    public function scopePresent($query)
    {
        return $query->where('status', 'Present');
    }

    public function scopeAbsent($query)
    {
        return $query->where('status', 'Absent');
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('attendance_date', [$startDate, $endDate]);
    }

    public function scopeByMonth($query, $year, $month)
    {
        return $query->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month);
    }

    // Helper methods
    public function calculateHoursWorked()
    {
        if ($this->check_in && $this->check_out) {
            $checkIn = Carbon::parse($this->check_in);
            $checkOut = Carbon::parse($this->check_out);
            $this->hours_worked = $checkIn->diffInHours($checkOut, true);
            $this->save();
        }
        return $this->hours_worked;
    }

    public function isLate($expectedTime = '09:00:00')
    {
        if (!$this->check_in) {
            return false;
        }
        
        $checkInTime = Carbon::parse($this->check_in)->format('H:i:s');
        return $checkInTime > $expectedTime;
    }

    public function isOnTime($expectedTime = '09:00:00')
    {
        if (!$this->check_in) {
            return false;
        }
        
        $checkInTime = Carbon::parse($this->check_in)->format('H:i:s');
        return $checkInTime <= $expectedTime;
    }
}




