<?php

namespace ALehdet\LaravelNewRelic\Providers;

use Illuminate\Support\ServiceProvider;
use ALehdet\LaravelNewRelic\Contracts\NewRelicReporter;
use ALehdet\LaravelNewRelic\Services\AgentNewRelicReporter;
use ALehdet\LaravelNewRelic\Services\NoOpNewRelicReporter;

class NewRelicServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/newrelic.php' => config_path('newrelic.php'),
        ], 'config');
    }

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/newrelic.php', 'newrelic'
        );

        $this->registerNewRelicReporter();
    }

    protected function registerNewRelicReporter(): void
    {
        $this->app->singleton(NewRelicReporter::class, function ($app) {
            if ($app->environment('testing') || !config('newrelic.enabled', false)) {
                return new NoOpNewRelicReporter();
            }
            return new AgentNewRelicReporter();
        });
    }
}
