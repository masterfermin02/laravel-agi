<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Exceptions;

use RuntimeException;

final class AgiScriptNotFound extends RuntimeException
{
    public static function named(string $script): self
    {
        return new self(sprintf('No AGI handler is registered for script [%s].', $script));
    }
}
