-- Taranom Poost v1.0.30: add a manufacturer country to products for country landing pages and banner targets.
-- Run once on the existing taranom_store database after taking a backup.
-- Existing products remain blank (unknown) until an admin assigns their actual country of manufacture.
ALTER TABLE products
  ADD COLUMN origin_country VARCHAR(20) NOT NULL DEFAULT '' AFTER brand_id,
  ADD INDEX idx_products_country_active (origin_country, is_active);
