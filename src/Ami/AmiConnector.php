<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Ami;

use Exception;
use Fperdomo\LaravelAgi\Exceptions\AmiException;
use Fperdomo\PhpAgi\AgiAsteriskManager;

/**
 * Opens logged-in connections to the Asterisk Manager Interface.
 */
class AmiConnector
{
    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $username,
        private readonly string $secret,
        private readonly int $timeout,
    ) {}

    /**
     * @param  array{object, string}|null  $onEvent  The method that receives events, as [$object, 'method'].
     *                                               Without one, Asterisk is told not to send any.
     *
     * @throws AmiException
     */
    public function connect(?array $onEvent = null): AgiAsteriskManager
    {
        $manager = new AgiAsteriskManager(null, [
            'server' => $this->host,
            'port' => $this->port,
            'username' => $this->username,
            'secret' => $this->secret,
        ]);

        if ($onEvent !== null) {
            $manager->add_event_handler('*', $onEvent); // @phpstan-ignore argument.type (php-agi documents only function names)
        }

        // php-agi takes both its connect and its read timeout from this setting.
        $previousTimeout = ini_set('default_socket_timeout', (string) $this->timeout);

        try {
            $connected = $manager->connect();

            // Unread events would fill the socket until Asterisk drops it.
            if ($connected && $onEvent === null) {
                $manager->Events('off');
            }
        } catch (Exception $e) {
            throw new AmiException(sprintf('The connection to Asterisk at %s:%d failed: %s', $this->host, $this->port, $e->getMessage()), previous: $e);
        } finally {
            ini_set('default_socket_timeout', (string) $previousTimeout);
        }

        if (! $connected) {
            throw new AmiException($manager->socket === false
                ? sprintf('Unable to connect to Asterisk at %s:%d.', $this->host, $this->port)
                : sprintf('Asterisk at %s:%d did not accept the login for user [%s].', $this->host, $this->port, $this->username));
        }

        return $manager;
    }
}
