<?php

declare(strict_types=1);

/**
 * AuditLogHandler — append every dispatched domain event to the EventStore.
 *
 * Subscribed to ALL domain events. This is the canonical audit trail
 * (separate from the application log).
 *
 * @package App\Handler
 */

namespace App\Handler;

use App\Event\Event;
use App\Event\EventStore;
use App\Event\EventHandler;

final class AuditLogHandler implements EventHandler
{
    public function __construct(
        private EventStore $store,
    ) {
    }

    public function handle(Event $event): void
    {
        // The EventStore table is append-only. actorIp and actorUserId
        // are best-effort; for now we record from event payload if present.
        $actorIp = null;
        $actorUserId = null;
        $payload = $event->payload();
        if (isset($payload['ip']) && is_string($payload['ip'])) {
            $actorIp = $payload['ip'];
        }
        if (isset($payload['authorId']) && is_int($payload['authorId'])) {
            $actorUserId = $payload['authorId'];
        } elseif (isset($payload['userId']) && is_int($payload['userId'])) {
            $actorUserId = $payload['userId'];
        }
        $this->store->record($event, $actorIp, $actorUserId);
    }
}
