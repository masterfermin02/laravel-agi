<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\FastAgi;

use Closure;
use RuntimeException;
use Socket;

/**
 * Accepts FastAGI connections and hands each one to its own process, with the
 * socket as that process's STDIN and STDOUT. That is what php-agi expects, and
 * it keeps one call from blocking or breaking another.
 */
final class Server
{
    private ?Socket $socket = null;

    /** @var array<int, resource> */
    private array $workers = [];

    private bool $stopping = false;

    /**
     * @param  list<string>  $command  The command that handles one call.
     * @param  Closure(string): mixed  $log
     */
    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly int $maxConnections,
        private readonly array $command,
        private readonly string $workingDirectory,
        private readonly Closure $log,
    ) {}

    /**
     * Bind the port, and return the address that is being listened on.
     */
    public function listen(): string
    {
        $isIpv6 = str_contains($this->host, ':');

        // Without close-on-exec, active calls would inherit the port and keep
        // it in use after the server stops.
        $type = SOCK_STREAM | (defined('SOCK_CLOEXEC') ? SOCK_CLOEXEC : 0);
        $socket = @socket_create($isIpv6 ? AF_INET6 : AF_INET, $type, SOL_TCP);

        if ($socket === false) {
            throw $this->socketError('Unable to create the FastAGI socket');
        }

        socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);

        if (! @socket_bind($socket, $this->host, $this->port) || ! @socket_listen($socket, SOMAXCONN)) {
            throw $this->socketError(sprintf('Unable to listen on %s port %d', $this->host, $this->port), $socket);
        }

        // Another process may take the connection between select and accept.
        socket_set_nonblock($socket);
        socket_getsockname($socket, $address, $port);

        $this->socket = $socket;

        return sprintf($isIpv6 ? '[%s]:%d' : '%s:%d', $address, $port);
    }

    /**
     * Serve calls until stop() is called and the active calls have ended.
     */
    public function run(): void
    {
        while (! $this->stopping) {
            $this->acceptNext();
            $this->reap();
        }

        if ($this->socket instanceof Socket) {
            socket_close($this->socket);
            $this->socket = null;
        }

        while ($this->workers !== []) {
            usleep(100_000);
            $this->reap();
        }
    }

    /**
     * Stop accepting calls. A second request ends the active ones.
     */
    public function stop(): void
    {
        if ($this->stopping) {
            foreach ($this->workers as $worker) {
                proc_terminate($worker);
            }
        }

        $this->stopping = true;
    }

    private function acceptNext(): void
    {
        if (! $this->socket instanceof Socket) {
            throw new RuntimeException('Call listen() before run().');
        }

        $read = [$this->socket];
        $write = $except = null;

        // A signal interrupts the wait, which is reported as a failure.
        if (! @socket_select($read, $write, $except, 1)) {
            return;
        }

        $connection = @socket_accept($this->socket);

        if ($connection === false) {
            return;
        }

        $this->reap();

        if (count($this->workers) >= $this->maxConnections) {
            socket_close($connection);
            ($this->log)(sprintf('Refused a call: the limit of %d active calls was reached.', $this->maxConnections));

            return;
        }

        $this->startWorker($connection);
    }

    private function startWorker(Socket $connection): void
    {
        socket_set_block($connection);
        $stream = socket_export_stream($connection);

        // STDERR is not listed, so the worker inherits it from the server.
        $worker = $stream === false ? false : proc_open(
            $this->command,
            [0 => $stream, 1 => $stream],
            $pipes,
            $this->workingDirectory,
        );

        // The worker has its own copy. Closing ours lets the call end with it.
        if (is_resource($stream)) {
            fclose($stream);
        }

        if ($worker === false) {
            ($this->log)('Unable to start a process for the call.');

            return;
        }

        $this->workers[] = $worker;
    }

    private function reap(): void
    {
        foreach ($this->workers as $key => $worker) {
            if (! proc_get_status($worker)['running']) {
                proc_close($worker);
                unset($this->workers[$key]);
            }
        }
    }

    private function socketError(string $message, ?Socket $socket = null): RuntimeException
    {
        return new RuntimeException(sprintf('%s: %s', $message, socket_strerror(socket_last_error($socket))));
    }
}
