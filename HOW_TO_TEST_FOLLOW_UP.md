# 🧪 HOW TO TEST THE FOLLOW-UP FEATURE

## 🎯 Quick Start - Test in 5 Minutes!

### **Option 1: Visual Test Page (Recommended)**

**Access the Test Page:**
```
http://your-domain/test-follow-up
```

**Or in your browser:**
```
http://localhost/hospital%20management%20system/public/test-follow-up
```

This page shows:
- ✅ System status
- ✅ Database check
- ✅ Step-by-step testing guide
- ✅ List of all follow-ups
- ✅ Live status checker

---

### **Option 2: Manual Testing via Lab Request**

#### **Step 1: Create Lab Request WITH Follow-Up**

1. **Login as Doctor**
2. **Navigate to:**
   ```
   Sidebar → Lab → Create Lab Request
   ```
   Or direct URL:
   ```
   http://localhost/hospital%20management%20system/public/lab-requests/create
   ```

3. **Fill the form:**
   - Select a patient
   - Select at least one test
   - **Scroll down** to "Follow-Up (Optional)" section
   - Click the **"+ Add Follow-Up"** button
   - Select **"7 Days (1 Week)"** from the dropdown
   - Add instructions: `"Come back to review test results"`
   - Click **"Send to Reception for Payment"**

4. **Expected Result:**
   ```
   ✅ Success message: "Lab request created successfully! ... Follow-up set for [date]."
   ✅ Database: New record in `follow_ups` table
   ✅ Status: "valid"
   ✅ Follow-up date: Today + 7 days
   ```

---

#### **Step 2: Create Lab Request WITHOUT Follow-Up**

1. **Navigate to:** Create Lab Request
2. **Fill the form:**
   - Select a patient
   - Select at least one test
   - **DO NOT** open the "Follow-Up (Optional)" section
   - Click **"Send to Reception for Payment"** directly

3. **Expected Result:**
   ```
   ✅ Success message: "Lab request created successfully!"
   ✅ Database: NO record in `follow_ups` table
   ✅ Patient will require PAID appointment next time
   ```

---

#### **Step 3: Check Database**

**Open your database tool and check the `follow_ups` table:**

**MySQL Command:**
```sql
SELECT 
    id,
    patient_id,
    doctor_id,
    followupable_type,
    followupable_id,
    follow_up_days,
    follow_up_date,
    status,
    follow_up_instructions
FROM follow_ups
ORDER BY created_at DESC
LIMIT 5;
```

**Expected Data:**
| Field | Value |
|-------|-------|
| `followupable_type` | `App\Models\LabRequest` |
| `followupable_id` | Your lab request ID |
| `follow_up_days` | `7` |
| `status` | `valid` |
| `follow_up_date` | Today + 7 days |
| `follow_up_instructions` | Your text |

---

#### **Step 4: Test Follow-Up Service**

**Open Laravel Tinker:**
```bash
php artisan tinker
```

**Test Commands:**

```php
// 1. Get a patient ID (use one that has a follow-up)
$patientId = 1; // Replace with actual patient ID

// 2. Get follow-up service
$service = app(\App\Services\FollowUpService::class);

// 3. Check follow-up status
$status = $service->getFollowUpStatus($patientId);
print_r($status);

// Expected output:
/*
Array
(
    [has_follow_up] => 1
    [status] => valid
    [follow_up] => App\Models\FollowUp Object
    [action_type] => Lab Request
    [action_date] => Carbon Object
    [follow_up_date] => Carbon Object (today + 7 days)
    [days_remaining] => 7
    [is_valid] => 1
    [is_expired] => 
    [instructions] => Come back to review test results
    [doctor_name] => Dr. John Doe
)
*/

// 4. Get latest valid follow-up
$followUp = $service->getLatestValidFollowUp($patientId);
echo "Follow-up ID: " . $followUp->id . "\n";
echo "Days remaining: " . $followUp->getDaysRemaining() . "\n";
echo "Status: " . $followUp->getStatusText() . "\n";

// 5. Test appointment type determination
$appointmentInfo = $service->determineAppointmentType($patientId, 1); // Replace 1 with doctor ID
print_r($appointmentInfo);

// Expected output for VALID follow-up:
/*
Array
(
    [type] => follow_up
    [fee] => 0
    [follow_up_id] => 1
    [message] => Valid follow-up from Lab Request - No consultation fee required
    [action_type] => Lab Request
    [days_remaining] => 7
    ...
)
*/
```

---

### **Option 3: Test via API Endpoint**

