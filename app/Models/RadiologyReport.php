<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class RadiologyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'radiology_result_id',
        'report_number',
        'clinical_information',
        'technique',
        'findings',
        'impression',
        'recommendation',
        'report_type',
        'created_by',
        'approved_by',
        'approved_at',
        'pdf_path',
        'is_signed',
        'signed_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'signed_at' => 'datetime',
        'is_signed' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($report) {
            if (empty($report->report_number)) {
                $report->report_number = 'RPT-' . date('Y') . '-' . str_pad(
                    static::whereYear('created_at', date('Y'))->count() + 1,
                    6,
                    '0',
                    STR_PAD_LEFT
                );
            }
        });
    }

    // Relationships
    public function result()
    {
        return $this->belongsTo(RadiologyResult::class, 'radiology_result_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(Doctor::class, 'approved_by');
    }

    // Accessors
    public function getPdfUrlAttribute()
    {
        if ($this->pdf_path) {
            return Storage::disk('public')->url($this->pdf_path);
        }
        return null;
    }
}




