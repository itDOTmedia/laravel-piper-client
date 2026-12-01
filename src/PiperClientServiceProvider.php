<?php

namespace Idm\LaravelPiperClient;

use Idm\LaravelPiperClient\Console\PingCommand;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class PiperClientServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/piper.php', 'piper');

        $this->app->singleton(Client::class, function (): Client {
            // Fail loud: an empty value would otherwise look like a Piper outage and be retried forever.
            if (blank(config('piper.base_url')) || blank(config('piper.connection'))) {
                throw new RuntimeException('PIPER_BASE_URL and PIPER_CONNECTION must be set.');
            }

            return new Client(
                config('piper.base_url'),
                config('piper.connection'),
                // An empty PIPER_TIMEOUT would be 0, which means "no timeout".
                (int) config('piper.timeout') ?: 30,
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/piper.php' => config_path('piper.php')], 'piper-config');

            $this->commands([PingCommand::class]);
        }
    }
}
