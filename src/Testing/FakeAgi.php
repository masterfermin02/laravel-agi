<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Testing;

use Fperdomo\PhpAgi\Agi;
use PHPUnit\Framework\Assert;

/**
 * An AGI session without Asterisk: it records commands and returns the
 * replies that the test sets up.
 */
final class FakeAgi extends Agi
{
    /** @var list<string> */
    public array $commands = [];

    /** @var array<string, list<array{code: string, result: string, data: string}>> */
    private array $replies = [];

    /**
     * The parent constructor is skipped on purpose, because it reads STDIN.
     *
     * @param  array<string, string>  $request  AGI variables, such as agi_callerid.
     */
    public function __construct(array $request = [])
    {
        $this->request = $request;
        $this->config = ['phpagi' => ['debug' => false, 'tempdir' => sys_get_temp_dir()]];
    }

    /**
     * Set the reply for commands that start with a prefix. Call it again with
     * the same prefix to queue replies; the last one is then repeated.
     */
    public function reply(string $prefix, int|string $result, string $data = ''): self
    {
        $this->replies[$prefix][] = ['code' => '200', 'result' => (string) $result, 'data' => $data];

        return $this;
    }

    /**
     * @return array{code: string, result: string, data: string}
     */
    public function evaluate(mixed $command): array
    {
        $command = trim((string) $command);
        $this->commands[] = $command;

        foreach ($this->replies as $prefix => $replies) {
            if (str_starts_with($command, $prefix)) {
                if (count($replies) > 1) {
                    array_shift($this->replies[$prefix]);
                }

                return $replies[0];
            }
        }

        return ['code' => '200', 'result' => '0', 'data' => ''];
    }

    public function assertSent(string $prefix): self
    {
        Assert::assertTrue($this->wasSent($prefix), sprintf("The AGI command [%s] was not sent. Sent:\n%s", $prefix, implode("\n", $this->commands)));

        return $this;
    }

    public function assertNotSent(string $prefix): self
    {
        Assert::assertFalse($this->wasSent($prefix), sprintf('The AGI command [%s] was sent.', $prefix));

        return $this;
    }

    private function wasSent(string $prefix): bool
    {
        return array_any($this->commands, static fn (string $command): bool => str_starts_with($command, $prefix));
    }
}
