<?php

declare(strict_types=1);

/**
 * Markdown minimalis yang aman untuk konten post.
 *
 * Hanya mendukung subset kecil yang aman: heading, paragraf, bold, italic,
 * code, link, list, blockquote. Output HTML dilewatkan melalui sanitasi:
 * tag dan atribut berbahaya dihapus. Selalu escape dulu, baru terapkan
 * transformasi — jadi tidak ada double-processing.
 *
 * Untuk produksi yang lebih kaya, gunakan parser terpisah (parsedown,
 * league/commonmark) sebagai dependency — tetapi untuk blog zero-dep,
 * subset ini cukup.
 *
 * @package App\Support
 * @security-level security
 */

namespace App\Support;

final class Markdown
{
    /** Allowed tags after sanitization (whitelist). */
    private const ALLOWED = [
        'p', 'br', 'strong', 'em', 'code', 'pre', 'a', 'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'hr', 'span',
    ];

    /** Allowed attributes per tag. */
    private const ALLOWED_ATTR = [
        'a'   => ['href', 'title', 'class', 'aria-label'],
        'span' => [],
        'h1'  => ['id'],
        'h2'  => ['id'],
        'h3'  => ['id'],
        'h4'  => ['id'],
        'h5'  => ['id'],
        'h6'  => ['id'],
    ];

