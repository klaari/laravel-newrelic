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
