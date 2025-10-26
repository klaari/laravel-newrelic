<?php

namespace ALehdet\LaravelNewRelic\Tests\Unit\Exceptions;

use ALehdet\LaravelNewRelic\Tests\TestCase;
use Mockery;
use ALehdet\LaravelNewRelic\Contracts\NewRelicReporter;
use ALehdet\LaravelNewRelic\Exceptions\NewRelicExceptionHandler;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Exception;

class NewRelicExceptionHandlerTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function testShouldReportReturnsFalseForNotFoundHttpException(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $handler = new NewRelicExceptionHandler($mockReporter);

        $exception = new NotFoundHttpException('Not found');

        $this->assertFalse($handler->shouldReport($exception));
    }

    public function testShouldReportReturnsFalseForCustomDontReportExceptions(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $handler = new NewRelicExceptionHandler($mockReporter, [Exception::class]);

        $exception = new Exception('Test exception');

        $this->assertFalse($handler->shouldReport($exception));
    }

    public function testShouldReportReturnsTrueForOtherExceptions(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $handler = new NewRelicExceptionHandler($mockReporter);

        $exception = new Exception('Test exception');

        $this->assertTrue($handler->shouldReport($exception));
    }

    public function testReportCallsNoticeErrorWhenEnabledAndShouldReport(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $mockReporter->shouldReceive('noticeError')
            ->once()
            ->with('Test exception', Mockery::type(Exception::class));

        config(['newrelic.enabled' => true]);

        $handler = new NewRelicExceptionHandler($mockReporter);
        $exception = new Exception('Test exception');

        $handler->report($exception);
        
        $this->assertTrue(true);
    }

    public function testReportDoesNotCallNoticeErrorWhenDisabled(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $mockReporter->shouldNotReceive('noticeError');

        config(['newrelic.enabled' => false]);

        $handler = new NewRelicExceptionHandler($mockReporter);
        $exception = new Exception('Test exception');

        $handler->report($exception);
        
        $this->assertTrue(true);
    }

    public function testReportDoesNotCallNoticeErrorWhenShouldNotReport(): void
    {
        $mockReporter = Mockery::mock(NewRelicReporter::class);
        $mockReporter->shouldNotReceive('noticeError');

        config(['newrelic.enabled' => true]);

        $handler = new NewRelicExceptionHandler($mockReporter);
        $exception = new NotFoundHttpException('Not found');

        $handler->report($exception);
        
        $this->assertTrue(true);
    }
}
