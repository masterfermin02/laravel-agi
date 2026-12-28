<?php

declare(strict_types=1);

use App\Agi\SupportHandler;
use Fperdomo\LaravelAgi\Contracts\AgiHandler;
use Fperdomo\LaravelAgi\Facades\AgiRoute;
use Fperdomo\LaravelAgi\Testing\FakeAgi;
use Illuminate\Support\Facades\File;

it('generates a handler', function (): void {
    $path = app_path('Agi/SupportHandler.php');
    File::delete($path);

    try {
        $this->artisan('make:agi-handler', ['name' => 'SupportHandler'])->assertExitCode(0);
        require_once $path;

        $handler = new SupportHandler;
        $handler->handle($agi = new FakeAgi, []);

        expect($handler)->toBeInstanceOf(AgiHandler::class);
        $agi->assertSent('ANSWER')->assertSent('HANGUP');
    } finally {
        File::deleteDirectory(app_path('Agi'));
    }
});

it('publishes a config file and a working routes file', function (): void {
    $files = [config_path('agi.php'), base_path('routes/agi.php')];
    File::delete($files);

    try {
        $this->artisan('vendor:publish', ['--tag' => ['agi-config', 'agi-routes']])->assertExitCode(0);

        expect(require $files[0])->toHaveKeys(['routes', 'fastagi', 'ami']);

        require $files[1];
        AgiRoute::dispatch('hello', $agi = new FakeAgi);
        $agi->assertSent('ANSWER')->assertSent('STREAM FILE hello-world')->assertSent('HANGUP');
    } finally {
        File::delete($files);
    }
});
