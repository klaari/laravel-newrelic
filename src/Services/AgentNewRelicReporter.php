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
