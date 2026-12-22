USE realhome_db;

ALTER TABLE users
  MODIFY role ENUM('buyer_seller', 'agent', 'admin') NOT NULL DEFAULT 'buyer_seller';

CREATE TABLE user_role_changes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  changed_by INT UNSIGNED NOT NULL,
  old_role ENUM('buyer_seller', 'agent', 'admin') NOT NULL,
  new_role ENUM('buyer_seller', 'agent', 'admin') NOT NULL,
  changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_role_changes_user_time (user_id, changed_at),
  KEY idx_role_changes_actor_time (changed_by, changed_at),
  CONSTRAINT fk_role_changes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_role_changes_actor FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
