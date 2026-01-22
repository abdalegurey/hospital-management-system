<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'user_id',
        'month',
        'year',
        'salary_amount',
        'volunteer_amount',
        'payment_status',
        'approval_status',
        'approved_by',
        'approved_at',
        'payment_date',
        'paid_by',
        'financial_account_id',
        'financial_transaction_id',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'month' => 'integer',
        'year' => 'integer',
        'salary_amount' => 'decimal:2',
        'volunteer_amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    // Relationships
    public function employee()
    {
        return $this->belongsTo(HRStaff::class, 'employee_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paidBy()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class);
    }

    public function financialTransaction()
    {
        return $this->belongsTo(FinancialTransaction::class);
    }

    // Scopes
    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeByMonth($query, $month, $year)
    {
        return $query->where('month', $month)->where('year', $year);
    }

    public function scopeByYear($query, $year)
    {
        return $query->where('year', $year);
    }

    // Helper methods
    public function getAmountAttribute()
    {
        return $this->salary_amount ?? $this->volunteer_amount ?? 0;
    }

    public function getMonthNameAttribute()
    {
        return date('F', mktime(0, 0, 0, $this->month, 1));
    }

    public function isPaid()
    {
        return $this->payment_status === 'paid';
    }

    public function canBeEdited()
    {
        return $this->payment_status === 'unpaid' && $this->approval_status === 'pending';
    }

    public function isApproved()
    {
        return $this->approval_status === 'approved';
    }

    public function isPending()
    {
        return $this->approval_status === 'pending';
    }

    public function approve(User $approvedBy)
    {
        $this->update([
            'approval_status' => 'approved',
            'approved_by' => $approvedBy->id,
            'approved_at' => now(),
        ]);
    }

    public function reject(User $rejectedBy)
    {
        $this->update([
            'approval_status' => 'rejected',
            'approved_by' => $rejectedBy->id,
            'approved_at' => now(),
        ]);
    }
}

