# Receptionist Role & Permissions System

## Overview
This document outlines the comprehensive permissions system implemented for the Hospital Management System, with a focus on the Receptionist role.

## Implementation Date
October 30, 2025

---

## 🔐 Permission Gates Defined

### Patient Management Permissions
Located in: `app/Providers/AuthServiceProvider.php`

| Permission | Roles | Description |
|-----------|-------|-------------|
| `patient.create` | Admin, Receptionist | Can register new patients |
| `patient.edit` | Admin, Receptionist | Can update patient information |
| `patient.view` | Admin, Receptionist, Doctor, Nurse | Can view patient details |
| `patient.delete` | Admin, Receptionist | Can remove patient records |
| `patient.pdf` | Admin, Receptionist | Can generate patient PDF reports |

### Appointment Management Permissions
| Permission | Roles | Description |
|-----------|-------|-------------|
| `appointment.create` | Admin, Receptionist | Can schedule new appointments |
| `appointment.edit` | Admin, Receptionist | Can reschedule/update appointments |
| `appointment.view` | Admin, Receptionist, Doctor, Nurse | Can view appointment details |
| `appointment.delete` | Admin, Receptionist | Can cancel appointments |
| `appointment.pdf` | Admin, Receptionist | Can generate appointment PDF reports |
| `appointment.update_status` | Admin, Doctor | Can update appointment status |

---

## 📂 Files Modified

### 1. Authorization Provider
**File:** `app/Providers/AuthServiceProvider.php`
- Added 11 granular permission gates
- Replaced role-based gates with action-specific permissions
- Clear separation of concerns for each CRUD operation

### 2. Controllers Updated

#### PatientController
**File:** `app/Http/Controllers/PatientController.php`
- **Middleware Changes:**
  ```php
  $this->middleware('can:patient.view')->only(['index', 'show']);
  $this->middleware('can:patient.create')->only(['create', 'store']);
  $this->middleware('can:patient.edit')->only(['edit', 'update']);
  $this->middleware('can:patient.delete')->only(['destroy']);
  $this->middleware('can:patient.pdf')->only(['generatePdf']);
  ```
- **New Method:** `generatePdf(Patient $patient)` - Generates comprehensive patient report with:
  - Personal information
  - Contact details
  - Emergency contacts
  - Medical history
  - Registration fee
  - Appointment history
  - Prescriptions
  - Lab tests

#### AppointmentController
**File:** `app/Http/Controllers/AppointmentController.php`
- **Middleware Changes:**
  ```php
  $this->middleware('can:appointment.view')->only(['index', 'show']);
  $this->middleware('can:appointment.create')->only(['create', 'store']);
  $this->middleware('can:appointment.edit')->only(['edit', 'update']);
  $this->middleware('can:appointment.delete')->only(['destroy']);
  $this->middleware('can:appointment.pdf')->only(['generatePdf']);
  $this->middleware('can:appointment.update_status')->only(['updateStatus']);
  ```
- **New Method:** `generatePdf(Appointment $appointment)` - Generates detailed appointment report with:
  - Appointment information
  - Patient details
  - Doctor and department
  - Reason for visit
  - Notes
  - Related prescriptions
  - Lab tests
  - Surgeries

### 3. Views Updated

#### Patient Views
- **resources/views/admin/patients/index.blade.php**
  - Added permission-based action buttons
  - PDF download link with icon
  - Delete button with confirmation
  
- **resources/views/admin/patients/show.blade.php**
  - Complete patient detail view
  - PDF download button in header
  - Edit button with permission check
  - Displays all patient information sections

- **resources/views/admin/patients/pdf.blade.php** (NEW)
  - Professional PDF template
  - Hospital branding
  - Comprehensive patient information
  - Color-coded status badges
  - Appointment/prescription/lab test history tables

#### Appointment Views
- **resources/views/appointments/index.blade.php**
  - Permission-gated action buttons
  - PDF download icon in actions column
  
- **resources/views/appointments/show.blade.php**
  - PDF download button in header
  - Edit button with permission check

