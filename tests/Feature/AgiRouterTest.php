<?php

declare(strict_types=1);

use Fperdomo\LaravelAgi\Exceptions\AgiScriptNotFound;
use Fperdomo\LaravelAgi\Facades\AgiRoute;
use Fperdomo\LaravelAgi\Testing\FakeAgi;
use Fperdomo\LaravelAgi\Tests\Fixtures\EchoCallerHandler;
use Fperdomo\PhpAgi\Agi;
use Illuminate\Contracts\Config\Repository;

it('runs a handler class with its dependencies', function (): void {
    config(['app.name' => 'Switchboard']);
    AgiRoute::script('caller', EchoCallerHandler::class);

    $agi = new FakeAgi(['agi_callerid' => '8095550100']);
    AgiRoute::dispatch('caller', $agi, ['lang' => 'es']);

    $agi->assertSent('SET VARIABLE APP "Switchboard"')
        ->assertSent('SET VARIABLE CALLER "8095550100"')
        ->assertSent('SET VARIABLE PARAMS');
});

it('runs a closure with injected dependencies', function (): void {
    AgiRoute::script('closure', function (Agi $agi, array $parameters, Repository $config): void {
        $agi->verbose($config->get('app.name').' '.$parameters['queue']);
    });

    config(['app.name' => 'Switchboard']);
    AgiRoute::dispatch('closure', $agi = new FakeAgi, ['queue' => 'sales']);

    $agi->assertSent('VERBOSE "Switchboard sales"');
});

it('ignores slashes around script names', function (): void {
    AgiRoute::script('/ivr/menu', fn (Agi $agi) => $agi->answer());

    expect(AgiRoute::has('ivr/menu/'))->toBeTrue();
});

it('rejects a script without a handler', function (): void {
    AgiRoute::dispatch('missing', new FakeAgi);
})->throws(AgiScriptNotFound::class, '[missing]');

it('rejects a class that is not a handler', function (): void {
    AgiRoute::script('bad', stdClass::class);
})->throws(InvalidArgumentException::class);
