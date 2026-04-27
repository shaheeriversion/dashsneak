<?php

namespace Tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use Brain\Monkey;

/**
 * Base test case for all Dashsneak tests.
 *
 * Sets up and tears down Brain Monkey so WordPress functions
 * are available as mockable stubs in every test.
 */
class TestCase extends PHPUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }
}
