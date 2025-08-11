-- Add background color option to events table
-- This allows choosing a custom background color for the check-in page

ALTER TABLE events 
ADD COLUMN background_color VARCHAR(7) DEFAULT '#667eea' COMMENT 'Background color for check-in page (hex format)';

-- Update existing events to use default gradient start color
UPDATE events SET background_color = '#667eea' WHERE background_color IS NULL;
