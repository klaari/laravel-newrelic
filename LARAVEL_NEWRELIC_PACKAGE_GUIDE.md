# Laravel NewRelic Package Development Guide

## Overview

This guide will help you create a reusable Laravel NewRelic package to replace the deprecated `digiaonline/lumen-newrelic` package across your Laravel 12 applications.

## Prerequisites

- PHP 8.2+
- Laravel 12
- Composer
- New Relic PHP Agent (optional, for testing)

## Package Structure

```
laravel-newrelic/
├── src/
│   ├── Contracts/
│   │   └── NewRelicReporter.php
│   ├── Services/
│   │   ├── AgentNewRelicReporter.php
│   │   └── NoOpNewRelicReporter.php
│   ├── Middleware/
│   │   ├── NewRelicMiddleware.php
│   │   └── NewRelicBackgroundJobMiddleware.php
│   ├── Exceptions/
│   │   └── NewRelicExceptionHandler.php
│   └── Providers/
│       └── NewRelicServiceProvider.php
├── config/
│   └── newrelic.php
├── tests/
│   ├── Unit/
│   └── Integration/
├── composer.json
├── README.md
└── CHANGELOG.md
```

## Step 1: Initialize the Package

### Create Package Directory
```bash
mkdir laravel-newrelic
cd laravel-newrelic
```

### Initialize Composer
```bash
composer init
```

Use these settings:
- Package name: `your-org/laravel-newrelic`
- Description: `New Relic integration for Laravel 12`
- Type: `library`
- License: `MIT`
- Minimum stability: `stable`

## Step 2: Create composer.json

```json
{
    "name": "a-lehdet/laravel-newrelic",
    "description": "New Relic integration for Laravel",
    "type": "library",
    "license": "MIT",
    "authors": [
        {
            "name": "Kari Laari",
            "email": "kari@karin-atk.fi"
        }
    ],
    "require": {
        "php": "^8.2",
        "illuminate/support": "^11.0|^12.0",
        "illuminate/http": "^11.0|^12.0",
        "illuminate/container": "^11.0|^12.0"
    },
    "require-dev": {
        "phpunit/phpunit": "^10.0",
        "mockery/mockery": "^1.6"
    },
    "autoload": {
        "psr-4": {
            "ALehdet\\LaravelNewRelic\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "ALehdet\\LaravelNewRelic\\Tests\\": "tests/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "ALehdet\\LaravelNewRelic\\Providers\\NewRelicServiceProvider"
            ]
        }
    }
}
```

## Step 3: Create the Interface

### src/Contracts/NewRelicReporter.php
```php
<?php

namespace ALehdet\LaravelNewRelic\Contracts;

interface NewRelicReporter
{
    public function nameTransaction(string $name): void;
    public function noticeError(string $message, ?\Throwable $e = null): void;
    public function addCustomParameter(string $key, string|int|float|bool|null $value): void;
    public function markBackgroundJob(bool $background = true): void;
    public function setAppName(string $name, string $license, bool $xmit = true): void;
}
```

## Step 4: Create Service Implementations

### src/Services/AgentNewRelicReporter.php
```php
<?php

namespace ALehdet\LaravelNewRelic\Services;

use ALehdet\LaravelNewRelic\Contracts\NewRelicReporter;

class AgentNewRelicReporter implements NewRelicReporter
{
    public function nameTransaction(string $name): void
    {
        if (function_exists('newrelic_name_transaction')) {
            newrelic_name_transaction($name);
        }
    }

    public function noticeError(string $message, ?\Throwable $e = null): void
    {
        if (function_exists('newrelic_notice_error')) {
            if ($e instanceof \Throwable) {
                newrelic_notice_error($message, $e);
            } else {
                // Fallback for older agent signature: message only
                newrelic_notice_error($message);
            }
        }
    }

    public function addCustomParameter(string $key, string|int|float|bool|null $value): void
    {
        if (function_exists('newrelic_add_custom_parameter')) {
            newrelic_add_custom_parameter($key, (string) $value);
        }
    }

    public function markBackgroundJob(bool $background = true): void
    {
        if (function_exists('newrelic_background_job')) {
            newrelic_background_job($background);
        }
    }

    public function setAppName(string $name, string $license, bool $xmit = true): void
    {
        if (function_exists('newrelic_set_appname')) {
            newrelic_set_appname($name, $license, $xmit);
        }
    }
}
```

