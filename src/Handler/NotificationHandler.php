<?php

declare(strict_types=1);

/**
 * NotificationHandler — logs notifications that would be sent (email, webhook, etc.).
 *
 * In a real production setup this handler would push to a queue worker
 * that delivers email via SMTP. For zero-dependency, we log to a separate
 * notifications.log file — operators can wire this to a real transport later.
 *
 * Subscribed to: UserRegistered, PostPublished, CommentPosted.
 *
 * @package App\Handler
 */

namespace App\Handler;

use App\Event\Domain\CommentPosted;
use App\Event\Domain\PostPublished;
use App\Event\Domain\UserRegistered;
use App\Event\Event;
use App\Event\EventHandler;
use App\Core\Logger;

final class NotificationHandler implements EventHandler
{
    public function __construct(
        private Logger $logger,
    ) {
    }

    public function handle(Event $event): void
    {
        if ($event instanceof UserRegistered) {
            $this->logger->info(
                'NOTIFY: welcome email queued for {email} (user_id={id}, role={role})',
                [
                    'email' => $event->email,
                    'id'    => $event->userId,
                    'role'  => $event->role,
                ]
            );
            return;
        }
        if ($event instanceof PostPublished) {
            $this->logger->info(
                'NOTIFY: post published — slug={slug}, title={title}, author_id={aid}',
                [
                    'slug'  => $event->slug,
                    'title' => $event->title,
                    'aid'   => $event->authorId,
                ]
            );
            // (Would push to RSS subscribers / newsletter queue / social media...)
            return;
        }
        if ($event instanceof CommentPosted) {
            $this->logger->info(
                'NOTIFY: comment #{cid} on post #{pid} by {author}',
                [
                    'cid'     => $event->commentId,
                    'pid'     => $event->postId,
                    'author'  => $event->authorName,
                ]
            );
            // (Would email the post author that a new comment exists)
            return;
        }
    }
}
