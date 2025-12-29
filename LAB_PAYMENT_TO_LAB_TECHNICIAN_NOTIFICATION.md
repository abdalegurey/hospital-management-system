# 🔔 Lab Request Payment Notification to Lab Technician - Complete Flow

## 📋 Overview

When a **Receptionist processes payment** for a lab request and marks it as "Paid", **Lab Technicians** immediately receive a notification that **"Payment is paid successfully for lab request"**.

---

## 🔄 Complete Flow

### Step 1: Receptionist Fills Payment Form

**Location:** Lab Request Payment Form  
**Route:** `GET /lab-requests/{labRequest}/payment`  
**Controller:** `LabRequestController@showPaymentForm`

### Step 2: Receptionist Submits Payment

**Two Methods:**

#### Method A: `processPayment()` - Process Payment with Discount/Partial Payment
**Route:** `POST /lab-requests/{labRequest}/process-payment`  
**Controller:** `LabRequestController@processPayment` (Line 308)

**Form Fields:**
- `discount` (optional)
- `paid_amount` (required)
- `payment_method` (required)
- `payment_notes` (optional)

**Process:**
```php
// Calculate payment status
if ($newPaidAmount >= $amountAfterDiscount - 0.01) {
    $paymentStatus = 'Paid'; // Fully paid
} elseif ($newPaidAmount > 0) {
    $paymentStatus = 'Partial'; // Partially paid
}

// Update lab request
$labRequest->update([
    'payment_status' => $paymentStatus,
    'paid_amount' => $newPaidAmount,
    // ... other fields
]);

// Only trigger notification if fully paid
if ($paymentStatus === 'Paid') {
    $labRequest->refresh(); // ✅ IMPORTANT: Refresh model
    event(new LabRequestPaid($labRequest)); // ✅ Dispatch event
}
```

#### Method B: `markAsPaid()` - Quick Mark as Paid
**Route:** `POST /lab-requests/{labRequest}/mark-as-paid`  
**Controller:** `LabRequestController@markAsPaid` (Line 398)

```php
$labRequest->update([
    'payment_status' => 'Paid',
    'paid_amount' => $labRequest->total_amount,
    // ... other fields
]);

$labRequest->refresh(); // ✅ IMPORTANT: Refresh model
event(new LabRequestPaid($labRequest)); // ✅ Dispatch event
```

---

### Step 3: Event is Dispatched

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

### Step 4: Listener Creates Notification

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

3. **Find All Lab Technicians**
   ```php
   $labTechnicians = User::whereIn('role', [
       'Lab_Technician',
       'Lab Technician',
       'lab_technician',
       'LabTechnician',
       'lab technician'
   ])->get();
   ```

4. **Create Notification for Each Lab Technician**
   ```php
   Notification::createNotification(
       userId: $technician->id,
       type: Notification::TYPE_LAB_REQUEST_PAID,
       title: '✅ Payment Paid Successfully - Lab Request Ready',
       message: "Payment is paid successfully for lab request #{$labRequest->id}. Patient: {$patientName}. Amount Paid: ₹{$amountPaid}. Payment Method: {$paymentMethod}. Lab service can now proceed.",
       data: [
           'lab_request_id' => $labRequest->id,
           'patient_name' => $patientName,
           'amount_paid' => $labRequest->paid_amount,
           'payment_method' => $paymentMethod,
           // ... other data
       ],
       actionUrl: route('lab-requests.show', $labRequest->id),
       priority: 'urgent'
   );
   ```

---

### Step 5: Lab Technician Receives Notification

**Notification Details:**
- **Title:** "✅ Payment Paid Successfully - Lab Request Ready"
- **Message:** "Payment is paid successfully for lab request #[ID]. Patient: [Name]. Amount Paid: ₹[Amount]. Payment Method: [Method]. Lab service can now proceed."
- **Type:** `lab_request_paid`
- **Priority:** `urgent`
- **Action URL:** Direct link to lab request details

---

## 📍 Display Locations

### 1. Lab Technician Dashboard
- **Section:** "New Payment Completed Notifications"
- **Location:** Top of dashboard, purple alert box
- **Shows:** Up to 5 most recent unread notifications

### 2. Notification Bell Icon
- **Location:** Top-right navigation bar
- **Badge:** Red badge with unread count
- **Dropdown:** Last 5 notifications when clicked

### 3. Full Notifications Page
- **Route:** `/notifications`
- **Shows:** All notifications (read and unread)

---

## ✅ Key Features

1. **Automatic Notification** - Created immediately when payment is processed
2. **Role-Specific** - Only Lab Technicians receive these notifications
3. **Duplicate Prevention** - Checks for existing notifications before creating
4. **Comprehensive Data** - Includes patient name, amount, payment method, booking ID
5. **Direct Link** - "View Details" button links to lab request
6. **Logging** - All actions are logged for debugging

---

## 🧪 Testing

### Test the Flow:

1. **Login as Receptionist**
2. **Go to Lab Requests** → Find an unpaid lab request
3. **Click "Collect Payment"** or "Process Payment"
4. **Fill the payment form:**
   - Enter paid amount
   - Select payment method
   - Submit form
5. **Check Logs:**
   ```bash
   tail -f storage/logs/laravel.log
   # Should see: "LabRequestPaid event dispatched"
   # Should see: "Notification created for Lab Technician"
   ```
6. **Login as Lab Technician**
7. **Check Dashboard** - Should see notification
8. **Check Bell Icon** - Should show unread count

---

## 📝 Summary

✅ **When:** Receptionist processes payment for lab request  
✅ **Who:** All Lab Technicians  
✅ **What:** Notification with message "Payment is paid successfully for lab request"  
✅ **Where:** Dashboard, Bell Icon, Notifications Page  
✅ **Action:** Direct link to view lab request details  

**The system is fully functional!** 🚀






































