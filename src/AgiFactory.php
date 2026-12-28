<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi;

use Fperdomo\PhpAgi\Agi;

/**
 * Builds the AGI session for the current process from STDIN and STDOUT.
 */
class AgiFactory
{
    public function __construct(
        private readonly ?string $configFile,
        private readonly string $tempDir,
        private readonly bool $debug,
    ) {}

    /**
     * This reads the request headers, so it blocks until Asterisk sends them.
     */
    public function make(): Agi
    {
        return new Agi($this->configFile, [
            'tempdir' => $this->tempDir,
            'debug' => $this->debug,
            // Laravel's own error handler must stay in place.
            'error_handler' => false,
        ]);
    }
}
