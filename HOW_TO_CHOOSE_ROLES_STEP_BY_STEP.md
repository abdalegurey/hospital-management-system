# Step-by-Step Guide: How to Choose Roles in phpMyAdmin

## 🎯 ALL AVAILABLE ROLES (9 Options):

1. **Admin**
2. **Receptionist**  
3. **Doctor**
4. **Pharmacist**
5. **Lab_Technician** (Lab Technician)
6. **HR_Manager**
7. **Finance_Officer**
8. **Accountant**
9. **Nurse**

## 📍 WHERE TO FIND ROLES:

The roles are stored in the **`users` table**, **`role` column**.

**Location:**
- Database: `hospitalmanagementsystem`
- Table: `users`  
- Column: `role`
- Type: ENUM (dropdown with 9 options)

## ✅ METHOD 1: Edit via phpMyAdmin Browse Tab (Visual Dropdown)

### Step-by-Step:

1. **Open phpMyAdmin** in your browser
2. **Select database:** Click `hospitalmanagementsystem` in the left sidebar
3. **Click on `users` table** in the left sidebar
4. **Click "Browse" tab** (should already be selected)
5. **Find the user** you want to edit (by ID, name, or email)
6. **Click "Edit" button** (pencil icon ✏️) next to that user
7. **Scroll down to find the `role` field**
8. **Click the dropdown arrow** ▼ next to the `role` field
9. **You will see all 9 roles in the dropdown:**
   - Admin
   - Receptionist
   - Doctor
   - Pharmacist
   - Lab_Technician
   - HR_Manager
   - Finance_Officer
   - Accountant
   - Nurse
10. **Click on the role** you want (e.g., "Doctor", "Receptionist")
11. **Click "Go" button** at the bottom to save

## ✅ METHOD 2: Edit Inline (Quick)

1. **Open phpMyAdmin** → Select `hospitalmanagementsystem` → Click `users` table
2. **Click "Browse" tab**
3. **Click directly on the `role` cell** for the user you want to edit
4. **A dropdown will appear** showing all 9 role options
5. **Click on the role** you want from the dropdown
6. **Press Enter** or click the checkmark ✓ to save

## ✅ METHOD 3: SQL Tab (Copy & Paste)

1. **Open phpMyAdmin** → Select `hospitalmanagementsystem` database
2. **Click on `users` table**
3. **Click "SQL" tab** at the top
4. **Copy and paste one of these SQL commands:**

```sql
-- Set Doctor role for user ID 1
UPDATE users SET role = 'Doctor' WHERE id = 1;

-- Set Receptionist role for user ID 2
UPDATE users SET role = 'Receptionist' WHERE id = 2;

-- Set Lab_Technician role for user ID 3
UPDATE users SET role = 'Lab_Technician' WHERE id = 3;

-- Set Pharmacist role for user ID 4
UPDATE users SET role = 'Pharmacist' WHERE id = 4;

-- Set Admin role
UPDATE users SET role = 'Admin' WHERE id = 5;

-- Set HR_Manager role
UPDATE users SET role = 'HR_Manager' WHERE id = 6;

-- Set Finance_Officer role
UPDATE users SET role = 'Finance_Officer' WHERE id = 7;

-- Set Accountant role
UPDATE users SET role = 'Accountant' WHERE id = 8;

-- Set Nurse role
UPDATE users SET role = 'Nurse' WHERE id = 9;
```

5. **Click "Go" button** to execute

## ✅ METHOD 4: Laravel Command Line (Fastest)

```bash
# Set Doctor role
php artisan users:set-roles --id=1 --role=Doctor

# Set Receptionist role
php artisan users:set-roles --id=2 --role=Receptionist

# Set Lab_Technician role
php artisan users:set-roles --id=3 --role=Lab_Technician

# Set Pharmacist role
php artisan users:set-roles --id=4 --role=Pharmacist

# Set Admin role
php artisan users:set-roles --id=5 --role=Admin

# Set HR_Manager role
php artisan users:set-roles --id=6 --role=HR_Manager

# Set Finance_Officer role
php artisan users:set-roles --id=7 --role=Finance_Officer

# Set Accountant role
php artisan users:set-roles --id=8 --role=Accountant

# Set Nurse role
php artisan users:set-roles --id=9 --role=Nurse
```

## 🔍 Verify Roles Are Available:

Run this SQL in phpMyAdmin SQL tab:

```sql
-- Show ENUM values for role column
SHOW COLUMNS FROM users WHERE Field = 'role';

-- Show all roles in Spatie Permission system
SELECT * FROM roles ORDER BY name;

-- Show all users with their roles
SELECT id, name, email, role, status FROM users ORDER BY id;
```

## ✅ QUICK REFERENCE:

| Role Value | Description |
|-----------|-------------|
| `Admin` | Full system access |
| `Receptionist` | Front desk operations |
| `Doctor` | Medical staff |
| `Pharmacist` | Pharmacy operations |
| `Lab_Technician` | Laboratory operations |
| `HR_Manager` | Human resources |
| `Finance_Officer` | Financial operations |
| `Accountant` | Accounting operations |
| `Nurse` | Nursing staff |

## 🎯 TIP:

In phpMyAdmin, when you click on the `role` field to edit, you should see a **dropdown menu** with all 9 roles listed. If you don't see the dropdown, use the SQL method or Laravel command instead.

**All roles are ready to use!** ✅




