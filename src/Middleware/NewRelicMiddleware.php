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

        if ($appName !== '' && $license !== '') {
            $this->newRelic->setAppName($appName, $license, true);
        }
    }
}
