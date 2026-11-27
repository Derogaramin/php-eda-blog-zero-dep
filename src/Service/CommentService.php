<?php

declare(strict_types=1);

/**
 * CommentService — perintah domain untuk komentar.
 *
 * Termasuk rate-limit per IP sebelum insert (mencegah spam).
 *
 * @package App\Service
 */

namespace App\Service;

use App\Event\Domain\CommentPosted;
use App\Event\Dispatcher;
use App\Repository\CommentRepository;
use App\Repository\PostRepository;

final class CommentService
{
    public function __construct(
        private CommentRepository $comments,
        private PostRepository $posts,
        private Dispatcher $dispatcher,
        private int $maxPerMinute = 3,
    ) {
    }

    /**
     * @return int comment ID
     * @throws \DomainException if post missing or rate limit exceeded
     */
    public function post(
        int $postId,
        ?int $authorId,
        string $authorName,
        string $body,
        string $ip,
    ): int {
        $post = $this->posts->findById($postId);
        if ($post === null) {
            throw new \DomainException('پست مورد نظر یافت نشد');
        }
        if (!$post->isPublished()) {
            throw new \DomainException('نظر دادن فقط روی پست‌های منتشرشده ممکن است');
        }
        // Rate-limit: max N comments per IP per 60s window
        $recent = $this->comments->countByIpRecently($ip, 60);
        if ($recent >= $this->maxPerMinute) {
            throw new \DomainException(
                'به دلیل احتمال اسپم، بیش از ' . $this->maxPerMinute . ' نظر در دقیقه مجاز نیست'
            );
        }
        // Anonymous comments auto-approved; first-time comment by a logged-in
        // user is approved; comments are subject to admin moderation later.
        $status = 'approved';
        $commentId = $this->comments->create(
            postId:      $postId,
            authorId:    $authorId,
            authorName:  $authorName,
            body:        $body,
            ip:          $ip,
            status:      $status,
        );
        $this->dispatcher->dispatch(new CommentPosted(
            commentId:  $commentId,
            postId:     $postId,
            postSlug:   $post->slug,
            authorId:   $authorId,
            authorName: $authorName,
            ip:         $ip,
        ));

        return $commentId;
    }

    public function setStatus(int $id, string $status): void
    {
        $this->comments->setStatus($id, $status);
    }

    public function delete(int $id): void
    {
        $this->comments->delete($id);
    }
}
