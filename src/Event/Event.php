<?php

declare(strict_types=1);

/**
 * Base class untuk domain events.
 *
 * Aturan EDA skill php-zero-dep:
 *   - readonly properties (immutable setelah construct)
 *   - tidak ada side-effect di constructor
 *   - occurredAt untuk audit trail
 *
 * @package App\Event
 * @see docs/architecture/10-eda.md
 */

namespace App\Event;

abstract class Event
{
    public readonly \DateTimeImmutable $occurredAt;

    public function __construct(?\DateTimeImmutable $occurredAt = null)
    {
        $this->occurredAt = $occurredAt ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    /** Nama kanonik event — nama kelas pendek. */
    public function name(): string
    {
        $short = substr(strrchr($this::class, '\\'), 1);
        return $short === false ? $this::class : $short;
    }

    /** Payload sebagai array — untuk audit log dan event store. */
    public function payload(): array
    {
        $out = [];
        $reflect = new \ReflectionObject($this);
        foreach ($reflect->getProperties(\ReflectionProperty::IS_PUBLIC) as $prop) {
            if ($prop->name === 'occurredAt') {
                continue;
            }
            $val = $prop->getValue($this);
            $out[$prop->name] = is_object($val) ? get_class($val) : $val;
        }
        return $out;
    }
}
