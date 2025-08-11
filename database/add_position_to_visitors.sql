-- Add position column to visitors table
-- Date: 2025-08-07

USE attendance_system;

-- Add position column after organization
ALTER TABLE visitors 
ADD COLUMN position VARCHAR(100) COMMENT 'Visitor position/job title' AFTER organization;

-- Update sample data (optional)
-- UPDATE visitors SET position = 'Manager' WHERE visitor_type = 'VIP';
-- UPDATE visitors SET position = 'Employee' WHERE visitor_type = 'Non-VIP';
