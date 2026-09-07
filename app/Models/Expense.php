<?php

namespace App\Models;

use App\Traits\HasJournalEntryReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property-read ExpenseType|null $expenseType
 */
class Expense extends Model
{
    use HasFactory, HasJournalEntryReference;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'finance_id',
        'financial_account_id',
        'expense_type_id',
        'expense_category_id',
        'expense_number',
        'expense_type',
        'description',
        'amount',
        'tax_amount',
        'total_amount',
        'vendor_name',
        'invoice_number',
        'payment_method',
        'payment_reference',
        'expense_date',
        'receipt_file',
        'employee_id', // For salary expenses
        'salary_month', // Format: YYYY-MM
        'salary_decrease', // Deduction/punishment amount
        'salary_increase', // Bonus/allowance amount
        'professional_id', // For professional fees
        'approved_by',
        'approved_at',
        'rejected_at',
        'rejection_reason',
        'status',
        'created_by',
        'journal_entry_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'expense_date' => 'date',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->expense_number)) {
                $year = $model->expense_date ? date('Y', strtotime($model->expense_date)) : date('Y');
                $model->expense_number = 'EXP-' . $year . '-' . str_pad(
                    static::whereYear('expense_date', $year)->count() + 1,
                    6,
                    '0',
                    STR_PAD_LEFT
                );
            }
            // Calculate total_amount if not set
            if (!isset($model->total_amount) || $model->total_amount == 0) {
                $model->total_amount = ($model->amount ?? 0) + ($model->tax_amount ?? 0);
            }
        });

        static::saving(function ($model) {
            // Recalculate total_amount
            if (isset($model->amount) || isset($model->tax_amount)) {
                $model->total_amount = ($model->amount ?? 0) + ($model->tax_amount ?? 0);
            }
        });

        // Auto-create finance record when expense is created
        static::created(function ($expense) {
            if (!$expense->finance_id && class_exists('App\Models\Finance')) {
                try {
                    $finance = \App\Models\Finance::create([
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
                } catch (\Exception $e) {
                    // Silently fail if Finance model doesn't exist or table doesn't exist
                    \Log::warning('Could not create Finance record for expense: ' . $e->getMessage());
                }
            }
        });

        // Update finance status when expense status changes
        static::updated(function ($expense) {
            if ($expense->finance_id && $expense->isDirty('status') && class_exists('App\Models\Finance')) {
                try {
                    $finance = \App\Models\Finance::find($expense->finance_id);
                    if ($finance) {
                        $finance->update([
                            'status' => $expense->status === 'approved' ? 'approved' : ($expense->status === 'rejected' ? 'pending' : 'pending'),
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::warning('Could not update Finance record for expense: ' . $e->getMessage());
                }
            }
        });
    }

    // Relationships
    public function financialAccount()
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function expenseCategory()
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function expenseType()
    {
        return $this->belongsTo(ExpenseType::class, 'expense_type_id');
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

    // Employee relationship (for salary expenses)
    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    // Professional relationship (for professional fees)
    public function professional()
    {
        return $this->belongsTo(User::class, 'professional_id');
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
