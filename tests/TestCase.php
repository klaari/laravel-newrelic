<?php

namespace ALehdet\LaravelNewRelic\Tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

abstract class TestCase extends PHPUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Initialize config storage
        if (!function_exists('config')) {
            // Mock the config function for testing
            require __DIR__.'/helpers.php';
        }
    }

    protected function tearDown(): void
    {
        // Clear config after each test
        if (isset($GLOBALS['__config'])) {
            unset($GLOBALS['__config']);
        }
        
        parent::tearDown();
    }
}
