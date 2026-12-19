<?php
namespace Thunder\Shortcode\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Thunder\Shortcode\HandlerContainer\HandlerContainer;
use Thunder\Shortcode\Parser\RegexParser;
use Thunder\Shortcode\Processor\Processor;
use Thunder\Shortcode\Processor\ProcessorContext;
use Thunder\Shortcode\Serializer\TextSerializer;
use Thunder\Shortcode\Shortcode\ParsedShortcode;
use Thunder\Shortcode\Shortcode\ProcessedShortcode;
use Thunder\Shortcode\Shortcode\Shortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class ShortcodeTest extends TestCase
{
    /**
     * @dataProvider provideShortcodes
     */
    #[DataProvider('provideShortcodes')]
    public function testShortcode($expected, $name, array $args, $content): void
    {
        $s = new Shortcode($name, $args, $content);
        $textSerializer = new TextSerializer();

        static::assertSame($name, $s->getName());
        static::assertSame($args, $s->getParameters());
        static::assertSame($content, $s->getContent());
        static::assertSame($expected, $textSerializer->serialize($s));
        static::assertSame('arg', $s->getParameterAt(0));
        static::assertTrue($s->hasParameters());
    }

    public function testNumericParameterName(): void
    {
        $s = new Shortcode('x', ['5' => null], null);

        static::assertSame('5', $s->getParameterAt(0));
        static::assertNull($s->getParameterAt(1));
    }

    public static function provideShortcodes()
    {
        return [
            ['[x arg=val /]', 'x', ['arg' => 'val'], null],
            ['[x arg=val][/x]', 'x', ['arg' => 'val'], ''],
            ['[x arg=val]inner[/x]', 'x', ['arg' => 'val'], 'inner'],
            ['[x arg="val val"]inner[/x]', 'x', ['arg' => 'val val'], 'inner'],
        ];
    }

    public function testObject(): void
    {
        $shortcode = new Shortcode('random', ['arg' => 'value', 'none' => null], 'something');

        static::assertTrue($shortcode->hasParameter('arg'));
        static::assertFalse($shortcode->hasParameter('invalid'));
        static::assertNull($shortcode->getParameter('none'));
        static::assertSame('value', $shortcode->getParameter('arg'));
        static::assertSame('', $shortcode->getParameter('invalid', ''));
        static::assertSame(42, $shortcode->getParameter('invalid', 42));

        static::assertNotSame($shortcode, $shortcode->withContent('x'));
    }

    public function testProcessedShortcode(): void
    {
        $processor = new Processor(new RegexParser(), new HandlerContainer());

        $context = new ProcessorContext();
        $context->shortcode = new Shortcode('code', ['arg' => 'val'], 'content');
        $context->processor = $processor;
        $context->position = 20;
        $context->namePosition = ['code' => 10];
        $context->text = ' [code] ';
        $context->shortcodeText = '[code]';
        $context->offset = 1;
        $context->iterationNumber = 1;
        $context->recursionLevel = 0;
        $context->parent = null;

        $processed = ProcessedShortcode::createFromContext($context);

        static::assertSame('code', $processed->getName());
        static::assertSame(['arg' => 'val'], $processed->getParameters());
        static::assertSame('content', $processed->getContent());

        static::assertSame(20, $processed->getPosition());
        static::assertSame(10, $processed->getNamePosition());
        static::assertSame(' [code] ', $processed->getText());
        static::assertSame(1, $processed->getOffset());
        static::assertSame('[code]', $processed->getShortcodeText());
        static::assertSame(1, $processed->getIterationNumber());
        static::assertSame(0, $processed->getRecursionLevel());
        static::assertSame(null, $processed->getParent());
        static::assertSame($processor, $processed->getProcessor());
    }

    public function testProcessedShortcodeParents(): void
    {
        $context = new ProcessorContext();
        $context->shortcode = new Shortcode('p1', [], null);
        $context->parent = null;
        $context->namePosition = ['p1' => 0, 'p2' => 0, 'p3' => 0];
        $p1 = ProcessedShortcode::createFromContext($context);
        $context->shortcode = new Shortcode('p2', [], null);
        $context->parent = $p1;
        $p2 = ProcessedShortcode::createFromContext($context);
        $context->shortcode = new Shortcode('p3', [], null);
        $context->parent = $p2;
        $p3 = ProcessedShortcode::createFromContext($context);

        static::assertSame('p3', $p3->getName());
        static::assertSame('p2', $p3->getParent()->getName());
        static::assertSame('p1', $p3->getParent()->getParent()->getName());
        static::assertFalse($p1->hasAncestor('p3'));
        static::assertFalse($p1->hasAncestor('p1'));
        static::assertTrue($p2->hasAncestor('p1'));
        static::assertFalse($p2->hasAncestor('p3'));
        static::assertTrue($p3->hasAncestor('p1'));
        static::assertTrue($p3->hasAncestor('p2'));
        static::assertFalse($p3->hasAncestor('p4'));
    }

    public function testParsedShortcode(): void
    {
        $shortcode = new ParsedShortcode(new Shortcode('name', ['arg' => 'val'], 'content'), 'text', 12);

        static::assertSame('name', $shortcode->getName());
        static::assertSame(['arg' => 'val'], $shortcode->getParameters());
        static::assertSame('content', $shortcode->getContent());
        static::assertSame('text', $shortcode->getText());
        static::assertSame(12, $shortcode->getOffset());
        static::assertTrue($shortcode->hasContent());

        static::assertFalse($shortcode->withContent(null)->hasContent());
        static::assertSame('another', $shortcode->withContent('another')->getContent());
    }

    public function testShortcodeEmptyNameException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Shortcode('', [], null);
    }
}
