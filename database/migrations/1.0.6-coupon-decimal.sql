-- Run once on an existing Taranom Poost database to allow percentage coupons
-- such as 10.5. Existing integer coupon values are preserved as .00.
ALTER TABLE coupons
  MODIFY discount_value DECIMAL(15,2) UNSIGNED NOT NULL;
