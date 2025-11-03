<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabTestRequestItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'lab_test_id',
        'lab_test_category_id',
        'test_price',
        'test_result',
        'result_status',
        'completed_at',
    ];

    protected $casts = [
        'test_price' => 'decimal:2',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the lab test request
     */
    public function labTest()
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }

    /**
     * Get the test category details
     */
    public function testCategory()
    {
        return $this->belongsTo(LabTestCategory::class, 'lab_test_category_id');
    }
}
