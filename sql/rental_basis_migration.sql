-- Add rental_basis to pg_listings
ALTER TABLE pg_listings
    ADD COLUMN IF NOT EXISTS rental_basis ENUM('monthly', '6_months', '1_year', '6_or_12_months') NOT NULL DEFAULT 'monthly' AFTER gender_preference;
