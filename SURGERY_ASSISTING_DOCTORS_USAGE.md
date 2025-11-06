# Surgery Assisting Doctors - Usage Guide

## Overview

The `surgery_assisting_doctors` pivot table allows you to track multiple assisting/helping doctors for each surgery. This is useful for surgeries that require multiple doctors, such as:
- Assistant surgeons
- Anesthesiologists
- Specialists
- Consulting doctors

## Database Structure

**Table:** `surgery_assisting_doctors`
- `id` - Primary key
- `surgery_id` - Foreign key to surgeries table
- `doctor_id` - Foreign key to doctors table
- `role` - Optional role description (e.g., "Assistant", "Anesthesiologist")
- `created_at` - Timestamp
- `updated_at` - Timestamp
- Unique constraint on `(surgery_id, doctor_id)` to prevent duplicates

## Model Relationships

### Surgery Model

```php
// Get all assisting doctors for a surgery
$surgery = Surgery::find(1);
$assistingDoctors = $surgery->assistingDoctors;

foreach ($assistingDoctors as $doctor) {
    echo "Doctor: " . $doctor->full_name;
    echo "Role: " . $doctor->pivot->role;
}
```

### Doctor Model

```php
// Get all surgeries where a doctor is assisting
$doctor = Doctor::find(1);
$assistingSurgeries = $doctor->assistingSurgeries;

foreach ($assistingSurgeries as $surgery) {
    echo "Surgery: " . $surgery->surgery_type;
    echo "Role: " . $surgery->pivot->role;
}
```

## Usage Examples

### 1. Attach Assisting Doctors to a Surgery

```php
use App\Models\Surgery;
use App\Models\Doctor;

$surgery = Surgery::find(1);

// Attach a single assisting doctor
$surgery->assistingDoctors()->attach(2, ['role' => 'Assistant Surgeon']);

// Attach multiple assisting doctors
$surgery->assistingDoctors()->attach([
    3 => ['role' => 'Anesthesiologist'],
    4 => ['role' => 'Consultant'],
    5 => ['role' => 'Assistant'],
]);

// Or using sync (removes existing and adds new ones)
$surgery->assistingDoctors()->sync([
    2 => ['role' => 'Assistant Surgeon'],
    3 => ['role' => 'Anesthesiologist'],
]);
```

### 2. Detach Assisting Doctors

```php
// Remove a specific doctor
$surgery->assistingDoctors()->detach(2);

// Remove all assisting doctors
$surgery->assistingDoctors()->detach();
```

### 3. Check if a Doctor is Assisting

```php
$surgery = Surgery::find(1);
$doctorId = 2;

if ($surgery->assistingDoctors()->where('doctor_id', $doctorId)->exists()) {
    echo "Doctor is assisting this surgery";
}
```

### 4. Get Surgery with All Relationships

```php
$surgery = Surgery::with(['patient', 'doctor', 'assistingDoctors', 'receptionist'])
    ->find(1);

// Primary doctor
echo "Primary Doctor: " . $surgery->doctor->full_name;

// Assisting doctors
echo "Assisting Doctors:";
foreach ($surgery->assistingDoctors as $assistingDoctor) {
    echo "- " . $assistingDoctor->full_name . " (" . $assistingDoctor->pivot->role . ")";
}
```

### 5. Create Surgery with Assisting Doctors

```php
use App\Models\Surgery;
use App\Services\SurgeryService;

$surgeryService = app(SurgeryService::class);

$surgeryData = [
    'patient_id' => 1,
    'doctor_id' => 2, // Primary surgeon
    'surgery_type' => 'Heart Bypass',
    'surgery_description' => 'Triple coronary artery bypass graft',
    'surgery_date' => '2025-11-20',
    'scheduled_time' => '10:00:00',
    'operation_room' => 'Room 3A',
    'surgery_cost' => 500000.00,
    'status' => 'scheduled',
];

// Create surgery
$surgery = $surgeryService->create($surgeryData);

// Add assisting doctors
$surgery->assistingDoctors()->attach([
    3 => ['role' => 'Assistant Surgeon'],
    4 => ['role' => 'Anesthesiologist'],
    5 => ['role' => 'Cardiologist Consultant'],
]);
```

