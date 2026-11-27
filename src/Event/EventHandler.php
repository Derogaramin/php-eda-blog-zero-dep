<?php

declare(strict_types=1);

/**
 * Interface untuk event handler (subscriber).
 *
 * Setiap handler satu tanggung jawab (Single Responsibility).
 * Error di handler tidak boleh bocor ke pemanggil dispatcher
 * (ditangkap di Dispatcher::dispatch() dan dicatat di log).
 *
 * @package App\Event
 */

namespace App\Event;

interface EventHandler
{
    /**
     * @template T of Event
     * @param T $event
     */
    public function handle(Event $event): void;
}
