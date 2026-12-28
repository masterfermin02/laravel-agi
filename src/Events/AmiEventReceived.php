<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Events;

/**
 * Dispatched by ami:listen for every event that Asterisk sends.
 */
final readonly class AmiEventReceived
{
    /**
     * @param  string  $name  The event name as Asterisk sends it, such as "Hangup".
     * @param  array<string, string>  $payload  Every field of the event.
     */
    public function __construct(
        public string $name,
        public array $payload,
    ) {}
}
