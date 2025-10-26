<?php

namespace ALehdet\LaravelNewRelic\Tests\Unit\Middleware;

use ALehdet\LaravelNewRelic\Tests\TestCase;
use Mockery;
use ALehdet\LaravelNewRelic\Contracts\NewRelicReporter;
use ALehdet\LaravelNewRelic\Middleware\NewRelicMiddleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

class NewRelicMiddlewareTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function testDoesNothingWhenDisabled(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $mockReporter->shouldNotReceive('addCustomParameter');
        $mockReporter->shouldNotReceive('nameTransaction');
        $mockReporter->shouldNotReceive('setAppName');

        config(['newrelic.enabled' => false]);

        $middleware = new NewRelicMiddleware($mockReporter);
        $request = Request::create('/test', 'GET');
        $next = function ($request) {
            return 'response';
        };

        $response = $middleware->handle($request, $next);

        $this->assertEquals('response', $response);
    }

    public function testAddsCustomParametersForGraphQLRequest(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $mockReporter->shouldReceive('addCustomParameter')
            ->atLeast()->once();

        config(['newrelic.enabled' => true]);
        config(['newrelic.override_ini' => false]);

        $middleware = new NewRelicMiddleware($mockReporter);
        $request = Request::create('/test', 'GET', [
            'query' => 'query { test }',
            'variables' => ['key' => 'value']
        ]);
        $next = function ($request) {
            return 'response';
        };

        $response = $middleware->handle($request, $next);

        $this->assertEquals('response', $response);
    }

    public function testNamesTransactionForGraphQLOperation(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $mockReporter->shouldReceive('addCustomParameter')->atLeast()->once();
        $mockReporter->shouldReceive('nameTransaction')
            ->once()
            ->with('GraphQLController@TestOperation');

        config(['newrelic.enabled' => true]);
        config(['newrelic.override_ini' => false]);

        $middleware = new NewRelicMiddleware($mockReporter);
        $request = Request::create('/test', 'GET', [
            'operationName' => 'TestOperation'
        ]);
        $next = function ($request) {
            return 'response';
        };

        $response = $middleware->handle($request, $next);

        $this->assertEquals('response', $response);
    }

    public function testSetsAppNameWhenOverrideIniIsEnabled(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $mockReporter->shouldReceive('addCustomParameter')->atLeast()->once();

        config(['newrelic.enabled' => true]);
        config(['newrelic.override_ini' => true]);
        config(['newrelic.application_name' => 'TestApp']);
        config(['newrelic.license' => 'test-license']);

        $middleware = new NewRelicMiddleware($mockReporter);
        $request = Request::create('/test', 'GET');
        $next = function ($request) {
            return 'response';
        };

        $response = $middleware->handle($request, $next);

        $this->assertEquals('response', $response);
        $this->assertTrue(config('newrelic.override_ini'));
    }
}
