# How to Choose/Set User Roles

## 📍 WHERE ROLES ARE STORED:

The roles are defined in the **`users` table** in the **`role` column** as an **ENUM type**.

**Location:**
- **Database:** `hospitalmanagementsystem`
- **Table:** `users`
- **Column:** `role`
- **Type:** ENUM with 9 predefined values

## 🎯 Available Roles (ENUM Values):

1. `Admin`
2. `Receptionist`
3. `Doctor`
4. `Pharmacist`
5. `Lab_Technician`
6. `HR_Manager`
7. `Finance_Officer`
8. `Accountant`
9. `Nurse`

## 📝 How to Set Roles:

### Method 1: Via phpMyAdmin (Visual Interface)

1. **Open phpMyAdmin** → Select `hospitalmanagementsystem` database
2. **Click on `users` table**
3. **Click "Browse" tab**
4. **Click "Edit" button** next to the user you want to update
5. **In the `role` field:**
   - You'll see a dropdown with all available roles
   - Select the desired role from the dropdown
   - Click "Go" to save

### Method 2: Via phpMyAdmin (SQL Tab)

```sql
-- Set Admin role
UPDATE users SET role = 'Admin' WHERE id = 1;

-- Set Doctor role
UPDATE users SET role = 'Doctor' WHERE id = 2;

-- Set Receptionist role
UPDATE users SET role = 'Receptionist' WHERE id = 3;

-- Set Pharmacist role
UPDATE users SET role = 'Pharmacist' WHERE id = 4;

-- Set Lab Technician role
UPDATE users SET role = 'Lab_Technician' WHERE id = 5;

-- Set HR Manager role
UPDATE users SET role = 'HR_Manager' WHERE id = 6;

-- Set Finance Officer role
UPDATE users SET role = 'Finance_Officer' WHERE id = 7;

-- Set Accountant role
UPDATE users SET role = 'Accountant' WHERE id = 8;

-- Set Nurse role
UPDATE users SET role = 'Nurse' WHERE id = 9;
```

### Method 3: Via Laravel Command Line

```bash
# Set Admin role for user ID 1
php artisan users:set-roles --id=1 --role=Admin

# Set Doctor role for user by email
php artisan users:set-roles --email=abdalegureyguled@gmail.com --role=Doctor

# Set Receptionist role
php artisan users:set-roles --id=2 --role=Receptionist

# Set Pharmacist role
php artisan users:set-roles --id=3 --role=Pharmacist

# Set Lab Technician role
php artisan users:set-roles --id=4 --role=Lab_Technician

# Set HR Manager role
php artisan users:set-roles --id=5 --role=HR_Manager

# Set Finance Officer role
php artisan users:set-roles --id=6 --role=Finance_Officer

# Set Accountant role
php artisan users:set-roles --id=7 --role=Accountant

# Set Nurse role
php artisan users:set-roles --id=8 --role=Nurse
```

### Method 4: Via Laravel Tinker

```php
php artisan tinker

// Then in tinker:
$user = App\Models\User::find(1);
$user->role = 'Doctor';
$user->save();
```

## 🔍 To View Current Roles:

```sql
-- View all users with their roles
SELECT id, name, email, role, status FROM users ORDER BY id;

-- Count users by role
SELECT role, COUNT(*) as count FROM users GROUP BY role;
```

## 📁 Migration File Location:

The ENUM definition is in:
- **File:** `database/migrations/2024_01_01_000012_add_role_to_users_table.php`
- **Line 13:** Contains the full ENUM definition

## ✅ Quick Setup All Roles:

Run this command to ensure all roles exist in Spatie Permission system:
```bash
php artisan db:seed --class=RolesSeeder
```




