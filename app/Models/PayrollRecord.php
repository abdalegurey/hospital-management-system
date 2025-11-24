<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;

class PayrollRecord extends Model
{
    use HasFactory;

    protected $table = 'payroll_records';

    protected $fillable = [
        'payroll_number',
        'user_id',
        'hr_staff_id',
        'pay_period_start',
        'pay_period_end',
        'days_worked',
        'days_present',
        'days_absent',
        'leaves_taken',
        'base_salary',
        'overtime_hours',
        'overtime_pay',
        'allowances',
        'bonuses',
        'incentives',
        'tax_deduction',
        'insurance_deduction',
        'loan_deduction',
        'leave_deduction',
        'other_deductions',
        'gross_salary',
        'total_deductions',
        'net_salary',
        'status',
        'payment_date',
        'payment_method',
        'payment_reference',
        'processed_by',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected $casts = [
        'pay_period_start' => 'date',
        'pay_period_end' => 'date',
        'payment_date' => 'date',
        'approved_at' => 'datetime',
        'base_salary' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
        'overtime_pay' => 'decimal:2',
        'allowances' => 'decimal:2',
        'bonuses' => 'decimal:2',
        'incentives' => 'decimal:2',
        'tax_deduction' => 'decimal:2',
        'insurance_deduction' => 'decimal:2',
        'loan_deduction' => 'decimal:2',
        'leave_deduction' => 'decimal:2',
        'other_deductions' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'days_worked' => 'integer',
        'days_present' => 'integer',
        'days_absent' => 'integer',
        'leaves_taken' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($payroll) {
            if (empty($payroll->payroll_number)) {
                $year = $payroll->pay_period_start ? $payroll->pay_period_start->format('Y') : date('Y');
                $month = $payroll->pay_period_start ? $payroll->pay_period_start->format('m') : date('m');
                $payroll->payroll_number = 'PR-' . $year . $month . '-' . str_pad(
                    static::whereYear('pay_period_start', $year)
                        ->whereMonth('pay_period_start', $month)
                        ->count() + 1,
                    4,
                    '0',
                    STR_PAD_LEFT
                );
            }
        });

        static::saving(function ($payroll) {
            // Calculate gross salary
            $payroll->gross_salary = $payroll->base_salary 
                + $payroll->overtime_pay 
                + $payroll->allowances 
                + $payroll->bonuses 
                + $payroll->incentives;

            // Calculate total deductions
            $payroll->total_deductions = $payroll->tax_deduction 
                + $payroll->insurance_deduction 
                + $payroll->loan_deduction 
                + $payroll->leave_deduction 
                + $payroll->other_deductions;

            // Calculate net salary
            $payroll->net_salary = $payroll->gross_salary - $payroll->total_deductions;
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function hrStaff()
    {
        return $this->belongsTo(HRStaff::class);
    }

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'Pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'Approved');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'Paid');
    }

    public function scopeByPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('pay_period_start', [$startDate, $endDate]);
    }

    // Helper methods
    public function calculatePayroll($attendance, $leaves)
    {
        $this->days_present = $attendance->where('status', 'Present')->count();
        $this->days_absent = $attendance->where('status', 'Absent')->count();
        $this->leaves_taken = $leaves->where('status', 'Approved')->sum('total_days');
        $this->days_worked = $this->days_present;
        
        // Calculate leave deductions if applicable
        if ($this->leaves_taken > 0 && $this->hrStaff) {
            // Assuming 30 days annual leave
            $annualLeaveBalance = $this->hrStaff->annual_leave_balance ?? 30;
            if ($this->leaves_taken > $annualLeaveBalance) {
                $unpaidLeaves = $this->leaves_taken - $annualLeaveBalance;
                $dailyRate = $this->base_salary / 30; // Assuming 30 working days per month
                $this->leave_deduction = $unpaidLeaves * $dailyRate;
            }
        }
        
        $this->save();
    }

    public function approve($approvedBy)
    {
        $this->update([
            'status' => 'Approved',
            'approved_by' => $approvedBy,
            'approved_at' => now(),
        ]);
    }

    public function markAsPaid($paymentDate, $paymentMethod, $paymentReference = null)
    {
        $this->update([
            'status' => 'Paid',
            'payment_date' => $paymentDate,
            'payment_method' => $paymentMethod,
            'payment_reference' => $paymentReference,
        ]);
    }
}




