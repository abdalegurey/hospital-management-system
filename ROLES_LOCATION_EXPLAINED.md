# User Roles - Exact Storage Location

## 📍 WHERE ROLES ARE STORED:

### **Primary Location: `users` Table**
- **Database:** `hospitalmanagementsystem`
- **Table:** `users`
- **Column:** `role`
- **Type:** ENUM
- **Definition:** See migration file: `database/migrations/2024_01_01_000012_add_role_to_users_table.php` (Line 13)

```sql
-- Column Definition:
role ENUM(
    'Admin', 
    'Receptionist', 
    'Doctor', 
    'Pharmacist', 
    'Lab_Technician', 
    'HR_Manager', 
    'Finance_Officer', 
    'Accountant', 
    'Nurse'
) NULL DEFAULT NULL
```

### **Secondary Location: Spatie Permission Tables (Auto-Synced)**
- **Table:** `roles` - Contains role definitions
- **Table:** `model_has_roles` - Links users to roles
- **Auto-Sync:** When you set `users.role`, it automatically syncs to Spatie tables

## 🔍 To View Roles in phpMyAdmin:

```sql
-- View all users with roles
SELECT id, name, email, role, status FROM users;

-- View Spatie roles
SELECT * FROM roles;

-- View user-role mappings
SELECT * FROM model_has_roles;
```

## ✏️ To Set Roles in phpMyAdmin:

```sql
-- Set role for user ID 1
UPDATE users SET role = 'Admin' WHERE id = 1;

-- Set role for user ID 2
UPDATE users SET role = 'Doctor' WHERE id = 2;

-- Set role for specific email
UPDATE users SET role = 'Receptionist' WHERE email = 'abdalegureyguled@gmail.com';
```

## 📁 File Locations:

1. **Migration File:** `database/migrations/2024_01_01_000012_add_role_to_users_table.php`
   - Line 13: ENUM definition

2. **Model File:** `app/Models/User.php`
   - Line 33: `'role'` in `$fillable` array
   - Lines 57-68: Auto-sync on create/update
   - Lines 73-86: `syncSpatieRoleFromColumn()` method

## ✅ Available Role Values:

1. `Admin` - Full system access
2. `Receptionist` - Front desk operations
3. `Doctor` - Medical staff
4. `Pharmacist` - Pharmacy operations
5. `Lab_Technician` - Laboratory operations
6. `HR_Manager` - Human resources
7. `Finance_Officer` - Financial operations
8. `Accountant` - Accounting operations
9. `Nurse` - Nursing staff

## 📝 Summary:

**The `role` column is in the `users` table** in your database. It's currently NULL for your existing users. You can set it directly in phpMyAdmin using the SQL UPDATE command shown above.
