<?php

declare(strict_types=1);

/**
 * ReadingTime — estimates reading time from Markdown text.
 *
 * Persian reading speed: ~200 words per minute (mixed text).
 * Strips Markdown syntax before counting words.
 *
 * @package App\Support
 */

namespace App\Support;

final class ReadingTime
{
    /** Words per minute — adjusted for Persian/mixed content. */
    private const WPM = 200;

    /** Minimum return value — never show "0 min read". */
    private const MIN_MINUTES = 1;

    public function estimate(string $markdown): int
    {
        // Strip code blocks (don't count code as prose)
        $text = preg_replace('/```.*?```/s', ' ', $markdown) ?? $markdown;
        // Strip inline code
        $text = preg_replace('/`[^`]+`/', ' ', $text) ?? $text;
        // Strip Markdown syntax characters
        $text = preg_replace('/[#*_>\[\]\(\)\-!]/u', ' ', $text) ?? $text;
        // Strip HTML tags if any leaked through
        $text = strip_tags($text);

        // Split on whitespace; count tokens that contain at least one
        // word character ( Persian, ASCII letters, digits ).
        $tokens = preg_split('/\s+/u', $text) ?: [];
        $words = 0;
        foreach ($tokens as $t) {
            if (preg_match('/[\p{L}\p{N}]/u', $t)) {
                $words++;
            }
        }
        if ($words === 0) {
            return self::MIN_MINUTES;
        }
        $minutes = (int) ceil($words / self::WPM);
        return max(self::MIN_MINUTES, $minutes);
    }

    /** Human label in Persian. */
    public function label(string $markdown): string
    {
        $m = $this->estimate($markdown);
        return $m . ' دقیقه مطالعه';
    }
}
