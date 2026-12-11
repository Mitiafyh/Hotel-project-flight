-- Active: 1796968250514@@127.0.0.1@3306
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

ALTER TABLE users ADD COLUMN email_verified_at TIMESTAMP NULL;

COMMIT;
PRAGMA table_info(users);

CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    used_at INTEGER,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_email_verification_tokens_lookup
    ON email_verification_tokens (token_hash, expires_at);

CREATE TABLE IF NOT EXISTS email_change_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    new_email VARCHAR(254) NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_email_change_tokens_lookup
    ON email_change_tokens (token_hash, expires_at);
