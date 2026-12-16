-- Taranom Poost 1.0.40: persistent customer login tokens (Remember Me)
-- Run once on the existing taranom_store database after taking a backup.
CREATE TABLE IF NOT EXISTS customer_remember_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  selector CHAR(18) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used_at DATETIME NULL,
  UNIQUE KEY uq_customer_remember_selector (selector),
  INDEX idx_customer_remember_user_expiry (user_id, expires_at),
  INDEX idx_customer_remember_expiry (expires_at),
  CONSTRAINT fk_customer_remember_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
