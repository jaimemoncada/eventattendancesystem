-- Add gradient background options to events table
-- This migration adds support for gradient backgrounds in addition to solid colors

ALTER TABLE events 
ADD COLUMN background_type ENUM('solid', 'gradient') DEFAULT 'solid' AFTER background_color;

ALTER TABLE events 
ADD COLUMN gradient_color1 VARCHAR(7) DEFAULT '#667eea' AFTER background_type;

ALTER TABLE events 
ADD COLUMN gradient_color2 VARCHAR(7) DEFAULT '#764ba2' AFTER gradient_color1;

ALTER TABLE events 
ADD COLUMN gradient_direction VARCHAR(50) DEFAULT 'to bottom' AFTER gradient_color2;

-- Update existing records to have default gradient values
UPDATE events 
SET background_type = 'solid',
    gradient_color1 = '#667eea',
    gradient_color2 = '#764ba2',
    gradient_direction = 'to bottom'
WHERE background_type IS NULL;
