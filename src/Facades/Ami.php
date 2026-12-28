<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Facades;

use Fperdomo\LaravelAgi\Ami\AmiClient;
use Fperdomo\PhpAgi\AgiAsteriskManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array<string, mixed> send(string $action, array<string, mixed> $parameters = [])
 * @method static void disconnect()
 *
 * @see AmiClient
 *
 * @mixin AgiAsteriskManager
 */
final class Ami extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AmiClient::class;
    }
}
