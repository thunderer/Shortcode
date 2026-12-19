<?php
namespace Thunder\Shortcode\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Thunder\Shortcode\HandlerContainer\HandlerContainer;
use Thunder\Shortcode\Parser\RegularParser;
use Thunder\Shortcode\Parser\StackParser;
use Thunder\Shortcode\Parser\HybridParser;
use Thunder\Shortcode\Parser\ParserInterface;
use Thunder\Shortcode\Parser\RegexParser;
use Thunder\Shortcode\Parser\WordpressParser;
use Thunder\Shortcode\Shortcode\ParsedShortcode;
use Thunder\Shortcode\Shortcode\Shortcode;
use Thunder\Shortcode\Syntax\CommonSyntax;
use Thunder\Shortcode\Syntax\Syntax;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class ParserTest extends TestCase
{
    public function testParsersCountOffsetsInCharacters()
    {
        foreach([new RegularParser(), new StackParser(), new HybridParser()] as $parser) {
            $this->assertShortcodes($parser->parse('żż[a]x[/a]'), [
                new ParsedShortcode(new Shortcode('a', [], 'x', null), '[a]x[/a]', 2),
            ]);
        }
    }

    public function testParsersWithRegexSpecialCharactersInSyntax()
    {
        $syntax = new Syntax('[', ']', '.', '*', '|');
        foreach([new RegularParser($syntax), new StackParser($syntax), new HybridParser($syntax), new RegexParser($syntax)] as $parser) {
            $this->assertShortcodes($parser->parse('[a b*|x y|]c[.a]'), [
                new ParsedShortcode(new Shortcode('a', ['b' => 'x y'], 'c', null), '[a b*|x y|]c[.a]', 0),
            ]);
        }
    }

    public function testWordpressParserLowercasesParameterNames()
    {
        $parser = new WordpressParser();
        $shortcodes = $parser->parse('[a FOO="x" Bar=y]');

        $this->assertSame(['foo' => 'x', 'bar' => 'y'], $shortcodes[0]->getParameters());
    }

    public function testWordpressParserWithInvalidUtf8Parameters()
    {
        $parser = new WordpressParser();

        $this->assertShortcodes($parser->parse("[a b=\xff]"), [
            new ParsedShortcode(new Shortcode('a', [], null), "[a b=\xff]", 0),
        ]);
    }

    public function testWordpressParserQuotesNames()
    {
        $parser = WordpressParser::createFromNames(['a.b']);

        $this->assertCount(1, $parser->parse('[a.b]'));
        $this->assertCount(0, $parser->parse('[axb]'));
    }

    public function testExceptionOnInvalidParserSyntax()
    {
        $classes = [
            'Thunder\Shortcode\Parser\RegularParser',
            'Thunder\Shortcode\Parser\StackParser',
            'Thunder\Shortcode\Parser\HybridParser',
            'Thunder\Shortcode\Parser\RegexParser',
        ];
        foreach($classes as $class) {
            try {
                new $class(new \stdClass());
                $this->fail('Expected TypeError.');
            } catch(\TypeError $e) {
                $this->assertStringContainsString('SyntaxInterface', $e->getMessage());
            }
        }
    }

    public function testStackParserExceptionOnInvalidUtf8()
    {
        $parser = new StackParser();
        $this->expectException('RuntimeException');
        $parser->parse("[a]\xff[/a]");
    }

    public function testHybridParserExceptionOnInvalidUtf8()
    {
        $parser = new HybridParser();
        $this->expectException('RuntimeException');
        $parser->parse("[a]\xff[/a]");
    }

    /**
     * @param ParserInterface $parser
     * @param string $code
     * @param ParsedShortcode[] $expected
     *
     * @dataProvider provideShortcodes
     */
    #[DataProvider('provideShortcodes')]
    public function testParser(ParserInterface $parser, $code, array $expected)
    {
        $this->assertShortcodes($parser->parse($code), $expected);
    }

    public function testParsersEndValuesAtSyntaxSeparator()
    {
        $syntax = new Syntax('@', '#', '!', '&', '~');
        foreach([new RegexParser($syntax), new RegularParser($syntax), new StackParser($syntax), new HybridParser($syntax)] as $parser) {
            $this->assertShortcodes($parser->parse('@a&c=d b&e=f#x@!a# @b x&y&z#'), [
                new ParsedShortcode(new Shortcode('a', ['b' => 'e=f'], 'x', 'c=d'), '@a&c=d b&e=f#x@!a#', 0),
            ]);
        }
    }

    private function assertShortcodes(array $actual, array $expected)
    {
        $count = count($actual);
        static::assertCount($count, $expected, 'counts');
        for ($i = 0; $i < $count; $i++) {
            static::assertSame($actual[$i]->getName(), $expected[$i]->getName(), 'name');
            static::assertSame($actual[$i]->getParameters(), $expected[$i]->getParameters(), 'parameters');
            static::assertSame($actual[$i]->getContent(), $expected[$i]->getContent(), 'content');
            static::assertSame($actual[$i]->getText(), $expected[$i]->getText(), 'text');
            static::assertSame($actual[$i]->getOffset(), $expected[$i]->getOffset(), 'offset');
            static::assertSame($actual[$i]->getBbCode(), $expected[$i]->getBbCode(), 'bbCode');
        }
    }

    public function testParsersHandleLongRunsOfEscapes()
    {
        $value = str_repeat('a\\x', 9000);
        $text = '[a k='.$value.']x[/a] [b /]';
        foreach([new RegularParser(), new StackParser(), new HybridParser()] as $parser) {
            $this->assertShortcodes($parser->parse($text), [
                new ParsedShortcode(new Shortcode('a', ['k' => $value], 'x', null), '[a k='.$value.']x[/a]', 0),
                new ParsedShortcode(new Shortcode('b', [], null, null), '[b /]', 27012),
            ]);
        }
    }

    public static function provideShortcodes()
    {
        $s = new CommonSyntax();

        $tests = [
            // invalid
            [$s, '', []],
            [$s, '[]', []],
            [$s, '![](image.jpg)', []],
            [$s, 'x html([a. title][, alt][, classes]) x', []],
            [$s, '[/y]', []],
            [$s, '[sc', []],
            [$s, '[sc / [/sc]', []],
            [$s, '[sc arg="val', []],

            // single shortcodes
            [$s, '[sc]', [
                new ParsedShortcode(new Shortcode('sc', [], null), '[sc]', 0),
            ]],
            [$s, '[sc arg=val]', [
                new ParsedShortcode(new Shortcode('sc', ['arg' => 'val'], null), '[sc arg=val]', 0),
            ]],
            [$s, '[sc novalue arg="complex value"]', [
                new ParsedShortcode(new Shortcode('sc', ['novalue' => null, 'arg' => 'complex value'], null), '[sc novalue arg="complex value"]', 0),
            ]],
            [$s, '[sc x="ąćęłńóśżź ĄĆĘŁŃÓŚŻŹ"]', [
                new ParsedShortcode(new Shortcode('sc', ['x' => 'ąćęłńóśżź ĄĆĘŁŃÓŚŻŹ'], null), '[sc x="ąćęłńóśżź ĄĆĘŁŃÓŚŻŹ"]', 0),
            ]],
            [$s, '[sc x="multi'."\n".'line"]', [
                new ParsedShortcode(new Shortcode('sc', ['x' => 'multi'."\n".'line'], null), '[sc x="multi'."\n".'line"]', 0),
            ]],
            [$s, '[sc noval x="val" y]content[/sc]', [
                new ParsedShortcode(new Shortcode('sc', ['noval' => null, 'x' => 'val', 'y' => null], 'content'), '[sc noval x="val" y]content[/sc]', 0),
            ]],
            [$s, '[sc x="{..}"]', [
                new ParsedShortcode(new Shortcode('sc', ['x' => '{..}'], null), '[sc x="{..}"]', 0),
            ]],
            [$s, '[sc a="x y" b="x" c=""]', [
                new ParsedShortcode(new Shortcode('sc', ['a' => 'x y', 'b' => 'x', 'c' => ''], null), '[sc a="x y" b="x" c=""]', 0),
            ]],
            [$s, '[sc a="a \"\" b"]', [
                new ParsedShortcode(new Shortcode('sc', ['a' => 'a \"\" b'], null), '[sc a="a \"\" b"]', 0),
            ]],
            [$s, '[sc/]', [
                new ParsedShortcode(new Shortcode('sc', [], null), '[sc/]', 0),
            ]],
            [$s, '[sc    /]', [
                new ParsedShortcode(new Shortcode('sc', [], null), '[sc    /]', 0),
            ]],
            [$s, '[sc arg=val cmp="a b"/]', [
                new ParsedShortcode(new Shortcode('sc', ['arg' => 'val', 'cmp' => 'a b'], null), '[sc arg=val cmp="a b"/]', 0),
            ]],
            [$s, '[sc x y   /]', [
                new ParsedShortcode(new Shortcode('sc', ['x' => null, 'y' => null], null), '[sc x y   /]', 0),
            ]],
            [$s, '[sc  x="\ "   /]', [
                new ParsedShortcode(new Shortcode('sc', ['x' => '\ '], null), '[sc  x="\ "   /]', 0),
            ]],
            [$s, '[   sc   x =  "\ "   y =   value  z   /    ]', [
                new ParsedShortcode(new Shortcode('sc', ['x' => '\ ', 'y' => 'value', 'z' => null], null), '[   sc   x =  "\ "   y =   value  z   /    ]', 0),
            ]],
            [$s, '[ sc   x=  "\ "   y    =value   ] vv [ /  sc  ]', [
                new ParsedShortcode(new Shortcode('sc', ['x' => '\ ', 'y' => 'value'], ' vv '), '[ sc   x=  "\ "   y    =value   ] vv [ /  sc  ]', 0),
            ]],
            [$s, '[sc url="http://giggle.com/search" /]', [
                new ParsedShortcode(new Shortcode('sc', ['url' => 'http://giggle.com/search'], null), '[sc url="http://giggle.com/search" /]', 0),
            ]],

            // bbcode
            [$s, '[sc   =   "http://giggle.com/search" /]', [
                new ParsedShortcode(new Shortcode('sc', [], null, 'http://giggle.com/search'), '[sc   =   "http://giggle.com/search" /]', 0),
            ]],

            // multiple shortcodes
            [$s, 'Lorem [ipsum] random [code-code arg=val] which is here', [
                new ParsedShortcode(new Shortcode('ipsum', [], null), '[ipsum]', 6),
                new ParsedShortcode(new Shortcode('code-code', ['arg' => 'val'], null), '[code-code arg=val]', 21),
            ]],
            [$s, 'x [aa] x [aa] x', [
                new ParsedShortcode(new Shortcode('aa', [], null), '[aa]', 2),
                new ParsedShortcode(new Shortcode('aa', [], null), '[aa]', 9),
            ]],
            [$s, 'x [x]a[/x] x [x]a[/x] x', [
                new ParsedShortcode(new Shortcode('x', [], 'a'), '[x]a[/x]', 2),
                new ParsedShortcode(new Shortcode('x', [], 'a'), '[x]a[/x]', 13),
            ]],
            [$s, 'x [x x y=z a="b c"]a[/x] x [x x y=z a="b c"]a[/x] x', [
                new ParsedShortcode(new Shortcode('x', ['x' => null, 'y' => 'z', 'a' => 'b c'], 'a'), '[x x y=z a="b c"]a[/x]', 2),
                new ParsedShortcode(new Shortcode('x', ['x' => null, 'y' => 'z', 'a' => 'b c'], 'a'), '[x x y=z a="b c"]a[/x]', 27),
            ]],
            [$s, 'x [code /] y [code]z[/code] x [code] y [code/] a', [
                new ParsedShortcode(new Shortcode('code', [], null), '[code /]', 2),
                new ParsedShortcode(new Shortcode('code', [], 'z'), '[code]z[/code]', 13),
                new ParsedShortcode(new Shortcode('code', [], null), '[code]', 30),
                new ParsedShortcode(new Shortcode('code', [], null), '[code/]', 39),
            ]],
            [$s, 'x [code arg=val /] y [code cmp="xx"/] x [code x=y/] a', [
                new ParsedShortcode(new Shortcode('code', ['arg' => 'val'], null), '[code arg=val /]', 2),
                new ParsedShortcode(new Shortcode('code', ['cmp' => 'xx'], null), '[code cmp="xx"/]', 21),
                new ParsedShortcode(new Shortcode('code', ['x' => 'y'], null), '[code x=y/]', 40),
            ]],
            [$s, 'x [    code arg=val /]a[ code/]c[x    /    ] m [ y ] c [   /   y]', [
                new ParsedShortcode(new Shortcode('code', ['arg' => 'val'], null), '[    code arg=val /]', 2),
                new ParsedShortcode(new Shortcode('code', [], null), '[ code/]', 23),
                new ParsedShortcode(new Shortcode('x', [], null), '[x    /    ]', 32),
                new ParsedShortcode(new Shortcode('y', [], ' c '), '[ y ] c [   /   y]', 47),
            ]],

            // other syntax
            [new Syntax('[[', ']]', '//', '==', '""'), '[[code arg==""val oth""]]cont[[//code]]', [
                new ParsedShortcode(new Shortcode('code', ['arg' => 'val oth'], 'cont'), '[[code arg==""val oth""]]cont[[//code]]', 0),
            ]],
            [new Syntax('^', '$', '&', '!!!', '@@'), '^code a!!!@@\"\"@@ b!!!@@x\"y@@ c$cnt^&code$', [
                new ParsedShortcode(new Shortcode('code', ['a' => '\"\"', 'b' => 'x\"y', 'c' => null], 'cnt'), '^code a!!!@@\"\"@@ b!!!@@x\"y@@ c$cnt^&code$', 0),
            ]],

            // UTF-8 sequences
            [$s, '’’’’[sc]’’[sc]', [
                new ParsedShortcode(new Shortcode('sc', [], null), '[sc]', 4),
                new ParsedShortcode(new Shortcode('sc', [], null), '[sc]', 10),
            ]],

            // performance
//            array($s, 'x [[aa]] y', array()),
            [$s, str_repeat('[a]', 20), array_map(function($offset) { // 20
                return new ParsedShortcode(new Shortcode('a', [], null), '[a]', $offset);
            }, range(0, 57, 3))],
            [$s, '[b][a]x[a][/a][/a][/b] [b][a][a][/a]y[/a][/b]', [
                new ParsedShortcode(new Shortcode('b', [], '[a]x[a][/a][/a]'), '[b][a]x[a][/a][/a][/b]', 0),
                new ParsedShortcode(new Shortcode('b', [], '[a][a][/a]y[/a]'), '[b][a][a][/a]y[/a][/b]', 23),
            ]],
            [$s, '[b] [a][a][a] [/b] [b] [a][a][a] [/b]', [
                new ParsedShortcode(new Shortcode('b', [], ' [a][a][a] '), '[b] [a][a][a] [/b]', 0),
                new ParsedShortcode(new Shortcode('b', [], ' [a][a][a] '), '[b] [a][a][a] [/b]', 19),
            ]],
            [$s, '[name]random[/other]', [
                new ParsedShortcode(new Shortcode('name', [], null), '[name]', 0),
            ]],
            [$s, '[0][1][2][3]', [
                new ParsedShortcode(new Shortcode('0', [], null), '[0]', 0),
                new ParsedShortcode(new Shortcode('1', [], null), '[1]', 3),
                new ParsedShortcode(new Shortcode('2', [], null), '[2]', 6),
                new ParsedShortcode(new Shortcode('3', [], null), '[3]', 9),
            ]],
            [$s, '[_][na_me][_name][name_][n_am_e][_n_]', [
                new ParsedShortcode(new Shortcode('_', [], null), '[_]', 0),
                new ParsedShortcode(new Shortcode('na_me', [], null), '[na_me]', 3),
                new ParsedShortcode(new Shortcode('_name', [], null), '[_name]', 10),
                new ParsedShortcode(new Shortcode('name_', [], null), '[name_]', 17),
                new ParsedShortcode(new Shortcode('n_am_e', [], null), '[n_am_e]', 24),
                new ParsedShortcode(new Shortcode('_n_', [], null), '[_n_]', 32),
            ]],
            [$s, '[x]/[/x] [x]"[/x] [x]=[/x] [x]][/x] [x] [/x] [x]x[/x]', [
                new ParsedShortcode(new Shortcode('x', [], '/'), '[x]/[/x]', 0),
                new ParsedShortcode(new Shortcode('x', [], '"'), '[x]"[/x]', 9),
                new ParsedShortcode(new Shortcode('x', [], '='), '[x]=[/x]', 18),
                new ParsedShortcode(new Shortcode('x', [], ']'), '[x]][/x]', 27),
                new ParsedShortcode(new Shortcode('x', [], ' '), '[x] [/x]', 36),
                new ParsedShortcode(new Shortcode('x', [], 'x'), '[x]x[/x]', 45),
            ]],
            [$s, '[a]0[/a]', [
                new ParsedShortcode(new Shortcode('a', [], '0'), '[a]0[/a]', 0),
            ]],
            [$s, '[fa icon=fa-camera /] [fa icon=fa-camera extras=fa-4x /]', [
                new ParsedShortcode(new Shortcode('fa', ['icon' => 'fa-camera'], null), '[fa icon=fa-camera /]', 0),
                new ParsedShortcode(new Shortcode('fa', ['icon' => 'fa-camera', 'extras' => 'fa-4x'], null), '[fa icon=fa-camera extras=fa-4x /]', 22),
            ]],
            [$s, '[fa icon=fa-circle-o-notch extras=fa-spin,fa-3x /]', [
                new ParsedShortcode(new Shortcode('fa', ['icon' => 'fa-circle-o-notch', 'extras' => 'fa-spin,fa-3x'], null), '[fa icon=fa-circle-o-notch extras=fa-spin,fa-3x /]', 0),
            ]],
            [$s, '[z =]', []],
            [$s, '[x=#F00 one=#F00 two="#F00"]', [
                new ParsedShortcode(new Shortcode('x', ['one' => '#F00', 'two' => '#F00'], null, '#F00'), '[x=#F00 one=#F00 two="#F00"]', 0),
            ]],
            [$s, '[*] [* xyz arg=val]', [
                new ParsedShortcode(new Shortcode('*', [], null, null), '[*]', 0),
                new ParsedShortcode(new Shortcode('*', ['xyz' => null, 'arg' => 'val'], null, null), '[* xyz arg=val]', 4),
            ]],
            [$s, '[*=bb x=y]cnt[/*]', [
                new ParsedShortcode(new Shortcode('*', ['x' => 'y'], 'cnt', 'bb'), '[*=bb x=y]cnt[/*]', 0),
            ]],
            [$s, '[ [] ] [x] [ ] [/x] ] [] [ [y] ] [] [ [z] [/#] [/z] [ [] ] [/] [/y] ] [z] [ [/ [/] /] ] [/z]', [
                new ParsedShortcode(new Shortcode('x', [], ' [ ] ', null), '[x] [ ] [/x]', 7),
                new ParsedShortcode(new Shortcode('y', [], ' ] [] [ [z] [/#] [/z] [ [] ] [/] ', null), '[y] ] [] [ [z] [/#] [/z] [ [] ] [/] [/y]', 27),
                new ParsedShortcode(new Shortcode('z', [], ' [ [/ [/] /] ] ', null), '[z] [ [/ [/] /] ] [/z]', 70),
            ]],
            // falsy string values
            [$s, '[a=0 b=0]0[/a]', [
                new ParsedShortcode(new Shortcode('a', ['b' => '0'], '0', '0'), '[a=0 b=0]0[/a]', 0),
            ]],
        ];

        /**
         * WordPress can't handle:
         *   - incorrect shortcode opening tag (blindly matches everything
         *     between opening token and closing token)
         *   - spaces between shortcode open tag and its name ([  name]),
         *   - spaces around BBCode part ([name  = "bbcode"]),
         *   - escaped tokens anywhere in the arguments ([x arg=" \" "]),
         *   - configurable syntax (that's intended),
         *   - numbers in shortcode name.
         *
         * Tests cases from array above with identifiers in the array below must be skipped.
         */
        $wordpressSkip = [3, 6, 16, 21, 22, 23, 25, 32, 33, 34, 46, 47, 49, 51];
        $result = [];
        foreach($tests as $key => $test) {
            $syntax = array_shift($test);

            $result[] = array_merge([new RegexParser($syntax)], $test);
            $result[] = array_merge([new StackParser($syntax)], $test);
            $result[] = array_merge([new HybridParser($syntax)], $test);
            $result[] = array_merge([new RegularParser($syntax)], $test);
            if(!in_array($key, $wordpressSkip, true)) {
                $result[] = array_merge([new WordpressParser()], $test);
            }
        }

        return $result;
    }

    public function testStackParserMatchesRegularParserOnUnbalancedTags()
    {
        $inputs = [
            '[/x][a][/b]x[/a][/a][/c]',
            '[a][b][c][d]x[/a][/d][/c][/b]',
            '[a][b][c][/a][b][c][/c][/b][/a]',
            '[a][b][/b][c][/a][c][/c][b][/b]',
            '[a][a][a][/a][/a][/a][/a]',
            '[a][b][a][b][/a][/b][/a][/b]',
            '[0][0][/0][1][/0][/1][/0]',
            '[a][a /][/a][a /][/a]',
            str_repeat('[a][b]', 100).str_repeat('[/c][/a]', 100),
            str_repeat('[a][b][c]', 50).str_repeat('[/b][c]', 50).str_repeat('[/c][/a]', 50),
            str_repeat('[x][y][/x]', 100).str_repeat('[/y]', 100),
        ];

        $regular = new RegularParser();
        $stack = new StackParser();
        $hybrid = new HybridParser();
        foreach($inputs as $input) {
            $this->assertShortcodes($stack->parse($input), $regular->parse($input));
            $this->assertShortcodes($hybrid->parse($input), $regular->parse($input));
        }
    }

    public function testIssue77()
    {
        // StackParser must reproduce RegularParser's backtracking behaviour exactly
        foreach([new RegularParser(), new StackParser(), new HybridParser()] as $parser) {
            $this->assertShortcodes($parser->parse('[a][x][/x][x k="v][/x][y]x[/y]'), [
                new ParsedShortcode(new Shortcode('a', [], null, null), '[a]', 0),
                new ParsedShortcode(new Shortcode('x', [], '', null), '[x][/x]', 3),
                new ParsedShortcode(new Shortcode('y', [], 'x', null), '[y]x[/y]', 22),
            ]);

            $this->assertShortcodes($parser->parse('[a k="v][x][/x]'), [
                new ParsedShortcode(new Shortcode('x', [], '', null), '[x][/x]', 8),
            ]);
        }
    }

    public function testParameterNamedZero()
    {
        foreach([new RegularParser(), new StackParser(), new HybridParser()] as $parser) {
            $this->assertShortcodes($parser->parse('[a 0=1][a 0][a x=1 0=2][a 0\\b=1]'), []);

            $this->assertShortcodes($parser->parse('[a 0="[b]"]'), [
                new ParsedShortcode(new Shortcode('b', [], null, null), '[b]', 6),
            ]);

            $this->assertShortcodes($parser->parse('[a 00=1 x=0]'), [
                new ParsedShortcode(new Shortcode('a', ['00' => '1', 'x' => '0'], null, null), '[a 00=1 x=0]', 0),
            ]);
        }
    }

    public function testStackParserSkipsEscapedTags()
    {
        foreach([new RegularParser(), new StackParser(), new HybridParser()] as $parser) {
            $this->assertShortcodes($parser->parse('\\[a] [b]'), [
                new ParsedShortcode(new Shortcode('b', [], null, null), '[b]', 5),
            ]);

            $this->assertShortcodes($parser->parse('[a]\\[/a][/a]'), [
                new ParsedShortcode(new Shortcode('a', [], '\\[/a]', null), '[a]\\[/a][/a]', 0),
            ]);
        }
    }

    /**
     * @dataProvider provideRunsOfOpeningTags
     */
    #[DataProvider('provideRunsOfOpeningTags')]
    public function testParsersFindTagsInsideRunsOfOpeningTags(ParserInterface $parser, $code, array $expected)
    {
        $this->assertShortcodes($parser->parse($code), $expected);
    }

    public static function provideRunsOfOpeningTags()
    {
        $double = new Syntax('[[', ']]', '//', '==', '""');
        $curly = new Syntax('{{', '}}', '/', '=', '"');
        $cases = [
            [$double, '[[[a]]', [
                new ParsedShortcode(new Shortcode('a', [], null, null), '[[a]]', 1),
            ]],
            [$double, '[[a]][[[b]]', [
                new ParsedShortcode(new Shortcode('a', [], null, null), '[[a]]', 0),
                new ParsedShortcode(new Shortcode('b', [], null, null), '[[b]]', 6),
            ]],
            [$double, '[[a]]x[[[//a]]', [
                new ParsedShortcode(new Shortcode('a', [], 'x[', null), '[[a]]x[[[//a]]', 0),
            ]],
            [$double, '[[[[a]]', [
                new ParsedShortcode(new Shortcode('a', [], null, null), '[[a]]', 2),
            ]],
            [$curly, 'a{{{x}}', [
                new ParsedShortcode(new Shortcode('x', [], null, null), '{{x}}', 2),
            ]],
            [$curly, '{{x}}{{{/x}}', [
                new ParsedShortcode(new Shortcode('x', [], '{', null), '{{x}}{{{/x}}', 0),
            ]],
            [$curly, '{{a k="{{"}}', [
                new ParsedShortcode(new Shortcode('a', ['k' => '{{'], null, null), '{{a k="{{"}}', 0),
            ]],
            [new Syntax('««', '»»', '/', '=', '"'), 'ż«««x»»', [
                new ParsedShortcode(new Shortcode('x', [], null, null), '««x»»', 2),
            ]],
        ];

        $result = [];
        foreach($cases as [$syntax, $text, $expected]) {
            $result[] = [new RegularParser($syntax), $text, $expected];
            $result[] = [new StackParser($syntax), $text, $expected];
            $result[] = [new HybridParser($syntax), $text, $expected];
        }

        return $result;
    }

    public function testIssue119()
    {
        $cases = [
            '[a k="\"y"]inner[/a]' => new ParsedShortcode(new Shortcode('a', ['k' => '\"y'], 'inner', null), '[a k="\"y"]inner[/a]', 0),
            '[a k=" \"y"]inner[/a]' => new ParsedShortcode(new Shortcode('a', ['k' => ' \"y'], 'inner', null), '[a k=" \"y"]inner[/a]', 0),
            '[a k=" x\"y"]inner[/a]' => new ParsedShortcode(new Shortcode('a', ['k' => ' x\"y'], 'inner', null), '[a k=" x\"y"]inner[/a]', 0),
            '[a k="x\"y"]inner[/a]' => new ParsedShortcode(new Shortcode('a', ['k' => 'x\"y'], 'inner', null), '[a k="x\"y"]inner[/a]', 0),
            '[mention id=1 name="foo\"ff\""][/mention]' => new ParsedShortcode(new Shortcode('mention', ['id' => '1', 'name' => 'foo\"ff\"'], '', null), '[mention id=1 name="foo\"ff\""][/mention]', 0),
        ];
        foreach([new RegularParser(), new StackParser(), new HybridParser()] as $parser) {
            foreach($cases as $input => $expected) {
                $this->assertShortcodes($parser->parse($input), [$expected]);
            }

            $this->assertShortcodes($parser->parse('[a k="x\"y"]inner[/a] [mention id=1 name="foo\"ff\""][/mention]'), [
                new ParsedShortcode(new Shortcode('a', ['k' => 'x\"y'], 'inner', null), '[a k="x\"y"]inner[/a]', 0),
                new ParsedShortcode(new Shortcode('mention', ['id' => '1', 'name' => 'foo\"ff\"'], '', null), '[mention id=1 name="foo\"ff\""][/mention]', 22),
            ]);
        }
    }

    public function testRegularParserRestoresXdebugNestingLevelOnException()
    {
        $level = ini_get('xdebug.max_nesting_level');
        $parser = new RegularParser();
        $exception = null;

        try {
            $parser->parse("[a]\xff[/a]");
        } catch(\RuntimeException $e) {
            $exception = $e;
        }

        $this->assertInstanceOf('RuntimeException', $exception);
        $this->assertSame($level, ini_get('xdebug.max_nesting_level'));
    }

    public function testWordPress()
    {
        $parser = new WordpressParser();

        $this->testParser($parser, '[code arg="<html" oth=\'val\']', [
            new ParsedShortcode(new Shortcode('code', ['arg' => '', 'oth' => 'val'], null), '[code arg="<html" oth=\'val\']', 0)
        ]);
        $this->testParser($parser, '[code "xxx"]', [
            new ParsedShortcode(new Shortcode('code', ['xxx' => null], null, null), '[code "xxx"]', 0)
        ]);
        $this->testParser($parser, '[code="xxx"] [code=yyy-aaa]', [
            new ParsedShortcode(new Shortcode('code', ['="xxx"' => null], null), '[code="xxx"]', 0),
            new ParsedShortcode(new Shortcode('code', ['=yyy-aaa' => null], null), '[code=yyy-aaa]', 13)
        ]);

        $handlers = new HandlerContainer();
        $handlers->add('_', function() {});
        $handlers->add('na_me', function() {});
        $handlers->add('_n_', function() {});
        $this->testParser(WordpressParser::createFromHandlers($handlers), '[_][na_me][_name][name_][n_am_e][_n_]', [
            new ParsedShortcode(new Shortcode('_', [], null), '[_]', 0),
            new ParsedShortcode(new Shortcode('na_me', [], null), '[na_me]', 3),
            new ParsedShortcode(new Shortcode('_n_', [], null), '[_n_]', 32),
        ]);
        $this->testParser(WordpressParser::createFromNames(['_', 'na_me', '_n_']), '[_][na_me][_name][name_][n_am_e][_n_]', [
            new ParsedShortcode(new Shortcode('_', [], null), '[_]', 0),
            new ParsedShortcode(new Shortcode('na_me', [], null), '[na_me]', 3),
            new ParsedShortcode(new Shortcode('_n_', [], null), '[_n_]', 32),
        ]);
    }

    public function testParsersHandleLongUnbrokenText()
    {
        $text = '[a]x[/a] '.str_repeat('Q', 50000).' [b /]';
        foreach([new RegularParser(), new StackParser(), new HybridParser(), new RegexParser(), new WordpressParser()] as $parser) {
            $this->assertShortcodes($parser->parse($text), [
                new ParsedShortcode(new Shortcode('a', [], 'x', null), '[a]x[/a]', 0),
                new ParsedShortcode(new Shortcode('b', [], null, null), '[b /]', 50010),
            ]);
        }
    }

    public function testWordpressInvalidNamesException()
    {
        $this->expectException('InvalidArgumentException');
        WordpressParser::createFromNames(['string', new \stdClass()]);
    }

    public function testInstances()
    {
        static::assertInstanceOf('Thunder\Shortcode\Parser\WordPressParser', new WordpressParser());
        static::assertInstanceOf('Thunder\Shortcode\Parser\StackParser', new StackParser());
        static::assertInstanceOf('Thunder\Shortcode\Parser\HybridParser', new HybridParser());
        static::assertInstanceOf('Thunder\Shortcode\Parser\RegularParser', new RegularParser());
    }

    public function testHybridParserAliasesStackParser()
    {
        static::assertSame('Thunder\Shortcode\Parser\StackParser', get_class(new \Thunder\Shortcode\Parser\HybridParser()));
        static::assertInstanceOf('Thunder\Shortcode\Parser\HybridParser', new StackParser());
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testHybridParserLoadsStackParser()
    {
        static::assertFalse(class_exists('Thunder\Shortcode\Parser\StackParser', false));
        static::assertInstanceOf('Thunder\Shortcode\Parser\StackParser', new \Thunder\Shortcode\Parser\HybridParser());
    }

    public function testParsersEndNamesAtSyntaxTokens()
    {
        $syntax = new Syntax('(', ')', '*', '=', '"');
        foreach([new RegularParser($syntax), new StackParser($syntax), new HybridParser($syntax)] as $parser) {
            $this->assertShortcodes($parser->parse('(a*) (b)x(*b) (c*d)'), [
                new ParsedShortcode(new Shortcode('a', [], null, null), '(a*)', 0),
                new ParsedShortcode(new Shortcode('b', [], 'x', null), '(b)x(*b)', 5),
            ]);
        }
    }

    public function testRegexParserCountsCharacterOffsetsWithCustomSyntax()
    {
        $parser = new RegexParser(new Syntax('(', ')', '/', '=', '"'));
        $this->assertShortcodes($parser->parse('ż (a)'), [
            new ParsedShortcode(new Shortcode('a', [], null, null), '(a)', 2),
        ]);
    }

    public function testRegexParserParameterValues()
    {
        $parser = new RegexParser();
        $this->assertShortcodes($parser->parse('[a k=a/b]'), [
            new ParsedShortcode(new Shortcode('a', ['k' => 'a/b'], null, null), '[a k=a/b]', 0),
        ]);
        $this->assertShortcodes($parser->parse('[a k="x\"y"] [b k="z"]'), [
            new ParsedShortcode(new Shortcode('a', ['k' => 'x\"y'], null, null), '[a k="x\"y"]', 0),
            new ParsedShortcode(new Shortcode('b', ['k' => 'z'], null, null), '[b k="z"]', 13),
        ]);
    }
}
