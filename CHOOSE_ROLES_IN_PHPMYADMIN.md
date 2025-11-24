# How to Choose Roles in phpMyAdmin

## 📍 WHERE ROLES ARE STORED:

The roles are in the **`users` table**, **`role` column** as an **ENUM** type.

**Location:**
- Database: `hospitalmanagementsystem`
- Table: `users`
- Column: `role`
- Type: ENUM (dropdown with 9 options)

## 🎯 All Available Roles:

1. **Admin** - Full system access
2. **Receptionist** - Front desk operations
3. **Doctor** - Medical staff
4. **Pharmacist** - Pharmacy operations
5. **Lab_Technician** - Laboratory operations
6. **HR_Manager** - Human resources
7. **Finance_Officer** - Financial operations
8. **Accountant** - Accounting operations
9. **Nurse** - Nursing staff

## 📝 Step-by-Step: How to Choose Role in phpMyAdmin

### Method 1: Edit via Browse Tab (Easiest)

1. **Open phpMyAdmin** → Select `hospitalmanagementsystem` database
2. **Click on `users` table** in the left sidebar
3. **Click "Browse" tab** (already selected)
4. **Find the user** you want to edit
5. **Click "Edit" button** (pencil icon) next to the user
6. **In the `role` field:**
   - You'll see a **dropdown menu** with all 9 role options
   - Click the dropdown arrow ▼
   - Select the role you want (e.g., "Doctor", "Receptionist", "Admin", etc.)
7. **Click "Go" button** at the bottom to save

### Method 2: Edit Inline (Quick Edit)

1. **Open phpMyAdmin** → Select `hospitalmanagementsystem` database
2. **Click on `users` table**
3. **Click "Browse" tab**
4. **Click directly on the `role` cell** for the user you want to edit
5. **A dropdown will appear** with all available roles
6. **Select the role** from the dropdown
7. **Press Enter** or click the checkmark ✓ to save

### Method 3: SQL Tab (Direct SQL)

1. **Open phpMyAdmin** → Select `hospitalmanagementsystem` database
2. **Click on `users` table**
3. **Click "SQL" tab**
4. **Enter this SQL query:**

```sql
-- Set Doctor role for user ID 1
UPDATE users SET role = 'Doctor' WHERE id = 1;

-- Set Receptionist role for user ID 2
UPDATE users SET role = 'Receptionist' WHERE id = 2;

-- Set Pharmacist role for user ID 3
UPDATE users SET role = 'Pharmacist' WHERE id = 3;

-- Set Lab_Technician role
UPDATE users SET role = 'Lab_Technician' WHERE id = 4;

-- Set HR_Manager role
UPDATE users SET role = 'HR_Manager' WHERE id = 5;

-- Set Finance_Officer role
UPDATE users SET role = 'Finance_Officer' WHERE id = 6;

-- Set Accountant role
UPDATE users SET role = 'Accountant' WHERE id = 7;

-- Set Nurse role
UPDATE users SET role = 'Nurse' WHERE id = 8;
```

5. **Click "Go" button** to execute

### Method 4: Via Laravel Command (Recommended)

```bash
# Set Doctor role for user ID 1
php artisan users:set-roles --id=1 --role=Doctor

# Set Receptionist role for user ID 2
php artisan users:set-roles --id=2 --role=Receptionist

# Set Pharmacist role for user by email
php artisan users:set-roles --email=user@example.com --role=Pharmacist

# Set Lab_Technician role
php artisan users:set-roles --id=3 --role=Lab_Technician

# Set HR_Manager role
php artisan users:set-roles --id=4 --role=HR_Manager

# Set Finance_Officer role
php artisan users:set-roles --id=5 --role=Finance_Officer

# Set Accountant role
php artisan users:set-roles --id=6 --role=Accountant

# Set Nurse role
php artisan users:set-roles --id=7 --role=Nurse
```

## ✅ Quick SQL to Set All Roles:

```sql
-- Set roles for all existing users (customize as needed)
UPDATE users SET role = 'Admin' WHERE id = 1;
UPDATE users SET role = 'Doctor' WHERE id = 2;
UPDATE users SET role = 'Receptionist' WHERE id = 3;
UPDATE users SET role = 'Pharmacist' WHERE id = 4;
UPDATE users SET role = 'Lab_Technician' WHERE id = 5;
UPDATE users SET role = 'HR_Manager' WHERE id = 6;
UPDATE users SET role = 'Finance_Officer' WHERE id = 7;
UPDATE users SET role = 'Accountant' WHERE id = 8;
UPDATE users SET role = 'Nurse' WHERE id = 9;
```

## 🔍 Verify Roles Are Set:

```sql
-- View all users with their roles
SELECT id, name, email, role, status FROM users ORDER BY id;
```

## 📁 Migration File:

The ENUM definition with all 9 roles is in:
- **File:** `database/migrations/2024_01_01_000012_add_role_to_users_table.php`
- **Line 13:** `$table->enum('role', ['Admin', 'Receptionist', 'Doctor', 'Pharmacist', 'Lab_Technician', 'HR_Manager', 'Finance_Officer', 'Accountant', 'Nurse'])`

## 🎯 Summary:

**The `role` column is an ENUM type**, which means when you click to edit it in phpMyAdmin, you'll see a **dropdown menu** with all 9 role options. Simply:
1. Click on the `role` cell
2. Select from the dropdown
3. Save

**All roles are now available and ready to use!** ✅




