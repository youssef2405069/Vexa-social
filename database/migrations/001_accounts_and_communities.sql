-- Existing installations only. Take a backup and run once before deploying the PHP patch.
-- Existing accounts keep username login and may have NULL email addresses.
USE vexa_minimal;

ALTER TABLE users ADD COLUMN email VARCHAR(254) NULL, ADD UNIQUE KEY uq_users_email (email);
ALTER TABLE sections ADD COLUMN category VARCHAR(60) NULL, ADD COLUMN image VARCHAR(60) NULL;
