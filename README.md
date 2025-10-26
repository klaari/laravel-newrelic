# Laravel NewRelic

A Laravel 11/12 package for integrating New Relic APM into your applications.

## Installation

```bash
composer require a-lehdet/laravel-newrelic
```

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --provider="ALehdet\LaravelNewRelic\Providers\NewRelicServiceProvider" --tag="config"
```

## Usage

### Register in bootstrap/app.php

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use ALehdet\LaravelNewRelic\Exceptions\NewRelicExceptionHandler;
use ALehdet\LaravelNewRelic\Middleware\NewRelicMiddleware;
use ALehdet\LaravelNewRelic\Middleware\NewRelicBackgroundJobMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append([
            NewRelicMiddleware::class,
        ]);

        // For background job routes
        $middleware->alias([
            'newrelic.background' => NewRelicBackgroundJobMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->reportable(function (Throwable $e) {
            app(NewRelicExceptionHandler::class)->report($e);
        });
    })
    ->create();
```

### Environment Variables

```env
NEW_RELIC_ENABLED=true
NEW_RELIC_OVERRIDE_INI=false
NEW_RELIC_APPNAME="Your App Name"
NEW_RELIC_LICENSE="your-license-key"
```

## Features

- Automatic transaction naming based on routes and GraphQL operations
- Custom parameter tracking
- Exception reporting
- Background job support
- Testing-friendly (No-Op implementation when disabled)

## License

MIT
