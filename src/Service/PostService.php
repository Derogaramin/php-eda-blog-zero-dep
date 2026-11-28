<?php

declare(strict_types=1);

/**
 * PostService — perintah domain untuk post (create/update/delete/publish).
 *
 * Setiap perintah memancarkan event domain. Status transisi (draft ->
 * published) dipancarkan sebagai PostPublished jika post sebelumnya
 * draft dan sekarang published. Tags dapat disinkronkan bersamaan
 * dengan create/update dan memancarkan TagsSynced event terpisah.
 *
 * @package App\Service
 */

namespace App\Service;

use App\Event\Domain\PostCreated;
use App\Event\Domain\PostDeleted;
use App\Event\Domain\PostPublished;
use App\Event\Domain\PostUpdated;
use App\Event\Domain\TagsSynced;
use App\Event\Dispatcher;
use App\Repository\PostRepository;
use App\Repository\TagRepository;
use App\Support\Slugify;

final class PostService
{
    public function __construct(
        private PostRepository $posts,
        private Dispatcher $dispatcher,
        private Slugify $slugifier,
        private ?TagRepository $tags = null,
    ) {
    }

    /**
     * @param array<int, string> $tagNames
     */
    public function create(
        string $title,
        string $excerpt,
        string $bodyMarkdown,
        int $authorId,
        string $status,
        array $tagNames = [],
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

        if ($tagNames !== [] && $this->tags !== null) {
            $this->tags->syncForPost($postId, $tagNames);
            $this->dispatchTagsSynced($postId, $slug, $tagNames);
        }

        if ($status === 'published') {
            $this->dispatcher->dispatch(new PostPublished(
                postId:   $postId,
                slug:     $slug,
                title:    $title,
                authorId: $authorId,
            ));
        }
        $this->dispatcher->dispatch(new PostCreated(
            postId:   $postId,
            slug:     $slug,
            title:    $title,
            authorId: $authorId,
            status:   $status,
        ));

        return $postId;
    }

    /**
     * @param array<int, string> $tagNames
     */
    public function update(
        int $id,
        string $title,
        string $excerpt,
        string $bodyMarkdown,
        string $status,
        array $tagNames = [],
    ): void {
        $existing = $this->posts->findById($id);
        if ($existing === null) {
            throw new \DomainException('Post tidak ditemukan');
        }
        $wasDraft = $existing->isDraft();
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

        if ($this->tags !== null) {
            $this->tags->syncForPost($id, $tagNames);
            $this->dispatchTagsSynced($id, $slug, $tagNames);
        }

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

    /**
     * @param array<int, string> $tagNames
     */
    private function dispatchTagsSynced(int $postId, string $slug, array $tagNames): void
    {
        $slugs = [];
        foreach ($tagNames as $name) {
            $name = trim((string) $name);
            if ($name !== '') {
                // Re-derive the same slug the repository would use, so the
                // event carries canonical slugs that match what's stored.
                $slugs[] = preg_replace('/[^a-z0-9\-]+/', '', strtolower(
                    str_replace(' ', '-', $name)
                )) ?: 'tag';
            }
        }
        $this->dispatcher->dispatch(new TagsSynced(
            postId:   $postId,
            postSlug: $slug,
            tagSlugs: $slugs,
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
