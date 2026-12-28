<?php

declare(strict_types=1);

use Fperdomo\LaravelAgi\Ami\AmiListener;
use Fperdomo\LaravelAgi\Events\AmiEventReceived;
use Fperdomo\LaravelAgi\Exceptions\AmiException;
use Fperdomo\LaravelAgi\Facades\Ami;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    $this->asterisk = startFixture('ami-server.php');

    config(['agi.ami' => [
        'host' => '127.0.0.1',
        'port' => $this->asterisk['port'],
        'username' => 'laravel',
        'secret' => 'secret',
        'timeout' => 1,
    ]]);
});

afterEach(function (): void {
    proc_terminate($this->asterisk['process'], SIGKILL);
});

it('sends actions over one connection', function (): void {
    $response = Ami::send('Originate', ['Channel' => 'PJSIP/100', 'Variable' => ['A=1', 'B=2']]);

    expect($response)->toMatchArray(['Response' => 'Success', 'Connection' => '1'])
        ->and(json_decode((string) $response['Received'], true))->toBe([
            'Action' => 'Originate',
            'Channel' => 'PJSIP/100',
            'Variable' => 'A=1|B=2',
        ])
        ->and(Ami::Ping()['Connection'])->toBe('1');
});

it('reconnects after the connection was lost', function (): void {
    Ami::send('Drop');
    usleep(100_000);

    expect(Ami::Ping()['Connection'])->toBe('2');
});

it('reconnects after a disconnect', function (): void {
    Ami::Ping();
    Ami::disconnect();

    expect(Ami::Ping()['Connection'])->toBe('2');
});

it('fails when Asterisk does not reply, and recovers', function (): void {
    expect(fn () => Ami::send('Silent'))->toThrow(AmiException::class)
        ->and(Ami::Ping()['Connection'])->toBe('2');
});

it('explains why it could not connect', function (array $config, string $message): void {
    config($config);

    expect(fn () => Ami::Ping())->toThrow(AmiException::class, $message);
})->with([
    'wrong secret' => [['agi.ami.secret' => 'wrong'], 'did not accept the login for user [laravel]'],
    'nothing listening' => [['agi.ami.port' => 1], 'Unable to connect to Asterisk at 127.0.0.1:1'],
]);

it('refuses values that would inject fields', function (Closure $send): void {
    expect($send)->toThrow(InvalidArgumentException::class);
})->with([
    'send' => [fn () => Ami::send('Originate', ['Channel' => "PJSIP/100\r\nApplication: System"])],
    'nested value' => [fn () => Ami::send('Originate', ['Variable' => ["A=1\nData: x"]])],
    'field name' => [fn () => Ami::send('Originate', ["A: 1\r\nB" => '2'])],
    'forwarded method' => [fn () => Ami::Hangup("PJSIP/100\r\nAction: Command")],
]);

it('dispatches an event for each manager event until it is stopped', function (): void {
    $received = [];
    $listener = app(AmiListener::class);

    Event::listen(function (AmiEventReceived $event) use (&$received, $listener): void {
        $received[] = $event;

        if ($event->name === 'Hangup') {
            $listener->stop();
        }

        throw new RuntimeException('A failing listener must not stop the next event.');
    });

    $listener->listen();

    expect(array_column($received, 'name'))->toBe(['FullyBooted', 'Hangup'])
        ->and($received[1]->payload)->toMatchArray(['Channel' => 'PJSIP/100-00000001', 'Cause' => '16']);
});

it('exits with an error when the listener loses Asterisk', function (): void {
    Event::listen(fn (AmiEventReceived $event) => proc_terminate($this->asterisk['process'], SIGKILL));

    $this->artisan('ami:listen')
        ->expectsOutputToContain('The connection to Asterisk was lost')
        ->assertExitCode(1);
});