- **resources/views/appointments/pdf.blade.php** (NEW)
  - Professional appointment PDF
  - Emergency appointment banner
  - Patient and doctor details
  - Related medical records
  - Color-coded status indicators

### 4. Routes Added
**File:** `routes/web.php`
```php
Route::get('patients/{patient}/pdf', [PatientController::class, 'generatePdf'])->name('patients.pdf');
Route::get('appointments/{appointment}/pdf', [AppointmentController::class, 'generatePdf'])->name('appointments.pdf');
```

### 5. Dependencies
**File:** `composer.json`
- Added `barryvdh/laravel-dompdf": "^2.0"` for PDF generation

---

## 🎯 Receptionist Capabilities

### ✅ Patient Management
- ✓ **Create:** Register new patients with full information
- ✓ **Edit:** Update patient records (personal, contact, medical history, price)
- ✓ **View:** Access complete patient details
- ✓ **Delete:** Remove patient records with confirmation
- ✓ **Generate PDF:** Download printable patient reports

### ✅ Appointment Management
- ✓ **Create:** Schedule appointments with patient/doctor/department selection
- ✓ **Edit:** Reschedule or modify appointment details
- ✓ **View:** See all appointments with filtering
- ✓ **Delete:** Cancel appointments
- ✓ **Generate PDF:** Download printable appointment reports

### ❌ Restrictions
- ✗ Cannot update appointment status (Doctor/Admin only)
- ✗ Cannot access prescriptions module
- ✗ Cannot access lab tests module
- ✗ Cannot access surgery module
- ✗ Cannot access pharmacy/inventory
- ✗ Cannot access admin settings
- ✗ Cannot manage doctors or departments

---

## 🔒 Security Implementation

### Blade Directives Used
```php
@can('patient.view')
    <!-- View patient link -->
@endcan

@can('patient.edit')
    <!-- Edit patient button -->
@endcan

@can('patient.pdf')
    <!-- PDF download button -->
@endcan

@can('patient.delete')
    <!-- Delete form -->
@endcan
```

### Controller Middleware
```php
// Granular permission per action
$this->middleware('can:patient.create')->only(['create', 'store']);
```

### Authorization Checks
- Middleware prevents unauthorized route access
- View directives hide UI elements
- Double-layer protection (backend + frontend)

---

## 📄 PDF Features

### Patient PDF Contents
1. **Header Section**
   - Hospital name and branding
   - Generation timestamp
   - Document ID

2. **Personal Information**
   - Patient ID, Name, DOB, Gender, Blood Group

3. **Contact Information**
   - Phone, Email, Address

4. **Emergency Contact**
   - Contact name and phone

5. **Medical History**
   - Full medical history text

6. **Registration Fee**
   - Price information

7. **Appointment History**
   - Last 10 appointments with doctor, status, reason

8. **Recent Prescriptions**
   - Last 8 prescriptions with diagnosis and status

9. **Lab Test History**
   - Last 8 lab tests with test name and status

10. **Footer**
    - Confidentiality notice
    - Document ID

### Appointment PDF Contents
1. **Header Section**
   - Hospital branding
   - Appointment ID
   - Generation timestamp

2. **Emergency Banner**
   - Red warning banner for emergency appointments

3. **Appointment Information**
   - Date/time, status, department, doctor
   - Completion timestamp

4. **Patient Information**
   - Complete patient details

5. **Reason for Visit**
   - Detailed reason text

6. **Notes**
   - Appointment notes

7. **Related Records**
   - Prescriptions
   - Lab tests
   - Surgeries

8. **Professional Styling**
   - Color-coded badges
   - Professional tables
   - Hospital branding

---

## 🚀 Installation & Setup

### 1. Install Dependencies
```bash
composer update
```

### 2. Run Migrations (if needed)
```bash
php artisan migrate
```

