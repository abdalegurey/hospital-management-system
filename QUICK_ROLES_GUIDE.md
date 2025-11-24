# Quick Guide: Where Roles Are Stored

## 📍 Location:
**Database:** `hospitalmanagementsystem`  
**Table:** `users`  
**Column:** `role`  
**Type:** ENUM with 9 values

## 🔧 Set Roles via Command Line:

```bash
# Set Admin role for user ID 1
php artisan users:set-roles --id=1 --role=Admin

# Set Doctor role for user by email
php artisan users:set-roles --email=abdalegureyguled@gmail.com --role=Doctor

# Set Receptionist role
php artisan users:set-roles --id=2 --role=Receptionist
```

## 🔧 Set Roles via phpMyAdmin (SQL):

```sql
UPDATE users SET role = 'Admin' WHERE id = 1;
UPDATE users SET role = 'Doctor' WHERE id = 2;
```

## ✅ Valid Roles:
`Admin`, `Receptionist`, `Doctor`, `Pharmacist`, `Lab_Technician`, `HR_Manager`, `Finance_Officer`, `Accountant`, `Nurse`

## 📁 Migration File:
`database/migrations/2024_01_01_000012_add_role_to_users_table.php` - Line 13 contains the ENUM definition.




