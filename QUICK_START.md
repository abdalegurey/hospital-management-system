# Quick Start Guide - Hospital Management System

## ⚠️ Important: You need to set up the database first!

The error you're seeing is because the database doesn't exist yet. Follow these steps:

### Step 1: Create the Database

Open **Laragon** (or your MySQL tool) and:

1. Click on "Database" in Laragon
2. Create a new database named: `hospitalmanagementsystem`

### Step 2: Update .env file

Open the `.env` file in your project and make sure these lines are correct:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hospitalmanagementsystem
DB_USERNAME=root
DB_PASSWORD=
```

### Step 3: Run Migrations

Open your terminal in the project folder and run:

```bash
php artisan migrate
```

### Step 4: Seed the Database

```bash
php artisan db:seed
```

This will create:
- Admin user: `admin@hospital.com` / `password`
- 3 doctors with sample data
- Sample patients and medicines

### Step 5: Start the Server

```bash
php artisan serve
```

### Step 6: Login

Open your browser and go to: `http://localhost:8000`

Login with:
- Email: `admin@hospital.com`
- Password: `password`

### Sidebar Navigation

Now all the dashboard links should work:
- ✅ Dashboard - Shows stats and recent appointments
- ✅ Patients - Patient management
- ✅ Doctors - Doctor management  
- ✅ Appointments - Appointment scheduling
- 🔧 Other modules (Pharmacy, Lab, Surgery) - Coming soon

---

## Quick Troubleshooting

### Error: "No connection could be made"
→ Make sure MySQL is running in Laragon

### Error: "Table doesn't exist"
→ Run `php artisan migrate` again

### Error: "Can't find views"
→ The dashboard views have been created. Check if files exist in:
- `resources/views/admin/dashboard.blade.php`
- `resources/views/doctor/dashboard.blade.php`
- `resources/views/receptionist/dashboard.blade.php`

---

After completing these steps, refresh your browser and click on any sidebar link. Everything should work!
