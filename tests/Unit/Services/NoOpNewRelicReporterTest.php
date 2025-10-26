<?php

namespace ALehdet\LaravelNewRelic\Tests\Unit\Services;

use ALehdet\LaravelNewRelic\Tests\TestCase;
use ALehdet\LaravelNewRelic\Services\NoOpNewRelicReporter;
use InvalidArgumentException;

class NoOpNewRelicReporterTest extends TestCase
{
    private NoOpNewRelicReporter $reporter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reporter = new NoOpNewRelicReporter();
    }

    public function testNameTransactionDoesNothing(): void
    {
        $this->expectNotToPerformAssertions();
        $this->reporter->nameTransaction('test-transaction');
        $this->reporter->nameTransaction('');
    }

    public function testNoticeErrorDoesNothing(): void
    {
        $this->expectNotToPerformAssertions();
        $this->reporter->noticeError('test error');
        $this->reporter->noticeError('test error with exception', new InvalidArgumentException('test'));
        $this->reporter->noticeError('', null);
    }

    public function testAddCustomParameterDoesNothing(): void
    {
        $this->expectNotToPerformAssertions();
        $this->reporter->addCustomParameter('key', 'value');
        $this->reporter->addCustomParameter('key', 123);
        $this->reporter->addCustomParameter('key', 45.67);
        $this->reporter->addCustomParameter('key', true);
        $this->reporter->addCustomParameter('key', false);
        $this->reporter->addCustomParameter('key', null);
    }

    public function testMarkBackgroundJobDoesNothing(): void
    {
        $this->expectNotToPerformAssertions();
        $this->reporter->markBackgroundJob(true);
        $this->reporter->markBackgroundJob(false);
    }

    public function testSetAppNameDoesNothing(): void
    {
        $this->expectNotToPerformAssertions();
        $this->reporter->setAppName('app-name', 'license-key');
        $this->reporter->setAppName('app-name', 'license-key', true);
        $this->reporter->setAppName('app-name', 'license-key', false);
    }
}
