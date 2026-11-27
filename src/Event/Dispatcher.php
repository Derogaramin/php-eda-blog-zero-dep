<?php

declare(strict_types=1);

/**
 * Event Dispatcher gaya PSR-14 — manual, sekitar 70 baris.
 *
 * Mendukung:
 *   - listen(): registrasi handler berdasarkan nama kelas event
 *   - dispatch(): sinkron, eksekusi semua listener untuk event
 *   - trapping: error listener ditangkap, dicatat di log, tidak
 *     melempar ulang (anti-pattern EDA: kegagalan listener tidak
 *     boleh memengaruhi pemanggil layanan domain).
 *
 * @package App\Event
 * @security-level core
 */

namespace App\Event;

use App\Core\Logger;
use Throwable;

final class Dispatcher
{
    /** @var array<class-string, array<int, callable|EventHandler>> */
    private array $listeners = [];

    /** @var array<int, array{event: string, handler: string, at: string}> */
    private array $dispatchLog = [];

    private bool $collectTraces = false;

    public function __construct(
        private ?Logger $logger = null,
    ) {
    }

    /** Enable trace collection for tests/debugging. */
    public function collectTraces(bool $on = true): void
    {
        $this->collectTraces = $on;
    }

    /**
     * @param class-string<Event> $eventClass
     * @param callable(Event): void|EventHandler $handler
     */
    public function subscribe(string $eventClass, callable|EventHandler $handler): void
    {
        $this->listeners[$eventClass][] = $handler;
    }

    /** Alias pendek untuk subscribe. */
    public function listen(string $eventClass, callable|EventHandler $handler): void
    {
        $this->subscribe($eventClass, $handler);
    }

    /**
     * Dispatch an event synchronously to all subscribed listeners.
     * Listener errors are caught and logged, never rethrown.
     *
     * @template T of Event
     * @param T $event
     * @return T
     */
    public function dispatch(Event $event): Event
    {
        $eventClass = $event::class;
        $handlers = $this->listeners[$eventClass] ?? [];

        foreach ($handlers as $handler) {
            $handlerLabel = is_object($handler) ? $handler::class : '{closure}';
            try {
                if ($handler instanceof EventHandler) {
                    $handler->handle($event);
                } else {
                    $handler($event);
                }
                if ($this->collectTraces) {
                    $this->dispatchLog[] = [
                        'event'   => $eventClass,
                        'handler' => $handlerLabel,
                        'at'      => date('c'),
                    ];
                }
            } catch (Throwable $e) {
                // Critical: a listener failure must NOT bubble up to the caller.
                $this->logger?->error(
                    'Event listener failed: {message}',
                    [
                        'event'   => $eventClass,
                        'handler' => $handlerLabel,
                        'message' => $e->getMessage(),
                        'type'    => $e::class,
                        'file'    => $e->getFile(),
                        'line'    => $e->getLine(),
                    ]
                );
            }
        }

        return $event;
    }

    /** @return array<int, array{event: string, handler: string, at: string}> */
    public function traces(): array
    {
        return $this->dispatchLog;
    }

    /** @return array<class-string, int> */
    public function subscriptions(): array
    {
        $out = [];
        foreach ($this->listeners as $event => $handlers) {
            $out[$event] = count($handlers);
        }
        return $out;
    }
}
