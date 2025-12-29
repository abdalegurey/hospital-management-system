# 🔔 Lab Technician Payment Notification System - Complete Implementation Guide

## 📋 Overview

This document provides a complete implementation guide for triggering notifications to Lab Technicians when lab test payments are collected and marked as "paid". The system ensures Lab Technicians are immediately notified so they can proceed to serve the patient.

---

## 🎯 Business Requirement

**When:** A lab test payment is collected and the payment status becomes "paid"  
**Who:** All users with the role `Lab_Technician`  
**Action:** Lab Technician must immediately receive a notification  
**Purpose:** Enable Lab Technicians to proceed with serving the patient

---

## 🏗️ Architecture Overview

The system uses **Laravel Events & Listeners** pattern for decoupled, maintainable code:

```
Payment Marked as Paid
    ↓
LabRequestPaid Event Dispatched
    ↓
NotifyLabTechnicianOfPaymentConfirmation Listener
    ↓
Notification Created in Database
    ↓
Lab Technician Sees Notification
```

---

## 📁 File Structure

```
app/
├── Events/
│   └── LabRequestPaid.php                    # Event fired when payment is confirmed
├── Listeners/
│   └── NotifyLabTechnicianOfPaymentConfirmation.php  # Creates notifications
├── Models/
│   └── Notification.php                      # Notification model with role filtering
├── Http/Controllers/
│   └── LabRequestController.php              # Dispatches event on payment
└── Providers/
    └── EventServiceProvider.php              # Registers event-listener mapping

resources/views/
└── lab_technician/
    └── dashboard.blade.php                    # Displays notifications
```

---

## 🔧 Implementation Details

### 1. Event: `LabRequestPaid`

**File:** `app/Events/LabRequestPaid.php`

```php
<?php

namespace App\Events;

use App\Models\LabRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LabRequestPaid
{
    use Dispatchable, SerializesModels;

    public $labRequest;

    public function __construct(LabRequest $labRequest)
    {
        $this->labRequest = $labRequest;
    }
}
```

**Purpose:** Carries the `LabRequest` model instance when payment is confirmed.

---

### 2. Listener: `NotifyLabTechnicianOfPaymentConfirmation`

**File:** `app/Listeners/NotifyLabTechnicianOfPaymentConfirmation.php`

**Key Features:**
- ✅ Finds all Lab Technicians (handles role name variations)
- ✅ Validates payment status is "Paid" or "completed"
- ✅ Prevents duplicate notifications
- ✅ Includes comprehensive notification data
- ✅ Sets priority as "urgent"

**Critical Code Sections:**

```php
public function handle(LabRequestPaid $event): void
{
    $labRequest = $event->labRequest;
    
    // Get all lab technicians (handles role variations)
    $labTechnicians = User::whereIn('role', [
        'Lab_Technician',    // Database enum value
        'Lab Technician', 
        'lab_technician', 
        'LabTechnician', 
        'lab technician'
    ])->get();
    
    // Only send notification when payment status is "Paid"
    if (!in_array($labRequest->payment_status, ['Paid', 'paid', 'Completed', 'completed'])) {
        return;
    }
    
    // Load relationships
    $labRequest->load(['patient', 'doctor', 'paymentReceiver']);
    
    // Create notification for each Lab Technician
    foreach ($labTechnicians as $technician) {
        // Prevent duplicates
        $existingNotification = Notification::where('user_id', $technician->id)
            ->where('type', Notification::TYPE_LAB_REQUEST_PAID)
            ->where('data->lab_request_id', $labRequest->id)
            ->first();
        
        if (!$existingNotification) {
            Notification::createNotification(
                userId: $technician->id,
                type: Notification::TYPE_LAB_REQUEST_PAID,
                title: '✅ Payment Completed - Lab Request Ready',
                message: "Payment completed for patient {$patientName}. Booking ID: #{$labRequest->id}. Amount Paid: ₹{$amountPaid}. Payment Method: {$paymentMethod}. Lab service can now proceed.",
                data: [
                    'booking_id' => $labRequest->id,
                    'lab_request_id' => $labRequest->id,
                    'patient_id' => $labRequest->patient_id,
                    'patient_name' => $patientName,
                    'doctor_id' => $labRequest->doctor_id,
                    'doctor_name' => $doctorName,
                    'test_names' => $testNames,
                    'amount_paid' => $labRequest->paid_amount ?? $labRequest->total_amount ?? 0,
                    'payment_method' => $paymentMethod,
                    'payment_status' => $labRequest->payment_status,
                    'paid_at' => optional($labRequest->paid_at)->format('Y-m-d H:i:s'),
                ],
                actionUrl: route('lab-requests.show', $labRequest->id),
                priority: 'urgent'
            );
        }
    }
}
```

---

### 3. Event Registration

**File:** `app/Providers/EventServiceProvider.php`

