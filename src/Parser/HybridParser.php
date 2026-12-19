<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Parser;

// @mago-expect analysis:unused-statement
class_exists(StackParser::class);

/** @psalm-suppress TypeDoesNotContainType */
// @mago-expect analysis:impossible-condition
if(false) {
    /**
     * @deprecated Use StackParser instead, this alias will be removed in 2.0.
     */
    final class HybridParser implements ParserInterface
    {
        public function __construct(?\Thunder\Shortcode\Syntax\SyntaxInterface $syntax = null)
        {
        }

        /** @return \Thunder\Shortcode\Shortcode\ParsedShortcode[] */
        public function parse(string $text): array
        {
            return array();
        }
    }
}
