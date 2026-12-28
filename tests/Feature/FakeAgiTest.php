<?php

declare(strict_types=1);

use Fperdomo\LaravelAgi\Testing\FakeAgi;
use PHPUnit\Framework\AssertionFailedError;

it('returns queued replies in order and repeats the last one', function (): void {
    $agi = (new FakeAgi)->reply('GET DATA', 1)->reply('GET DATA', 2, 'timeout');

    expect($agi->getData('menu')['result'])->toBe('1')
        ->and($agi->getData('menu')['result'])->toBe('2')
        ->and($agi->getData('menu'))->toBe(['code' => '200', 'result' => '2', 'data' => 'timeout'])
        ->and($agi->answer()['result'])->toBe('0');
});

it('fails an assertion about a command that was not sent', function (): void {
    (new FakeAgi)->assertSent('ANSWER');
})->throws(AssertionFailedError::class);

it('fails an assertion about a command that was sent', function (): void {
    $agi = new FakeAgi;
    $agi->answer();
    $agi->assertNotSent('ANSWER');
})->throws(AssertionFailedError::class);
