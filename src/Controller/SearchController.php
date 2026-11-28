<?php

declare(strict_types=1);

/**
 * SearchController — full-text search via SQLite FTS5.
 *
 * Falls back to LIKE-based search if FTS5 is unavailable.
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Domain\Post;
use App\Repository\PostRepository;
use App\Service\AuthService;

final class SearchController
{
    public function __construct(
        private Database $db,
        private PostRepository $posts,
        private View $view,
        private Config $config,
    ) {
    }

    public function search(array $ctx): Response
    {
        $rawQuery = trim((string) ($_GET['q'] ?? ''));
        $query = $this->sanitize($rawQuery);

        $results = [];
        if ($query !== '') {
            $results = $this->runSearch($query);
        }

        $body = $this->view->render('search/results', [
            'title'  => 'جستجو: ' . $rawQuery . ' — ' . $this->config->get('app.name'),
            'query'  => $rawQuery,
            'results' => $results,
            'count'  => count($results),
            'user'   => AuthService::current(),
            'flash'  => [
                'success' => Session::flash('success'),
                'error'   => Session::flash('error'),
            ],
        ]);
        return (new Response())->html($body);
    }

    /**
     * @return array<int, Post>
     */
    private function runSearch(string $query): array
    {
        // Try FTS5 first (preferred).
        $rows = $this->ftsSearch($query);
        if ($rows !== null) {
            return array_map(static fn (array $r): Post => Post::fromRow($r), $rows);
        }
        // Fallback to LIKE-based search.
        $rows = $this->posts->searchPublished($query, 20);
        return array_map(static fn (array $r): Post => Post::fromRow($r), $rows);
    }

    /** @return array<int, array<string, mixed>>|null null if FTS5 unavailable */
    private function ftsSearch(string $query): ?array
    {
        // Build FTS5 MATCH query — quote the user input to avoid operator parsing.
        // FTS5 supports OR/AND/NOT/NEAR, prefix queries ("foo*"), etc.
        // For safety we wrap the whole query as a phrase by default.
        $match = $this->buildMatchQuery($query);
        try {
            return $this->db->query(
                'SELECT p.*, u.name AS author_name, '
                . 'snippet(posts_fts, 1, \'<strong>\', \'</strong>\', \'…\', 12) AS excerpt_highlighted '
                . 'FROM posts_fts '
                . 'JOIN posts p ON p.id = posts_fts.post_id '
                . 'LEFT JOIN users u ON u.id = p.author_id '
                . 'WHERE posts_fts MATCH :match '
                . 'AND p.status = \'published\' '
                . 'ORDER BY rank '
                . 'LIMIT 20',
                ['match' => $match]
            );
        } catch (\Throwable) {
            // FTS5 unavailable or table missing — fall back.
            return null;
        }
    }

    /** Build a safe FTS5 MATCH query from raw user input. */
    private function buildMatchQuery(string $query): string
    {
        // Strip FTS5 operators to avoid accidental OR/AND/NOT/NEAR logic.
        // Then build a phrase query by wrapping each token in quotes.
        $clean = preg_replace('/[\(\)"\*:]/', ' ', $query) ?? $query;
        $tokens = preg_split('/\s+/u', trim($clean)) ?: [];
        $tokens = array_filter($tokens, static fn (string $t): bool => $t !== '');
        if ($tokens === []) {
            return '""';
        }
        // Phrase query (quoted). FTS5 matches the whole sequence.
        return '"' . implode(' ', $tokens) . '"';
    }

    /** Strip control characters; collapse whitespace. */
    private function sanitize(string $raw): string
    {
        $raw = strip_tags($raw);
        $raw = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $raw) ?? $raw;
        return trim(preg_replace('/\s+/u', ' ', $raw) ?? $raw);
    }
}
