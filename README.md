# Event Attendance System - Foundation Day

A comprehensive event attendance system built with PHP and MySQL for managing Foundation Day events. This system provides RFID-based check-in/check-out functionality, visitor management, and detailed reporting capabilities.

## 🚀 Quick Online Deployment

**Deploy to any hosting provider in 3 simple steps:**

1. **Upload**: Zip and upload all files to your hosting
2. **Database**: Create a MySQL database in your control panel  
3. **Auto-Setup**: Visit `yourdomain.com/system_check.php?auto_fix=1`

✅ **Zero configuration needed** - the system automatically adapts to your hosting environment!

📖 **Detailed guides**: See `QUICK_START.md` and `DEPLOYMENT_GUIDE.md`

## Features

### 📅 Event Management
- Create and manage multiple events
- Upload custom background images for check-in pages
- Set event dates, times, and descriptions
- Activate/deactivate events

### 👥 Visitor Management
- Add visitors manually or via CSV upload
- Support for VIP and Non-VIP visitor types
- RFID tag assignment and management
- Export visitor lists to CSV

### 🎯 Check-in/Check-out System
- RFID-based automatic check-in/check-out
- Real-time status updates
- Confetti animation for successful check-ins
- Support for multiple active events
- Mobile-responsive design

### 📊 Reporting & Analytics
- Generate detailed attendance reports
- Export reports to CSV format
- Filter by date range, event, or visitor type
- Real-time attendance statistics
- Duration tracking for visitor stays

### 🔐 Admin Dashboard
- Secure administrator login
- Comprehensive dashboard with statistics
- User-friendly interface with Bootstrap 5
- Quick action buttons for common tasks

## Installation

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- PHP 7.4 or higher
- Modern web browser

### Setup Instructions

1. **Start XAMPP Services**
   ```
   Start Apache and MySQL in XAMPP Control Panel
   ```

2. **Create Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the database schema from `database/attendance_system.sql`

3. **Configure Application**
   - The system is pre-configured for local XAMPP installation
   - Database credentials are set in `config/config.php`:
     - Host: localhost
     - Database: attendance_system
     - Username: root
     - Password: (empty)

4. **Access the System**
   - Admin Panel: http://localhost/attendance/login.php
   - Check-in Page: http://localhost/attendance/checkin.php

### Default Admin Credentials
- Username: `admin`
- Password: `admin123`

## Usage Guide

### Setting Up Events

1. **Login to Admin Panel**
   - Navigate to http://localhost/attendance/login.php
   - Use the default credentials

2. **Create an Event**
   - Go to Events → Add New Event
   - Fill in event details (name, date, time)
   - Optionally upload a background image
   - Set status to "Active"

3. **Upload Background Image**
   - Supported formats: JPG, PNG, GIF
   - Recommended size: 1920x1080px
   - Images are displayed on the check-in page

### Managing Visitors

1. **Add Visitors Manually**
   - Go to Visitors → Add Visitor
   - Enter RFID tag, name, and other details
   - Select visitor type (VIP/Non-VIP)

2. **Upload Visitors via CSV**
   - Go to Visitors → Upload CSV
   - Download the sample CSV template
   - Format your data according to the template
   - Upload the CSV file

3. **CSV Format Requirements**
   ```csv
   RFID Tag,First Name,Last Name,Email,Phone,Organization,Visitor Type
   RF001,John,Doe,john@email.com,123-456-7890,Company Inc,VIP
   ```

### Check-in/Check-out Process

1. **Access Check-in Page**
   - Navigate to http://localhost/attendance/checkin.php
   - Page displays current active event

2. **RFID Scanning**
   - Visitors scan their RFID tags
   - System automatically processes check-in/check-out
   - Confetti animation plays for successful check-ins
   - Real-time status messages display

3. **Manual Entry** (if needed)
   - RFID tags can be manually entered
   - System processes the entry automatically

### Generating Reports

1. **Access Reports**
   - Go to Reports in admin panel
   - Apply filters as needed (event, date range, visitor type)

2. **Export Data**
   - Click "Export CSV" to download attendance data
   - Reports include check-in/check-out times and duration

3. **View Statistics**
   - Dashboard shows real-time statistics
   - Total check-ins, check-outs, VIP counts
   - Average visit duration

## File Structure

```
attendance/
├── admin/
│   ├── dashboard.php          # Admin dashboard
│   ├── events.php            # Event management
│   ├── visitors.php          # Visitor management
│   ├── reports.php           # Reports and analytics
│   └── uploads/              # Upload directory
│       ├── backgrounds/      # Event background images
│       └── csv/             # CSV file uploads
├── assets/
│   ├── css/style.css         # Custom styles
│   ├── js/app.js            # JavaScript functionality
│   └── sample_visitors.csv  # CSV template
├── config/
│   └── config.php           # Database and app configuration
├── database/
│   └── attendance_system.sql # Database schema
├── includes/
│   ├── header.php           # Common header
│   └── footer.php           # Common footer
├── checkin.php             # Main check-in/check-out page
├── login.php               # Admin login
├── logout.php              # Admin logout
└── index.php               # Redirects to login
```

## Technical Features

### Security
- Password hashing with PHP's password_hash()
- SQL injection prevention with prepared statements
- Input sanitization and validation
- Session management for admin authentication

### Database Design
- Normalized database structure
- Foreign key constraints for data integrity
- Indexes for optimal performance
- Automatic timestamps for audit trails

### User Experience
- Responsive Bootstrap 5 design
- Mobile-friendly check-in interface
- Real-time feedback and animations
- Intuitive admin interface

### Performance
- Efficient database queries
- Minimal JavaScript dependencies
- Optimized image handling
- Clean, semantic HTML structure

## Customization

### Styling
- Modify `assets/css/style.css` for custom styling
- Bootstrap 5 classes available throughout
- CSS custom properties for easy color theming

### Functionality
- Add custom fields to visitor records
- Extend reporting capabilities
- Modify check-in/check-out logic
- Add email notifications

### Integration
- API endpoints can be added for external systems
- Database can be integrated with other applications
- Export formats can be extended (Excel, PDF, etc.)

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Ensure MySQL is running in XAMPP
   - Check database credentials in config.php
   - Verify database exists and is accessible

2. **File Upload Issues**
   - Check PHP upload limits in php.ini
   - Ensure upload directories have proper permissions
   - Verify file types are allowed

3. **RFID Not Working**
   - Test with manual entry first
   - Check RFID tag format in database
   - Ensure visitor is active in system

4. **Permission Issues**
   - Set proper folder permissions for uploads/
   - Ensure Apache has read/write access
   - Check file ownership in Linux/Mac environments

## Support and Maintenance

### Regular Maintenance
- Backup database regularly
- Clean up temporary files in uploads/csv/
- Monitor disk space for background images
- Update admin passwords periodically

### Performance Monitoring
- Monitor database performance with large datasets
- Optimize queries if response times increase
- Consider pagination for large visitor lists
- Regular database maintenance and optimization

## License

This project is open-source and available for educational and commercial use. Feel free to modify and distribute according to your needs.

## Version History

### v1.0.0 (Current)
- Initial release
- Complete event attendance system
- RFID check-in/check-out functionality
- Admin dashboard and reporting
- CSV import/export capabilities
- Mobile-responsive design
