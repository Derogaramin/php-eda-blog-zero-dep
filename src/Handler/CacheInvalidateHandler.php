<?php

declare(strict_types=1);

/**
 * CacheInvalidateHandler — invalidate cached pages when content changes.
 *
 * Subscribed to PostCreated, PostUpdated, PostPublished, PostDeleted,
 * CommentPosted. Each handler wipes the relevant cache files under
 * storage/cache/.
 *
 * Cache key naming convention:
 *   storage/cache/page_<slug>.html        — single post
 *   storage/cache/list_<page>.html         — post listing page
 *   storage/cache/feed_rss.xml             — RSS feed
 *   storage/cache/feed_sitemap.xml         — sitemap
 *
 * @package App\Handler
 */

namespace App\Handler;

use App\Event\Domain\CommentPosted;
use App\Event\Domain\PostCreated;
use App\Event\Domain\PostDeleted;
use App\Event\Domain\PostPublished;
use App\Event\Domain\PostUpdated;
use App\Event\Event;
use App\Event\EventHandler;

final class CacheInvalidateHandler implements EventHandler
{
    private string $cacheDir;

    public function __construct(string $cacheDir)
    {
        $this->cacheDir = rtrim($cacheDir, '/') . '/';
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0775, true);
        }
    }

    public function handle(Event $event): void
    {
        // Always wipe list + feed caches
        $this->wipe('list_');
        $this->wipe('feed_');

        // Wipe specific post page
        $slug = null;
        if ($event instanceof PostCreated) {
            $slug = $event->slug;
        } elseif ($event instanceof PostUpdated) {
            $slug = $event->slug;
        } elseif ($event instanceof PostPublished) {
            $slug = $event->slug;
        } elseif ($event instanceof PostDeleted) {
            $slug = $event->slug;
        } elseif ($event instanceof CommentPosted) {
            $slug = $event->postSlug;
        }
        if ($slug !== null) {
            $file = $this->cacheDir . 'page_' . $this->safeName($slug) . '.html';
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function wipe(string $prefix): void
    {
        $files = glob($this->cacheDir . $prefix . '*') ?: [];
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function safeName(string $slug): string
    {
        return preg_replace('/[^a-z0-9\-]/', '', strtolower($slug)) ?? 'cache';
    }
}
