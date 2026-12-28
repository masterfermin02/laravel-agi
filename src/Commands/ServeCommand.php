<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Commands;

use Fperdomo\LaravelAgi\FastAgi\Server;
use Illuminate\Console\Command;

use function Illuminate\Support\artisan_binary;

final class ServeCommand extends Command
{
    protected $signature = 'agi:serve
        {--host= : The address to listen on}
        {--port= : The port to listen on}
        {--max-connections= : How many calls to handle at the same time}';

    protected $description = 'Start the FastAGI server';

    public function handle(): int
    {
        $server = new Server(
            host: (string) ($this->option('host') ?? config('agi.fastagi.host')),
            port: (int) ($this->option('port') ?? config('agi.fastagi.port')),
            maxConnections: (int) ($this->option('max-connections') ?? config('agi.fastagi.max_connections')),
            command: $this->workerCommand(),
            workingDirectory: base_path(),
            log: fn (string $message) => $this->components->warn($message),
        );

        $this->trap(static fn (): array => [SIGINT, SIGTERM], function () use ($server): void {
            $this->components->info('Stopping. Waiting for active calls to finish; signal again to end them now.');
            $server->stop();
        });

        $address = $server->listen();
        $this->components->info(sprintf('FastAGI server listening on [agi://%s].', $address));

        $server->run();

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function workerCommand(): array
    {
        // An error before Laravel boots must not reach STDOUT either.
        return [PHP_BINARY, '-d', 'display_errors=stderr', artisan_binary(), 'agi:run'];
    }
}
