# File Path Reference Guide

## Directory Structure
```
c:\xampp\htdocs\attendance\
├── Root Level Files (index.php, login.php, logout.php, checkin.php)
├── admin/ (subdirectory)
│   └── uploads/ (upload directory)
│       ├── backgrounds/ (background images)
│       └── csv/ (CSV files)
├── config/ (subdirectory)
├── includes/ (subdirectory)
├── assets/ (subdirectory)
└── database/ (subdirectory)
```

## Correct Include Paths

### From Root Level Files (index.php, login.php, logout.php, checkin.php):
- Config: `require_once 'config/config.php';`
- Header: `include 'includes/header.php';`
- Footer: `include 'includes/footer.php';`

### From Admin Files (admin/dashboard.php, admin/events.php, etc.):
- Config: `require_once '../config/config.php';`
- Header: `include '../includes/header.php';`
- Footer: `include '../includes/footer.php';`

## Fixed Files:
✅ index.php
✅ login.php  
✅ logout.php
✅ checkin.php
✅ admin/dashboard.php
✅ admin/events.php
✅ admin/visitors.php
✅ admin/reports.php

## URL Structure:
- Main entry: http://localhost/attendance/
- Admin login: http://localhost/attendance/login.php
- Check-in page: http://localhost/attendance/checkin.php
- Setup check: http://localhost/attendance/setup_check.php
- Admin dashboard: http://localhost/attendance/admin/dashboard.php (after login)
