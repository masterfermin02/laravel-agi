<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Facades;

use Fperdomo\LaravelAgi\AgiRouter;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void script(string $name, \Closure|string $handler)
 * @method static bool has(string $name)
 * @method static void dispatch(string $name, \Fperdomo\PhpAgi\Agi $agi, array<int|string, mixed> $parameters = [])
 *
 * @see AgiRouter
 */
final class AgiRoute extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AgiRouter::class;
    }
}
