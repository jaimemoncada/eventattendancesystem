-- Add background image size option to events table
-- This allows choosing between 'cover' and 'contain' for background image display

ALTER TABLE events 
ADD COLUMN background_size ENUM('cover', 'contain') DEFAULT 'cover' COMMENT 'Background image size mode: cover or contain';

-- Update existing events to use cover as default
UPDATE events SET background_size = 'cover' WHERE background_size IS NULL;
