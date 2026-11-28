<?php

declare(strict_types=1);

/**
 * Event Store — mekanisme persistensi event untuk audit trail.
 *
 * Mengikuti pola Event Sourcing ringan: setiap event yang dipublikasikan
 * melalui Dispatcher juga disimpan di tabel `events` (append-only).
 * Tidak digunakan untuk rehidrasi state aggregate (terlalu kompleks untuk
 * blog); tujuannya murni audit dan transparansi operasional.
 *
 * @package App\Event
 * @security-level data
 */

namespace App\Event;

use App\Core\Database;
use App\Core\Logger;

final class EventStore
{
    public function __construct(
        private Database $db,
        private ?Logger $logger = null,
    ) {
    }

    public function ensureSchema(): void
    {
        $this->db->execute(
            'CREATE TABLE IF NOT EXISTS events ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'event_type TEXT NOT NULL, '
            . 'payload TEXT NOT NULL, '
            . 'occurred_at TEXT NOT NULL, '
            . 'actor_ip TEXT, '
            . 'actor_user_id INTEGER)'
        );
    }

    public function record(Event $event, ?string $actorIp = null, ?int $actorUserId = null): int
    {
        $payload = json_encode(
            $event->payload(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        $this->db->execute(
            'INSERT INTO events (event_type, payload, occurred_at, actor_ip, actor_user_id) '
            . 'VALUES (:type, :payload, :at, :ip, :uid)',
            [
                'type'    => $event->name(),
                'payload' => $payload ?: '{}',
                'at'      => $event->occurredAt->format('c'),
                'ip'      => $actorIp,
                'uid'     => $actorUserId,
            ]
        );
        $id = $this->db->lastInsertId();
        $this->logger?->debug('Event recorded: {type}', ['type' => $event->name(), 'id' => $id]);

        return $id;
    }

    /** @return array<int, array<string, mixed>> */
    public function recent(int $limit = 50): array
    {
        $rows = $this->db->query(
            'SELECT * FROM events ORDER BY id DESC LIMIT :limit',
            ['limit' => $limit]
        );
        return array_map(static function (array $row): array {
            $row['payload'] = json_decode((string) $row['payload'], true) ?: [];
            return $row;
        }, $rows);
    }

    /** @return array<int, array<string, mixed>> */
    public function byType(string $type, int $limit = 50): array
    {
        return $this->db->query(
            'SELECT * FROM events WHERE event_type = :type ORDER BY id DESC LIMIT :limit',
            ['type' => $type, 'limit' => $limit]
        );
    }
}
