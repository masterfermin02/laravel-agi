<?php

declare(strict_types=1);

/**
 * Run agi:run as Asterisk does, with one "200 result=1" reply per command.
 *
 * @param  list<string>  $arguments
 * @return array{string, string, int}
 */
function runAgi(array $arguments, string $headers): array
{
    $process = proc_open(
        [PHP_BINARY, __DIR__.'/../Fixtures/artisan', 'agi:run', ...$arguments],
        [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
        $pipes,
    );

    fwrite($pipes[0], $headers."\n".str_repeat("200 result=1\n", 10));
    fclose($pipes[0]);

    return [stream_get_contents($pipes[1]), stream_get_contents($pipes[2]), proc_close($process)];
}

it('runs the script given as an argument', function (): void {
    [$stdout, , $exitCode] = runAgi(['caller', 'sales', '42'], "agi_callerid: 100\n");

    expect($stdout)->toBe(<<<'AGI'
        SET VARIABLE APP "Fixture"
        SET VARIABLE CALLER "100"
        SET VARIABLE PARAMS "[\"sales\",\"42\"]"

        AGI)
        ->and($exitCode)->toBe(0);
});

it('runs the script in the FastAGI URL with its query string', function (): void {
    [$stdout, , $exitCode] = runAgi([], "agi_network: yes\nagi_network_script: caller?lang=es\nagi_callerid: 100\n");

    expect($stdout)->toContain('SET VARIABLE PARAMS "{\"lang\":\"es\"}"')
        ->and($exitCode)->toBe(0);
});

it('keeps output from a handler away from Asterisk', function (): void {
    [$stdout, $stderr] = runAgi(['noisy'], '');

    expect($stdout)->toBe("ANSWER\n")
        ->and($stderr)->toContain('echoed text', 'dumped text');
});

it('reports failures on stderr only', function (string $script, string $message): void {
    [$stdout, $stderr, $exitCode] = runAgi([$script], '');

    expect($stdout)->toBe('')
        ->and($stderr)->toContain($message)
        ->and($exitCode)->toBe(1);
})->with([
    'failing handler' => ['broken', 'The handler failed.'],
    'unknown script' => ['missing', 'No AGI handler is registered for script [missing].'],
]);
