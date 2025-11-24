# Complete List of All Available User Roles

## ✅ All 9 Roles (ENUM Values in Database):

1. **Admin** - Full system access, manages all modules
2. **Receptionist** - Patient registration, appointment scheduling, payments
3. **Doctor** - Medical staff, prescriptions, lab requests, surgeries
4. **Pharmacist** - Pharmacy operations, medicine dispensing
5. **Lab_Technician** - Laboratory operations, lab test processing
6. **HR_Manager** - Human resources management
7. **Finance_Officer** - Financial operations and management
8. **Accountant** - Accounting operations and reports
9. **Nurse** - Nursing staff, patient care

## 📍 Storage Location:

**Database:** `hospitalmanagementsystem`  
**Table:** `users`  
**Column:** `role`  
**Type:** ENUM

**Migration File:** `database/migrations/2024_01_01_000012_add_role_to_users_table.php` (Line 13)

**Spatie Permission Tables:**
- `roles` table - Contains role definitions
- `model_has_roles` table - Links users to roles

## 🎯 Quick Set Role Commands:

```bash
php artisan users:set-roles --id=1 --role=Admin
php artisan users:set-roles --id=2 --role=Doctor
php artisan users:set-roles --id=3 --role=Receptionist
php artisan users:set-roles --id=4 --role=Pharmacist
php artisan users:set-roles --id=5 --role=Lab_Technician
php artisan users:set-roles --id=6 --role=HR_Manager
php artisan users:set-roles --id=7 --role=Finance_Officer
php artisan users:set-roles --id=8 --role=Accountant
php artisan users:set-roles --id=9 --role=Nurse
```

## ✅ Status:

All roles are now seeded and available in both:
- `users.role` column (ENUM)
- Spatie Permission `roles` table

You can now choose any of these 9 roles from the dropdown in phpMyAdmin! ✅