### src/Services/NoOpNewRelicReporter.php
```php
<?php

namespace ALehdet\LaravelNewRelic\Services;

use ALehdet\LaravelNewRelic\Contracts\NewRelicReporter;

final class NoOpNewRelicReporter implements NewRelicReporter
{
    public function nameTransaction(string $name): void
    {
        // do nothing
    }

    public function noticeError(string $message, ?\Throwable $e = null): void
    {
        // do nothing
    }

    public function addCustomParameter(string $key, string|int|float|bool|null $value): void
    {
        // do nothing
    }

    public function markBackgroundJob(bool $background = true): void
    {
        // do nothing
    }

    public function setAppName(string $name, string $license, bool $xmit = true): void
    {
        // do nothing
    }
}
```

## Step 5: Create Middleware

### src/Middleware/NewRelicMiddleware.php
```php
<?php

namespace ALehdet\LaravelNewRelic\Middleware;

use Closure;
use Illuminate\Http\Request;
use ALehdet\LaravelNewRelic\Contracts\NewRelicReporter;

final class NewRelicMiddleware
{
    public function __construct(private NewRelicReporter $newRelic)
    {
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $response = $next($request);

        if (!config('newrelic.enabled')) {
            return $response;
        }

        try {
            $this->addCustomParameters($request);
            $this->nameTransactionAfterHandling($request);
            $this->maybeOverrideIni();
        } catch (\Throwable $ignored) {
            // Never let observability break the response
        }

        return $response;
    }

    private function addCustomParameters(Request $request): void
    {
        $query = $request->input('query', '');
        $variables = $request->input('variables', []);

        $this->newRelic->addCustomParameter('graphql.query', $query);
        $this->newRelic->addCustomParameter('graphql.variables', json_encode($variables));
        
        // Add other custom parameters as needed
        $this->newRelic->addCustomParameter('request.method', $request->method());
        $this->newRelic->addCustomParameter('request.url', $request->url());
    }

    private function nameTransactionAfterHandling(Request $request): void
    {
        $operationName = $request->input('operationName');
        if (is_string($operationName) && $operationName !== '') {
            $this->newRelic->nameTransaction('GraphQLController@' . $operationName);
            return;
        }

        $route = $request->route();
        $actionName = method_exists($route, 'getActionName') ? $route->getActionName() : null;
        if (is_string($actionName) && $actionName !== '' && $actionName !== 'Closure') {
            $this->newRelic->nameTransaction($actionName);
            return;
        }

        $routeName = method_exists($route, 'getName') ? $route->getName() : null;
        if (is_string($routeName) && $routeName !== '') {
            $this->newRelic->nameTransaction($routeName);
            return;
        }

        $this->newRelic->nameTransaction('index.php');
    }

    private function maybeOverrideIni(): void
    {
        if (!config('newrelic.override_ini')) {
            return;
        }

        $appName = (string) config('newrelic.application_name', '');
        $license = (string) config('newrelic.license', '');

        if ($appName !== '' && $license !== '' && method_exists($this->newRelic, 'setAppName')) {
            $this->newRelic->setAppName($appName, $license, true);
        }
    }
}
```

### src/Middleware/NewRelicBackgroundJobMiddleware.php
```php
<?php

namespace ALehdet\LaravelNewRelic\Middleware;

use Closure;
use Illuminate\Http\Request;
use ALehdet\LaravelNewRelic\Contracts\NewRelicReporter;

final class NewRelicBackgroundJobMiddleware
{
    public function __construct(private NewRelicReporter $newRelic)
    {
    }

    public function handle(Request $request, Closure $next): mixed
    {
        if (config('newrelic.enabled')) {
            $this->newRelic->markBackgroundJob(true);
        }

        return $next($request);
    }
}
```

## Step 6: Create Exception Handler

