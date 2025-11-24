<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AccountingReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_number',
        'report_type',
        'period_start',
        'period_end',
        'total_revenue',
        'total_expenses',
        'net_profit',
        'total_invoices',
        'paid_invoices',
        'unpaid_invoices',
        'partial_invoices',
        'outstanding_balance',
        'breakdown',
        'categories',
        'pdf_path',
        'generated_by',
        'generated_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'total_revenue' => 'decimal:2',
        'total_expenses' => 'decimal:2',
        'net_profit' => 'decimal:2',
        'outstanding_balance' => 'decimal:2',
        'breakdown' => 'array',
        'categories' => 'array',
        'generated_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($report) {
            if (empty($report->report_number)) {
                $report->report_number = 'RPT-' . date('Y') . '-' . str_pad(
                    static::whereYear('generated_at', date('Y'))->count() + 1,
                    6,
                    '0',
                    STR_PAD_LEFT
                );
            }
        });
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}




