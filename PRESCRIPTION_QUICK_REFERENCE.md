# 📋 Prescription CRUD - Quick Reference Card

## 🎯 Authorization Rules (At a Glance)

```
┌─────────────────────────────────────────────────────────────┐
│  ACTION     │ DOCTOR (OWNER) │ DOCTOR (OTHER) │ PHARMACIST  │
├─────────────────────────────────────────────────────────────┤
│  View       │      ✅ Yes     │     ✅ Yes      │   ✅ Yes    │
│  Create     │      ✅ Yes     │     ✅ Yes      │   ❌ No     │
│  Edit (P)   │      ✅ Yes     │     ❌ No       │   ❌ No     │
│  Edit (C)   │      ❌ No      │     ❌ No       │   ❌ No     │
│  Delete (P) │      ✅ Yes     │     ❌ No       │   ❌ No     │
│  Delete (C) │      ❌ No      │     ❌ No       │   ❌ No     │
│  Complete   │      ❌ No      │     ❌ No       │   ✅ Yes    │
└─────────────────────────────────────────────────────────────┘

Legend: (P) = Pending | (C) = Completed
```

---

## 🔐 Policy Methods

```php
// PrescriptionPolicy.php

viewAny()     → Check list access
view()        → Check single view
create()      → Check creation rights
update()      → Check edit rights (ownership + status)
delete()      → Check delete rights (ownership + status)
restore()     → Check restore rights (admin only)
forceDelete() → Check force delete (admin only)
```

---

## 🎨 UI Button States

### **Prescriptions List**

```
┌──────────────────────────────────────────────────┐
│ Status    │ Owner Dr. │ Other Dr. │ Pharmacist  │
├──────────────────────────────────────────────────┤
│ Pending   │ V E D     │ V 👨‍⚕️      │ V P         │
│ Completed │ V 🔒      │ V 👨‍⚕️      │ V           │
└──────────────────────────────────────────────────┘

V = View | E = Edit | D = Delete | P = Process
👨‍⚕️ = "Other doctor's" | 🔒 = "Completed"
```

### **Prescription Detail**

```
┌──────────────────────────────────────────────────┐
│ Status    │ Owner Dr. │ Other Dr. │ Pharmacist  │
├──────────────────────────────────────────────────┤
│ Pending   │ PDF E D B │ PDF B     │ PDF P B     │
│ Completed │ PDF B     │ PDF B     │ PDF B       │
└──────────────────────────────────────────────────┘

PDF = Export | E = Edit | D = Delete | B = Back | P = Process
```

---

## 💬 Flash Message Types

```css
✅ SUCCESS (Green)
   - Prescription created
   - Prescription updated
   - Prescription deleted
   - Auto-dismiss: 5 seconds

❌ ERROR (Red)
   - Authorization failed
   - Validation failed
   - Database errors
   - Auto-dismiss: 7 seconds

⚠️ WARNING (Yellow)
   - Status conflicts
   - Incomplete data
   - Auto-dismiss: 6 seconds

ℹ️ INFO (Blue)
   - General information
   - Help messages
   - Auto-dismiss: 5 seconds
```

---

## 🚨 Common Error Messages

```
Only doctors can edit prescriptions.
→ Role check failed

You can only edit your own prescriptions.
→ Ownership check failed

Cannot edit a completed prescription. It has already been processed.
→ Status check failed (completed)

Prescription #123 has been deleted successfully.
→ Delete success

Prescription updated successfully! The pharmacist will see the changes.
→ Update success
```

---

## 🛠️ Code Snippets

### **Controller Authorization**
```php
// In PrescriptionController.php
public function edit(Prescription $prescription)
{
    $this->authorize('update', $prescription);
    // ... rest of code
}
```

### **View Authorization**
```blade
<!-- In Blade templates -->
@can('update', $prescription)
    <button>Edit</button>
@endcan

@can('delete', $prescription)
    <button>Delete</button>
@endcan

@cannot('update', $prescription)
    <span>Locked</span>
@endcannot
```

