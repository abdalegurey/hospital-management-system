# User Role Storage Locations

## Where Roles Are Stored:

### 1. **Primary Location: `users` table**
- **Column:** `role` (ENUM type)
- **Location:** `users.role`
- **Available Values:**
  - `Admin`
  - `Receptionist`
  - `Doctor`
  - `Pharmacist`
  - `Lab_Technician`
  - `HR_Manager`
  - `Finance_Officer`
  - `Accountant`
  - `Nurse`

### 2. **Spatie Permission System (Synchronized)**
- **Table:** `model_has_roles` (polymorphic pivot table)
- **Table:** `roles` (role definitions)
- **How it works:**
  - When you set `user->role = 'Admin'`, it automatically syncs to Spatie roles
  - The `User` model's `syncSpatieRoleFromColumn()` method handles this
  - Runs automatically on user create/update (via model events)

## To Set a User Role:

### Via Laravel/Eloquent:
```php
$user = User::find(1);
$user->role = 'Admin';
$user->save(); // Automatically syncs to Spatie roles
```

### Via SQL (phpMyAdmin):
```sql
UPDATE users SET role = 'Admin' WHERE id = 1;
```

### Available Roles:
- `Admin` - Full system access
- `Receptionist` - Front desk operations
- `Doctor` - Medical staff
- `Pharmacist` - Pharmacy operations
- `Lab_Technician` - Laboratory operations
- `HR_Manager` - Human resources
- `Finance_Officer` - Financial operations
- `Accountant` - Accounting operations
- `Nurse` - Nursing staff

## Migration Files:
- `2024_01_01_000000_create_all_tables.php` - Creates `role` column as string
- `2024_01_01_000012_add_role_to_users_table.php` - Adds `role` as ENUM
- `2025_11_05_152800_update_users_role_enum_add_hr_finance_roles.php` - Updates enum values

## Model Events:
The `User` model automatically syncs the `role` column to Spatie roles on:
- User creation
- User update (when `role` column changes)

This means both systems stay in sync automatically!




