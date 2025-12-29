# 🔔 Lab Payment Notification Flow - Complete Guide

## 📋 Overview

When a **Receptionist collects payment** for a lab test and marks it as "Paid", **Lab Technicians** must immediately receive a notification.

---

## 🔄 Complete Flow

### Step 1: Receptionist Collects Payment

**Two Methods:**

#### Method A: `markAsPaid()` - Quick Mark as Paid
**Route:** `POST /lab-requests/{labRequest}/mark-as-paid`  
**Controller:** `LabRequestController@markAsPaid` (Line 387)

```php
$labRequest->update([
    'paid_amount' => $labRequest->total_amount,
    'payment_status' => 'Paid',
    'status' => LabRequest::STATUS_IN_PROGRESS,
    'result_status' => 'Processing',
    'paid_at' => now(),
    'payment_date' => now(),
]);

$labRequest->refresh(); // ✅ IMPORTANT: Refresh model
event(new LabRequestPaid($labRequest)); // ✅ Dispatch event
```

#### Method B: `processPayment()` - Process Payment with Discount
**Route:** `POST /lab-requests/{labRequest}/process-payment`  
**Controller:** `LabRequestController@processPayment` (Line 308)

```php
// Calculate payment status
if ($newPaidAmount >= $amountAfterDiscount - 0.01) {
    $paymentStatus = 'Paid';
    // ... update data
}

$labRequest->update($updateData);

if ($paymentStatus === 'Paid') {
    $labRequest->refresh(); // ✅ IMPORTANT: Refresh model
    event(new LabRequestPaid($labRequest)); // ✅ Dispatch event
}
```

---

### Step 2: Event is Dispatched

**Event:** `LabRequestPaid`  
**File:** `app/Events/LabRequestPaid.php`

```php
class LabRequestPaid
{
    public $labRequest;
    
    public function __construct(LabRequest $labRequest)
    {
        $this->labRequest = $labRequest;
    }
}
```

---

### Step 3: Listener Handles Event

**Listener:** `NotifyLabTechnicianOfPaymentConfirmation`  
**File:** `app/Listeners/NotifyLabTechnicianOfPaymentConfirmation.php`  
**Registered in:** `app/Providers/EventServiceProvider.php` (Line 24-26)

**Process:**

1. **Refresh Model** - Ensure latest payment_status
   ```php
   $labRequest->refresh();
   ```

2. **Validate Payment Status** - Only proceed if "Paid"
   ```php
   if (!in_array($labRequest->payment_status, ['Paid', 'paid', 'Completed', 'completed'])) {
       return; // Exit if not paid
   }
   ```

3. **Find All Lab Technicians** - Handle role variations
   ```php
   $labTechnicians = User::whereIn('role', [
       'Lab_Technician',    // Database enum
       'Lab Technician', 
       'lab_technician', 
       'LabTechnician', 
       'lab technician'
   ])->get();
   ```

4. **Load Relationships** - Patient, doctor, payment receiver
   ```php
   $labRequest->load(['patient', 'doctor', 'paymentReceiver']);
   ```

5. **Create Notification for Each Lab Technician**
   ```php
   foreach ($labTechnicians as $technician) {
       // Check for duplicates
       $existingNotification = Notification::where('user_id', $technician->id)
           ->where('type', Notification::TYPE_LAB_REQUEST_PAID)
           ->where('data->lab_request_id', $labRequest->id)
           ->first();
       
       if (!$existingNotification) {
           Notification::createNotification(
               userId: $technician->id,
               type: Notification::TYPE_LAB_REQUEST_PAID,
               title: '✅ Payment Completed - Lab Request Ready',
               message: "Payment completed for patient {$patientName}. Booking ID: #{$labRequest->id}...",
               data: [...],
               actionUrl: route('lab-requests.show', $labRequest->id),
               priority: 'urgent'
           );
       }
   }
   ```

---

### Step 4: Notification is Created

**Notification Details:**
- **Type:** `lab_request_paid`
- **Title:** "✅ Payment Completed - Lab Request Ready"
- **Message:** Includes patient name, booking ID, amount paid, payment method
- **Priority:** `urgent`
- **Data:** Complete payment and patient information
- **Action URL:** Direct link to lab request details

---

### Step 5: Lab Technician Sees Notification

**Display Locations:**

1. **Dashboard** - Purple alert box at top
2. **Bell Icon** - Red badge with unread count
3. **Notifications Page** - Full list at `/notifications`

---

## ✅ Key Fixes Applied

### 1. Model Refresh After Update
```php
$labRequest->update([...]);
$labRequest->refresh(); // ✅ Added - ensures payment_status is current
event(new LabRequestPaid($labRequest));
```

### 2. Listener Validation
```php
$labRequest->refresh(); // ✅ Added - ensure latest status
if (!in_array($labRequest->payment_status, ['Paid', 'paid', ...])) {
    return; // Exit early if not paid
}
```

### 3. Logging for Debugging
```php
\Log::info('LabRequestPaid event dispatched', [...]);
\Log::info('Notification created for Lab Technician', [...]);
```

### 4. Error Handling
- Checks if Lab Technicians exist
- Validates payment status before creating notifications
- Prevents duplicate notifications
- Logs errors for debugging

---

## 🧪 Testing

### Test Command
```bash
php artisan test:lab-payment-notification {lab_request_id}
```

### Manual Test Steps

1. **Login as Receptionist**
2. **Find an unpaid lab request**
3. **Mark as paid** (using either method)
4. **Check logs** - Should see "LabRequestPaid event dispatched"
5. **Login as Lab Technician**
6. **Check dashboard** - Should see notification
7. **Check bell icon** - Should show unread count

---

## 🔍 Troubleshooting

### Issue: Notification Not Created

**Check:**
1. Event is dispatched:
   ```php
   \Log::info('LabRequestPaid event dispatched', [...]);
   ```

2. Payment status is correct:
   ```php
   $labRequest->payment_status === 'Paid'
   ```

3. Lab Technicians exist:
   ```php
   User::whereIn('role', ['Lab_Technician', ...])->count()
   ```

4. Listener is registered:
   ```bash
   php artisan event:list
   ```

### Issue: Notification Created But Not Visible

**Check:**
1. Notification is unread:
   ```php
   $notification->is_read === false
   ```

2. User ID matches:
   ```php
   $notification->user_id === Auth::id()
   ```

3. Type is correct:
   ```php
   $notification->type === 'lab_request_paid'
   ```

---

## 📝 Summary

✅ **Event is dispatched** when payment is marked as "Paid"  
✅ **Listener validates** payment status before creating notifications  
✅ **Notifications are created** for all Lab Technicians  
✅ **Notifications are displayed** on dashboard, bell icon, and notifications page  
✅ **Logging added** for debugging and monitoring  
✅ **Error handling** prevents failures  

**The system is now fully functional!** 🚀






































