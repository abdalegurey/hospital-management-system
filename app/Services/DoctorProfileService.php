<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Doctor;
use App\Models\User;

class DoctorProfileService
{
    /**
     * Ensure there is a Doctor profile row for the given user.
     *
     * This is used to let transplant hair doctors reuse the existing
     * "normal doctor services" infrastructure (prescriptions/lab/radiology),
     * which relies on doctor_id (doctors table).
     */
    public function ensureDoctorProfile(User $user, array $overrides = []): Doctor
    {
        $doctor = $user->doctor;
        if ($doctor) {
            $updates = [];

            if (! empty($overrides['department_id'])) {
                $updates['department_id'] = (int) $overrides['department_id'];
            } elseif (empty($doctor->department_id)) {
                $updates['department_id'] = $this->resolveTransplantDepartmentId();
            }

            if (array_key_exists('consultation_fee', $overrides)) {
                $updates['consultation_fee'] = (float) $overrides['consultation_fee'];
            } elseif (array_key_exists('consultation_fee', $user->getAttributes())) {
                $userFee = (float) ($user->consultation_fee ?? 0);
                if ((float) ($doctor->consultation_fee ?? 0) !== $userFee) {
                    $updates['consultation_fee'] = $userFee;
                }
            }

            foreach (['first_name', 'last_name', 'email', 'phone', 'specialization'] as $field) {
                if (array_key_exists($field, $overrides) && filled($overrides[$field])) {
                    $updates[$field] = $overrides[$field];
                }
            }

            if ($updates !== []) {
                $doctor->update($updates);
            }

            return $doctor->fresh();
        }

        [$firstName, $lastName] = $this->splitName($user->name);

        return Doctor::create(array_merge([
            'user_id' => $user->id,
            'department_id' => $overrides['department_id'] ?? $this->resolveTransplantDepartmentId(),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $user->email,
            'phone' => null,
            'specialization' => 'Transplant Hair',
            'qualification' => null,
            'license_number' => null,
            'bio' => null,
            'is_available' => true,
            'consultation_fee' => (float) ($overrides['consultation_fee'] ?? $user->consultation_fee ?? 0),
        ], $overrides));
    }

    /**
     * Ensure every transplant hair doctor has a doctors-table profile in the transplant department.
     */
    public function syncTransplantDoctorProfiles(): void
    {
        User::query()
            ->where('role', 'transplant_hear_doctor')
            ->orderBy('id')
            ->each(function (User $user) {
                $staff = \App\Models\HRStaff::query()->where('user_id', $user->id)->first();
                $departmentId = $staff?->department_id ?: $this->resolveTransplantDepartmentId();

                $this->ensureDoctorProfile($user, [
                    'department_id' => (int) $departmentId,
                    'consultation_fee' => (float) ($user->consultation_fee ?? 0),
                ]);
            });
    }

    public function resolveTransplantDepartmentId(): int
    {
        $dept = Department::query()
            ->where(function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%transplant%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%transplan%']);
            })
            ->orderBy('id')
            ->first();

        if ($dept) {
            return (int) $dept->id;
        }

        return $this->resolveDepartmentId();
    }

    /**
     * Resolve a safe default department_id.
     *
     * Some deployments enforce doctors.department_id as NOT NULL.
     * Prefer a dedicated transplant department if present; otherwise fall back to General.
     */
    private function resolveDepartmentId(): int
    {
        $dept = Department::where('name', 'Transplant Hair')->first();
        if ($dept) {
            return (int) $dept->id;
        }

        $dept = Department::query()
            ->where(function ($query) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%transplant%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%transplan%']);
            })
            ->orderBy('id')
            ->first();
        if ($dept) {
            return (int) $dept->id;
        }

        $dept = Department::where('name', 'General')->first();
        if ($dept) {
            return (int) $dept->id;
        }

        $dept = Department::orderBy('id')->first();
        if ($dept) {
            return (int) $dept->id;
        }

        // Last resort: create General (matches migration convention)
        $dept = Department::create([
            'name' => 'General',
            'description' => 'Default department for doctors without assigned department',
            'created_by' => null,
        ]);

        return (int) $dept->id;
    }

    private function splitName(?string $name): array
    {
        $name = trim((string) $name);
        if ($name === '') {
            return ['Doctor', ''];
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $first = $parts[0] ?? 'Doctor';
        $last = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

        return [$first, $last];
    }
}


