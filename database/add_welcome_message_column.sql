-- Add welcome_message column to separate visual message from voice speech
ALTER TABLE events ADD COLUMN welcome_message TEXT AFTER welcome_speech;

-- Update existing records to copy welcome_speech to welcome_message
UPDATE events SET welcome_message = welcome_speech WHERE welcome_message IS NULL;
