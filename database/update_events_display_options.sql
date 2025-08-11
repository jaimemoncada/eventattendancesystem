-- Add display options to events table
USE attendance_system;

-- Add new columns for display options
ALTER TABLE events 
ADD COLUMN show_rfid_scanner TINYINT(1) DEFAULT 1 COMMENT 'Show/hide RFID scanner on check-in page',
ADD COLUMN show_background_image TINYINT(1) DEFAULT 1 COMMENT 'Show/hide background image on check-in page';

-- Update existing events to have default values
UPDATE events SET show_rfid_scanner = 1, show_background_image = 1 WHERE show_rfid_scanner IS NULL OR show_background_image IS NULL;