**URL:**
```
GET http://localhost/hospital%20management%20system/public/api/check-follow-up-status?patient_id=1&doctor_id=1
```

**Using cURL:**
```bash
curl -X GET "http://localhost/hospital%20management%20system/public/api/check-follow-up-status?patient_id=1&doctor_id=1" \
  -H "Accept: application/json"
```

**Expected Response (Valid Follow-Up):**
```json
{
  "has_follow_up": true,
  "is_valid": true,
  "type": "follow_up",
  "fee": 0,
  "message": "Valid follow-up from Lab Request - No consultation fee required",
  "action_type": "Lab Request",
  "days_remaining": 7,
  "follow_up_date": "2025-12-19",
  "instructions": "Come back to review test results"
}
```

**Expected Response (No Follow-Up):**
```json
{
  "has_follow_up": false,
  "is_valid": false,
  "type": "new_appointment",
  "fee": 500,
  "message": "New appointment - Consultation fee: ₹500.00"
}
```

---

## 🎨 UI Testing - Visual Verification

### **1. Follow-Up Form Component**

**Location:** Lab Request Create Page (when logged in as Doctor)

**Visual Elements to Check:**
- ✅ Collapsed section with header: "Follow-Up (Optional)"
- ✅ **"+ Add Follow-Up"** button (gray background)
- ✅ When clicked:
  - Dropdown with days options (3, 7, 10, 14, 21, 30, 60, 90)
  - **Follow-Up Date Display** (auto-calculates when days selected)
  - Instructions textarea
  - Info box with blue background explaining how follow-ups work

**Test Interaction:**
1. Select "7 Days (1 Week)" → Date display should show: Today + 7 days
2. Select "30 Days (1 Month)" → Date display should update to: Today + 30 days
3. Click **"Hide Follow-Up"** → Section should collapse

---

### **2. Success Message**

**After creating lab request WITH follow-up:**
```
✅ "Lab request created successfully! The request has been sent to reception for payment processing. Request ID: #123 Follow-up set for Dec 19, 2025."
```

**After creating lab request WITHOUT follow-up:**
```
✅ "Lab request created successfully! The request has been sent to reception for payment processing. Request ID: #123"
```

---

## 🔍 Database Verification

### **Check Follow-Ups Table:**

**Expected Schema:**
```sql
CREATE TABLE `follow_ups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `followupable_type` varchar(255) NOT NULL,
  `followupable_id` bigint unsigned NOT NULL,
  `follow_up_days` int DEFAULT NULL,
  `follow_up_date` datetime DEFAULT NULL,
  `follow_up_instructions` text,
  `status` enum('pending','valid','expired','completed') NOT NULL DEFAULT 'valid',
  `created_by` bigint unsigned DEFAULT NULL,
  `action_date` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `follow_up_appointment_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `follow_ups_patient_id_status_follow_up_date_index` (`patient_id`,`status`,`follow_up_date`)
);
```

**Count Records:**
```sql
-- Total follow-ups
SELECT COUNT(*) FROM follow_ups;

-- Valid follow-ups
SELECT COUNT(*) FROM follow_ups WHERE status = 'valid' AND follow_up_date >= NOW();

-- Expired follow-ups
SELECT COUNT(*) FROM follow_ups WHERE status = 'valid' AND follow_up_date < NOW();

-- Completed follow-ups
SELECT COUNT(*) FROM follow_ups WHERE status = 'completed';
```

**View All Follow-Ups:**
```sql
SELECT 
    f.id,
    CONCAT(p.first_name, ' ', p.last_name) as patient_name,
    CONCAT(d.first_name, ' ', d.last_name) as doctor_name,
    f.followupable_type as action_type,
    f.follow_up_days as days,
    f.follow_up_date,
    f.status,
    f.follow_up_instructions,
    DATE_FORMAT(f.action_date, '%Y-%m-%d') as action_date
FROM follow_ups f
LEFT JOIN patients p ON f.patient_id = p.id
LEFT JOIN doctors d ON f.doctor_id = d.id
ORDER BY f.created_at DESC
LIMIT 10;
```

---

## 🚨 Troubleshooting

### **Issue 1: Follow-Up Section Not Visible**

**Problem:** Can't see "Follow-Up (Optional)" section on Lab Request Create page

**Solution:**
1. Make sure you're logged in as **Doctor** (not Receptionist)
2. The section only shows for Doctors
3. Check: `@if($userRole === 'Doctor')` condition in the view

---

### **Issue 2: No Record in Database**

**Problem:** Created lab request with follow-up, but no record in `follow_ups` table

