<?php

declare(strict_types=1);

/**
 * SeoHelper — builds Open Graph, Twitter Card, and canonical meta tags.
 *
 * Centralizes all SEO-related metadata so every page renders consistent
 * tags. The header layout calls SeoHelper::render() with the page's data.
 *
 * @package App\Support
 */

namespace App\Support;

final class SeoHelper
{
    public function __construct(
        private string $baseUrl,
        private string $siteName,
        private string $defaultDescription = 'یک وبلاگ رویدادمحور با PHP خالص — بدون Composer، بدون vendor/.',
        private ?string $defaultImage = null,
    ) {
    }

    /**
     * Render the meta-tag block as an HTML string ready for <head>.
     *
     * @param array{title?: string, description?: string, url?: string, image?: string, type?: string, publishedAt?: string, authorName?: string} $data
     */
    public function render(array $data): string
    {
        $title       = $data['title'] ?? $this->siteName;
        $description = $data['description'] ?? $this->defaultDescription;
        $url         = $data['url'] ?? $this->baseUrl;
        $image       = $data['image'] ?? $this->defaultImage;
        $type        = $data['type'] ?? 'website';
        $publishedAt = $data['publishedAt'] ?? null;
        $authorName  = $data['authorName'] ?? null;

        $tags = [];
        // Standard
        $tags[] = $this->tag('description', $description);
        $tags[] = '<link rel="canonical" href="' . $this->esc($url) . '">';

        // Open Graph
        $tags[] = '<meta property="og:site_name" content="' . $this->esc($this->siteName) . '">';
        $tags[] = '<meta property="og:title" content="' . $this->esc($title) . '">';
        $tags[] = '<meta property="og:description" content="' . $this->esc($description) . '">';
        $tags[] = '<meta property="og:url" content="' . $this->esc($url) . '">';
        $tags[] = '<meta property="og:type" content="' . $this->esc($type) . '">';
        $tags[] = '<meta property="og:locale" content="fa_IR">';
        if ($image !== null) {
            $tags[] = '<meta property="og:image" content="' . $this->esc($image) . '">';
        }
        if ($type === 'article') {
            if ($publishedAt !== null) {
                $tags[] = '<meta property="article:published_time" content="' . $this->esc(TimeFormatter::toRfc3339($publishedAt)) . '">';
            }
            if ($authorName !== null) {
                $tags[] = '<meta property="article:author" content="' . $this->esc($authorName) . '">';
            }
        }

        // Twitter Card
        $tags[] = '<meta name="twitter:card" content="' . ($image !== null ? 'summary_large_image' : 'summary') . '">';
        $tags[] = '<meta name="twitter:title" content="' . $this->esc($title) . '">';
        $tags[] = '<meta name="twitter:description" content="' . $this->esc($description) . '">';
        if ($image !== null) {
            $tags[] = '<meta name="twitter:image" content="' . $this->esc($image) . '">';
        }

        return implode("\n  ", $tags);
    }

    private function tag(string $name, string $content): string
    {
        return '<meta name="' . $this->esc($name) . '" content="' . $this->esc($content) . '">';
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
