<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Syntax;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
interface SyntaxInterface
{
    /** @return non-empty-string */
    public function getOpeningTag(): string;

    /** @return non-empty-string */
    public function getClosingTag(): string;

    /** @return non-empty-string */
    public function getClosingTagMarker(): string;

    /** @return non-empty-string */
    public function getParameterValueSeparator(): string;

    /** @return non-empty-string */
    public function getParameterValueDelimiter(): string;
}
