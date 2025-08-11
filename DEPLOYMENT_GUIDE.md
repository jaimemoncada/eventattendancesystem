# 🚀 Attendance System - Online Deployment Guide

## Quick Deploy to Online Host

### Step 1: Upload Files
1. **Compress** your attendance system folder into a ZIP file
2. **Upload** the ZIP file to your web hosting account
3. **Extract** the files to your domain's public folder (usually `public_html` or `www`)

### Step 2: Database Setup
1. **Login** to your hosting control panel (cPanel, Plesk, etc.)
2. **Create** a new MySQL database
3. **Create** a database user and assign it to the database
4. **Note down** the database details:
   - Database Name
   - Database Username  
   - Database Password
   - Database Host (usually `localhost`)

### Step 3: Import Database
1. **Go to** phpMyAdmin in your hosting control panel
2. **Select** your newly created database
3. **Click** Import tab
4. **Upload** the file: `database/attendance_system.sql`
5. **Click** Go to import

### Step 4: Configure Database Connection
**Option A: Use Setup Script (Recommended)**
1. **Visit** `http://yourdomain.com/setup.php` in your browser
2. **Fill in** your database details
3. **Click** "Update Configuration"
4. **Delete** `setup.php` file for security

**Option B: Manual Configuration**
1. **Edit** `config/config.php` file
2. **Update** the production database settings:
   ```php
   define('DB_HOST', 'localhost');           // Your database host
   define('DB_NAME', 'your_database_name');  // Your database name
   define('DB_USER', 'your_username');       // Your database username
   define('DB_PASS', 'your_password');       // Your database password
   ```

### Step 5: Set File Permissions
Set these folders to **755** or **777** permissions:
- `admin/uploads/`
- `admin/uploads/backgrounds/`
- `admin/uploads/csv/`
- `admin/uploads/profile_photos/`
- `admin/uploads/system_logos/`
- `admin/uploads/event_logos/`
- `assets/photos/`

### Step 6: Test Your Installation
1. **Visit** your website: `http://yourdomain.com`
2. **Test** the login page: `http://yourdomain.com/login.php`
3. **Default credentials**:
   - Username: `admin`
   - Password: `admin123`

### Step 7: Security (Important!)
1. **Delete** `setup.php` file
2. **Change** the default admin password
3. **Update** any default settings in the admin panel

---

## 🔧 Features That Work Automatically

✅ **Auto Environment Detection** - Automatically detects local vs online hosting
✅ **Auto URL Detection** - Automatically sets correct BASE_URL for your domain
✅ **Auto Path Detection** - Works in root domain or subdirectories
✅ **Auto HTTPS Detection** - Automatically uses HTTPS if available
✅ **Cross-Platform Paths** - Works on Windows, Linux, and Unix servers
✅ **Upload Directory Creation** - Automatically creates required folders

---

## 🆘 Troubleshooting

### Database Connection Issues
- Verify database credentials are correct
- Check if database server is running
- Ensure database user has proper permissions

### File Upload Issues
- Check folder permissions (755 or 777)
- Verify upload_max_filesize in PHP settings
- Ensure max_execution_time is sufficient

### URL/Path Issues
- The system auto-detects URLs and paths
- If issues persist, manually set BASE_URL in config.php

### Permission Issues
- Set upload folders to 755 or 777
- Ensure web server can write to upload directories

---

## 📞 Support

If you encounter any issues:
1. Check the troubleshooting section above
2. Verify all steps were followed correctly
3. Check your hosting provider's PHP and MySQL versions
4. Contact your hosting provider for server-specific issues

---

**🎉 Congratulations!** Your attendance system should now be running online!

Remember to change default passwords and configure the system according to your needs.
