-- Migration 003: Comments table
CREATE TABLE IF NOT EXISTS comments (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id      INTEGER NOT NULL,
    author_id    INTEGER,
    author_name  TEXT    NOT NULL,
    body         TEXT    NOT NULL,
    ip           TEXT    NOT NULL,
    status       TEXT    NOT NULL DEFAULT 'approved',
    created_at   TEXT    NOT NULL,

    FOREIGN KEY (post_id)   REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_comments_post   ON comments(post_id);
CREATE INDEX IF NOT EXISTS idx_comments_status ON comments(status);
CREATE INDEX IF NOT EXISTS idx_comments_ip     ON comments(ip);
CREATE INDEX IF NOT EXISTS idx_comments_created ON comments(created_at);
