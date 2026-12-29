-- Add property_type (pg / flat) to pg_listings and allow flat room types
ALTER TABLE pg_listings
    ADD COLUMN IF NOT EXISTS property_type ENUM('pg','flat') NOT NULL DEFAULT 'pg' AFTER title;

ALTER TABLE room_types
    MODIFY COLUMN type VARCHAR(30) NOT NULL;
