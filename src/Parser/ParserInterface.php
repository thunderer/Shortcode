<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Parser;

use Thunder\Shortcode\Shortcode\ParsedShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
interface ParserInterface
{
    /**
     * Parse single shortcode match into object
     *
     * @return ParsedShortcodeInterface[]
     */
    public function parse(string $text): array;
}
