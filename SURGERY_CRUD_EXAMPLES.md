# Surgery Management - CRUD Operations Examples

This document provides comprehensive examples of CRUD operations for the Surgery Management system.

## Table Structure

The `surgeries` table includes:
- **Primary Key**: `id` (auto-increment) + `uuid` (unique identifier)
- **Foreign Keys**: `patient_id`, `doctor_id`, `receptionist_id`
- **Payment Fields**: `surgery_cost`, `discount`, `amount_paid`, `payment_status`
- **Status Fields**: `status`, `payment_status`
- **Date/Time Fields**: `surgery_date`, `scheduled_date`, `scheduled_time`

## Using the SurgeryService

### 1. Create a New Surgery

```php
use App\Services\SurgeryService;
use Illuminate\Http\Request;

$surgeryService = app(SurgeryService::class);

$surgeryData = [
    'patient_id' => 1,
    'doctor_id' => 2,
    'receptionist_id' => 3, // Optional, will use current user if not provided
    'surgery_type' => 'Appendectomy',
    'surgery_description' => 'Laparoscopic appendectomy for acute appendicitis',
    'surgery_date' => '2025-11-15',
    'scheduled_time' => '10:00:00',
    'operation_room' => 'Room 3A',
    'surgery_cost' => 50000.00,
    'discount' => 0.00,
    'estimated_duration' => 120, // minutes
    'status' => 'scheduled',
    'notes' => 'Patient has no known allergies',
];

try {
    $surgery = $surgeryService->create($surgeryData);
    // UUID is automatically generated
    echo "Surgery created with UUID: " . $surgery->uuid;
} catch (\Illuminate\Validation\ValidationException $e) {
    // Handle validation errors
    dd($e->errors());
}
```

### 2. Update Surgery Status

```php
use App\Models\Surgery;
use App\Services\SurgeryService;

$surgery = Surgery::find(1); // or Surgery::where('uuid', $uuid)->first();

$surgeryService = app(SurgeryService::class);

// Update status to "in_progress"
$surgery = $surgeryService->updateStatus($surgery, 'in_progress');

// Update status to "completed" (requires payment to be complete)
try {
    $surgery = $surgeryService->updateStatus($surgery, 'completed');
} catch (\InvalidArgumentException $e) {
    echo "Cannot complete: " . $e->getMessage();
}
```

### 3. Process Payment (Receptionist)

```php
use App\Models\Surgery;
use App\Services\SurgeryService;
use Illuminate\Support\Facades\Auth;

$surgery = Surgery::find(1);
$surgeryService = app(SurgeryService::class);

$paymentData = [
    'amount_paid' => 50000.00,
    'discount' => 5000.00, // Optional discount
    'payment_method' => 'cash', // cash, card, mobile, bank_transfer, insurance, other
    'payment_date' => now(),
];

try {
    $surgery = $surgeryService->processPayment($surgery, $paymentData);
    
    // Payment status is automatically updated
    // Notification is sent to doctor if payment is complete
    // Revenue is automatically updated
    
    echo "Payment processed. Status: " . $surgery->payment_status;
    echo "Final Amount: ₹" . $surgery->final_amount;
    echo "Remaining Balance: ₹" . $surgery->remaining_balance;
} catch (\Illuminate\Validation\ValidationException $e) {
    dd($e->errors());
} catch (\InvalidArgumentException $e) {
    echo "Error: " . $e->getMessage();
}
```

### 4. Update Surgery Details

```php
use App\Models\Surgery;
use App\Services\SurgeryService;

$surgery = Surgery::where('uuid', '550e8400-e29b-41d4-a716-446655440000')->first();
$surgeryService = app(SurgeryService::class);

$updateData = [
    'surgery_type' => 'Heart Bypass',
    'surgery_description' => 'Triple coronary artery bypass graft',
    'scheduled_time' => '14:30:00',
    'operation_room' => 'Room 5B',
    'notes' => 'Updated: Patient requires additional monitoring',
];

$surgery = $surgeryService->update($surgery, $updateData);
```

