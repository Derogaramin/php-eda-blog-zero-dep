<?php

declare(strict_types=1);

/**
 * ArchiveController — monthly post archive.
 *
 * Groups published posts by year-month, renders a tree.
 *
 * @package App\Controller
 */

namespace App\Controller;

use App\Core\Config;
use App\Core\Database;
use App\Core\Response;
use App\Core\View;
use App\Domain\Post;
use App\Service\AuthService;

final class ArchiveController
{
    public function __construct(
        private Database $db,
        private View $view,
        private Config $config,
    ) {
    }

    public function index(array $ctx): Response
    {
        $rows = $this->db->query(
            "SELECT p.*, u.name AS author_name "
            . "FROM posts p LEFT JOIN users u ON u.id = p.author_id "
            . "WHERE p.status = 'published' "
            . "ORDER BY p.published_at DESC"
        );
        $posts = array_map(static fn (array $r): Post => Post::fromRow($r), $rows);
        $grouped = $this->groupByMonth($posts);

        $body = $this->view->render('archive/index', [
            'title'    => 'آرشیو — ' . $this->config->get('app.name'),
            'grouped'  => $grouped,
            'total'    => count($posts),
            'user'     => AuthService::current(),
        ]);
        return (new Response())->html($body);
    }

    /** Single month view: posts for a specific YYYY-MM. */
    public function month(array $ctx): Response
    {
        $month = (string) ($ctx['params']['month'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return (new Response())->redirect('/archive');
        }
        [$year, $mon] = explode('-', $month);
        $start = "{$year}-{$mon}-01T00:00:00";
        // Compute next month
        $endDate = (new \DateTimeImmutable("{$year}-{$mon}-01"))
            ->modify('first day of next month')
            ->format('Y-m-d\TH:i:s');

        $rows = $this->db->query(
            "SELECT p.*, u.name AS author_name "
            . "FROM posts p LEFT JOIN users u ON u.id = p.author_id "
            . "WHERE p.status = 'published' "
            . "AND p.published_at >= :start AND p.published_at < :end "
            . "ORDER BY p.published_at DESC",
            ['start' => $start, 'end' => $endDate]
        );
        $posts = array_map(static fn (array $r): Post => Post::fromRow($r), $rows);

        $monthName = $this->monthName((int) $mon);

        $body = $this->view->render('archive/month', [
            'title'  => "آرشیو: {$monthName} {$year} — " . $this->config->get('app.name'),
            'month'  => $month,
            'label'  => "{$monthName} {$year}",
            'posts'  => $posts,
            'user'   => AuthService::current(),
        ]);
        return (new Response())->html($body);
    }

    /**
     * @param array<int, Post> $posts
     * @return array<string, array{label: string, posts: array<int, Post>}>
     */
    private function groupByMonth(array $posts): array
    {
        $grouped = [];
        foreach ($posts as $post) {
            $key = substr((string) $post->publishedAt, 0, 7); // YYYY-MM
            if (!isset($grouped[$key])) {
                [$y, $m] = explode('-', $key);
                $grouped[$key] = [
                    'label' => $this->monthName((int) $m) . ' ' . $y,
                    'posts' => [],
                ];
            }
            $grouped[$key]['posts'][] = $post;
        }
        return $grouped;
    }

    private function monthName(int $month): string
    {
        $names = [
            1 => 'ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن',
            'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر',
        ];
        return $names[$month] ?? "ماه {$month}";
    }
}
