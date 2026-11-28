-- Migration 008: Post view tracking (analytics-lite, append-only)
-- Each visit to a published post records a row. Aggregated counts are
-- computed on demand by PostRepository::viewsFor(id) / popularByViews().
CREATE TABLE IF NOT EXISTS post_views (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id     INTEGER NOT NULL,
    ip          TEXT    NOT NULL,
    user_agent  TEXT,
    viewed_at   TEXT    NOT NULL,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_views_post ON post_views(post_id);
CREATE INDEX IF NOT EXISTS idx_views_time ON post_views(viewed_at);
