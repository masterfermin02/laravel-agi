<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi;

use Closure;
use Fperdomo\LaravelAgi\Contracts\AgiHandler;
use Fperdomo\LaravelAgi\Exceptions\AgiScriptNotFound;
use Fperdomo\PhpAgi\Agi;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Maps the script names that Asterisk asks for to their handlers.
 */
final class AgiRouter
{
    /** @var array<string, Closure|class-string<AgiHandler>> */
    private array $scripts = [];

    public function __construct(private readonly Container $container) {}

    /**
     * Register the handler for a script name.
     *
     * @param  Closure|string  $handler  A closure, or the class name of an AgiHandler.
     */
    public function script(string $name, Closure|string $handler): void
    {
        if (is_string($handler) && ! is_subclass_of($handler, AgiHandler::class)) {
            throw new InvalidArgumentException(sprintf('AGI handler [%s] must implement %s.', $handler, AgiHandler::class));
        }

        $this->scripts[$this->normalize($name)] = $handler;
    }

    public function has(string $name): bool
    {
        return isset($this->scripts[$this->normalize($name)]);
    }

    /**
     * Run the handler that is registered for a script name.
     *
     * @param  array<int|string, mixed>  $parameters
     *
     * @throws AgiScriptNotFound
     */
    public function dispatch(string $name, Agi $agi, array $parameters = []): void
    {
        $handler = $this->scripts[$this->normalize($name)] ?? throw AgiScriptNotFound::named($name);

        if ($handler instanceof Closure) {
            $this->container->call($handler, ['agi' => $agi, 'parameters' => $parameters]);

            return;
        }

        $this->container->make($handler)->handle($agi, $parameters);
    }

    private function normalize(string $name): string
    {
        return trim($name, '/');
    }
}