### **Flash Messages**
```php
// Success
return redirect()->back()
    ->with('success', 'Action completed!');

// Error
return redirect()->back()
    ->with('error', 'Action failed!');
```

---

## 📊 Status Transitions

```
┌─────────┐
│ Pending │  ← Initial state (created by doctor)
└────┬────┘
     │
     │ Doctor can: Edit, Delete
     │ Pharmacist can: Process
     │
     ▼
┌───────────┐
│ Completed │  ← Final state (processed by pharmacist)
└───────────┘
     │
     │ Doctor can: View only (read-only)
     │ Pharmacist can: View only
     │
     ▼
  🔒 Locked
```

---

## 🔄 Workflow Overview

```
1. Doctor Creates Prescription
   ↓
2. Status = "Pending"
   ↓
3. Doctor can Edit/Delete
   ↓
4. Pharmacist Processes
   ↓
5. Status = "Completed"
   ↓
6. 🔒 Read-Only (No edits)
   ↓
7. Sales Recorded
   ↓
8. Stock Updated
```

---

## 🎨 Color Scheme

```css
Blue (#2563EB)     → View, Info
Green (#059669)    → Edit, Success
Red (#DC2626)      → Delete, Error, PDF
Yellow (#D97706)   → Warning, Pending
Gray (#4B5563)     → Disabled, Back
Purple (#7C3AED)   → Completed
```

---

## 📱 Responsive Breakpoints

```css
Mobile:  < 640px   → Stack buttons, full width
Tablet:  640-1024px → 2-column grid
Desktop: > 1024px  → Multi-column layout
```

---

## ⚡ Quick Commands

```bash
# Clear cache
php artisan optimize:clear

# Check routes
php artisan route:list --name=prescriptions

# Check policies
php artisan tinker
>>> Gate::allows('update', $prescription)

# Test authorization
>>> $user->can('update', $prescription)
```

---

## 🧪 Testing Checklist

```
✅ Create prescription
✅ Edit own pending
✅ Delete own pending
❌ Edit completed
❌ Delete completed
❌ Edit other doctor's
❌ Delete other doctor's
✅ Pharmacist view
✅ Pharmacist process
✅ Flash messages
✅ Button visibility
```

---

## 📁 Key Files

```
app/
├── Policies/
│   └── PrescriptionPolicy.php          ← Authorization logic
├── Http/Controllers/
│   └── PrescriptionController.php      ← CRUD operations
└── Providers/
    └── AuthServiceProvider.php         ← Policy registration

resources/views/
├── prescriptions/
│   ├── index.blade.php                 ← List page
│   ├── show.blade.php                  ← Detail page
│   ├── create.blade.php                ← Create form
│   └── edit.blade.php                  ← Edit form
└── layouts/
    └── app.blade.php                   ← Flash messages
```

---

## 🎯 Key Features

```
✅ Policy-based authorization
✅ Ownership validation
✅ Status-based restrictions
✅ Beautiful flash messages
✅ Detailed delete confirmations
✅ Responsive design
✅ Icon indicators
✅ Auto-dismiss notifications
✅ CSRF protection
✅ Audit trail ready
```

---

## 🔗 Related Routes

```php
// List all prescriptions
GET /prescriptions

// Show prescription detail
GET /prescriptions/{id}

// Show create form
GET /prescriptions/create

// Store new prescription
POST /prescriptions

// Show edit form
GET /prescriptions/{id}/edit

// Update prescription
PATCH /prescriptions/{id}

// Delete prescription
DELETE /prescriptions/{id}

// Export PDF
GET /prescriptions/{id}/pdf
```

---

## 📞 Need Help?

1. Check `PRESCRIPTION_CRUD_ENHANCEMENTS.md` for detailed info
2. Check `PRESCRIPTION_TESTING_GUIDE.md` for testing scenarios
3. Review `PrescriptionPolicy.php` for authorization rules
4. Check Laravel logs: `storage/logs/laravel.log`

---

**Version:** 1.0  
**Last Updated:** November 1, 2025  
**Status:** ✅ Production Ready

---

**Print this page and keep it handy!** 📋