### 5. Fetch Surgeries by Patient

```php
use App\Services\SurgeryService;

$surgeryService = app(SurgeryService::class);
$patientId = 1;

$surgeries = $surgeryService->getByPatient($patientId);

foreach ($surgeries as $surgery) {
    echo "Surgery: " . $surgery->surgery_type;
    echo "Status: " . $surgery->status;
    echo "Payment Status: " . $surgery->payment_status;
    echo "Doctor: " . $surgery->doctor->first_name;
}
```

### 6. Fetch Surgeries by Doctor

```php
use App\Services\SurgeryService;

$surgeryService = app(SurgeryService::class);
$doctorId = 2;

$surgeries = $surgeryService->getByDoctor($doctorId);

foreach ($surgeries as $surgery) {
    echo "Patient: " . $surgery->patient->first_name;
    echo "Surgery: " . $surgery->surgery_type;
    echo "Scheduled: " . $surgery->scheduled_date->format('Y-m-d H:i');
}
```

### 7. Fetch Surgeries by Status

```php
use App\Services\SurgeryService;

$surgeryService = app(SurgeryService::class);

// Get all scheduled surgeries
$scheduledSurgeries = $surgeryService->getByStatus('scheduled');

// Get all completed surgeries
$completedSurgeries = $surgeryService->getByStatus('completed');

// Get all in-progress surgeries
$inProgressSurgeries = $surgeryService->getByStatus('in_progress');
```

### 8. Fetch Surgeries by Payment Status

```php
use App\Services\SurgeryService;

$surgeryService = app(SurgeryService::class);

// Get surgeries awaiting payment
$pendingPayments = $surgeryService->getByPaymentStatus('pending');

// Get fully paid surgeries
$paidSurgeries = $surgeryService->getByPaymentStatus('paid');

// Get partially paid surgeries
$partialPayments = $surgeryService->getByPaymentStatus('partially_paid');
```

### 9. Get Upcoming Surgeries

```php
use App\Services\SurgeryService;

$surgeryService = app(SurgeryService::class);

$upcomingSurgeries = $surgeryService->getUpcoming();

foreach ($upcomingSurgeries as $surgery) {
    echo "Upcoming: " . $surgery->surgery_type;
    echo "Date: " . $surgery->scheduled_date->format('Y-m-d H:i');
    echo "Room: " . $surgery->operation_room;
}
```

### 10. Delete Surgery

```php
use App\Models\Surgery;
use App\Services\SurgeryService;

$surgery = Surgery::find(1);
$surgeryService = app(SurgeryService::class);

try {
    $surgeryService->delete($surgery);
    echo "Surgery deleted successfully";
} catch (\InvalidArgumentException $e) {
    echo "Cannot delete: " . $e->getMessage();
    // Only cancelled or scheduled surgeries can be deleted
}
```

## Direct Model Usage (Alternative)

### Create Surgery Directly

```php
use App\Models\Surgery;

$surgery = Surgery::create([
    'patient_id' => 1,
    'doctor_id' => 2,
    'receptionist_id' => 3,
    'surgery_type' => 'Appendectomy',
    'surgery_description' => 'Laparoscopic appendectomy',
    'surgery_date' => '2025-11-15',
    'scheduled_time' => '10:00:00',
    'operation_room' => 'Room 3A',
    'surgery_cost' => 50000.00,
    'discount' => 0.00,
    'status' => 'scheduled',
    'payment_status' => 'pending',
]);

// UUID is automatically generated
echo $surgery->uuid;
```

### Update Surgery Directly

```php
use App\Models\Surgery;

$surgery = Surgery::find(1);

$surgery->update([
    'status' => 'in_progress',
    'notes' => 'Surgery started at 10:15 AM',
]);

// Payment status is automatically updated when amount_paid changes
$surgery->amount_paid = 50000.00;
$surgery->discount = 5000.00;
$surgery->save(); // Triggers automatic payment_status update
```

