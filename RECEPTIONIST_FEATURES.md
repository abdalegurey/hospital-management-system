# 🏥 Receptionist Role - Feature Access Guide

## Quick Reference: What Receptionist CAN and CANNOT Do

---

## ✅ FULL ACCESS - Patient Management

### 📋 Patient Operations

#### 1. **Create New Patient** ✅
- **Route:** `/patients/create`
- **Permission:** `patient.create`
- **Features:**
  - Enter first name and last name
  - Record phone number
  - Set date of birth
  - Select gender (Male/Female/Other)
  - Add price/registration fee
  - Optional fields: email, address, emergency contacts, blood group, medical history

#### 2. **View Patients** ✅
- **Route:** `/patients`
- **Permission:** `patient.view`
- **Features:**
  - See list of all patients
  - Search and filter patients
  - View patient details
  - See complete patient information
  - Access appointment history
  - View prescription records
  - Check lab test results

#### 3. **Edit Patient** ✅
- **Route:** `/patients/{id}/edit`
- **Permission:** `patient.edit`
- **Features:**
  - Update personal information
  - Modify contact details
  - Change emergency contact
  - Update medical history
  - Adjust registration price
  - Modify all patient fields

#### 4. **Delete Patient** ✅
- **Route:** `/patients/{id}` (DELETE)
- **Permission:** `patient.delete`
- **Features:**
  - Remove patient records
  - Confirmation dialog before deletion
  - Permanent deletion from system

#### 5. **Generate Patient PDF** ✅
- **Route:** `/patients/{id}/pdf`
- **Permission:** `patient.pdf`
- **Features:**
  - Download comprehensive patient report
  - Includes personal information
  - Shows contact details
  - Lists emergency contacts
  - Displays medical history
  - Shows registration fee
  - Includes appointment history (last 10)
  - Lists recent prescriptions (last 8)
  - Shows lab test history (last 8)
  - Professional formatting for printing

---

## ✅ FULL ACCESS - Appointment Management

### 📅 Appointment Operations

#### 1. **Schedule Appointment** ✅
- **Route:** `/appointments/create`
- **Permission:** `appointment.create`
- **Features:**
  - Select patient from dropdown
  - Choose department
  - Select doctor (filtered by department)
  - Set appointment date and time
  - Enter reason for visit
  - Add appointment notes
  - Mark as emergency if needed

#### 2. **View Appointments** ✅
- **Route:** `/appointments`
- **Permission:** `appointment.view`
- **Features:**
  - See all scheduled appointments
  - Filter by status (Scheduled, In Progress, Completed, Cancelled)
  - Filter by date range
  - Search by patient name or reason
  - View detailed appointment information
  - See patient and doctor details
  - Check appointment status

#### 3. **Edit Appointment** ✅
- **Route:** `/appointments/{id}/edit`
- **Permission:** `appointment.edit`
- **Features:**
  - Reschedule appointment
  - Change assigned doctor
  - Modify department
  - Update reason for visit
  - Edit appointment notes
  - Toggle emergency status
  - Cannot edit completed or cancelled appointments

#### 4. **Cancel Appointment** ✅
- **Route:** `/appointments/{id}` (DELETE)
- **Permission:** `appointment.delete`
- **Features:**
  - Cancel scheduled appointments
  - Confirmation dialog
  - Removes appointment from system

#### 5. **Generate Appointment PDF** ✅
- **Route:** `/appointments/{id}/pdf`
- **Permission:** `appointment.pdf`
- **Features:**
  - Download detailed appointment report
  - Shows appointment information
  - Includes patient full details
  - Lists doctor and department
  - Displays reason for visit
  - Shows appointment notes
  - Lists related prescriptions
  - Shows related lab tests
  - Includes surgery information if any
  - Emergency banner for urgent appointments
  - Professional formatting

---

## ❌ NO ACCESS - Restricted Modules

### 🚫 Doctor Functions
- ❌ Update appointment status (Scheduled → In Progress → Completed)
- ❌ Write prescriptions
- ❌ Request lab tests
- ❌ Order admissions
- ❌ Recommend surgeries
- ❌ Access doctor dashboard
- ❌ View assigned appointments only

