# Installation Guide - Receptionist Permissions & PDF Generation

## Quick Setup Instructions

### Step 1: Install Dependencies
Run this command in your terminal (Command Prompt or PowerShell):

```bash
composer update
```

**Note for Laragon users:** If `composer` is not recognized, use:
```bash
C:\laragon\bin\composer\composer.bat update
```

Or navigate to your project in Laragon's Terminal which has composer pre-configured.

### Step 2: Run Database Migrations
Apply the new patient price column migration:

```bash
php artisan migrate
```

### Step 3: Clear Application Caches
Clear any cached configurations:

```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### Step 4: Verify Installation
Check if dompdf is installed:

```bash
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
```

---

## What's Been Implemented

### ✅ Completed Features

1. **Granular Permission System**
   - 11 new permission gates for Patient and Appointment management
   - Role-based access control (RBAC)
   - Action-specific permissions (create, edit, view, delete, pdf)

2. **Patient Management**
   - Add price column to patients table
   - Complete CRUD with permission checks
   - PDF generation for patient records

3. **Appointment Management**
   - Full CRUD with permission checks
   - PDF generation for appointments
   - Status management (Doctor only)

4. **PDF Generation**
   - Professional patient PDF reports
   - Detailed appointment PDF reports
   - Hospital branding and styling
   - Color-coded status badges
   - Comprehensive information display

5. **UI Updates**
   - PDF download buttons with icons
   - Permission-gated action buttons
   - Enhanced patient detail view
   - Responsive design

---

## Receptionist Access

### ✓ Can Access:
- **Patients Module**
  - Create new patients
  - Edit patient information
  - View patient details
  - Delete patients
  - Generate patient PDFs

- **Appointments Module**
  - Schedule appointments
  - Edit/reschedule appointments
  - View all appointments
  - Cancel appointments
  - Generate appointment PDFs

### ✗ Cannot Access:
- Prescriptions
- Lab Tests
- Surgery
- Pharmacy/Inventory
- Admin Settings
- Doctor Dashboard
- Update appointment status (Doctor/Admin only)

---

## Testing the Implementation

### Test as Receptionist:

1. **Login** as a user with role 'Receptionist'

2. **Test Patient Management:**
   - Go to `/patients`
   - Click "Register Patient"
   - Fill form including the new "Price" field
   - Save and verify
   - View patient details
   - Click "Download PDF" button
   - Verify PDF downloads correctly
   - Edit patient and update price
   - Test delete functionality

3. **Test Appointment Management:**
   - Go to `/appointments`
   - Click "Schedule Appointment"
   - Create new appointment
   - View appointment details
   - Click "Download PDF" button
   - Verify PDF downloads correctly
   - Edit appointment
   - Test status update (should be blocked for Receptionist)

4. **Test Restrictions:**
   - Try to access `/prescriptions` - should be denied
   - Try to access `/lab-tests` - should be denied
   - Try to access `/admin` routes - should be denied

---

## Files Created/Modified

### New Files:
- `database/migrations/2025_10_30_000200_add_price_to_patients_table.php`
- `resources/views/admin/patients/pdf.blade.php`
- `resources/views/appointments/pdf.blade.php`
- `RECEPTIONIST_PERMISSIONS.md`
- `INSTALLATION_GUIDE.md`

### Modified Files:
- `composer.json` - Added dompdf dependency
- `app/Providers/AuthServiceProvider.php` - Added 11 permission gates
- `app/Models/Patient.php` - Added price to fillable
- `app/Http/Controllers/PatientController.php` - Granular permissions + PDF method
- `app/Http/Controllers/AppointmentController.php` - Granular permissions + PDF method
- `resources/views/admin/patients/create.blade.php` - Added price field
- `resources/views/admin/patients/edit.blade.php` - Complete form with price
- `resources/views/admin/patients/show.blade.php` - Enhanced detail view + PDF button
- `resources/views/admin/patients/index.blade.php` - Permission-gated actions + PDF link
- `resources/views/appointments/index.blade.php` - PDF download link
- `resources/views/appointments/show.blade.php` - PDF download button
- `routes/web.php` - Added PDF routes

---

## Troubleshooting

### Issue: Composer not found
**Solution:** Use Laragon's terminal or full path:
```bash
C:\laragon\bin\composer\composer.bat update
```

### Issue: PDF not downloading
**Solution:** 
1. Check if dompdf is installed: `composer show barryvdh/laravel-dompdf`
2. Clear caches: `php artisan config:clear`
3. Check permission gates in `AuthServiceProvider.php`

### Issue: Permission denied errors
**Solution:**
1. Verify user role in database: `SELECT role FROM users WHERE id=?`
2. Clear config cache: `php artisan config:clear`
3. Check middleware in controllers

### Issue: Price field not showing
**Solution:**
1. Run migrations: `php artisan migrate`
2. Check if column exists: Look in phpMyAdmin or database tool
3. Clear view cache: `php artisan view:clear`

### Issue: PDF styling broken
**Solution:**
- PDFs use inline CSS which should work automatically
- Verify the PDF view files exist in `resources/views/`

---

## Next Steps

After installation:

1. ✅ Run `composer update`
2. ✅ Run `php artisan migrate`
3. ✅ Clear caches
4. ✅ Test as Receptionist user
5. ✅ Verify PDF generation works
6. ✅ Test all CRUD operations
7. ✅ Verify permissions are enforced

---

## Support & Documentation

- **Full Documentation:** See `RECEPTIONIST_PERMISSIONS.md`
- **Permission Gates:** `app/Providers/AuthServiceProvider.php`
- **Controllers:** `app/Http/Controllers/`
- **Views:** `resources/views/`

---

**Status:** ✅ Ready to Install and Test
**Version:** 1.0
**Date:** October 30, 2025






