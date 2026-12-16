-- Taranom Poost v1.0.24: make product discounts expire 24 hours after activation.
-- Run once on the existing taranom_store database after taking a backup.
ALTER TABLE products
  ADD COLUMN sale_expires_at DATETIME NULL AFTER sale_price_toman,
  ADD INDEX idx_products_sale_expiry (is_active, sale_expires_at);

-- Existing discounted products receive one 24-hour introductory window from migration time.
UPDATE products
SET sale_expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)
WHERE sale_price_toman IS NOT NULL
  AND sale_price_toman > 0
  AND sale_price_toman < price_toman
  AND sale_expires_at IS NULL;
