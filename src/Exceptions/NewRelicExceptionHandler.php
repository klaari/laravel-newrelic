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
