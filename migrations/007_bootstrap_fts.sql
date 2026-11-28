-- Migration 007: Bootstrap FTS5 index with existing posts
-- Seed posts were inserted directly via SQL in migration 005 (no PostCreated
-- event was dispatched), so the SearchIndexHandler never indexed them.
-- This migration creates the FTS5 virtual table if missing and backfills
-- it from the posts table.

CREATE VIRTUAL TABLE IF NOT EXISTS posts_fts USING fts5(
    post_id UNINDEXED,
    title,
    excerpt,
    body,
    tokenize = 'unicode61'
);

INSERT INTO posts_fts (post_id, title, excerpt, body)
SELECT id, title, excerpt, body_markdown FROM posts
WHERE id NOT IN (SELECT post_id FROM posts_fts)
  AND status = 'published';
