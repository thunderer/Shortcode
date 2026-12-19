<?php
namespace Thunder\Shortcode\Tests;

use PHPUnit\Framework\TestCase;
use Thunder\Shortcode\HandlerContainer\HandlerContainer;
use Thunder\Shortcode\HandlerContainer\ImmutableHandlerContainer;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class HandlerContainerTest extends TestCase
{
    public function testExceptionOnDuplicateHandler(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('name', function () {});
        $this->expectException(\RuntimeException::class);
        $handlers->add('name', function () {});
    }

    public function testRemove(): void
    {
        $handlers = new HandlerContainer();
        static::assertFalse($handlers->has('code'));
        $handlers->add('code', function(ShortcodeInterface $s) {});
        static::assertTrue($handlers->has('code'));
        $handlers->remove('code');
        static::assertFalse($handlers->has('code'));
    }

    public function testRemoveException(): void
    {
        $handlers = new HandlerContainer();
        $this->expectException(\RuntimeException::class);
        $handlers->remove('code');
    }

    public function testNames(): void
    {
        $handlers = new HandlerContainer();
        static::assertEmpty($handlers->getNames());
        $handlers->add('code', function(ShortcodeInterface $s) {});
        static::assertSame(['code'], $handlers->getNames());
        $handlers->addAlias('c', 'code');
        static::assertSame(['code', 'c'], $handlers->getNames());
    }

    public function testHandlerContainer(): void
    {
        $x = function () {};

        $handler = new HandlerContainer();
        $handler->add('x', $x);
        $handler->addAlias('y', 'x');

        static::assertSame($x, $handler->get('x'));
    }

    public function testInvalidHandler(): void
    {
        $handlers = new HandlerContainer();
        $this->expectException(\TypeError::class);
        $handlers->add('invalid', new \stdClass());
    }

    public function testDefaultHandler(): void
    {
        $handlers = new HandlerContainer();
        static::assertNull($handlers->get('missing'));

        $handlers->setDefault(function () {});
        static::assertNotNull($handlers->get('missing'));
    }

    public function testSetDefaultReturnsContainer(): void
    {
        $handlers = new HandlerContainer();
        static::assertSame($handlers, $handlers->setDefault(function () {}));
    }

    public function testExceptionOnInvalidDefaultHandler(): void
    {
        $handlers = new HandlerContainer();
        $this->expectException(\TypeError::class);
        $handlers->setDefault('not callable at all');
    }

    public function testExceptionIfAliasingNonExistentHandler(): void
    {
        $handlers = new HandlerContainer();
        $this->expectException(\RuntimeException::class);
        $handlers->addAlias('m', 'missing');
    }

    public function testImmutableHandlerContainer(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('code', function () {});
        $handlers->addAlias('c', 'code');
        $imHandlers = new ImmutableHandlerContainer($handlers);
        $handlers->add('not', function() {});

        static::assertNull($imHandlers->get('missing'));
        static::assertNotNull($imHandlers->get('code'));
        static::assertNotNull($imHandlers->get('c'));
        static::assertNull($imHandlers->get('not'));

        $defaultHandlers = new HandlerContainer();
        $defaultHandlers->setDefault(function () {});
        $imDefaultHandlers = new ImmutableHandlerContainer($defaultHandlers);
        static::assertNotNull($imDefaultHandlers->get('missing'));
    }
}
