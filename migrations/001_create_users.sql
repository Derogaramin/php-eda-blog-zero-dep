-- Migration 001: Users table
-- Stores user accounts with role-based access control.
-- password_hash uses Argon2id (see App\Core\Crypto / AuthService).
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'reader',
    created_at    TEXT    NOT NULL,
    last_login_at TEXT
);

-- Index for email lookups (login flow)
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);

-- Roles: 'admin', 'author', 'reader'
-- Admins can manage everything; authors can CRUD own posts; readers can comment.
