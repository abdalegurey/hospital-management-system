<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'lab_request_id',
        'lab_test_id',
        'result_value',
        'notes',
        'normal_range',
        'status',
        'technician_id',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    /**
     * Get the lab request
     */
    public function labRequest()
    {
        return $this->belongsTo(LabRequest::class);
    }

    /**
     * Get the test details
     */
    public function labTest()
    {
        return $this->belongsTo(LabTestManagement::class, 'lab_test_id');
    }

    /**
     * Get the technician
     */
    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}
