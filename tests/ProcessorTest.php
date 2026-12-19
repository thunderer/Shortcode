<?php
namespace Thunder\Shortcode\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Thunder\Shortcode\Event\FilterShortcodesEvent;
use Thunder\Shortcode\EventContainer\EventContainer;
use Thunder\Shortcode\Events;
use Thunder\Shortcode\Handler\ContentHandler;
use Thunder\Shortcode\Handler\DeclareHandler;
use Thunder\Shortcode\Handler\EmailHandler;
use Thunder\Shortcode\Handler\NameHandler;
use Thunder\Shortcode\Handler\NullHandler;
use Thunder\Shortcode\Handler\PlaceholderHandler;
use Thunder\Shortcode\Handler\RawHandler;
use Thunder\Shortcode\Handler\SerializerHandler;
use Thunder\Shortcode\Handler\UrlHandler;
use Thunder\Shortcode\Handler\WrapHandler;
use Thunder\Shortcode\HandlerContainer\HandlerContainer;
use Thunder\Shortcode\Parser\RegexParser;
use Thunder\Shortcode\Parser\RegularParser;
use Thunder\Shortcode\Processor\Processor;
use Thunder\Shortcode\Shortcode\ParsedShortcode;
use Thunder\Shortcode\Shortcode\ParsedShortcodeInterface;
use Thunder\Shortcode\Shortcode\Shortcode;
use Thunder\Shortcode\Serializer\JsonSerializer;
use Thunder\Shortcode\Serializer\TextSerializer;
use Thunder\Shortcode\Shortcode\ProcessedShortcode;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;
use Thunder\Shortcode\Syntax\CommonSyntax;
use Thunder\Shortcode\Tests\Fake\ReverseShortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class ProcessorTest extends TestCase
{
    private function getHandlers()
    {
        $handlers = new HandlerContainer();
        $handlers
            ->add('name', function (ShortcodeInterface $s) { return $s->getName(); })
            ->add('content', function (ShortcodeInterface $s) { return $s->getContent(); })
            ->add('reverse', new ReverseShortcode())
            ->add('url', function(ShortcodeInterface $s) {
                $url = $s->getParameter('url', $s->getBbCode());

                return '<a href="'.$url.'">'.$url.'</a>';
            })
            ->addAlias('c', 'content')
            ->addAlias('n', 'name');

        return $handlers;
    }

    public function testReplaceWithoutContentOffset(): void
    {
        $text = ' [x value=" [name]yyy[/name] "] [name]yyy[/name] [/x] ';
        $result = ' [x value=" [name]yyy[/name] "] name [/x] ';

        $processor = new Processor(new RegexParser(), $this->getHandlers());

        static::assertSame($result, $processor->process($text));
    }

    /**
     * @param string $text
     * @param string $result
     *
     * @dataProvider provideTexts
     */
    #[DataProvider('provideTexts')]
    public function testProcessorProcess($text, $result): void
    {
        $processor = new Processor(new RegexParser(), $this->getHandlers());

        static::assertSame($result, $processor->process($text));
    }

    public static function provideTexts()
    {
        return [
            ['[name]', 'name'],
            ['[content]random[/content]', 'random'],
            ['[content]象形字[/content]', '象形字'],
            ['xxx [content]象形字[/content] yyy', 'xxx 象形字 yyy'],
            ['xxx [content]ąćęłńóśżź ąćęłńóśżź[/content] yyy', 'xxx ąćęłńóśżź ąćęłńóśżź yyy'],
            ['[name]random[/other]', 'namerandom[/other]'],
            ['[name][other]random[/other]', 'name[other]random[/other]'],
            ['[content]random-[name]-random[/content]', 'random-name-random'],
            ['random [content]other[/content] various', 'random other various'],
            ['x [content]a-[name]-b[/content] y', 'x a-name-b y'],
            ['x [c]a-[n][/n]-b[/c] y', 'x a-n-b y'],
            ['x [content]a-[c]v[/c]-b[/content] y', 'x a-v-b y'],
            ['x [html]bold[/html] z', 'x [html]bold[/html] z'],
            ['x [reverse]abc xyz[/reverse] z', 'x zyx cba z'],
            ['x [i /][i]i[/i][i /][i]i[/i][i /] z', 'x [i /][i]i[/i][i /][i]i[/i][i /] z'],
            ['x [url url="http://giggle.com/search" /] z', 'x <a href="http://giggle.com/search">http://giggle.com/search</a> z'],
            ['x [url="http://giggle.com/search"] z', 'x <a href="http://giggle.com/search">http://giggle.com/search</a> z'],
            ];
    }

    public function testProcessorParentContext(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('outer', function (ProcessedShortcode $s) {
            $name = $s->getParent() ? $s->getParent()->getName() : 'root';

            return $name.'['.$s->getContent().']';
            });
        $handlers->addAlias('inner', 'outer');
        $handlers->addAlias('level', 'outer');

        $processor = new Processor(new RegexParser(), $handlers);

        $text = 'x [outer]a [inner]c [level]x[/level] d[/inner] b[/outer] y';
        $result = 'x root[a outer[c inner[x] d] b] y';
        static::assertSame($result, $processor->process($text));
        static::assertSame($result.$result, $processor->process($text.$text));
    }

    public function testReplacesLongerThanInputText(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('x', function() { return '<length>'; });
        $processor = new Processor(new RegularParser(), $handlers);

        static::assertSame('<length><length><length>', $processor->process('[x][x][x]'));
    }

    public function testReplacesAroundMultibyteText(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('a', function(ShortcodeInterface $s) { return '<'.$s->getContent().'>'; });
        $processor = new Processor(new RegularParser(), $handlers);

        static::assertSame("\xF0\x9F\x98\x80<ż> ółw <> ę", $processor->process("\xF0\x9F\x98\x80[a]ż[/a] ółw [a /] ę"));
        static::assertSame('<> x', $processor->process('[a='.str_repeat("\xF0\x9F\x98\x80", 100).'] x'));
    }

    /**
     * @param string $text
     * @param array $shortcodes
     * @param string $result
     *
     * @dataProvider provideShortcodesFromListener
     */
    #[DataProvider('provideShortcodesFromListener')]
    public function testReplacesShortcodesFromListener($text, array $shortcodes, $result): void
    {
        static::assertSame($result, $this->processShortcodesFromListener($text, $shortcodes));
    }

    public static function provideShortcodesFromListener()
    {
        return [
            ['x [a] y [b] z', [['B', '[b]', 8], ['AAAA', '[a]', 2]], 'x AAAA yB] z'],
            ['x [a] y [b] z', [['AAAA', '[a]', 2], ['AAAA', '[a]', 2], ['B', '[b]', 8], ['B', '[b]', 8]], 'x AAAAA y B'],
            ['x [a] y [b] z', [['AAAA', '[a]', -11], ['B', '[b]', -5]], 'AAAAa] y B z'],
            ['x [a] y [b] z', [['AAAA', '[a] y', 2], ['B', 'y [b]', 6]], 'x AAAA z'],
            ['x [a] y [a] z', [['A', 'żżż', 2], ['A', 'żżż', 8]], 'x A y A z'],
            ['ąąą', [['X', '', 4], ['YYY', '', 5], ['ZZZ', '', 6]], 'ąąąZXZYYYZ'],
            [str_repeat("\xfc\x84\x80\x80\x80\x80", 5), [['R', str_repeat("\xfc\x84\x80\x80\x80\x80", 5), 0]], 'R'],
            ['x [a] y', [[null, '[a]', 2]], 'x  y'],
        ];
    }

    /**
     * @param string $text
     * @param array $shortcodes
     * @param string $walkResult
     * @param string $decodeResult
     *
     * @dataProvider provideInvalidUtf8ShortcodesFromListener
     */
    #[DataProvider('provideInvalidUtf8ShortcodesFromListener')]
    public function testReplacesInvalidUtf8ShortcodesFromListener($text, array $shortcodes, $walkResult, $decodeResult): void
    {
        $result = "\xe2A" === mb_substr("\xe2A", 0, 1, 'utf-8') ? $walkResult : $decodeResult;

        static::assertSame($result, $this->processShortcodesFromListener($text, $shortcodes));
    }

    public static function provideInvalidUtf8ShortcodesFromListener()
    {
        return [
            ["\xffa [a] \xff", [['R', '[a]', 3]], "\xffa R \xff", '?a R ?'],
            ['x [a] y [b] z', [['A', '[a]', 2], ["\xff", '[b]', 8]], "x A y \xff z", 'x A y ? z'],
        ];
    }

    private function processShortcodesFromListener($text, array $shortcodes)
    {
        $handlers = new HandlerContainer();
        $handlers->setDefault(function(ShortcodeInterface $s) { return $s->getParameter('r'); });
        $events = new EventContainer();
        $events->addListener(Events::FILTER_SHORTCODES, function(FilterShortcodesEvent $event) use($shortcodes) {
            $parsed = [];
            foreach($shortcodes as [$replacement, $shortcodeText, $offset]) {
                $parsed[] = new ParsedShortcode(new Shortcode('r', ['r' => $replacement], null), $shortcodeText, $offset);
            }
            $event->setShortcodes($parsed);
        });
        $processor = new Processor(new RegexParser(), $handlers);

        return $processor->withEventContainer($events)->process($text);
    }

    public function testProcessorWithoutRecursion(): void
    {
        $processor = new Processor(new RegexParser(), $this->getHandlers());
        $text = 'x [content]a-[name][/name]-b[/content] y';

        static::assertSame('x a-[name][/name]-b y', $processor->withRecursionDepth(0)->process($text));
    }

    public function testProcessContentIfHasChildHandlerButNotParent(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('valid', function (ShortcodeInterface $s) { return $s->getName(); });

        $text = 'x [invalid   ] [valid /] [/invalid] y';
        $processor = new Processor(new RegexParser(), $handlers);

        static::assertSame('x [invalid   ] valid [/invalid] y', $processor->withAutoProcessContent(true)->process($text));
        static::assertSame('x [invalid   ] [valid /] [/invalid] y', $processor->withAutoProcessContent(false)->process($text));
    }

    public function testProcessorWithoutContentAutoProcessing(): void
    {
        $processor = new Processor(new RegexParser(), $this->getHandlers());
        $text = 'x [content]a-[name][/name]-b[/content] y';

        static::assertSame('x a-[name][/name]-b y', $processor->withAutoProcessContent(false)->process($text));
    }

    public function testProcessorShortcodePositions(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('p', function (ProcessedShortcode $s) { return $s->getPosition(); });
        $handlers->add('n', function (ProcessedShortcode $s) { return $s->getNamePosition(); });
        $processor = new Processor(new RegexParser(), $handlers);

        static::assertSame('123', $processor->process('[n][n][n]'), '3n');
        static::assertSame('123', $processor->process('[p][p][p]'), '3p');
        static::assertSame('113253', $processor->process('[p][n][p][n][p][n]'), 'pnpnpn');
        static::assertSame('1231567', $processor->process('[p][p][p][n][p][p][p]'), 'pppnppp');
    }

    /**
     * @dataProvider provideBuiltInTests
     */
    #[DataProvider('provideBuiltInTests')]
    public function testBuiltInHandlers($text, $result): void
    {
        $handlers = new HandlerContainer();
        $handlers
            ->add('content', new ContentHandler())
            ->add('name', new NameHandler())
            ->add('null', new NullHandler())
            ->add('json', new SerializerHandler(new JsonSerializer()))
            ->add('text', new SerializerHandler(new TextSerializer()))
            ->add('placeholder', new PlaceholderHandler())
            ->add('b', new WrapHandler('<b>', '</b>'))
            ->add('bb', WrapHandler::createBold())
            ->add('declare', new DeclareHandler($handlers))
            ->add('url', new UrlHandler())
            ->add('email', new EmailHandler())
            ->add('raw', new RawHandler());
        $processor = new Processor(new RegexParser(), $handlers);

        static::assertSame($result, $processor->process($text));
    }

    public static function provideBuiltInTests()
    {
        return [
            ['[declare date]%year%.%month%.%day%[/declare][date year=2015 month=08 day=26]', '2015.08.26'],
            ['[declare 5]%param%[/declare][5 param=value]', 'value'],
            ['[declare sample]%5%[/declare][sample 5=value]', 'value'],
            ['[placeholder 5=value]%5%[/placeholder]', 'value'],
            ['[declare sample]%param%[/declare][invalid param=value]', '[invalid param=value]'],
            ['[declare]%param%[/declare][invalid param=value]', '[invalid param=value]'],
            ['[url]http://kowalczyk.cc[/url]', '<a href="http://kowalczyk.cc">http://kowalczyk.cc</a>'],
            ['[url="http://kowalczyk.cc"]Visit![/url]', '<a href="http://kowalczyk.cc">Visit!</a>'],
            ['[email]tomasz@kowalczyk.cc[/email]', '<a href="mailto:tomasz@kowalczyk.cc">tomasz@kowalczyk.cc</a>'],
            ['[email="tomasz@kowalczyk.cc"]Send![/email]', '<a href="mailto:tomasz@kowalczyk.cc">Send!</a>'],
            ['[email="tomasz@kowalczyk.cc" /]', '<a href="mailto:tomasz@kowalczyk.cc">tomasz@kowalczyk.cc</a>'],
            ['[b]text[/b]', '<b>text</b>'],
            ['[bb]text[/bb]', '<b>text</b>'],
            ['[json arg=val]value[/json]', '{"name":"json","parameters":{"arg":"val"},"content":"value","bbCode":null}'],
            ['[text arg=val]value[/text]', '[text arg=val]value[/text]'],
            ['[null arg=val]value[/null]', ''],
            ['[name /]', 'name'],
            ['[content]cnt[/content]', 'cnt'],
            ['[placeholder param=val]%param%[/placeholder]', 'val'],
            ['[placeholder param=val]%param%[/placeholder]', 'val'],
            ['[raw][null][content]cnt[/content][name /][/raw]', '[null][content]cnt[/content][name /]'],
            ['[listing-link id="12345"]Holá[/listing-link]', '[listing-link id="12345"]Holá[/listing-link]'],
        ];
    }

    public function testProcessorKeepsMultibyteTextAroundShortcodes(): void
    {
        $parsers = [
            new RegularParser(),
            new \Thunder\Shortcode\Parser\StackParser(),
            new \Thunder\Shortcode\Parser\HybridParser(),
            new RegexParser(),
            new \Thunder\Shortcode\Parser\WordpressParser(),
        ];
        foreach($parsers as $parser) {
            $processor = new Processor($parser, $this->getHandlers());

            static::assertSame("\xF0\x9F\x98\x80name", $processor->process("\xF0\x9F\x98\x80[name]"), get_class($parser));
            static::assertSame('name ab name', $processor->process('[name x="ż"] ab [name]'), get_class($parser));
            static::assertSame('[u x="ż"]ó name ż[/u]', $processor->process('[u x="ż"]ó [name /] ż[/u]'), get_class($parser));
        }
    }

    public function testBaseOffsetCountsCharacters(): void
    {
        $handlers = $this->getHandlers();
        $handlers->add('offset', function (ProcessedShortcode $s) { return (string)$s->getBaseOffset(); });

        foreach([new RegularParser(), new \Thunder\Shortcode\Parser\StackParser(), new \Thunder\Shortcode\Parser\HybridParser()] as $parser) {
            $processor = new Processor($parser, $handlers);
            static::assertSame('9', $processor->process('[c x="ż"][offset /][/c]'), get_class($parser));
        }
    }

    public function testProcessorDeclare(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('declare', function (ProcessedShortcode $s) use ($handlers) {
            $handlers->add($s->getParameterAt(0), function (ShortcodeInterface $x) use ($s) {
                $keys = array_map(function ($item) {
                    return '%'.$item.'%';
                    }, array_keys($x->getParameters()));
                $values = array_values($x->getParameters());

                return str_replace($keys, $values, $s->getContent());
                });
            });
        $processor = new Processor(new RegexParser(), $handlers);

        static::assertSame('You are 18 years old.', trim($processor->process('
            [declare age]You are %age% years old.[/declare]
            [age age=18]
            ')));
    }

    public function testBaseOffset(): void
    {
        $handlers = new HandlerContainer();
        $handlers->setDefault(function(ProcessedShortcode $s) {
            return '['.$s->getBaseOffset().']'.$s->getContent();
        });
        $processor = new Processor(new RegularParser(new CommonSyntax()), $handlers);

        static::assertSame('[0][3] ’[8][11]’ [20]', $processor->process('[a][b] ’[c][d]’ [/b][e]'));
    }

    public function testProcessorIterative(): void
    {
        $handlers = new HandlerContainer();
        $handlers
            ->add('name', function (ShortcodeInterface $s) { return $s->getName(); })
            ->add('content', function (ShortcodeInterface $s) { return $s->getContent(); })
            ->addAlias('c', 'content')
            ->addAlias('n', 'name')
            ->addAlias('d', 'c')
            ->addAlias('e', 'c');
        $processor = new Processor(new RegexParser(), $handlers);

        /** @var $processor Processor */
        $processor = $processor->withRecursionDepth(0)->withMaxIterations(2);
        static::assertSame('x a y', $processor->process('x [c]a[/c] y'));
        static::assertSame('x abc y', $processor->process('x [c]a[d]b[/d]c[/c] y'));
        static::assertSame('x ab[e]c[/e]de y', $processor->process('x [c]a[d]b[e]c[/e]d[/d]e[/c] y'));

        $processor = $processor->withMaxIterations(null);
        static::assertSame('x abcde y', $processor->process('x [c]a[d]b[e]c[/e]d[/d]e[/c] y'));
    }

    public function testExceptionOnInvalidRecursionDepth(): void
    {
        $processor = new Processor(new RegularParser(), new HandlerContainer());
        $this->expectException(\TypeError::class);
        $processor->withRecursionDepth(new \stdClass());
    }

    public function testExceptionOnInvalidMaxIterations(): void
    {
        $processor = new Processor(new RegularParser(), new HandlerContainer());
        $this->expectException(\TypeError::class);
        $processor->withMaxIterations(new \stdClass());
    }

    public function testExceptionOnInvalidAutoProcessFlag(): void
    {
        $processor = new Processor(new RegularParser(), new HandlerContainer());
        $this->expectException(\TypeError::class);
        $processor->withAutoProcessContent(new \stdClass());
    }

    public function testExceptionOnNegativeRecursionDepth(): void
    {
        $processor = new Processor(new RegularParser(), new HandlerContainer());
        $this->expectException(\InvalidArgumentException::class);
        $processor->withRecursionDepth(-1);
    }

    public function testExceptionOnZeroMaxIterations(): void
    {
        $processor = new Processor(new RegularParser(), new HandlerContainer());
        $this->expectException(\InvalidArgumentException::class);
        $processor->withMaxIterations(0);
    }

    public function testProcessorWithersReturnNewInstance(): void
    {
        $processor = new Processor(new RegularParser(), new HandlerContainer());

        static::assertNotSame($processor, $processor->withMaxIterations(2));
        static::assertNotSame($processor, $processor->withRecursionDepth(1));
        static::assertNotSame($processor, $processor->withAutoProcessContent(false));
        static::assertNotSame($processor, $processor->withEventContainer(new \Thunder\Shortcode\EventContainer\EventContainer()));
    }

    public function testIterationsStopWhenTextDoesNotChange(): void
    {
        $calls = 0;
        $handlers = new HandlerContainer();
        $handlers->add('same', function () use (&$calls) { $calls++; return '[same]'; });
        $processor = new Processor(new RegularParser(), $handlers);
        $processor = $processor->withMaxIterations(5);

        static::assertSame('[same]', $processor->process('[same]'));
        static::assertSame(1, $calls);
    }

    public function testDefaultHandler(): void
    {
        $handlers = new HandlerContainer();
        $handlers->setDefault(function (ShortcodeInterface $s) { return $s->getName(); });
        $processor = new Processor(new RegexParser(), $handlers);

        static::assertSame('namerandom', $processor->process('[name][other][/name][random]'));
    }

    public function testStripOuter(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('q', function(ShortcodeInterface $s) {
            return $s->getContent();
        });
        $handlers->add('p', function(ProcessedShortcode $s) use(&$handlers) {
            $parser = new RegexParser();
            $processor = new Processor($parser, $handlers);
            $shortcodes = $parser->parse($s->getTextContent());

            return array_reduce($shortcodes, function($result, ParsedShortcodeInterface $s) use($processor) {
                return $result.$processor->process($s->getText());
            }, '');
        });
        $processor = new Processor(new RegexParser(), $handlers);

        static::assertSame('x ab y', $processor->process('x [p] [q]a[/q] [q]b[/q] [/p] y'));
        static::assertSame('x ab c y', $processor->process('x [p] [q]a[/q] [q]b [q]c[/q][/q] [/p] y'));
    }

    public function testOriginalContent(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('p', function(ProcessedShortcode $s) { return $s->getTextContent(); });
        $handlers->addAlias('q', 'p');
        $processor = new Processor(new RegexParser(), $handlers);

        static::assertSame('x  [q]a[/q] [q]b[/q]  y', $processor->process('x [p] [q]a[/q] [q]b[/q] [/p] y'));
    }

    public function testMultipleParent(): void
    {
        $parents = 0;
        $handlers = new HandlerContainer();
        $handlers->add('p', function(ProcessedShortcode $s) use(&$parents) { $parents += $s->getParent() ? 1 : 0; });
        $handlers->addAlias('q', 'p');
        $processor = new Processor(new RegexParser(), $handlers);
        $processor->process('x [p] [q]a[/q] [q]b[/q] [q]c[/q] [/p] y');

        static::assertSame(3, $parents);
    }

    public function testPreventInfiniteLoop(): void
    {
        $handlers = new HandlerContainer();
        $handlers
            ->add('self', function () { return '[self]'; })
            ->add('other', function () { return '[self]'; })
            ->add('random', function () { return '[other]'; });
        $processor = new Processor(new RegexParser(), $handlers);
        $processor = $processor->withMaxIterations(null);

        static::assertSame('[self]', $processor->process('[self]'));
        static::assertSame('[self]', $processor->process('[other]'));
        static::assertSame('[self]', $processor->process('[random]'));
    }

    public function testValidProcessAfterHandlerRemoval(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('name', function(ShortcodeInterface $s) { return $s->getName(); });
        $handlers->addAlias('n', 'name');
        $processor = new Processor(new RegexParser(), $handlers);
        static::assertSame('n', $processor->process('[n]'));
        static::assertSame('name', $processor->process('[name]'));
        $handlers->remove('name');
        static::assertSame('n', $processor->process('[n]'));
        static::assertSame('[name]', $processor->process('[name]'));
    }

    public function testProcessorStartsIterationNumberAtOne(): void
    {
        $handlers = new HandlerContainer();
        $handlers->add('n', function(ShortcodeInterface $s) { return (string)$s->getIterationNumber(); });
        $processor = new Processor(new RegularParser(), $handlers);

        static::assertSame('1', $processor->process('[n]'));
    }
}
