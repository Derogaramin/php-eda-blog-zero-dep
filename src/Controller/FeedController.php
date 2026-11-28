<?php

declare(strict_types=1);

/**
 * FeedController — RSS 2.0 + Atom + sitemap.xml.
 *
 * Uses simple caching: render once to storage/cache/feed_*.xml, serve from
 * there until the CacheInvalidateHandler drops it on post mutation.
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Response;
use App\Repository\PostRepository;
use App\Support\TimeFormatter;

final class FeedController
{
    public function __construct(
        private PostRepository $posts,
        private Config $config,
        private string $cacheDir,
    ) {
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0775, true);
        }
    }

    public function rss(array $ctx): Response
    {
        $file = $this->cacheDir . 'feed_rss.xml';
        if (!is_file($file)) {
            $xml = $this->renderRss();
            file_put_contents($file, $xml, LOCK_EX);
        }
        $body = (string) file_get_contents($file);
        return (new Response())
            ->setHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->setHeader('Cache-Control', 'public, max-age=600')
            ->setBody($body);
    }

    public function sitemap(array $ctx): Response
    {
        $file = $this->cacheDir . 'feed_sitemap.xml';
        if (!is_file($file)) {
            $xml = $this->renderSitemap();
            file_put_contents($file, $xml, LOCK_EX);
        }
        $body = (string) file_get_contents($file);
        return (new Response())
            ->setHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->setHeader('Cache-Control', 'public, max-age=3600')
            ->setBody($body);
    }

    /** Dynamic robots.txt — uses APP_URL for the sitemap reference. */
    public function robots(array $ctx): Response
    {
        $baseUrl = rtrim((string) $this->config->get('app.url'), '/');
        $body = <<<TXT
# EDA Blog — robots.txt
# Generated dynamically; APP_URL = {$baseUrl}

User-agent: *
Allow: /
Disallow: /admin
Disallow: /admin/
Disallow: /login
Disallow: /register
Disallow: /logout
Disallow: /post/*/comment
Disallow: /search

Crawl-delay: 1

Sitemap: {$baseUrl}/sitemap.xml
TXT;
        return (new Response())
            ->setHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->setHeader('Cache-Control', 'public, max-age=3600')
            ->setBody($body);
    }

    private function renderRss(): string
    {
        $baseUrl = rtrim((string) $this->config->get('app.url'), '/');
        $name    = (string) $this->config->get('app.name', 'EDA Blog');
        $limit   = (int) $this->config->get('blog.rss_items', 20);
        $posts   = $this->posts->recentPublished($limit);

        $items = '';
        foreach ($posts as $post) {
            $url  = $baseUrl . '/post/' . rawurlencode($post->slug);
            $date = TimeFormatter::toRfc3339((string) $post->publishedAt);
            // Build description with stripped HTML and a few characters
            $desc = mb_substr(strip_tags($post->excerpt), 0, 300);
            $titleXml = htmlspecialchars($post->title, ENT_XML1, 'UTF-8');
            $descXml  = htmlspecialchars($desc, ENT_XML1, 'UTF-8');
            $items .= <<<XML
    <item>
      <title>{$titleXml}</title>
      <link>{$url}</link>
      <guid isPermaLink="true">{$url}</guid>
      <description>{$descXml}</description>
      <pubDate>{$date}</pubDate>
    </item>

XML;
        }
        $nameXml = htmlspecialchars($name, ENT_XML1, 'UTF-8');
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title>{$nameXml}</title>
    <link>{$baseUrl}</link>
    <description>وبلاگ رویدادمحور PHP</description>
    <language>fa-IR</language>
    <atom:link href="{$baseUrl}/feed.xml" rel="self" type="application/rss+xml" />
    <lastBuildDate>{$date}</lastBuildDate>
{$items}  </channel>
</rss>
XML;
    }

    private function renderSitemap(): string
    {
        $baseUrl = rtrim((string) $this->config->get('app.url'), '/');
        $slugs   = $this->posts->publishedSlugs();
        $urls    = '';
        // Static pages
        foreach (['/', '/about'] as $static) {
            $urls .= <<<XML
  <url>
    <loc>{$baseUrl}{$static}</loc>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>

XML;
        }
        // Each post
        foreach ($slugs as $row) {
            $loc  = $baseUrl . '/post/' . rawurlencode($row['slug']);
            $last = TimeFormatter::toRfc3339($row['updatedAt']);
            $urls .= <<<XML
  <url>
    <loc>{$loc}</loc>
    <lastmod>{$last}</lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>

XML;
        }
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
{$urls}</urlset>
XML;
    }
}
