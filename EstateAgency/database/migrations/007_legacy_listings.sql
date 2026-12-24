ALTER TABLE properties
  ADD COLUMN legacy_number TINYINT UNSIGNED NULL,
  ADD UNIQUE KEY uq_properties_legacy_number (legacy_number);
