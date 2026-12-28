<?php

declare(strict_types=1);

use Fperdomo\LaravelAgi\Facades\AgiRoute;
use Fperdomo\LaravelAgi\Tests\Fixtures\EchoCallerHandler;
use Fperdomo\PhpAgi\Agi;

AgiRoute::script('caller', EchoCallerHandler::class);

AgiRoute::script('noisy', function (Agi $agi): void {
    echo "echoed text\n";
    dump('dumped text');
    $agi->answer();
});

AgiRoute::script('broken', function (): void {
    throw new RuntimeException('The handler failed.');
});
