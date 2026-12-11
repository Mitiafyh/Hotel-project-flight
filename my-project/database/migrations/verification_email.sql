-- Active: 1796968250514@@127.0.0.1@3306
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

ALTER TABLE users ADD COLUMN email_verified_at TIMESTAMP NULL;

COMMIT;
PRAGMA table_info(users);