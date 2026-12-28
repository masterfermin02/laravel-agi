<?php

declare(strict_types=1);

use Fperdomo\LaravelAgi\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/**
 * Start a fixture script that prints its port on the first line of output.
 *
 * @param  list<string>  $arguments
 * @return array{process: resource, port: int, output: resource}
 */
function startFixture(string $script, array $arguments = []): array
{
    $process = proc_open(
        [PHP_BINARY, __DIR__.'/Fixtures/'.$script, ...$arguments],
        [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes,
    );

    stream_set_timeout($pipes[1], 20);

    while (($line = fgets($pipes[1])) !== false) {
        if (preg_match('/:(\d+)/', $line, $matches) === 1) {
            return ['process' => $process, 'port' => (int) $matches[1], 'output' => $pipes[1]];
        }
    }

    throw new RuntimeException(sprintf('Fixture [%s] did not start.', $script));
}

/**
 * Wait for a fixture to end, and return its exit code, or null if it hangs.
 *
 * @param  array{process: resource}  $fixture
 */
function waitForExit(array $fixture, float $seconds = 10): ?int
{
    $deadline = microtime(true) + $seconds;

    do {
        $status = proc_get_status($fixture['process']);

        if (! $status['running']) {
            return $status['exitcode'];
        }

        usleep(50_000);
    } while (microtime(true) < $deadline);

    proc_terminate($fixture['process'], SIGKILL);

    return null;
}
