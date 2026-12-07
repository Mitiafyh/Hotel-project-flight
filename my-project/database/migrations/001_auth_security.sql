-- Apply this migration once on existing databases. New installations also get
-- these tables from script.sql.
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    used_at INTEGER,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_lookup
    ON password_reset_tokens (token_hash, expires_at);

CREATE TABLE IF NOT EXISTS login_attempts (
    identifier_hash VARCHAR(64) PRIMARY KEY,
    attempt_count INTEGER NOT NULL,
    first_attempt_at INTEGER NOT NULL
);
