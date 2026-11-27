<?php

declare(strict_types=1);

/**
 * PostService — perintah domain untuk post (create/update/delete/publish).
 *
 * Setiap perintah memancarkan event domain. Status transisi (draft ->
 * published) dipancarkan sebagai PostPublished jika post sebelumnya
 * draft dan sekarang published.
 *
 * @package App\Service
 */

namespace App\Service;

use App\Event\Domain\PostCreated;
use App\Event\Domain\PostDeleted;
use App\Event\Domain\PostPublished;
use App\Event\Domain\PostUpdated;
use App\Event\Dispatcher;
use App\Repository\PostRepository;
use App\Support\Slugify;

final class PostService
{
    public function __construct(
        private PostRepository $posts,
        private Dispatcher $dispatcher,
        private Slugify $slugifier,
    ) {
    }

    public function create(
        string $title,
        string $excerpt,
        string $bodyMarkdown,
        int $authorId,
        string $status,
    ): int {
        $slug = $this->uniqueSlug($title);
        $postId = $this->posts->create(
            slug:         $slug,
            title:        $title,
            excerpt:      $excerpt,
            bodyMarkdown: $bodyMarkdown,
            authorId:     $authorId,
            status:       $status,
        );

        if ($status === 'published') {
            $this->dispatcher->dispatch(new PostPublished(
                postId:   $postId,
                slug:     $slug,
                title:    $title,
                authorId: $authorId,
            ));
        }
        // PostCreated fires after PostPublished so handlers see both signals.
        $this->dispatcher->dispatch(new PostCreated(
            postId:   $postId,
            slug:     $slug,
            title:    $title,
            authorId: $authorId,
            status:   $status,
        ));

        return $postId;
    }

    public function update(
        int $id,
        string $title,
        string $excerpt,
        string $bodyMarkdown,
        string $status,
    ): void {
        $existing = $this->posts->findById($id);
        if ($existing === null) {
            throw new \DomainException('Post tidak ditemukan');
        }
        $wasDraft = $existing->isDraft();
        // Reuse existing slug if title unchanged; else generate a new unique one.
        if ($existing->title === $title) {
            $slug = $existing->slug;
        } else {
            $slug = $this->uniqueSlug($title, $id);
        }
        $this->posts->update(
            id:           $id,
            slug:         $slug,
            title:        $title,
            excerpt:      $excerpt,
            bodyMarkdown: $bodyMarkdown,
            status:       $status,
        );

        // Status transition: draft -> published
        if ($wasDraft && $status === 'published') {
            $this->dispatcher->dispatch(new PostPublished(
                postId:   $id,
                slug:     $slug,
                title:    $title,
                authorId: $existing->authorId,
            ));
        }
        $this->dispatcher->dispatch(new PostUpdated(
            postId:   $id,
            slug:     $slug,
            title:    $title,
            editorId: $existing->authorId,
            status:   $status,
        ));
    }

    public function delete(int $id, int $deleterId, bool $soft = true): void
    {
        $existing = $this->posts->findById($id);
        if ($existing === null) {
            throw new \DomainException('Post tidak ditemukan');
        }
        if ($soft) {
            $this->posts->softDelete($id);
        }
        $this->dispatcher->dispatch(new PostDeleted(
            postId:    $id,
            slug:      $existing->slug,
            deleterId: $deleterId,
            soft:      $soft,
        ));
    }

    private function uniqueSlug(string $title, ?int $excludeId = null): string
    {
        $base = $this->slugifier->make($title);
        $slug = $base;
        $i = 1;
        while ($this->posts->slugExists($slug, $excludeId)) {
            $slug = $base . '-' . (++$i);
        }
        return $slug;
    }
}
