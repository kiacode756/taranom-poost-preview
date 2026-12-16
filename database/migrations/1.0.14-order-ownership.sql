-- Taranom Poost 1.0.14
-- Back up the database before running. Execute ONCE on the existing database.
-- Add an email snapshot to orders and safely backfill only orders created
-- on/after the customer's account creation timestamp.
ALTER TABLE orders
  ADD COLUMN customer_email VARCHAR(190) NULL AFTER user_id,
  ADD INDEX idx_orders_owner_email_created (user_id, customer_email, created_at);

UPDATE orders o
INNER JOIN users u ON u.id = o.user_id
SET o.customer_email = LOWER(TRIM(u.email))
WHERE o.customer_email IS NULL
  AND u.role = 'customer'
  AND u.email IS NOT NULL
  AND u.email <> ''
  AND o.created_at >= u.created_at;
