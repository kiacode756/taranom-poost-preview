-- Taranom Poost 1.0.43 prelaunch migration.
-- Safe to run on an existing database: both tables use IF NOT EXISTS.
-- Take a database backup before applying this file.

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

CREATE TABLE IF NOT EXISTS request_rate_limits (
  rate_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  request_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at DATETIME NOT NULL,
  window_expires_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  INDEX idx_request_rate_limits_expiry (window_expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