```php
protected $listen = [
    \App\Events\LabRequestPaid::class => [
        \App\Listeners\NotifyLabTechnicianOfPaymentConfirmation::class,
    ],
];
```

**Important:** After adding/modifying events, run:
```bash
php artisan event:clear
php artisan event:cache  # Optional, for production
```

---

### 4. Trigger Points: Where Payment is Marked as Paid

The `LabRequestPaid` event is dispatched in **three locations**:

#### A. `LabRequestController@processPayment()` (Line 373)

**When:** Receptionist processes payment with discount/partial payment support

```php
// Only trigger notification if fully paid
if ($paymentStatus === 'Paid') {
    event(new LabRequestPaid($labRequest));
}
```

#### B. `LabRequestController@markAsPaid()` (Line 405)

**When:** Receptionist quickly marks request as paid (no discount)

```php
$labRequest->update([
    'paid_amount' => $labRequest->total_amount,
    'payment_status' => 'Paid',
    'status' => LabRequest::STATUS_IN_PROGRESS,
    // ... other fields
]);

// Event listener will handle notification to Lab Technicians
event(new LabRequestPaid($labRequest));
```

#### C. `LabRequestController@store()` (Line 261)

**When:** Receptionist creates lab request and marks it as paid immediately

```php
if ($marksPaid) {
    // Event listener will handle notification to Lab Technicians
    event(new LabRequestPaid($labRequest));
}
```

---

### 5. Notification Model: Role-Based Filtering

**File:** `app/Models/Notification.php`

**Key Method:** `scopeForRole()`

```php
public function scopeForRole($query, $role)
{
    $normalizedRole = strtolower(trim($role));
    
    switch ($normalizedRole) {
        case 'lab technician':
        case 'lab_technician':
        case 'labtechnician':
            // Lab Technician ONLY sees paid lab requests
            return $query->where('type', self::TYPE_LAB_REQUEST_PAID);
        
        // ... other roles
    }
}
```

**Purpose:** Ensures Lab Technicians only see `lab_request_paid` notifications, filtering out surgery, prescription, and other notification types.

---

### 6. Notification Display: Lab Technician Dashboard

**File:** `resources/views/lab_technician/dashboard.blade.php`

**Key Features:**
- Displays up to 3 most recent unread notifications
- Groups by `lab_request_id` to prevent duplicates
- Shows patient name, booking ID, amount paid, payment method
- Provides "View Details" button linking to lab request

**Code Section:**

```php
@php
    // Get all lab_request_paid notifications for this user
    $allNotifications = \App\Models\Notification::where('user_id', Auth::id())
        ->where('type', 'lab_request_paid')
        ->where('is_read', false)
        ->orderBy('created_at', 'desc')
        ->get();
    
    // Group by lab_request_id to prevent duplicates
    $uniqueNotifications = $allNotifications->unique(function ($notification) {
        $data = is_array($notification->data) ? $notification->data : json_decode($notification->data, true);
        if (isset($data['lab_request_id'])) {
            return 'lab_request_paid_' . $data['lab_request_id'];
        }
        return $notification->id;
    });
    
    $unreadNotifications = $uniqueNotifications->take(3)->values();
@endphp

@if($unreadNotifications->count() > 0)
    <div class="bg-purple-50 border-l-4 border-purple-500 p-4 mb-6 rounded-lg shadow">
        <h3>New Payment Completed Notifications ({{ $unreadNotifications->count() }})</h3>
        @foreach($unreadNotifications as $notification)
            <!-- Display notification card -->
        @endforeach
    </div>
@endif
```

---

## 🚀 Usage Flow

### Step 1: Receptionist Collects Payment

```php
// In LabRequestController@processPayment or @markAsPaid
$labRequest->update([
    'payment_status' => 'Paid',
    'paid_amount' => $totalAmount,
    'status' => LabRequest::STATUS_IN_PROGRESS,
    'paid_at' => now(),
]);

// Dispatch event
event(new LabRequestPaid($labRequest));
```

### Step 2: Event is Handled

The `NotifyLabTechnicianOfPaymentConfirmation` listener automatically:
1. Finds all Lab Technicians
2. Validates payment status
3. Creates notifications in database

### Step 3: Lab Technician Sees Notification

- **Dashboard:** Purple alert box with notification details
- **Bell Icon:** Red badge with unread count
- **Notifications Page:** Full list of all notifications

---

## ✅ Testing Checklist

### Manual Testing

1. **Create Lab Request**
   ```bash
   # As Doctor, create a lab request
   # Verify: Receptionist receives notification
   ```

2. **Mark Payment as Paid**
   ```bash
   # As Receptionist, mark lab request as paid
   # Verify: LabRequestPaid event is dispatched
   ```

3. **Check Notification Creation**
   ```bash
   php artisan notifications:check-lab-tech
   # Should show unread notifications
   ```

4. **Verify Dashboard Display**
   ```bash
   # Login as Lab Technician
   # Check dashboard for notification section
   # Verify notification details are correct
   ```

