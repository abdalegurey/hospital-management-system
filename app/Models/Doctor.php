<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'specialization',
        'qualification',
        'license_number',
        'bio',
        'is_available',
        'consultation_fee',
    ];

    protected $casts = [
        'consultation_fee' => 'decimal:2',
    ];

    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }

    public function labTests()
    {
        return $this->hasMany(LabTest::class);
    }

    public function surgeries()
    {
        return $this->hasMany(Surgery::class);
    }

    /**
     * Surgeries where this doctor is assisting/helping
     */
    public function assistingSurgeries()
    {
        return $this->belongsToMany(Surgery::class, 'surgery_assisting_doctors', 'doctor_id', 'surgery_id')
            ->withPivot('role')
            ->withTimestamps();
    }
}
