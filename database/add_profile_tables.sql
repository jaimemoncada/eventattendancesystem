-- Add user profile tables to support enhanced profile functionality
-- Date: 2025-08-07

USE attendance_system;

-- User preferences table
CREATE TABLE IF NOT EXISTS user_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    timezone VARCHAR(50) DEFAULT 'UTC',
    date_format VARCHAR(20) DEFAULT 'Y-m-d',
    notifications_enabled TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_preferences (user_id)
);

-- User activity log table  
CREATE TABLE IF NOT EXISTS user_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE CASCADE,
    INDEX idx_user_action (user_id, action),
    INDEX idx_created_at (created_at)
);

-- Update admin_users table to add missing columns for profile
ALTER TABLE admin_users 
ADD COLUMN IF NOT EXISTS first_name VARCHAR(100) AFTER username,
ADD COLUMN IF NOT EXISTS last_name VARCHAR(100) AFTER first_name,
ADD COLUMN IF NOT EXISTS phone VARCHAR(20) AFTER email,
ADD COLUMN IF NOT EXISTS last_login TIMESTAMP NULL AFTER status;

-- Split existing full_name into first_name and last_name for existing records
UPDATE admin_users 
SET 
    first_name = CASE 
        WHEN LOCATE(' ', full_name) > 0 THEN SUBSTRING(full_name, 1, LOCATE(' ', full_name) - 1)
        ELSE full_name
    END,
    last_name = CASE 
        WHEN LOCATE(' ', full_name) > 0 THEN SUBSTRING(full_name, LOCATE(' ', full_name) + 1)
        ELSE ''
    END
WHERE (first_name IS NULL OR first_name = '') AND full_name IS NOT NULL;

-- Create users table that profile.php expects (alias for admin_users)
CREATE OR REPLACE VIEW users AS 
SELECT 
    id,
    username,
    password,
    first_name,
    last_name,
    email,
    phone,
    role,
    status,
    last_login,
    created_at,
    updated_at
FROM admin_users;
