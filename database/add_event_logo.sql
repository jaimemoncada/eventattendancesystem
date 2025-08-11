-- Add event logo column to events table
ALTER TABLE events ADD COLUMN event_logo VARCHAR(255) NULL COMMENT 'Event logo filename' AFTER location;
