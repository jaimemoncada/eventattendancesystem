-- Add welcome_speech column to events table
-- This allows administrators to customize the welcome message shown to visitors

ALTER TABLE events ADD COLUMN welcome_speech TEXT COMMENT 'Custom welcome speech/message for visitors' AFTER welcome_modal_duration;

-- Set default welcome speech for existing events
UPDATE events SET welcome_speech = 'Thank you for attending our [Event Name]! We\'re delighted to have you with us today.' WHERE welcome_speech IS NULL OR welcome_speech = '';