### Using Model Scopes

```php
use App\Models\Surgery;

// Get surgeries by status
$scheduled = Surgery::byStatus('scheduled')->get();

// Get surgeries by payment status
$pending = Surgery::byPaymentStatus('pending')->get();

// Get surgeries for a patient
$patientSurgeries = Surgery::forPatient(1)->get();

// Get surgeries for a doctor
$doctorSurgeries = Surgery::forDoctor(2)->get();

// Get surgeries scheduled on a specific date
$todaySurgeries = Surgery::scheduledOn('2025-11-15')->get();

// Get upcoming surgeries
$upcoming = Surgery::upcoming()->get();
```

### Using Model Helper Methods

```php
use App\Models\Surgery;

$surgery = Surgery::find(1);

// Check payment status
if ($surgery->isPaid()) {
    echo "Surgery is fully paid";
}

if ($surgery->isPartiallyPaid()) {
    echo "Surgery is partially paid. Balance: ₹" . $surgery->remaining_balance;
}

if ($surgery->isPaymentPending()) {
    echo "Payment is pending";
}

// Get calculated amounts
echo "Final Amount: ₹" . $surgery->final_amount;
echo "Remaining Balance: ₹" . $surgery->remaining_balance;
echo "Cost: ₹" . $surgery->cost;
```

## Using UUID for Route Binding

Since the model uses UUID for route binding, you can use UUIDs in routes:

```php
// routes/web.php
Route::get('/surgeries/{surgery}', function (Surgery $surgery) {
    // $surgery is automatically resolved by UUID
    return view('surgeries.show', compact('surgery'));
});
```

## Validation Rules

The `SurgeryService` includes built-in validation:

- `patient_id`: Required, must exist in patients table
- `doctor_id`: Required, must exist in doctors table
- `surgery_type`: Required, string, max 255 characters
- `surgery_cost`: Required, numeric, minimum 0
- `discount`: Optional, numeric, minimum 0, cannot exceed surgery_cost
- `amount_paid`: Required when updating payment, numeric, minimum 0, cannot exceed final_amount
- `status`: Must be one of: scheduled, in_progress, completed, cancelled
- `payment_status`: Must be one of: pending, paid, partially_paid

## Automatic Behaviors

1. **UUID Generation**: Automatically generated on creation
2. **Payment Status Update**: Automatically updated when `amount_paid` changes
3. **Payment Validation**: Ensures `amount_paid` cannot exceed `final_amount` (surgery_cost - discount)
4. **Revenue Update**: Automatically updates revenue table when payment is marked as paid
5. **Notifications**: Automatically sends notifications to doctors and receptionists based on payment status

## Example Controller Implementation

```php
<?php

namespace App\Http\Controllers;

use App\Models\Surgery;
use App\Services\SurgeryService;
use Illuminate\Http\Request;

class SurgeryController extends Controller
{
    protected $surgeryService;

    public function __construct(SurgeryService $surgeryService)
    {
        $this->surgeryService = $surgeryService;
    }

    public function store(Request $request)
    {
        $surgery = $this->surgeryService->create($request->all());
        return response()->json($surgery, 201);
    }

    public function update(Request $request, Surgery $surgery)
    {
        $surgery = $this->surgeryService->update($surgery, $request->all());
        return response()->json($surgery);
    }

    public function updateStatus(Request $request, Surgery $surgery)
    {
        $surgery = $this->surgeryService->updateStatus($surgery, $request->status);
        return response()->json($surgery);
    }

    public function processPayment(Request $request, Surgery $surgery)
    {
        $surgery = $this->surgeryService->processPayment($surgery, $request->all());
        return response()->json($surgery);
    }

    public function getByPatient($patientId)
    {
        $surgeries = $this->surgeryService->getByPatient($patientId);
        return response()->json($surgeries);
    }

    public function getByDoctor($doctorId)
    {
        $surgeries = $this->surgeryService->getByDoctor($doctorId);
        return response()->json($surgeries);
    }
}
```



