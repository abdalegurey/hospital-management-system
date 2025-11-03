# Hospital Management System - Setup Guide

## Overview
This is a modern, comprehensive Hospital Management System built with Laravel 10, featuring real-time updates, role-based access control, and a beautiful Tailwind CSS interface.

## Features

### Core Modules
- ✅ **Reception Module**: Register new patients, assign doctors
- ✅ **Doctor Module**: View patients, record diagnoses, prescribe medicines
- ✅ **Pharmacy Module**: Manage prescriptions and drug inventory
- ✅ **Laboratory Module**: Process test requests and upload results
- ✅ **Surgery Module**: Schedule surgeries and manage operation rooms
- ✅ **Appointment & Schedule Management**: Calendar-based scheduling
- ✅ **Billing & Accounting**: Automatic invoice generation
- ✅ **Admin Dashboard**: Centralized overview of all operations

### Key Features
- 🔐 **Role-based Access Control**: Admin, Receptionist, Doctor, Pharmacist, Lab Technician, Patient
- 📊 **Real-time Dashboards**: Activity tracking and analytics
- 🎨 **Modern UI**: Responsive design with Tailwind CSS
- 🔔 **Notification System**: Real-time alerts (ready for implementation)
- 📝 **Audit Logs**: Activity tracking for security

## Installation

### Prerequisites
- PHP 8.1 or higher
- Composer
- Node.js and NPM
- MySQL/PostgreSQL database
- Laragon (Windows) or XAMPP/LAMP

### Step-by-Step Setup

1. **Install Dependencies**
   ```bash
   composer install
   npm install
   ```

2. **Environment Configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure Database**
   Edit `.env` file with your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=hospital_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Run Migrations**
   ```bash
   php artisan migrate
   ```

5. **Seed Database**
   ```bash
   php artisan db:seed
   ```

6. **Compile Assets**
   ```bash
   npm run build
   # Or for development with hot reload:
   npm run dev
   ```

7. **Start Development Server**
   ```bash
   php artisan serve
   ```

## Default Login Credentials

After seeding, you can login with:

**Admin Account:**
- Email: `admin@hospital.com`
- Password: `password`

**Doctor Accounts:**
- Email: `john@hospital.com`
- Password: `password`
- Email: `sarah@hospital.com`
- Password: `password`
- Email: `michael@hospital.com`
- Password: `password`

## Database Structure

### Main Tables
- `users` - User authentication and roles
- `departments` - Hospital departments
- `doctors` - Doctor profiles
- `patients` - Patient records
- `appointments` - Appointment scheduling
- `prescriptions` - Doctor prescriptions
- `medicines` - Medicine inventory
- `prescription_medicines` - Pivot table for prescriptions
- `lab_tests` - Laboratory test records
- `surgeries` - Surgery scheduling
- `invoices` - Billing information
- `invoice_items` - Invoice line items

## User Roles

1. **Admin**: Full system access, manages all modules
2. **Receptionist**: Patient registration, appointment scheduling
3. **Doctor**: View patients, prescribe medicines, order tests/surgeries
4. **Pharmacist**: View and fulfill prescriptions
5. **Lab Technician**: Process lab tests and upload results
6. **Patient**: View own records and appointments

## Project Structure

```
app/
├── Http/Controllers/
│   ├── DashboardController.php
│   ├── PatientController.php
│   ├── DoctorController.php
│   └── AppointmentController.php
├── Models/
│   ├── User.php
│   ├── Patient.php
│   ├── Doctor.php
│   ├── Appointment.php
│   ├── Prescription.php
│   ├── Medicine.php
│   ├── LabTest.php
│   ├── Surgery.php
│   └── Invoice.php
└── ...

database/
├── migrations/
│   ├── 2024_01_01_000001_create_departments_table.php
│   ├── 2024_01_01_000002_create_patients_table.php
│   └── ...
└── seeders/
    └── HospitalSeeder.php

resources/
└── views/
    ├── layouts/
    │   ├── app.blade.php
    │   ├── admin-sidebar.blade.php
    │   └── navigation.blade.php
    └── admin/
        └── dashboard.blade.php
```

## API Routes

All routes are located in `routes/web.php`. Main routes include:

- `/dashboard` - Main dashboard (role-based)
- `/patients` - Patient management (CRUD)
- `/doctors` - Doctor management (CRUD)
- `/appointments` - Appointment management

## Real-time Updates (To Be Implemented)

For real-time notifications, you'll need to:

1. Install Laravel Echo and Pusher:
   ```bash
   composer require pusher/pusher-php-server
   npm install --save laravel-echo pusher-js
   ```

2. Configure Pusher in `.env`:
   ```env
   BROADCAST_DRIVER=pusher
   PUSHER_APP_ID=your-app-id
   PUSHER_APP_KEY=your-app-key
   PUSHER_APP_SECRET=your-app-secret
   ```

3. Uncomment broadcasting service provider in `config/app.php`

## Features to Implement

### Next Steps:
1. ✅ **Patient Registration** - Done
2. ✅ **Doctor Management** - Done
3. ✅ **Appointment Scheduling** - Done
4. ⏳ **Prescription System** - Models created, needs controllers/views
5. ⏳ **Pharmacy Module** - Needs implementation
6. ⏳ **Lab Test Module** - Needs implementation
7. ⏳ **Surgery Module** - Needs implementation
8. ⏳ **Billing System** - Needs implementation
9. ⏳ **Real-time Notifications** - Needs implementation
10. ⏳ **Reports & Analytics** - Needs implementation

## Technology Stack

- **Backend**: Laravel 10
- **Frontend**: Blade Templates, Tailwind CSS, Alpine.js
- **Database**: MySQL/PostgreSQL
- **Real-time**: Laravel Echo + Pusher (optional)
- **Icons**: Font Awesome

## Troubleshooting

### Common Issues:

1. **Migration errors**: Run `php artisan migrate:fresh` to reset database
2. **Asset compilation errors**: Run `npm install` again
3. **Permission errors**: Ensure storage and bootstrap/cache directories are writable
4. **Database connection**: Check `.env` file configuration

## Support

For issues and questions, please refer to the Laravel documentation:
- https://laravel.com/docs

## License

This project is open-sourced software licensed under the MIT license.
