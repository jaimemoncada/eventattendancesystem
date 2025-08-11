-- Add show_custom_bg_styling column to events table
ALTER TABLE events 
ADD COLUMN show_custom_bg_styling TINYINT(1) DEFAULT 1 COMMENT 'Show/hide custom background styling (.checkin-container.custom-bg)';
