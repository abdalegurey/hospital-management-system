# Storage Link Setup Instructions

## Problem
Radiology images are not displaying because the storage symlink is missing.

## Solution
Create a symbolic link from `public/storage` to `storage/app/public`:

### For Windows (Laragon/XAMPP):
1. Open Command Prompt or PowerShell as Administrator
2. Navigate to your project directory:
   ```
   cd "C:\laragon\www\hospital management system"
   ```
3. Run the Laravel command:
   ```
   php artisan storage:link
   ```

### Manual Method (if artisan command doesn't work):
1. Open Command Prompt as Administrator
2. Navigate to the `public` folder:
   ```
   cd "C:\laragon\www\hospital management system\public"
   ```
3. Create the symlink:
   ```
   mklink /D storage ..\storage\app\public
   ```

### Verify:
After creating the symlink, you should see a `storage` folder in the `public` directory that links to `storage/app/public`.

### Alternative (if symlink doesn't work):
If you cannot create symlinks, you can:
1. Copy the `storage/app/public` folder to `public/storage`
2. Keep it in sync manually, OR
3. Configure your web server to serve files from `storage/app/public` directly
























