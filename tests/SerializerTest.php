<?php
namespace Thunder\Shortcode\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Thunder\Shortcode\Serializer\JsonSerializer;
use Thunder\Shortcode\Serializer\SerializerInterface;
use Thunder\Shortcode\Serializer\TextSerializer;
use Thunder\Shortcode\Serializer\XmlSerializer;
use Thunder\Shortcode\Serializer\YamlSerializer;
use Thunder\Shortcode\Shortcode\ParsedShortcode;
use Thunder\Shortcode\Shortcode\Shortcode;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class SerializerTest extends TestCase
{
    /**
     * @dataProvider provideShortcodes
     */
    #[DataProvider('provideShortcodes')]
    public function testSerializer(SerializerInterface $serializer, ShortcodeInterface $test): void
    {
        $result = $serializer->serialize($test);
        $tested = $serializer->unserialize($result);

        static::assertSame($test->getName(), $tested->getName(), 'name: '.$result);
        static::assertSame($test->getParameters(), $tested->getParameters(), 'parameters: '.$result);
        static::assertSame($test->getContent(), $tested->getContent(), 'content: '.$result);
        static::assertSame($test->getBbCode(), $tested->getBbCode(), 'bbCode: '.$result);
    }

    public static function provideShortcodes()
    {
        $shortcodes = [
            new Shortcode('x', [], null),
            new Shortcode('x', ['arg' => 'val'], null),
            new Shortcode('x', ['arg' => null], null),
            new Shortcode('x', ['arg' => ''], null),
            new Shortcode('x', ['arg' => 'val'], 'cnt'),
            new Shortcode('x', ['5' => 'val'], null),
            new ParsedShortcode(new Shortcode('self-closed', [], null), '[self-closed /]', 0),
            new Shortcode('self-closed', [], null, 'bb code'."\n".' value'),
        ];

        $serializers = [
            new TextSerializer(),
            new JsonSerializer(),
            new XmlSerializer(),
            new YamlSerializer(),
        ];

        $tests = [];
        foreach($shortcodes as $shortcode) {
            foreach($serializers as $serializer) {
                $tests[] = [$serializer, $shortcode];
            }
        }

        return $tests;
    }

    /**
     * @dataProvider provideUnserialized
     */
    #[DataProvider('provideUnserialized')]
    public function testUnserialize(SerializerInterface $serializer, ShortcodeInterface $test, $text): void
    {
        $tested = $serializer->unserialize($text);

        static::assertSame($test->getName(), $tested->getName(), 'name: '.$text);
        static::assertSame($test->getParameters(), $tested->getParameters(), 'parameters: '.$text);
        static::assertSame($test->getContent(), $tested->getContent(), 'content: '.$text);
        static::assertSame($test->getBbCode(), $tested->getBbCode(), 'bbCode: '.$text);
    }

    public static function provideUnserialized()
    {
        return [
            [new JsonSerializer(), new Shortcode('x', [], null), '{"name":"x"}'],
            [new JsonSerializer(), new Shortcode('x', ['arg' => 'val'], null), '{"name":"x","parameters":{"arg":"val"}}'],
            [new JsonSerializer(), new Shortcode('x', [], 'cnt'), '{"name":"x","content":"cnt"}'],
            [new JsonSerializer(), new Shortcode('x', [], '5', '6'), '{"name":"x","content":5,"bbCode":6}'],
            [new YamlSerializer(), new Shortcode('x', [], null), 'name: x'],
            [new YamlSerializer(), new Shortcode('x', ['arg' => 'val'], null), 'name: x'."\n".'parameters:'."\n".'  arg: val'],
            [new YamlSerializer(), new Shortcode('x', [], 'cnt'), 'name: x'."\n".'content: cnt'],
            [new YamlSerializer(), new Shortcode('x', [], '5', '6'), 'name: x'."\n".'content: 5'."\n".'bbCode: 6'],
            [new XmlSerializer(), new Shortcode('x', [], null), '<shortcode name="x"></shortcode>'],
            [new XmlSerializer(), new Shortcode('x', ['arg' => 'val'], null), '<shortcode name="x"><parameters><parameter name="arg">val</parameter></parameters></shortcode>'],
            [new XmlSerializer(), new Shortcode('x', [], 'cnt'), '<shortcode name="x"><content>cnt</content></shortcode>'],
        ];
    }

    public function testJsonSerializerWithInvalidUtf8(): void
    {
        $serializer = new JsonSerializer();

        static::assertSame('', $serializer->serialize(new Shortcode('x', [], "\xff")));
    }

    /**
     * @dataProvider provideExceptions
     */
    #[DataProvider('provideExceptions')]
    public function testSerializerExceptions(SerializerInterface $serializer, $value, $exceptionClass): void
    {
        $this->expectException($exceptionClass);
        $serializer->unserialize($value);
    }

    public static function provideExceptions()
    {
        $xml = new XmlSerializer();
        $yaml = new YamlSerializer();
        $text = new TextSerializer();
        $json = new JsonSerializer();

        return [
            [$text, '[sc /] c [xx]', \InvalidArgumentException::class],
            [$text, '[/sc]', \InvalidArgumentException::class],
            [$json, '{}', \InvalidArgumentException::class],
            [$json, '', \InvalidArgumentException::class],
            [$json, '{"name":"x","parameters":null}', \InvalidArgumentException::class],
            [$json, '{"name":"x","parameters":{"key":[]}}', \InvalidArgumentException::class],
            [$json, '{"name":5,"parameters":{},"content":null}', \InvalidArgumentException::class],
            [$json, '{"name":"x","parameters":{},"content":[]}', \InvalidArgumentException::class],
            [$json, '{"name":"x","parameters":{},"content":null,"bbCode":[]}', \InvalidArgumentException::class],
            [$yaml, 'shortcode: ', \InvalidArgumentException::class],
            [$yaml, 'name: 5', \InvalidArgumentException::class],
            [$yaml, 'name: x'."\n".'content: []', \InvalidArgumentException::class],
            [$yaml, 'name: x'."\n".'bbCode: []', \InvalidArgumentException::class],
            [$yaml, '', \InvalidArgumentException::class],
            [$yaml, 'name: x'."\n".'parameters: string', \InvalidArgumentException::class],
            [$xml, '<shortcode />', \InvalidArgumentException::class],
            [$xml, '<shortcode name=""><content>sss</content></shortcode>', \InvalidArgumentException::class],
            [$xml, '<shortcode name="x"><parameters><parameter>xx</parameter></parameters><content>sss</content></shortcode>', \InvalidArgumentException::class],
            [$xml, '<shortcode name="x"><parameters><parameter name="">xx</parameter></parameters><content>sss</content></shortcode>', \InvalidArgumentException::class],
            [$xml, '<shortcode name="x"><parameters><parameter name=>xx</parameter></parameters><content>sss</content></shortcode>', \InvalidArgumentException::class],
            [$xml, '<invalid />', \InvalidArgumentException::class],
            [$xml, '', \InvalidArgumentException::class],
        ];
    }

    public function testTextSerializerParametersAndBbCode(): void
    {
        $serializer = new TextSerializer();

        $this->assertSame('[n=bb a=1 b=2 /]', $serializer->serialize(new Shortcode('n', ['a' => '1', 'b' => '2'], null, 'bb')));
        $this->assertSame('[n a=żółć /]', $serializer->serialize(new Shortcode('n', ['a' => 'żółć'], null)));
    }

    public function testExceptionOnInvalidTextSerializerSyntax(): void
    {
        $this->expectException(\TypeError::class);
        new TextSerializer(new \stdClass());
    }

    public function testXmlSerializerRestoresLibxmlErrorMode(): void
    {
        $serializer = new XmlSerializer();
        $previous = libxml_use_internal_errors();

        foreach([true, false] as $mode) {
            libxml_use_internal_errors($mode);
            try {
                $serializer->unserialize('<shortcode');
            } catch(\InvalidArgumentException $e) {
            }
            $this->assertSame($mode, libxml_use_internal_errors());

            $serializer->unserialize('<shortcode name="a"><parameters/><content/></shortcode>');
            $this->assertSame($mode, libxml_use_internal_errors());
        }

        libxml_use_internal_errors($previous);
    }

    public function testYamlSerializerMalformedException(): void
    {
        $serializer = new YamlSerializer();

        try {
            $serializer->unserialize("foo: bar\n");
            $this->fail('Expected InvalidArgumentException.');
        } catch(\InvalidArgumentException $e) {
            $this->assertSame('Malformed shortcode YAML, expected name, parameters, and content!', $e->getMessage());
        }
    }

    public function testJsonSerializerMalformedException(): void
    {
        $serializer = new JsonSerializer();

        try {
            $serializer->unserialize('{}');
            $this->fail('Expected InvalidArgumentException.');
        } catch(\InvalidArgumentException $e) {
            $this->assertSame('Malformed Shortcode JSON, expected name, parameters, and content!', $e->getMessage());
        }
    }

    public function testXmlSerializerInvalidXmlException(): void
    {
        $serializer = new XmlSerializer();

        try {
            $serializer->unserialize('<invalid');
            $this->fail('Expected InvalidArgumentException.');
        } catch(\InvalidArgumentException $e) {
            $this->assertSame('Failed to parse provided XML!', $e->getMessage());
        }
    }
}