### src/Exceptions/NewRelicExceptionHandler.php
```php
<?php

namespace ALehdet\LaravelNewRelic\Exceptions;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use ALehdet\LaravelNewRelic\Contracts\NewRelicReporter;
use Throwable;

class NewRelicExceptionHandler implements ExceptionHandler
{
    private array $dontReport = [
        NotFoundHttpException::class,
    ];

    public function __construct(
        private NewRelicReporter $newRelic,
        array $dontReport = []
    ) {
        $this->dontReport = array_merge($this->dontReport, $dontReport);
    }

    public function report(Throwable $e): void
    {
        if (!$this->shouldReport($e)) {
            return;
        }

        if (!config('newrelic.enabled')) {
            return;
        }

        try {
            $this->newRelic->noticeError($e->getMessage(), $e);
        } catch (Throwable $ignored) {
            // Never let observability break error reporting
        }
    }

    public function shouldReport(Throwable $e): bool
    {
        foreach ($this->dontReport as $type) {
            if ($e instanceof $type) {
                return false;
            }
        }

        return true;
    }

    public function render($request, Throwable $e)
    {
        // Delegate to Laravel's default exception handler
        return app(ExceptionHandler::class)->render($request, $e);
    }

    public function renderForConsole($output, Throwable $e): void
    {
        // Delegate to Laravel's default exception handler
        app(ExceptionHandler::class)->renderForConsole($output, $e);
    }
}
```

## Step 7: Create Service Provider

### src/Providers/NewRelicServiceProvider.php
```php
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
```

## Step 8: Create Configuration

### config/newrelic.php
```php
<?php

return [
    'enabled' => env('NEW_RELIC_ENABLED', true),
    'ignore_routes' => ['up'],
    'override_ini' => env('NEW_RELIC_OVERRIDE_INI', false),
    'application_name' => env('NEW_RELIC_APPNAME', ''),
    'license' => env('NEW_RELIC_LICENSE', ''),
];
```

## Step 9: Create Tests

### tests/Unit/Services/AgentNewRelicReporterTest.php
```php
<?php

namespace ALehdet\LaravelNewRelic\Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use ALehdet\LaravelNewRelic\Services\AgentNewRelicReporter;

class AgentNewRelicReporterTest extends TestCase
{
    public function testNameTransactionCallsNewRelicFunction(): void
    {
        $reporter = new AgentNewRelicReporter();
        
        // This test would require mocking the newrelic functions
        // For now, just ensure no exceptions are thrown
        $this->expectNotToPerformAssertions();
        $reporter->nameTransaction('test-transaction');
    }
}
```

## Step 10: Usage in Laravel Application

### Install the Package
```bash
composer require a-lehdet/laravel-newrelic
```

### Publish Configuration
```bash
php artisan vendor:publish --provider="ALehdet\LaravelNewRelic\Providers\NewRelicServiceProvider" --tag="config"
```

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

## Step 11: Package Development Commands

### Run Tests
```bash
composer test
```

### Code Style
```bash
composer cs-fix
```

### Static Analysis
```bash
composer phpstan
```

## Step 12: Publishing the Package

### Tag and Release
```bash
git tag v1.0.0
git push origin v1.0.0
```

### Packagist
1. Create account on Packagist
2. Submit your package
3. Set up GitHub webhook for auto-updates

## Migration from lumen-newrelic

### Key Differences
1. **Laravel 12 Compatibility**: Uses modern Laravel patterns
2. **Interface-Based**: Proper dependency injection
3. **Environment Awareness**: Better testing support
4. **Type Safety**: PHP 8.2+ features
5. **Configuration**: Laravel-style config publishing

### Migration Steps
1. Remove `nordsoftware/lumen-newrelic` from composer.json
2. Add your new package
3. Update bootstrap/app.php configuration
4. Update environment variables
5. Test thoroughly

## Troubleshooting

### Common Issues
1. **New Relic functions not found**: Ensure New Relic PHP agent is installed
2. **Configuration not loaded**: Run `php artisan config:clear`
3. **Middleware not working**: Check middleware registration order
4. **Exceptions not reported**: Verify exception handler registration

### Debug Mode
```php
// In your service provider, add debug logging
if (config('app.debug')) {
    Log::info('NewRelic middleware executed', [
        'transaction_name' => $transactionName,
        'custom_parameters' => $customParams
    ]);
}
```

## Next Steps

1. **Create the package structure** following this guide
2. **Implement the core functionality** step by step
3. **Add comprehensive tests** for all components
4. **Test in one application** before rolling out to all 4
5. **Document any customizations** needed per application
6. **Set up CI/CD** for the package repository

This package will provide a solid foundation for NewRelic integration across all your Laravel 12 applications while maintaining the functionality you had with the original lumen-newrelic package.
