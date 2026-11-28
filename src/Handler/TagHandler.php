<?php

declare(strict_types=1);

/**
 * TagHandler — refreshes caches that depend on the tag graph.
 *
 * Subscribed to TagsSynced. Wipes listing caches and the tag-cloud
 * fragment so they get rebuilt with the new tag set on next request.
 *
 * @package App\Handler
 */

namespace App\Handler;

use App\Event\Domain\TagsSynced;
use App\Event\Event;
use App\Event\EventHandler;

final class TagHandler implements EventHandler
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
        if (!($event instanceof TagsSynced)) {
            return;
        }
        // Drop listing + tag cloud caches — they include tag links.
        foreach (['list_', 'tagcloud', 'feed_sitemap'] as $prefix) {
            foreach (glob($this->cacheDir . $prefix . '*') ?: [] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }
}