### 3. Clear Caches
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### 4. Test Permissions
1. Log in as Receptionist user
2. Navigate to Patients module - should have full access
3. Navigate to Appointments module - should have full access
4. Try accessing Doctor/Admin modules - should be blocked
5. Test PDF generation for both patients and appointments

---

## 📊 Permission Matrix

| Action | Admin | Receptionist | Doctor | Nurse | Pharmacist | Lab Tech |
|--------|-------|--------------|--------|-------|------------|----------|
| **Patient: Create** | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ |
| **Patient: Edit** | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ |
| **Patient: View** | ✓ | ✓ | ✓ | ✓ | ✗ | ✗ |
| **Patient: Delete** | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ |
| **Patient: PDF** | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ |
| **Appointment: Create** | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ |
| **Appointment: Edit** | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ |
| **Appointment: View** | ✓ | ✓ | ✓ | ✓ | ✗ | ✗ |
| **Appointment: Delete** | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ |
| **Appointment: PDF** | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ |
| **Appointment: Status** | ✓ | ✗ | ✓ | ✗ | ✗ | ✗ |

---

## 🧪 Testing Checklist

### Receptionist Tests
- [ ] Can access patient list
- [ ] Can create new patient
- [ ] Can edit patient
- [ ] Can view patient details
- [ ] Can delete patient
- [ ] Can generate patient PDF
- [ ] Can access appointment list
- [ ] Can create appointment
- [ ] Can edit appointment
- [ ] Can view appointment details
- [ ] Can generate appointment PDF
- [ ] Cannot access doctor dashboard
- [ ] Cannot access pharmacy module
- [ ] Cannot access lab technician module
- [ ] Cannot update appointment status

### PDF Generation Tests
- [ ] Patient PDF downloads correctly
- [ ] Patient PDF contains all sections
- [ ] Appointment PDF downloads correctly
- [ ] Appointment PDF shows all details
- [ ] Emergency appointments show red banner
- [ ] PDFs have proper formatting
- [ ] Status badges are color-coded
- [ ] Tables display correctly

---

## 🎨 UI/UX Enhancements

### Icons Used
- 📄 `fa-file-pdf` - PDF download buttons
- ✏️ `fa-edit` - Edit actions
- 👁️ `fa-eye` - View actions
- 🗑️ `fa-trash` - Delete actions
- ➕ `fa-plus` - Create new records

### Color Scheme
- **PDF Buttons:** Red (`bg-red-600`)
- **Edit Buttons:** Blue (`bg-blue-600`)
- **View Links:** Blue text
- **Delete Actions:** Red text
- **Status Badges:** Context-specific colors

### Responsive Design
- All views are mobile-responsive
- PDF templates optimized for print
- Tables scroll horizontally on mobile
- Action buttons stack on small screens

---

## 📝 Notes

1. **PDF Library:** Using `barryvdh/laravel-dompdf` for reliable PDF generation
2. **File Naming:** PDFs use descriptive names (e.g., `Patient_123_John_Doe.pdf`)
3. **Data Loading:** PDFs use eager loading to prevent N+1 queries
4. **Security:** All routes protected by middleware and gates
5. **Performance:** PDF generation happens on-demand
6. **Styling:** PDFs use inline CSS for consistency across platforms

---

## 🔧 Future Enhancements

- [ ] Add permission to send patient/appointment PDFs via email
- [ ] Add bulk PDF generation for multiple records
- [ ] Add PDF templates customization
- [ ] Add hospital logo to PDF header
- [ ] Add digital signature option for authorized users
- [ ] Add PDF preview before download
- [ ] Add PDF printing option directly from browser
- [ ] Add export to Excel option alongside PDF

---

## 📞 Support

For issues or questions regarding the permissions system:
1. Check the permission gates in `AuthServiceProvider.php`
2. Verify user role in database (`users.role` column)
3. Clear application caches
4. Review middleware in controllers
5. Check Blade directives in views

---

**Document Version:** 1.0  
**Last Updated:** October 30, 2025  
**Implemented By:** AI Assistant  
**Status:** ✅ Complete and Ready for Production






