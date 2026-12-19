<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Parser;

use Thunder\Shortcode\HandlerContainer\HandlerContainer;
use Thunder\Shortcode\Shortcode\ParsedShortcode;
use Thunder\Shortcode\Shortcode\Shortcode;
use Thunder\Shortcode\Utility\RegexBuilderUtility;

/**
 * IMPORTANT NOTE: USE THIS PARSER **ONLY** IF YOU WANT THE FULL COMPATIBILITY
 * WITH WORDPRESS AND REPORT BUGS **ONLY** IF ITS BEHAVIOR IS DIFFERENT.
 *
 * This is a direct port of WordPress' shortcode parser with code copied from
 * its latest release (4.3.1 at the moment) adjusted to conform to this library.
 * Main regex was copied from get_shortcode_regex(), changed to handle all
 * shortcode names and folded into single string ($shortcodeRegex property),
 * method parseParameters() is a copy of function shortcode_parse_atts(). Code
 * was only structurally refactored for better readability. Read the comment
 * at the bottom of ParserTest::provideShortcodes() to understand the
 * limitations of this parser.
 *
 * @see https://core.trac.wordpress.org/browser/tags/4.3.1/src/wp-includes/shortcodes.php#L239
 * @see https://core.trac.wordpress.org/browser/tags/4.3.1/src/wp-includes/shortcodes.php#L448
 * @psalm-suppress RiskyTruthyFalsyComparison
 * @psalm-suppress PossiblyNullArgument
 * @psalm-suppress PossiblyFalseArgument
 *
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class WordpressParser implements ParserInterface
{
    /** @var non-empty-string */
    private static $shortcodeRegex = '/\\[(\\[?)(<NAMES>)(?![\\w-])([^\\]\\/]*(?:\\/(?!\\])[^\\]\\/]*)*?)(?:(\\/)\\]|\\](?:([^\\[]*+(?:\\[(?!\\/\\2\\])[^\\[]*+)*+)\\[\\/\\2\\])?)(\\]?)/s';
    /** @var non-empty-string */
    private static $argumentsRegex = '/([\w-]+)\s*=\s*"([^"]*)"(?:\s|$)|([\w-]+)\s*=\s*\'([^\']*)\'(?:\s|$)|([\w-]+)\s*=\s*([^\s\'"]+)(?:\s|$)|"([^"]*)"(?:\s|$)|(\S+)(?:\s|$)/';

    /** @var string[] */
    private $names = [];

    public function __construct()
    {
    }

    public static function createFromHandlers(HandlerContainer $handlers): self
    {
        return self::createFromNames($handlers->getNames());
    }

    /** @param string[] $names */
    public static function createFromNames(array $names): self
    {
        foreach($names as $name) {
            /** @psalm-suppress DocblockTypeContradiction, RedundantConditionGivenDocblockType */
            // @mago-expect analysis:redundant-type-comparison, analysis:redundant-comparison, analysis:impossible-condition
            if(false === is_string($name)) {
                throw new \InvalidArgumentException('Shortcode name must be a string!');
            }
        }

        $self = new self();
        $self->names = $names;

        return $self;
    }

    /** @return ParsedShortcode[] */
    public function parse(string $text): array
    {
        $names = $this->names
            ? implode('|', array_map(function(string $name): string { return preg_quote($name, '/'); }, $this->names))
            : RegexBuilderUtility::buildNameRegex();
        /** @var non-empty-string $regex */
        $regex = str_replace('<NAMES>', $names, self::$shortcodeRegex);
        // @mago-expect analysis:reference-to-undefined-variable
        preg_match_all($regex, $text, $matches, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

        // @mago-expect analysis:docblock-type-mismatch
        /** @psalm-var array{0:list<array{0:string,1:int}>,2:list<array{0:string,1:int}>,3:list<array{0:string,1:int}>,5:list<array{0:string|null,1:int}|null>} $matches */
        $shortcodes = [];
        $count = count($matches[0]);
        $lastByteOffset = 0;
        $lastCharacterOffset = 0;
        for($i = 0; $i < $count; $i++) {
            $name = $matches[2][$i][0];
            $parameters = self::parseParameters($matches[3][$i][0]);
            $content = $matches[5][$i][0] ?? null;
            [$match, $byteOffset] = $matches[0][$i];
            if($byteOffset > $lastByteOffset) {
                $lastCharacterOffset += mb_strlen(substr($text, $lastByteOffset, $byteOffset - $lastByteOffset), 'utf-8');
                $lastByteOffset = $byteOffset;
            }
            $offset = $lastCharacterOffset;

            $shortcode = new Shortcode($name, $parameters, $content, null);
            $shortcodes[] = new ParsedShortcode($shortcode, $match, $offset);
        }

        return $shortcodes;
    }

    /** @psalm-return array<string,string|null> */
    private static function parseParameters(string $text): array
    {
        $text = (string)preg_replace('/[\x{00a0}\x{200b}]+/u', ' ', $text);

        // @mago-expect analysis:reference-to-undefined-variable
        if(!preg_match_all(self::$argumentsRegex, $text, $matches, PREG_SET_ORDER)) {
            return ltrim($text) ? [ltrim($text) => null] : [];
        }

        $parameters = [];
        foreach($matches as $match) {
            if(!empty($match[1])) {
                $parameters[strtolower($match[1])] = stripcslashes($match[2]);
            } elseif(!empty($match[3])) {
                $parameters[strtolower($match[3])] = stripcslashes($match[4]);
            } elseif(!empty($match[5])) {
                $parameters[strtolower($match[5])] = stripcslashes($match[6]);
            } elseif(isset($match[7]) && $match[7] !== '') {
                $parameters[stripcslashes($match[7])] = null;
            } elseif(isset($match[8])) {
                $parameters[stripcslashes($match[8])] = null;
            }
        }

        foreach($parameters as $key => $value) {
            // NOTE: the `?? ''` fallback is the only change from the way WordPress parses shortcodes to satisfy Psalm's PossiblyNullArgument
            $value = $value ?? '';
            if(false !== strpos($value, '<') && 1 !== preg_match('/^[^<]*+(?:<[^>]*+>[^<]*+)*+$/', $value)) {
                $parameters[$key] = '';
            }
        }

        return $parameters;
    }
}
