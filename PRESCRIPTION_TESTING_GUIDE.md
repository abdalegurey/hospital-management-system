# 🧪 Prescription CRUD System - Testing Guide

## Quick Test Scenarios

### 🟢 **Test 1: Doctor Creates Prescription**

**Steps:**
1. Login as Doctor
2. Navigate to **Prescriptions → Create New**
3. Fill form:
   - Select Patient
   - Enter Diagnosis
   - Add Medicines (text input, not dropdown)
   - Add Notes
4. Click **Save Prescription**

**Expected Result:**
- ✅ Green success message: "Prescription created successfully"
- ✅ Redirected to prescription detail page
- ✅ Status shows as "Pending"
- ✅ [Edit] and [Delete] buttons visible
- ✅ Pharmacist will see notification

---

### 🟢 **Test 2: Doctor Edits Own Prescription (Pending)**

**Steps:**
1. Login as same Doctor who created prescription
2. Navigate to **Prescriptions**
3. Find prescription with Status = "Pending"
4. Click **[Edit]** button
5. Modify:
   - Change patient (if needed)
   - Update diagnosis
   - Edit medicine details
   - Update notes
6. Click **Update Prescription**

**Expected Result:**
- ✅ Green success message: "Prescription updated successfully! The pharmacist will see the changes."
- ✅ Changes saved
- ✅ Still shows as "Pending"
- ✅ [Edit] and [Delete] still visible

**Authorization Check:**
- ✅ Only owner doctor can see [Edit] button
- ✅ Other doctors see 👨‍⚕️ "Other doctor's" badge instead

---

### 🔴 **Test 3: Doctor Tries to Edit Completed Prescription**

**Steps:**
1. Login as Doctor
2. Navigate to **Prescriptions**
3. Find prescription with Status = "Completed"
4. Try to find [Edit] button

**Expected Result:**
- ✅ NO [Edit] button visible
- ✅ Shows 🔒 "Completed" badge instead
- ✅ Only [View] and [PDF] buttons available

**If accessed directly via URL:**
```
GET /prescriptions/123/edit
```
- ✅ Redirected to prescriptions list
- ✅ Red error message: "Cannot edit a completed prescription. It has already been processed by the pharmacy."

---

### 🔴 **Test 4: Doctor Tries to Edit Another Doctor's Prescription**

**Steps:**
1. Login as Doctor A
2. Navigate to **Prescriptions**
3. Find prescription created by Doctor B
4. Try to find [Edit] button

**Expected Result:**
- ✅ NO [Edit] button visible
- ✅ Shows 👨‍⚕️ "Other doctor's" badge instead
- ✅ Only [View] button available

**If accessed directly via URL:**
```
GET /prescriptions/123/edit
```
- ✅ Redirected to prescriptions list
- ✅ Red error message: "You can only edit your own prescriptions."

---

### 🗑️ **Test 5: Doctor Deletes Own Prescription (Pending)**

**Steps:**
1. Login as Doctor who created prescription
2. Navigate to **Prescriptions**
3. Find own prescription with Status = "Pending"
4. Click **[Delete]** button
5. Confirmation dialog appears:
   ```
   ⚠️ DELETE CONFIRMATION
   
   Are you sure you want to delete Prescription #123?
   
   ✗ This will permanently remove:
     • Patient prescription details
     • All medicine information
     • Diagnosis and notes
   
   ❗ This action CANNOT be undone!
   
   Click OK to confirm deletion.
   ```
6. Click **OK** to confirm

**Expected Result:**
- ✅ Prescription deleted from database
- ✅ Redirected to prescriptions list
- ✅ Green success message: "Prescription #123 has been deleted successfully."
- ✅ Prescription no longer appears in list

---

### 🔴 **Test 6: Doctor Tries to Delete Completed Prescription**

**Steps:**
1. Login as Doctor
2. Navigate to **Prescriptions**
3. Find prescription with Status = "Completed"
4. Try to find [Delete] button

**Expected Result:**
- ✅ NO [Delete] button visible
- ✅ Shows 🔒 "Completed" badge
- ✅ Cannot delete completed prescriptions

**If accessed directly via URL:**
```
DELETE /prescriptions/123
```
- ✅ Blocked by authorization
- ✅ Red error message: "Cannot delete a completed prescription. It has already been processed by the pharmacy."

---

### 🔴 **Test 7: Doctor Tries to Delete Another Doctor's Prescription**

**Steps:**
1. Login as Doctor A
2. Navigate to **Prescriptions**
3. Find prescription created by Doctor B
4. Try to find [Delete] button

**Expected Result:**
- ✅ NO [Delete] button visible
- ✅ Shows 👨‍⚕️ "Other doctor's" badge
- ✅ Cannot delete other doctor's prescriptions