### 🚫 Pharmacy Module
- ❌ Manage medicine inventory
- ❌ Dispense prescriptions
- ❌ Record sales
- ❌ Adjust stock levels
- ❌ Add new medicines
- ❌ View pharmacy dashboard

### 🚫 Laboratory Module
- ❌ Process lab test requests
- ❌ Upload lab results
- ❌ Submit test findings
- ❌ View lab technician dashboard
- ❌ Update test status

### 🚫 Surgery Module
- ❌ Schedule surgeries
- ❌ Update surgery status
- ❌ Upload surgery files
- ❌ Manage operating rooms

### 🚫 Admission/Ward Module
- ❌ Admit patients
- ❌ Manage ward assignments
- ❌ Update admission status
- ❌ Discharge patients

### 🚫 Billing/Accounting
- ❌ Generate invoices
- ❌ Process payments
- ❌ View financial reports
- ❌ Manage billing

### 🚫 Administration
- ❌ Manage users
- ❌ Assign roles
- ❌ Configure system settings
- ❌ Manage departments
- ❌ Add/edit doctors
- ❌ View admin dashboard

---

## 🎯 Typical Receptionist Workflow

### Morning Routine:
1. ✅ Log in to system
2. ✅ View today's appointments at `/appointments`
3. ✅ Check for new patient registrations needed
4. ✅ Register walk-in patients at `/patients/create`
5. ✅ Schedule new appointments at `/appointments/create`

### Patient Check-In:
1. ✅ Search for patient at `/patients`
2. ✅ View patient details
3. ✅ Verify appointment
4. ✅ Update patient information if needed
5. ✅ Print patient details PDF if required

### Appointment Management:
1. ✅ View appointment list
2. ✅ Reschedule if patient calls
3. ✅ Cancel no-shows
4. ✅ Schedule follow-up appointments
5. ✅ Print appointment details

### End of Day:
1. ✅ Review tomorrow's schedule
2. ✅ Generate PDFs for next day's patients
3. ✅ Update any changed information

---

## 📱 Access Points

### Main Navigation Available:
- 🏠 **Dashboard** - Overview of today's activities
- 👥 **Patients** - Full patient management
- 📅 **Appointments** - Complete appointment scheduling

### Buttons & Actions Visible:
- ➕ "Register Patient"
- ➕ "Schedule Appointment"
- 👁️ "View" (patients and appointments)
- ✏️ "Edit" (patients and appointments)
- 🗑️ "Delete" (patients and appointments)
- 📄 "Download PDF" (patients and appointments)

### Buttons & Actions Hidden:
- ❌ Prescription buttons
- ❌ Lab test actions
- ❌ Surgery links
- ❌ Inventory management
- ❌ Status update buttons (appointments)
- ❌ Admin settings

---

## 🎨 UI Elements

### What Receptionist Sees:

#### On Patient List Page:
```
┌─────────────────────────────────────────────┐
│ Patients                   [Register Patient]│
├─────────────────────────────────────────────┤
│ Name    Email     Phone    Gender   Actions │
│ John D  john@...  555-0100 Male    [View]   │
│                                     [Edit]   │
│                                     [PDF]    │
│                                     [Delete] │
└─────────────────────────────────────────────┘
```

#### On Patient Detail Page:
```
┌──────────────────────────────────────────────┐
│ Patient Details    [Download PDF] [Edit] [Back]│
├──────────────────────────────────────────────┤
│ Personal Information                          │
│ • Patient ID: #123                           │
│ • Name: John Doe                             │
│ • DOB: Jan 1, 1990                           │
│ • Gender: Male                               │
│ • Blood Group: O+                            │
│ • Price: $50.00                              │
│                                              │
│ Contact Information                          │
│ • Phone: 555-0100                            │
│ • Email: john@example.com                    │
│                                              │
│ Appointment History                          │
│ [Table of past appointments]                 │
└──────────────────────────────────────────────┘
```

