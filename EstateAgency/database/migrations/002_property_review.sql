USE realhome_db;

ALTER TABLE properties
  ADD COLUMN listing_type ENUM('sale', 'rent') NOT NULL DEFAULT 'sale' AFTER price,
  ADD COLUMN reviewed_by INT UNSIGNED NULL AFTER submitted_by,
  ADD COLUMN reviewed_at TIMESTAMP NULL DEFAULT NULL AFTER reviewed_by,
  ADD KEY idx_properties_reviewed_by (reviewed_by),
  ADD CONSTRAINT fk_properties_reviewed_by
    FOREIGN KEY (reviewed_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL;