    public function toHtml(string $markdown): string
    {
        // 1) Escape all input first — no raw HTML can leak
        $escaped = htmlspecialchars($markdown, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        // 2) Normalize line endings
        $text = str_replace("\r\n", "\n", $escaped);
        $text = str_replace("\r", "\n", $text);
        // 3) Process block-level patterns line by line
        $lines  = explode("\n", $text);
        $html   = [];
        $inList = false;
        $inPre  = false;
        $inBlockquote = false;
        $headings = [];

        foreach ($lines as $line) {
            // Code fence (```)
            if (str_starts_with(trim($line), '```')) {
                if ($inPre) {
                    $html[] = '</code></pre>';
                    $inPre = false;
                } else {
                    $html[] = '<pre><code>';
                    $inPre = true;
                }
                continue;
            }
            if ($inPre) {
                $html[] = $line;
                continue;
            }
            // Headings — generate IDs for TOC anchor links
            if (preg_match('/^(#{1,6})\s+(.*)$/', $line, $m)) {
                $this->closeList($html, $inList);
                $this->closeBlockquote($html, $inBlockquote);
                $level = strlen($m[1]);
                $title = $m[2];
                $id = $this->headingId($title, $headings);
                $headings[] = ['level' => $level, 'title' => $title, 'id' => $id];
                $html[] = "<h{$level} id=\"{$id}\">"
                    . '<a href="#' . $id . '" class="heading-anchor" aria-label="لینک مستقیم"></a>'
                    . $this->inline($title)
                    . "</h{$level}>";
                continue;
            }
            // Horizontal rule
            if (preg_match('/^---+\s*$/', $line)) {
                $this->closeList($html, $inList);
                $this->closeBlockquote($html, $inBlockquote);
                $html[] = '<hr>';
                continue;
            }
            // Blockquote
            if (str_starts_with($line, '&gt; ') || str_starts_with($line, '&gt;')) {
                if (!$inBlockquote) {
                    $html[] = '<blockquote>';
                    $inBlockquote = true;
                }
                $html[] = '<p>' . $this->inline(ltrim(substr($line, 4))) . '</p>';
                continue;
            }
            $this->closeBlockquote($html, $inBlockquote);
            // Unordered list
            if (preg_match('/^\s*[\*\-+]\s+(.*)$/', $line, $m)) {
                if (!$inList) {
                    $html[] = '<ul>';
                    $inList = true;
                }
                $html[] = '<li>' . $this->inline($m[1]) . '</li>';
                continue;
            }
            // Ordered list
            if (preg_match('/^\s*\d+\.\s+(.*)$/', $line, $m)) {
                if (!$inList) {
                    $html[] = '<ol>';
                    $inList = true;
                }
                $html[] = '<li>' . $this->inline($m[1]) . '</li>';
                continue;
            }
            $this->closeList($html, $inList);
            // Empty line = paragraph break
            if (trim($line) === '') {
                $html[] = '';
                continue;
            }
            // Normal paragraph line
            $html[] = '<p>' . $this->inline($line) . '</p>';
        }
        $this->closeList($html, $inList);
        $this->closeBlockquote($html, $inBlockquote);
        if ($inPre) {
            $html[] = '</code></pre>';
        }
        $raw = implode("\n", $html);
        // 4) Final sanitizer pass — strip any tag/attribute that's not whitelisted
        return $this->sanitize($raw);
    }

    /** Inline formatting: bold, italic, code, links. */
    private function inline(string $text): string
    {
        // Inline code first (so its content is not double-processed)
        $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text) ?? $text;
        // Bold **text**
        $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;
        // Italic *text* (must come after bold)
        $text = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $text) ?? $text;
        // Links [text](url) — only allow http(s) and relative URLs
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)]+)\)/',
            static function (array $m): string {
                $href = $m[2];
                // Reject javascript: and data: URLs
                if (preg_match('#^\s*(javascript|data|vbscript|file):#i', $href)) {
                    return $m[1];
                }
                $title = $m[1];
                return '<a href="' . $href . '" title="' . $title . '">' . $title . '</a>';
            },
            $text
        ) ?? $text;

        return $text;
    }

    /**
     * Build a Table of Contents from the markdown source.
     * Returns an array of {level, title, id} for each H1-H3 heading.
     * Returns empty array if fewer than 2 headings (no point in a TOC).
     *
     * @return array<int, array{level: int, title: string, id: string}>
     */
    public function extractToc(string $markdown): array
    {
        $escaped = htmlspecialchars($markdown, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $text = str_replace("\r\n", "\n", $escaped);
        $lines = explode("\n", $text);
        $headings = [];
        $inPre = false;
        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '```')) {
                $inPre = !$inPre;
                continue;
            }
            if ($inPre) {
                continue;
            }
            if (preg_match('/^(#{1,3})\s+(.*)$/', $line, $m)) {
                $level = strlen($m[1]);
                $title = $m[2];
                $id = $this->headingId($title, $headings);
                $headings[] = ['level' => $level, 'title' => $title, 'id' => $id];
            }
        }
        if (count($headings) < 2) {
            return [];
        }
        return $headings;
    }

    /**
     * Generate a URL-safe ID for a heading, ensuring uniqueness.
     *
     * @param array<int, array{id: string}> $existing
     */
    private function headingId(string $title, array $existing): string
    {
        // Strip HTML entities back to plain text
        $plain = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Persian digit + letter transliteration
        $map = [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            'ا' => 'a', 'ب' => 'b', 'پ' => 'p', 'ت' => 't', 'ث' => 's',
            'ج' => 'j', 'چ' => 'ch', 'ح' => 'h', 'خ' => 'kh', 'د' => 'd',
            'ر' => 'r', 'ز' => 'z', 'ژ' => 'zh', 'س' => 's', 'ش' => 'sh',
            'ص' => 's', 'ط' => 't', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f',
            'ق' => 'q', 'ک' => 'k', 'گ' => 'g', 'ل' => 'l', 'م' => 'm',
            'ن' => 'n', 'و' => 'v', 'ه' => 'h', 'ی' => 'y', 'ئ' => 'y',
            'ء' => '', 'أ' => 'a', 'إ' => 'i', 'آ' => 'a',
        ];
        $plain = strtr($plain, $map);
        if (function_exists('transliterator_transliterate')) {
            $plain = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $plain);
        } else {
            $plain = strtolower($plain);
        }
        $plain = preg_replace('/[^a-z0-9]+/', '-', (string) $plain) ?? '';
        $plain = trim($plain, '-');
        $plain = preg_replace('/-+/', '-', $plain) ?? $plain;
        if ($plain === '') {
            $plain = 'heading';
        }
        // Ensure uniqueness
        $base = $plain;
        $i = 1;
        $existingIds = array_column($existing, 'id');
        while (in_array($plain, $existingIds, true)) {
            $plain = $base . '-' . (++$i);
        }
        return substr($plain, 0, 60);
    }

    private function closeList(array &$html, bool &$inList): void
    {
        if ($inList) {
            $html[] = '</ul>';
            $inList = false;
        }
    }

    private function closeBlockquote(array &$html, bool &$inBQ): void
    {
        if ($inBQ) {
            $html[] = '</blockquote>';
            $inBQ = false;
        }
    }

    /** Strip tags/attributes not in the whitelist. */
    private function sanitize(string $html): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        // Suppress warnings from malformed fragments
        libxml_use_internal_errors(true);
        $wrapped = '<?xml encoding="UTF-8"?><div>' . $html . '</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $this->walk($dom);
        $body = $dom->getElementsByTagName('div')->item(0);
        if ($body === null) {
            return '';
        }
        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    private function walk(\DOMNode $node): void
    {
        if (!$node instanceof \DOMElement) {
            return;
        }
        $tag = strtolower($node->nodeName);
        if (!in_array($tag, self::ALLOWED, true)) {
            // Replace element with its text content
            $text = new \DOMText($node->textContent);
            $node->parentNode?->replaceChild($text, $node);
            return;
        }
        // Filter attributes
        $allowed = self::ALLOWED_ATTR[$tag] ?? [];
        $toRemove = [];
        foreach ($node->attributes as $attr) {
            $name = strtolower($attr->nodeName);
            if (!in_array($name, $allowed, true)) {
                $toRemove[] = $attr->nodeName;
                continue;
            }
            if ($name === 'href') {
                $val = $attr->nodeValue;
                if (preg_match('#^\s*(javascript|data|vbscript|file):#i', (string) $val)) {
                    $toRemove[] = $attr->nodeName;
                }
            }
        }
        foreach ($toRemove as $name) {
            $node->removeAttribute($name);
        }
        // Recurse over children (snapshot to avoid mutation-during-iteration)
        $snapshot = [];
        foreach ($node->childNodes as $child) {
            $snapshot[] = $child;
        }
        foreach ($snapshot as $child) {
            $this->walk($child);
        }
    }
}