**Check:**
1. Did you actually select a number from the dropdown? (not "-- No Follow-Up --")
2. Check Laravel logs: `storage/logs/laravel.log`
3. Run in Tinker:
   ```php
   $labRequest = \App\Models\LabRequest::latest()->first();
   $followUp = $labRequest->followUp;
   dd($followUp);
   ```

---

### **Issue 3: API Endpoint Not Working**

**Problem:** `/api/check-follow-up-status` returns 404

**Solution:**
1. Clear route cache:
   ```bash
   php artisan route:clear
   php artisan route:cache
   ```
2. Verify route exists:
   ```bash
   php artisan route:list | grep follow-up
   ```

---

### **Issue 4: Follow-Up Date Not Calculating**

**Problem:** "Follow-Up Date" display shows "Not set" even after selecting days

**Solution:**
1. Check browser console for JavaScript errors (F12)
2. Verify Alpine.js is loaded
3. Check if the dropdown ID matches: `follow_up_days`

---

## ✅ Test Checklist

Use this checklist to verify the feature is working correctly:

- [ ] **Database Table Exists**
  - [ ] `follow_ups` table created
  - [ ] All columns present
  - [ ] Indexes created

- [ ] **Lab Request - WITH Follow-Up**
  - [ ] Follow-up section visible for Doctors
  - [ ] Dropdown shows day options
  - [ ] Date display auto-calculates
  - [ ] Instructions textarea works
  - [ ] Submit creates follow-up record
  - [ ] Success message shows follow-up date

- [ ] **Lab Request - WITHOUT Follow-Up**
  - [ ] Can submit without opening follow-up section
  - [ ] No follow-up record created
  - [ ] Success message doesn't mention follow-up

- [ ] **Service Methods**
  - [ ] `createFollowUp()` works
  - [ ] `getFollowUpStatus()` returns correct data
  - [ ] `determineAppointmentType()` detects valid follow-ups
  - [ ] `isValid()` returns true for valid follow-ups
  - [ ] `isExpired()` returns false for valid follow-ups

- [ ] **API Endpoint**
  - [ ] `/api/check-follow-up-status` accessible
  - [ ] Returns JSON response
  - [ ] Shows correct follow-up status

- [ ] **Test Page**
  - [ ] Accessible at `/test-follow-up`
  - [ ] Shows system status
  - [ ] Lists current follow-ups
  - [ ] Live status checker works

---

## 📊 Sample Test Scenarios

### **Scenario 1: Happy Path - Valid Follow-Up**

1. **Day 0:** Doctor creates lab request with 7-day follow-up
2. **Day 3:** Receptionist searches patient
   - Widget shows: "✅ VALID (4 days left)"
   - Creates follow-up appointment
   - Fee: ₹0 (FREE)
3. **Database:** Follow-up status updated to "completed"

---

### **Scenario 2: Expired Follow-Up**

1. **Day 0:** Doctor creates lab request with 7-day follow-up
2. **Day 10:** Patient returns
   - Widget shows: "❌ EXPIRED (3 days ago)"
   - Creates new appointment
   - Fee: ₹500 (PAID)
3. **Database:** Follow-up status still "expired", not marked as completed

---

### **Scenario 3: No Follow-Up Set**

1. **Day 0:** Doctor creates lab request WITHOUT follow-up
2. **Any Day:** Patient returns
   - Widget shows: "No Active Follow-Up"
   - Creates new appointment
   - Fee: ₹500 (PAID)
3. **Database:** No follow-up record exists

---

## 🎉 Success Indicators

**The feature is working correctly if:**

1. ✅ Follow-up form visible on Lab Request Create page (Doctor only)
2. ✅ Selecting days auto-calculates follow-up date
3. ✅ Creating request with follow-up inserts record in `follow_ups` table
4. ✅ Creating request without follow-up does NOT insert record
5. ✅ `getFollowUpStatus()` returns correct "valid" status
6. ✅ `determineAppointmentType()` returns fee = 0 for valid follow-ups
7. ✅ Test page loads and shows system status

---

## 📞 Need Help?

If you encounter any issues:

1. **Check Laravel logs:** `storage/logs/laravel.log`
2. **Clear caches:**
   ```bash
   php artisan cache:clear
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   ```
3. **Run migrations:**
   ```bash
   php artisan migrate:fresh
   ```
4. **Test in Tinker:** Copy commands from "Step 4: Test Follow-Up Service"

---

**READY TO TEST! 🚀**

Start with the **Test Page** for the easiest experience:
```
http://localhost/hospital%20management%20system/public/test-follow-up
```















