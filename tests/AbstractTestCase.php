<?php
namespace Thunder\Shortcode\Tests;

use PHPUnit\Framework\TestCase;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
abstract class AbstractTestCase extends TestCase
{
    public function willThrowException($exception)
    {
        method_exists($this, 'expectException')
            ? $this->expectException($exception)
            : $this->setExpectedException($exception);
    }
}
