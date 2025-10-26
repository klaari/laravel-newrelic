<?php

namespace ALehdet\LaravelNewRelic\Tests\Unit\Middleware;

use ALehdet\LaravelNewRelic\Tests\TestCase;
use Mockery;
use ALehdet\LaravelNewRelic\Contracts\NewRelicReporter;
use ALehdet\LaravelNewRelic\Middleware\NewRelicBackgroundJobMiddleware;
use Illuminate\Http\Request;

class NewRelicBackgroundJobMiddlewareTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function testMarkBackgroundJobIsCalledWhenEnabled(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $mockReporter->shouldReceive('markBackgroundJob')
            ->once()
            ->with(true);

        config(['newrelic.enabled' => true]);

        $middleware = new NewRelicBackgroundJobMiddleware($mockReporter);
        $request = Request::create('/test', 'GET');
        $next = function ($request) {
            return 'response';
        };

        $response = $middleware->handle($request, $next);

        $this->assertEquals('response', $response);
    }

    public function testMarkBackgroundJobIsNotCalledWhenDisabled(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $mockReporter->shouldNotReceive('markBackgroundJob');

        config(['newrelic.enabled' => false]);

        $middleware = new NewRelicBackgroundJobMiddleware($mockReporter);
        $request = Request::create('/test', 'GET');
        $next = function ($request) {
            return 'response';
        };

        $response = $middleware->handle($request, $next);

        $this->assertEquals('response', $response);
    }
}
