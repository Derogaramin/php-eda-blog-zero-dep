<?php

declare(strict_types=1);

/**
 * FeedRegenerateHandler — drop the cached RSS feed and sitemap so they
 * get regenerated on next request.
 *
 * The actual rendering is lazy (next HTTP request rebuilds the file);
 * this handler just signals staleness by deleting the cached files.
 * Decoupling content-change from feed-render is a core EDA benefit:
 *   - posts service does not know about RSS
 *   - feed renderer does not know about posts service
 *
 * @package App\Handler
 */

namespace App\Handler;

use App\Event\Domain\PostCreated;
use App\Event\Domain\PostDeleted;
use App\Event\Domain\PostPublished;
use App\Event\Domain\PostUpdated;
use App\Event\Event;
use App\Event\EventHandler;

final class FeedRegenerateHandler implements EventHandler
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
        // Only invalidate on post mutations — comments don't change the feed.
        if (!($event instanceof PostCreated
            || $event instanceof PostUpdated
            || $event instanceof PostPublished
            || $event instanceof PostDeleted)) {
            return;
        }
        foreach (['feed_rss.xml', 'feed_sitemap.xml'] as $file) {
            $path = $this->cacheDir . $file;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