#### On Appointment Page:
```
┌──────────────────────────────────────────────┐
│ Appointments           [Schedule Appointment] │
├──────────────────────────────────────────────┤
│ Patient  Doctor   Date      Status  Actions  │
│ John D   Dr Smith Oct 30   Scheduled [View]  │
│                                      [Edit]  │
│                                      [PDF]   │
└──────────────────────────────────────────────┘
```

---

## 🔍 Search & Filter Capabilities

### Patient Search:
- ✅ By name
- ✅ By phone
- ✅ By email
- ✅ By ID

### Appointment Filters:
- ✅ By status (Scheduled, Completed, Cancelled, etc.)
- ✅ By date range
- ✅ By patient name
- ✅ By reason for visit

---

## 📊 Reports Available

### Patient PDF Report Contains:
1. Patient ID and full name
2. Date of birth and age
3. Gender and blood group
4. Contact information
5. Emergency contact details
6. Medical history
7. Registration fee/price
8. Appointment history (last 10)
9. Recent prescriptions (last 8)
10. Lab test history (last 8)

### Appointment PDF Report Contains:
1. Appointment ID and date/time
2. Emergency indicator (if applicable)
3. Patient full details
4. Doctor and department
5. Reason for visit
6. Appointment notes
7. Related prescriptions
8. Related lab tests
9. Related surgeries
10. Status information

---

## 🎓 Training Tips

### Best Practices:
1. ✅ Always verify patient information before saving
2. ✅ Update patient contact details at each visit
3. ✅ Use emergency flag for urgent appointments
4. ✅ Add detailed notes for doctor reference
5. ✅ Generate PDFs for patient records when requested
6. ✅ Double-check appointment times to avoid conflicts
7. ✅ Keep emergency contact information current

### Common Tasks:
| Task | Steps | Time |
|------|-------|------|
| Register new patient | Patients → Create → Fill form → Save | 2-3 min |
| Schedule appointment | Appointments → Create → Select details → Save | 2 min |
| Update patient info | Patients → Find → Edit → Save | 1-2 min |
| Generate patient PDF | Patients → Find → Download PDF | 30 sec |
| Reschedule appointment | Appointments → Find → Edit → Update date | 1 min |

---

## 🔐 Security Reminders

### What's Protected:
- ✅ All actions require login
- ✅ Permissions checked on every page
- ✅ Cannot access doctor/admin modules
- ✅ Cannot update appointment status
- ✅ Cannot modify prescriptions
- ✅ Cannot access pharmacy/lab functions

### What to Report:
- ❌ If you can access prescription pages
- ❌ If you can update appointment status
- ❌ If you can access admin settings
- ❌ If PDF generation fails
- ❌ If edit/delete buttons don't work

---

## 📞 Quick Help

### Common Questions:

**Q: Can I update a patient's medical records?**  
A: Yes, via Edit Patient page. Medical history field is available.

**Q: Can I see what prescriptions a patient has?**  
A: Yes, in patient detail view and PDF report, but you cannot create/modify them.

**Q: Can I cancel an appointment?**  
A: Yes, you have full delete permission for appointments.

**Q: Can I change appointment status to "Completed"?**  
A: No, only doctors can update appointment status.

**Q: How do I print patient information?**  
A: Use the "Download PDF" button, then print the PDF.

**Q: Can I add medicine to inventory?**  
A: No, that's a pharmacy function. You have no access to inventory.

---

## ✨ Summary

### Your Core Responsibilities:
1. 👥 **Patient Registration** - Complete access
2. 📅 **Appointment Scheduling** - Full management
3. 📄 **Documentation** - PDF generation
4. 📞 **Patient Communication** - Information updates

### Your Limitations:
1. 🚫 **Clinical Functions** - Doctor only
2. 🚫 **Pharmacy Operations** - Pharmacist only
3. 🚫 **Lab Functions** - Lab technician only
4. 🚫 **System Administration** - Admin only

---

**Role:** Receptionist  
**Access Level:** Patient & Appointment Management  
**Primary Function:** Front desk operations  
**PDF Generation:** ✅ Enabled  
**Clinical Access:** ❌ Restricted  
**Admin Access:** ❌ Restricted  

---

🎉 **You have everything needed to efficiently manage patients and appointments!**






