-- Add video background support to events table
-- This migration adds support for video backgrounds in addition to image backgrounds

ALTER TABLE events 
ADD COLUMN background_video VARCHAR(255) DEFAULT NULL AFTER background_image;

ALTER TABLE events 
ADD COLUMN background_media_type ENUM('image', 'video') DEFAULT 'image' AFTER background_video;

ALTER TABLE events 
ADD COLUMN video_autoplay TINYINT(1) DEFAULT 1 AFTER background_media_type;

ALTER TABLE events 
ADD COLUMN video_loop TINYINT(1) DEFAULT 1 AFTER video_autoplay;

ALTER TABLE events 
ADD COLUMN video_muted TINYINT(1) DEFAULT 1 AFTER video_loop;

-- Update existing records to have default video values
UPDATE events 
SET background_media_type = 'image',
    video_autoplay = 1,
    video_loop = 1,
    video_muted = 1
WHERE background_media_type IS NULL;
