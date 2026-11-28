-- Migration 004: Events table (event store / audit trail)
-- Append-only log of every dispatched domain event.
CREATE TABLE IF NOT EXISTS events (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    event_type    TEXT    NOT NULL,
    payload       TEXT    NOT NULL,
    occurred_at   TEXT    NOT NULL,
    actor_ip      TEXT,
    actor_user_id INTEGER
);

CREATE INDEX IF NOT EXISTS idx_events_type ON events(event_type);
CREATE INDEX IF NOT EXISTS idx_events_time ON events(occurred_at);

-- migrations table is created by Migrator itself at first run.
