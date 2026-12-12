-- Add soft-delete support for user accounts without creating another table.
-- Run once against existing SQLite databases before deploying the PHP changes.
ALTER TABLE users ADD COLUMN deleted_at TIMESTAMP;
