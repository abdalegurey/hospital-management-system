<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Expense extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'finance_id',
        'expense_type',
        'description',
        'amount',
        'expense_date',
        'approved_by',
        'status',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });

        // Auto-create finance record when expense is created
        static::created(function ($expense) {
            if (!$expense->finance_id) {
                $finance = Finance::create([
                    'transaction_type' => 'expense',
                    'reference_id' => $expense->id,
                    'reference_type' => Expense::class,
                    'description' => $expense->description,
                    'amount' => $expense->amount,
                    'transaction_date' => $expense->expense_date,
                    'handled_by' => $expense->created_by,
                    'status' => $expense->status === 'approved' ? 'approved' : 'pending',
                ]);
                $expense->update(['finance_id' => $finance->id]);
            }
        });

        // Update finance status when expense status changes
        static::updated(function ($expense) {
            if ($expense->finance_id && $expense->isDirty('status')) {
                $finance = Finance::find($expense->finance_id);
                if ($finance) {
                    $finance->update([
                        'status' => $expense->status === 'approved' ? 'approved' : ($expense->status === 'rejected' ? 'pending' : 'pending'),
                    ]);
                }
            }
        });
    }

    // Relationships
    public function finance()
    {
        return $this->belongsTo(Finance::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('expense_type', $type);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('expense_date', [$startDate, $endDate]);
    }

    // Helper methods
    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isApproved()
    {
        return $this->status === 'approved';
    }

    public function getFormattedAmountAttribute()
    {
        return '$' . number_format($this->amount, 2);
    }

    public function getExpenseTypeLabelAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->expense_type));
    }
}
