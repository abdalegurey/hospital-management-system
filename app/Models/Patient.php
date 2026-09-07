<?php

namespace App\Models;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Patient extends Model
{
    use HasFactory, Searchable, SoftDeletes;

    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'phone',
        'date_of_birth',
        'age',
        'gender',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'blood_group',
        'medical_history',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'age' => 'integer',
    ];

    protected $appends = [
        'calculated_age',
    ];

    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function getNameAttribute(): string
    {
        return trim($this->full_name);
    }

    public function getCalculatedAgeAttribute(): ?int
    {
        if (!is_null($this->age)) {
            return $this->age;
        }

        if ($this->date_of_birth) {
            return $this->date_of_birth->age;
        }

        return null;
    }

    public function setNameAttribute(string $value): void
    {
        $name = trim($value);

        if ($name === '') {
            return;
        }

        $parts = preg_split('/\s+/', $name, 2);

        $this->attributes['first_name'] = Str::title($parts[0]);
        $this->attributes['last_name'] = isset($parts[1]) ? Str::title($parts[1]) : '';
    }

    public function scopeFilterDateRange($query, ?string $startDate, ?string $endDate)
    {
        return $query
            ->when($startDate, fn($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn($q) => $q->whereDate('created_at', '<=', $endDate));
    }

    public function scopeKeyword($query, ?string $search)
    {
        return $query->when($search, function ($q) use ($search) {
            $q->where(function ($inner) use ($search) {
                $inner
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) like ?", ["%{$search}%"])
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        });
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

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class);
    }

    public function labRequests()
    {
        return $this->hasMany(LabRequest::class);
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    public function emergencyBillings()
    {
        return $this->hasMany(EmergencyBilling::class);
    }

    public function transplantAppointments()
    {
        return $this->hasMany(TransplantAppointment::class, 'patient_id');
    }

    public function transplantServiceRecords()
    {
        return $this->hasMany(TransplantServiceRecord::class, 'patient_id');
    }

    /**
     * Whether this patient has any linked clinical or billing service records.
     */
    public function hasServiceRecords(): bool
    {
        return in_array((int) $this->id, self::idsWithLinkedServices([$this->id]), true);
    }

    /**
     * Patient IDs (from the given set) that have at least one linked service record.
     * Uses a small fixed set of queries per page instead of per-row exists() checks.
     *
     * @param  iterable<int|string>  $patientIds
     * @return array<int, int>
     */
    public static function idsWithLinkedServices(iterable $patientIds): array
    {
        $ids = collect($patientIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $found = collect();
        $tables = [
            'appointments',
            'transplant_appointments',
            'prescriptions',
            'lab_requests',
            'lab_tests',
            'radiology_requests',
            'surgeries',
            'admissions',
            'emergency_billings',
            'transplant_service_records',
            'invoices',
        ];

        foreach ($tables as $table) {
            $found = $found->merge(
                \Illuminate\Support\Facades\DB::table($table)
                    ->whereIn('patient_id', $ids)
                    ->distinct()
                    ->pluck('patient_id')
            );
        }

        return $found->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * Total count of all service records linked to this patient.
     */
    public function serviceRecordsCount(): int
    {
        return $this->appointments()->count()
            + $this->transplantAppointments()->count()
            + $this->prescriptions()->count()
            + $this->labRequests()->count()
            + $this->labTests()->count()
            + $this->radiologyRequests()->count()
            + $this->surgeries()->count()
            + $this->admissions()->count()
            + $this->emergencyBillings()->count()
            + $this->transplantServiceRecords()->count()
            + $this->invoices()->count();
    }
}
