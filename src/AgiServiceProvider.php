<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi;

use Fperdomo\LaravelAgi\Ami\AmiClient;
use Fperdomo\LaravelAgi\Ami\AmiConnector;
use Fperdomo\LaravelAgi\Commands\AmiListenCommand;
use Fperdomo\LaravelAgi\Commands\MakeAgiHandlerCommand;
use Fperdomo\LaravelAgi\Commands\RunCommand;
use Fperdomo\LaravelAgi\Commands\ServeCommand;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class AgiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/agi.php', 'agi');

        $this->app->singleton(AgiRouter::class);
        $this->app->singleton(AmiClient::class);

        $this->app->bind(AgiFactory::class, static fn (Application $app): AgiFactory => new AgiFactory(
            configFile: $app['config']->get('agi.config_file'),
            tempDir: (string) $app['config']->get('agi.temp_dir'),
            debug: (bool) $app['config']->get('agi.debug'),
        ));

        $this->app->bind(AmiConnector::class, static fn (Application $app): AmiConnector => new AmiConnector(
            host: (string) $app['config']->get('agi.ami.host'),
            port: (int) $app['config']->get('agi.ami.port'),
            username: (string) $app['config']->get('agi.ami.username'),
            secret: (string) $app['config']->get('agi.ami.secret'),
            timeout: (int) $app['config']->get('agi.ami.timeout'),
        ));
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            RunCommand::class,
            ServeCommand::class,
            AmiListenCommand::class,
            MakeAgiHandlerCommand::class,
        ]);

        $this->publishes([__DIR__.'/../config/agi.php' => $this->app->configPath('agi.php')], 'agi-config');
        $this->publishes([__DIR__.'/../routes/agi.php' => $this->app->basePath('routes/agi.php')], 'agi-routes');

        $routes = $this->app['config']->get('agi.routes');

        if (is_string($routes) && is_file($routes)) {
            require $routes;
        }
    }
}
