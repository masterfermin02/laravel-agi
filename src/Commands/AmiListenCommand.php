<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Commands;

use Fperdomo\LaravelAgi\Ami\AmiListener;
use Fperdomo\LaravelAgi\Exceptions\AmiException;
use Illuminate\Console\Command;

final class AmiListenCommand extends Command
{
    protected $signature = 'ami:listen';

    protected $description = 'Dispatch a Laravel event for every Asterisk manager event';

    public function handle(AmiListener $listener): int
    {
        $this->trap(static fn (): array => [SIGINT, SIGTERM], $listener->stop(...));

        try {
            $listener->listen(fn () => $this->components->info('Listening for Asterisk events.'));
        } catch (AmiException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
