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
