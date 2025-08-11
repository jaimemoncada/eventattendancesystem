-- Add confetti effect option to events table
-- This allows administrators to enable/disable confetti effect for visitor welcome displays

ALTER TABLE events 
ADD COLUMN show_confetti_effect TINYINT(1) DEFAULT 1 COMMENT 'Show/hide confetti effect on visitor welcome display';
