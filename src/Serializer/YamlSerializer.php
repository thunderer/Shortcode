<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Serializer;

use Symfony\Component\Yaml\Yaml;
use Thunder\Shortcode\Shortcode\Shortcode;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 * @psalm-suppress ReservedWord
 * @psalm-suppress InvalidReturnStatement
 * @psalm-suppress InvalidReturnType
 */
final class YamlSerializer implements SerializerInterface
{
    public function serialize(ShortcodeInterface $shortcode): string
    {
        return Yaml::dump(array(
            'name' => $shortcode->getName(),
            'parameters' => $shortcode->getParameters(),
            'content' => $shortcode->getContent(),
            'bbCode' => $shortcode->getBbCode(),
        ));
    }

    /** @return Shortcode */
    public function unserialize(string $text): ShortcodeInterface
    {
        /** @psalm-var array{name:string,parameters:array<string,string|null>,bbCode:string|null,content:string|null}|null $data */
        $data = Yaml::parse($text);

        if(!is_array($data)) {
            throw new \InvalidArgumentException('Invalid YAML, cannot unserialize Shortcode!');
        }
        if (!array_intersect(array_keys($data), array('name', 'parameters', 'content'))) {
            throw new \InvalidArgumentException('Malformed shortcode YAML, expected name, parameters, and content!');
        }

        /** @var string $name */
        $name = array_key_exists('name', $data) ? $data['name'] : null;
        $parameters = array_key_exists('parameters', $data) ? $data['parameters'] : array();
        $content = $data['content'] ?? null;
        $bbCode = $data['bbCode'] ?? null;

        /** @psalm-suppress DocblockTypeContradiction */
        // @mago-expect analysis:redundant-type-comparison, analysis:impossible-condition
        if(!is_array($parameters)) {
            throw new \InvalidArgumentException('Parameters must be an array!');
        }
        /** @psalm-suppress DocblockTypeContradiction */
        // @mago-expect analysis:redundant-type-comparison, analysis:impossible-condition
        if(!is_string($name)) {
            throw new \InvalidArgumentException('Shortcode name must be a non-empty string!');
        }
        /** @psalm-suppress DocblockTypeContradiction */
        // @mago-expect analysis:impossible-type-comparison(3), analysis:redundant-logical-operation, analysis:impossible-condition
        if(is_array($content) || is_array($bbCode)) {
            throw new \InvalidArgumentException('Content and BBCode must be either string or empty (null)!');
        }

        /** @psalm-suppress RedundantCastGivenDocblockType */
        // @mago-expect analysis:redundant-cast(2)
        return new Shortcode($name, $parameters, null === $content ? null : (string)$content, null === $bbCode ? null : (string)$bbCode);
    }
}
