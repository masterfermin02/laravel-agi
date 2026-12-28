<?php

declare(strict_types=1);

use Fperdomo\LaravelAgi\Facades\AgiRoute;
use Fperdomo\PhpAgi\Agi;

/*
|--------------------------------------------------------------------------
| AGI Routes
|--------------------------------------------------------------------------
|
| Map the script name that Asterisk asks for to a handler class or closure.
|
|   AGI(agi://127.0.0.1:4573/hello)
|   AGI(/var/www/app/artisan,agi:run,hello)
|
*/

AgiRoute::script('hello', function (Agi $agi): void {
    $agi->answer();
    $agi->streamFile('hello-world');
    $agi->hangup();
});
