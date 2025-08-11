-- Add system settings table for customizable branding
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'file', 'boolean', 'number') DEFAULT 'text',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('system_name', 'Event Attendance System', 'text', 'The name of the system displayed throughout the application'),
('system_logo', '', 'file', 'Path to the system logo file'),
('system_tagline', 'Foundation Day Event Management', 'text', 'Tagline displayed on login page'),
('system_description', 'Manage events, track attendance, and generate comprehensive reports', 'text', 'System description on login page'),
('login_background_color', '#007bff', 'text', 'Background color for login page'),
('enable_logo', '1', 'boolean', 'Enable/disable system logo display')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Create system_logos upload directory path
-- This will be handled by PHP code