### Automated Testing (Recommended)

```php
// tests/Feature/LabRequestPaymentNotificationTest.php

public function test_lab_technician_receives_notification_when_payment_confirmed()
{
    // Arrange
    $labTechnician = User::factory()->create(['role' => 'Lab_Technician']);
    $labRequest = LabRequest::factory()->create(['payment_status' => 'Unpaid']);
    
    // Act
    $labRequest->update(['payment_status' => 'Paid']);
    event(new LabRequestPaid($labRequest));
    
    // Assert
    $this->assertDatabaseHas('notifications', [
        'user_id' => $labTechnician->id,
        'type' => 'lab_request_paid',
        'is_read' => false,
    ]);
}
```

---

## 🔍 Troubleshooting

### Issue: Notifications Not Appearing

**Check:**
1. Event is being dispatched:
   ```php
   \Log::info('LabRequestPaid event dispatched', ['lab_request_id' => $labRequest->id]);
   event(new LabRequestPaid($labRequest));
   ```

2. Listener is registered:
   ```bash
   php artisan event:list
   # Should show LabRequestPaid => NotifyLabTechnicianOfPaymentConfirmation
   ```

3. Payment status is correct:
   ```php
   // Must be 'Paid', 'paid', 'Completed', or 'completed'
   $labRequest->payment_status === 'Paid'
   ```

4. Lab Technician role matches:
   ```php
   // Check user role in database
   User::where('id', $techId)->value('role');
   // Should be: 'Lab_Technician', 'Lab Technician', etc.
   ```

### Issue: Duplicate Notifications

**Solution:** The listener already prevents duplicates by checking:
```php
$existingNotification = Notification::where('user_id', $technician->id)
    ->where('type', Notification::TYPE_LAB_REQUEST_PAID)
    ->where('data->lab_request_id', $labRequest->id)
    ->first();
```

### Issue: Notifications Not Visible on Dashboard

**Check:**
1. Notifications are unread:
   ```php
   Notification::where('user_id', Auth::id())
       ->where('type', 'lab_request_paid')
       ->where('is_read', false)
       ->count();
   ```

2. Data field is accessible:
   ```php
   $data = is_array($notification->data) ? $notification->data : json_decode($notification->data, true);
   ```

---

## 📊 Notification Data Structure

```json
{
  "booking_id": 7,
  "lab_request_id": 7,
  "patient_id": 12,
  "patient_name": "Khadijo Maxamed",
  "doctor_id": 5,
  "doctor_name": "Dr. John Smith",
  "test_names": "blood, CBC",
  "amount_paid": 1500.00,
  "paid_amount": 1500.00,
  "payment_method": "Cash",
  "payment_status": "Paid",
  "paid_at": "2025-11-25 15:22:20"
}
```

---

## 🎨 UI Display Locations

1. **Dashboard Alert Section**
   - Location: Top of Lab Technician dashboard
   - Style: Purple background with green border
   - Shows: Up to 3 most recent notifications

2. **Navigation Bell Icon**
   - Location: Top-right navigation bar
   - Badge: Red circle with unread count
   - Dropdown: Last 5 notifications

3. **Full Notifications Page**
   - Route: `/notifications`
   - Shows: All notifications (read and unread)
   - Features: Mark as read, delete, filter

---

## 🔐 Security & Authorization

- ✅ Only Lab Technicians receive `lab_request_paid` notifications
- ✅ Role-based filtering prevents unauthorized access
- ✅ Notifications are user-specific (user_id check)
- ✅ Payment status validation prevents false notifications

---

## 📝 Maintenance Commands

### Check Lab Technician Notifications
```bash
php artisan notifications:check-lab-tech [user_id]
```

### Check Specific Lab Request Notification
```bash
php artisan notifications:check-lab-request {lab_request_id}
```

### Create Notifications for Existing Paid Requests
```bash
php artisan notifications:create-lab-request-paid
```

### Clear Event Cache
```bash
php artisan event:clear
```

---

## ✨ Best Practices

1. **Always validate payment status** before creating notification
2. **Prevent duplicates** by checking existing notifications
3. **Load relationships** before accessing related data
4. **Handle role variations** (Lab_Technician, Lab Technician, etc.)
5. **Use events** for decoupled, maintainable code
6. **Log important actions** for debugging
7. **Test thoroughly** before deploying to production

---

## 🎯 Summary

This implementation ensures that:

✅ **Lab Technicians are immediately notified** when lab test payments are collected  
✅ **Notifications are role-restricted** (only Lab Technicians see them)  
✅ **System is decoupled** using Laravel Events & Listeners  
✅ **Duplicates are prevented** through database checks  
✅ **Notifications are comprehensive** with all necessary patient and payment details  
✅ **UI is user-friendly** with clear display locations and actionable buttons  

**The system is production-ready and follows Laravel best practices!** 🚀






