**If accessed directly via URL:**
```
DELETE /prescriptions/123
```
- ✅ Blocked by authorization
- ✅ Red error message: "You can only delete your own prescriptions."

---

### 👁️ **Test 8: Doctor Views Prescription Detail**

**Steps:**
1. Login as Doctor
2. Navigate to **Prescriptions**
3. Click **[View]** on any prescription
4. Prescription detail page opens

**Expected Result:**

**Header shows:**
```
Prescription #123
Created Nov 1, 2025 10:30 AM • Completed Nov 1, 2025 2:15 PM (if completed)

[PDF] [Edit] [Delete] [Back]
```

**Button visibility depends on:**
- **Own + Pending:** Shows [PDF] [Edit] [Delete] [Back]
- **Own + Completed:** Shows [PDF] [Back]
- **Other Doctor's:** Shows [PDF] [Back]
- **Pharmacist View:** Shows [PDF] [Back]

**Content shows:**
- ✅ Patient information
- ✅ Doctor information
- ✅ Diagnosis
- ✅ Medicine list with dosage, quantity, frequency, instructions
- ✅ Notes
- ✅ Status badge
- ✅ Created/Completed timestamps

---

### 💊 **Test 9: Pharmacist Completes Prescription**

**Steps:**
1. Login as Pharmacist
2. Navigate to **Pharmacy → Prescriptions**
3. Click **[Process]** on pending prescription
4. Complete prescription form:
   - Select medicines from inventory
   - Enter quantities
   - Record sale prices
   - Add notes
5. Click **Complete Prescription**

**Expected Result:**
- ✅ Prescription status changed to "Completed"
- ✅ `completed_by` set to pharmacist user ID
- ✅ `completed_at` timestamp recorded
- ✅ Pharmacy sales record created
- ✅ Medicine stock decremented
- ✅ Green success message
- ✅ Doctor can no longer edit/delete this prescription

---

### 👁️ **Test 10: Pharmacist Views Prescriptions**

**Steps:**
1. Login as Pharmacist
2. Navigate to **Pharmacy → Prescriptions**
3. Browse prescription list

**Expected Result:**
- ✅ Can view all prescriptions (any doctor)
- ✅ Only [View] and [Process] buttons visible
- ✅ NO [Edit] or [Delete] buttons
- ✅ Can see pending count notification
- ✅ Can filter by status

---

## 🎨 Visual Testing Checklist

### **Flash Messages**
- [ ] Success messages appear in green
- [ ] Error messages appear in red
- [ ] Warning messages appear in yellow
- [ ] Info messages appear in blue
- [ ] Messages auto-dismiss after 5-7 seconds
- [ ] Manual close button works
- [ ] Icons display correctly
- [ ] Messages are responsive on mobile

### **Buttons**
- [ ] [View] button = Blue background
- [ ] [Edit] button = Green background
- [ ] [Delete] button = Red background
- [ ] [PDF] button = Red background
- [ ] [Back] button = Gray background
- [ ] Hover effects work
- [ ] Icons display correctly
- [ ] Buttons are touch-friendly on mobile

### **Status Badges**
- [ ] "Pending" = Yellow badge
- [ ] "Completed" = Green badge
- [ ] "Cancelled" = Red badge
- [ ] 🔒 "Completed" = Gray badge with lock icon
- [ ] 👨‍⚕️ "Other doctor's" = Gray badge with user-md icon

### **Confirmation Dialogs**
- [ ] Delete confirmation shows full details
- [ ] Prescription ID displayed
- [ ] Patient name shown (on detail page)
- [ ] Warning symbols visible
- [ ] Text is clear and readable
- [ ] OK/Cancel buttons work

---

## 🔐 Authorization Testing Matrix

| User Role | Action | Own Prescription | Other's Prescription | Status: Pending | Status: Completed |
|-----------|--------|-----------------|---------------------|----------------|------------------|
| Doctor | View | ✅ Allow | ✅ Allow | ✅ Allow | ✅ Allow |
| Doctor | Create | ✅ Allow | N/A | N/A | N/A |
| Doctor | Edit | ✅ Allow | ❌ Deny | ✅ Allow | ❌ Deny |
| Doctor | Delete | ✅ Allow | ❌ Deny | ✅ Allow | ❌ Deny |
| Pharmacist | View | ✅ Allow | ✅ Allow | ✅ Allow | ✅ Allow |
| Pharmacist | Create | ❌ Deny | ❌ Deny | N/A | N/A |
| Pharmacist | Edit | ❌ Deny | ❌ Deny | ❌ Deny | ❌ Deny |
| Pharmacist | Delete | ❌ Deny | ❌ Deny | ❌ Deny | ❌ Deny |
| Pharmacist | Complete | ✅ Allow | ✅ Allow | ✅ Allow | ❌ Deny |

