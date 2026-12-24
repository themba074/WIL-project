USE realhome_db;

ALTER TABLE property_reviews ADD COLUMN reason TEXT NULL AFTER decision;