### 6. Update Assisting Doctor Role

```php
$surgery = Surgery::find(1);
$doctorId = 3;

// Update pivot data (role)
$surgery->assistingDoctors()->updateExistingPivot($doctorId, [
    'role' => 'Senior Assistant Surgeon'
]);
```

### 7. Get All Surgeries with Assisting Doctors

```php
$surgeries = Surgery::with('assistingDoctors')->get();

foreach ($surgeries as $surgery) {
    echo "Surgery: " . $surgery->surgery_type;
    echo "Primary Doctor: " . $surgery->doctor->full_name;
    
    if ($surgery->assistingDoctors->count() > 0) {
        echo "Assisting Doctors:";
        foreach ($surgery->assistingDoctors as $doctor) {
            echo "  - " . $doctor->full_name . " (" . $doctor->pivot->role . ")";
        }
    } else {
        echo "No assisting doctors";
    }
}
```

### 8. Get Doctor's Schedule (Primary + Assisting Surgeries)

```php
use App\Models\Doctor;

$doctor = Doctor::find(1);

// Surgeries where doctor is primary surgeon
$primarySurgeries = $doctor->surgeries()->where('status', 'scheduled')->get();

// Surgeries where doctor is assisting
$assistingSurgeries = $doctor->assistingSurgeries()->where('status', 'scheduled')->get();

// All surgeries (combined)
$allSurgeries = $primarySurgeries->merge($assistingSurgeries)->sortBy('scheduled_date');
```

### 9. Count Assisting Doctors per Surgery

```php
$surgery = Surgery::find(1);
$assistingCount = $surgery->assistingDoctors()->count();

echo "Number of assisting doctors: " . $assistingCount;
```

### 10. Get Surgeries by Assisting Doctor

```php
$doctorId = 3;

$surgeries = Surgery::whereHas('assistingDoctors', function ($query) use ($doctorId) {
    $query->where('doctor_id', $doctorId);
})->get();

foreach ($surgeries as $surgery) {
    echo "Surgery: " . $surgery->surgery_type;
    $role = $surgery->assistingDoctors()->where('doctor_id', $doctorId)->first()->pivot->role;
    echo "Role: " . $role;
}
```

## Controller Example

```php
<?php

namespace App\Http\Controllers;

use App\Models\Surgery;
use Illuminate\Http\Request;

class SurgeryAssistingDoctorController extends Controller
{
    public function attach(Request $request, Surgery $surgery)
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'role' => 'nullable|string|max:255',
        ]);

        $surgery->assistingDoctors()->attach($request->doctor_id, [
            'role' => $request->role
        ]);

        return response()->json([
            'message' => 'Assisting doctor added successfully',
            'surgery' => $surgery->load('assistingDoctors')
        ]);
    }

    public function detach(Request $request, Surgery $surgery, $doctorId)
    {
        $surgery->assistingDoctors()->detach($doctorId);

        return response()->json([
            'message' => 'Assisting doctor removed successfully'
        ]);
    }

    public function sync(Request $request, Surgery $surgery)
    {
        $request->validate([
            'doctors' => 'required|array',
            'doctors.*.doctor_id' => 'required|exists:doctors,id',
            'doctors.*.role' => 'nullable|string|max:255',
        ]);

        $syncData = [];
        foreach ($request->doctors as $doctor) {
            $syncData[$doctor['doctor_id']] = ['role' => $doctor['role'] ?? null];
        }

        $surgery->assistingDoctors()->sync($syncData);

        return response()->json([
            'message' => 'Assisting doctors updated successfully',
            'surgery' => $surgery->load('assistingDoctors')
        ]);
    }
}
```

## Summary

- **Primary Doctor**: The main surgeon (stored in `doctor_id` field)
- **Assisting Doctors**: Additional doctors helping with the surgery (stored in pivot table)
- **Role**: Optional description of the assisting doctor's role
- **Unique Constraint**: Prevents duplicate doctor assignments for the same surgery

This structure allows flexibility in tracking complex surgeries that require multiple medical professionals.



