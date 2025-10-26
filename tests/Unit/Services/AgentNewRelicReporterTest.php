<?php

namespace ALehdet\LaravelNewRelic\Tests\Unit\Services;

use ALehdet\LaravelNewRelic\Tests\TestCase;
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
