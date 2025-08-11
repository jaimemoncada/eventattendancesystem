-- Add show_background_video column to events table
ALTER TABLE events 
ADD COLUMN show_background_video TINYINT(1) DEFAULT 1 COMMENT 'Show/hide background video on check-in page';
