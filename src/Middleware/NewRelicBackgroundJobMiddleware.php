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
