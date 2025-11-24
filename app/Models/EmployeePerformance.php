<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeePerformance extends Model
{
    use HasFactory;

    protected $table = 'employee_performance';

    protected $fillable = [
        'user_id',
        'hr_staff_id',
        'review_period',
        'review_date',
        'period_start',
        'period_end',
        'quality_of_work',
        'productivity',
        'communication',
        'teamwork',
        'punctuality',
        'problem_solving',
        'initiative',
        'adaptability',
        'overall_rating',
        'strengths',
        'areas_for_improvement',
        'goals',
        'comments',
        'reviewed_by',
        'status',
    ];

    protected $casts = [
        'review_date' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'quality_of_work' => 'integer',
        'productivity' => 'integer',
        'communication' => 'integer',
        'teamwork' => 'integer',
        'punctuality' => 'integer',
        'problem_solving' => 'integer',
        'initiative' => 'integer',
        'adaptability' => 'integer',
        'overall_rating' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($performance) {
            // Calculate overall rating as average of all ratings
            $ratings = [
                $performance->quality_of_work,
                $performance->productivity,
                $performance->communication,
                $performance->teamwork,
                $performance->punctuality,
                $performance->problem_solving,
                $performance->initiative,
                $performance->adaptability,
            ];

            $validRatings = array_filter($ratings, function($rating) {
                return $rating !== null && $rating > 0;
            });

            if (count($validRatings) > 0) {
                $performance->overall_rating = round(array_sum($validRatings) / count($validRatings), 2);
            }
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

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('status', 'Completed');
    }

    public function scopeByPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('review_date', [$startDate, $endDate]);
    }

    // Helper methods
    public function getRatingDescription($rating)
    {
        return match(true) {
            $rating >= 4.5 => 'Excellent',
            $rating >= 3.5 => 'Good',
            $rating >= 2.5 => 'Satisfactory',
            $rating >= 1.5 => 'Needs Improvement',
            default => 'Poor',
        };
    }

    public function getOverallRatingDescription()
    {
        return $this->getRatingDescription($this->overall_rating);
    }
}




