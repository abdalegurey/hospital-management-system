-- View all available roles in the users.role ENUM column
SHOW COLUMNS FROM users WHERE Field = 'role';

-- View all roles in Spatie Permission system
SELECT * FROM roles ORDER BY name;

-- View all users with their current roles
SELECT id, name, email, role, status FROM users ORDER BY id;

-- Example: Set Doctor role for user
UPDATE users SET role = 'Doctor' WHERE id = 1;

-- Example: Set Receptionist role for user
UPDATE users SET role = 'Receptionist' WHERE id = 2;

-- Example: Set Lab_Technician role for user
UPDATE users SET role = 'Lab_Technician' WHERE id = 3;

-- Example: Set Pharmacist role for user
UPDATE users SET role = 'Pharmacist' WHERE id = 4;

-- Example: Set Admin role for user
UPDATE users SET role = 'Admin' WHERE id = 5;

-- Example: Set HR_Manager role for user
UPDATE users SET role = 'HR_Manager' WHERE id = 6;

-- Example: Set Finance_Officer role for user
UPDATE users SET role = 'Finance_Officer' WHERE id = 7;

-- Example: Set Accountant role for user
UPDATE users SET role = 'Accountant' WHERE id = 8;

-- Example: Set Nurse role for user
UPDATE users SET role = 'Nurse' WHERE id = 9;

-- View all available role options (ENUM values)
SELECT DISTINCT role FROM users WHERE role IS NOT NULL;




