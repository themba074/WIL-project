ALTER TABLE properties MODIFY status ENUM('pending','published','rejected','withdrawn') NOT NULL DEFAULT 'pending';
ALTER TABLE contact_messages ADD property_id INT UNSIGNED NULL,
  ADD CONSTRAINT fk_contact_listing FOREIGN KEY(property_id) REFERENCES properties(id) ON DELETE SET NULL;
CREATE TABLE agent_profiles (
  user_id INT UNSIGNED PRIMARY KEY,
  display_name VARCHAR(100) NOT NULL,
  biography VARCHAR(1000) NOT NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
