<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Ami;

use Closure;
use Exception;
use Fperdomo\LaravelAgi\Exceptions\AmiException;
use Fperdomo\PhpAgi\AgiAsteriskManager;
use InvalidArgumentException;

/**
 * Sends actions to Asterisk. It connects on first use, and again when the
 * connection was lost, so it can live in a long-running queue worker.
 *
 * @mixin AgiAsteriskManager
 */
final class AmiClient
{
    private ?AgiAsteriskManager $manager = null;

    public function __construct(private readonly AmiConnector $connector) {}

    /**
     * Send an action and return the response.
     *
     * @param  array<string, mixed>  $parameters  An array value sends its key once per item.
     * @return array<string, mixed>
     *
     * @throws AmiException
     */
    public function send(string $action, array $parameters = []): array
    {
        $this->guardAgainstInjection([$action, $parameters]);

        return $this->attempt(static fn (AgiAsteriskManager $manager): array => $manager->send_request($action, $parameters));
    }

    public function disconnect(): void
    {
        $manager = $this->manager;
        $this->manager = null;

        if (! $manager instanceof AgiAsteriskManager || ! is_resource($manager->socket)) {
            return;
        }

        try {
            $manager->disconnect();
        } catch (Exception) {
            // Asterisk may already have closed its side.
            if (is_resource($manager->socket)) { // @phpstan-ignore function.alreadyNarrowedType (php-agi may have closed it)
                fclose($manager->socket);
            }
        }
    }

    /**
     * Forward to php-agi's own methods, such as Ping(), Command() and Hangup().
     *
     * @param  array<int|string, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        $this->guardAgainstInjection($arguments);

        return $this->attempt(static fn (AgiAsteriskManager $manager): mixed => $manager->{$method}(...$arguments));
    }

    /**
     * @template T
     *
     * @param  Closure(AgiAsteriskManager): T  $callback
     * @return T
     */
    private function attempt(Closure $callback): mixed
    {
        if (! $this->isConnected()) {
            $this->manager = $this->connector->connect();
        }

        try {
            return $callback($this->manager);
        } catch (Exception $e) {
            // A late reply could be mistaken for the next one, so start over.
            if (is_resource($this->manager->socket)) {
                fclose($this->manager->socket);
            }

            $this->manager = null;

            throw new AmiException('The AMI request failed: '.$e->getMessage(), previous: $e);
        }
    }

    /** @phpstan-assert-if-true !null $this->manager */
    private function isConnected(): bool
    {
        return $this->manager instanceof AgiAsteriskManager
            && is_resource($this->manager->socket)
            && ! feof($this->manager->socket);
    }

    /**
     * AMI separates fields with line breaks, so a value that holds one could
     * add fields of its own, such as the application that a call runs.
     *
     * @param  array<int|string, mixed>  $values
     */
    private function guardAgainstInjection(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $this->guardAgainstInjection($value);
            }

            foreach ([$key, $value] as $text) {
                if (is_scalar($text) && strpbrk((string) $text, "\r\n") !== false) {
                    throw new InvalidArgumentException('AMI values cannot contain line breaks.');
                }
            }
        }
    }
}
