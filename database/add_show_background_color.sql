-- Add show_background_color column to events table
ALTER TABLE events 
ADD COLUMN show_background_color TINYINT(1) DEFAULT 1 COMMENT 'Show/hide background color on check-in page';