---

## 🚨 Error Message Testing

### **Test Each Error Scenario:**

1. **Not authorized - wrong role:**
   - ❌ "Only doctors can edit prescriptions."
   - ❌ "Only doctors can delete prescriptions."

2. **Not authorized - not owner:**
   - ❌ "You can only edit your own prescriptions."
   - ❌ "You can only delete your own prescriptions."

3. **Status prevents action:**
   - ❌ "Cannot edit a completed prescription. It has already been processed by the pharmacy."
   - ❌ "Cannot delete a completed prescription. It has already been processed by the pharmacy."

4. **Success messages:**
   - ✅ "Prescription created successfully"
   - ✅ "Prescription updated successfully! The pharmacist will see the changes."
   - ✅ "Prescription #123 has been deleted successfully."

---

## 📱 Responsive Testing

### **Desktop (1920x1080)**
- [ ] Buttons align properly
- [ ] Flash messages don't overflow
- [ ] Tables are readable
- [ ] Forms are well-spaced

### **Tablet (768x1024)**
- [ ] Buttons stack correctly
- [ ] Flash messages adapt
- [ ] Tables scroll horizontally if needed
- [ ] Forms remain usable

### **Mobile (375x667)**
- [ ] Buttons are touch-friendly (44px min)
- [ ] Flash messages are readable
- [ ] Tables scroll horizontally
- [ ] Forms are mobile-optimized

---

## ⚡ Performance Testing

### **Page Load Times**
- [ ] Prescriptions list loads in < 500ms
- [ ] Prescription detail loads in < 300ms
- [ ] Edit form loads in < 400ms

### **Authorization Checks**
- [ ] Policy checks execute in < 10ms
- [ ] No N+1 query issues
- [ ] Eager loading works (patient, doctor)

### **Flash Messages**
- [ ] Appear instantly on redirect
- [ ] Auto-dismiss timers are accurate
- [ ] Manual close is instant
- [ ] No memory leaks

---

## 🐛 Edge Cases to Test

1. **Concurrent Editing**
   - Doctor A starts editing
   - Pharmacist completes prescription
   - Doctor A tries to save
   - **Expected:** Error - "Cannot edit completed prescription"

2. **Direct URL Access**
   - User bookmarks edit URL
   - Prescription gets completed
   - User visits bookmarked URL
   - **Expected:** Redirect + error message

3. **Session Expiry**
   - User edits prescription
   - Session expires
   - User submits form
   - **Expected:** Redirect to login

4. **Database Rollback**
   - Delete prescription
   - Database error occurs
   - **Expected:** No data deleted + error message

5. **Missing Relations**
   - Prescription with deleted patient
   - Prescription with deleted doctor
   - **Expected:** Graceful error handling

---

## ✅ Testing Checklist Summary

### **Functionality**
- [ ] Create prescription works
- [ ] Edit own pending prescription works
- [ ] Delete own pending prescription works
- [ ] Cannot edit completed prescription
- [ ] Cannot delete completed prescription
- [ ] Cannot edit other doctor's prescription
- [ ] Cannot delete other doctor's prescription
- [ ] Pharmacist can view but not edit
- [ ] Policy authorization works

### **UI/UX**
- [ ] Flash messages display correctly
- [ ] Buttons show/hide based on permissions
- [ ] Delete confirmations are detailed
- [ ] Status badges are clear
- [ ] Icons display correctly
- [ ] Responsive on all devices

### **Security**
- [ ] Controller authorization works
- [ ] View authorization works
- [ ] Direct URL access blocked
- [ ] CSRF tokens present
- [ ] No security information leaked

### **Performance**
- [ ] Fast page loads
- [ ] Efficient database queries
- [ ] No memory leaks
- [ ] Smooth animations

---

## 📊 Test Results Template

```
Test Date: _______________
Tested By: _______________
Environment: Dev / Staging / Production

| Test # | Scenario | Result | Notes |
|--------|----------|--------|-------|
| 1 | Create prescription | PASS / FAIL | |
| 2 | Edit own pending | PASS / FAIL | |
| 3 | Edit completed | PASS / FAIL | |
| 4 | Edit other's | PASS / FAIL | |
| 5 | Delete own pending | PASS / FAIL | |
| 6 | Delete completed | PASS / FAIL | |
| 7 | Delete other's | PASS / FAIL | |
| 8 | View detail | PASS / FAIL | |
| 9 | Pharmacist complete | PASS / FAIL | |
| 10 | Pharmacist view | PASS / FAIL | |

Overall Result: PASS / FAIL
Issues Found: _______________
```

---

**Last Updated:** November 1, 2025  
**Version:** 1.0  
**Status:** ✅ Ready for Testing






