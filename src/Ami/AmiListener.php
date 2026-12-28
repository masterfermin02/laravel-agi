<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Ami;

use Closure;
use Exception;
use Fperdomo\LaravelAgi\Events\AmiEventReceived;
use Fperdomo\LaravelAgi\Exceptions\AmiException;
use Illuminate\Contracts\Events\Dispatcher;
use Throwable;

/**
 * Turns the events that Asterisk sends into Laravel events.
 */
final class AmiListener
{
    /** Seconds of silence after which the connection is checked with a ping. */
    private const int PING_AFTER = 30;

    private bool $stopping = false;

    public function __construct(
        private readonly AmiConnector $connector,
        private readonly Dispatcher $events,
    ) {}

    /**
     * Listen until stop() is called.
     *
     * @param  (Closure(): mixed)|null  $onConnected
     *
     * @throws AmiException when the connection cannot be opened or is lost
     */
    public function listen(?Closure $onConnected = null): void
    {
        $manager = $this->connector->connect([$this, 'dispatch']);

        if ($onConnected instanceof Closure) {
            $onConnected();
        }

        $lastActivity = time();

        try {
            while (! $this->stopping) {
                $read = [$manager->socket];
                $write = $except = null;

                // The wait is short so that a stop request is noticed. A signal
                // interrupts it, which is reported as a failure.
                if (@stream_select($read, $write, $except, 1)) {
                    $manager->wait_response();
                    $lastActivity = time();
                } elseif (time() - $lastActivity >= self::PING_AFTER) {
                    $manager->Ping();
                    $lastActivity = time();
                }
            }

            $manager->disconnect();
        } catch (Exception $e) {
            throw new AmiException('The connection to Asterisk was lost: '.$e->getMessage(), previous: $e);
        }
    }

    public function stop(): void
    {
        $this->stopping = true;
    }

    /**
     * Called by php-agi for each event.
     *
     * @param  array<string, string>  $payload
     */
    public function dispatch(string $event, array $payload): void
    {
        try {
            $this->events->dispatch(new AmiEventReceived($payload['Event'] ?? $event, $payload));
        } catch (Throwable $e) {
            // One failing listener must not stop the events that follow.
            report($e);
        }
    }
}
