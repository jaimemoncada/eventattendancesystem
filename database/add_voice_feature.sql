-- Add voice_enabled column to events table
-- This allows administrators to enable/disable text-to-speech for welcome messages

ALTER TABLE events ADD COLUMN voice_enabled TINYINT(1) DEFAULT 0 COMMENT 'Enable/disable voice reading of welcome speech' AFTER welcome_speech;
