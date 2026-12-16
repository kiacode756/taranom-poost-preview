-- Taranom Poost 1.0.13: switch customer authentication from phone OTP to email/password.
-- Back up the database before running. Execute ONCE on the existing database.
-- Existing phone-only customer rows remain untouched (email stays NULL).
ALTER TABLE users
  ADD COLUMN email VARCHAR(190) NULL AFTER phone,
  ADD UNIQUE KEY uq_users_email (email);

-- OTP records are no longer used by customer authentication. They are retained
-- for audit/rollback safety; the application no longer creates or verifies OTPs.
