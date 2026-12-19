<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Syntax;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class CommonSyntax implements SyntaxInterface
{
    /** @return non-empty-string */
    public function getOpeningTag(): string
    {
        return '[';
    }

    /** @return non-empty-string */
    public function getClosingTag(): string
    {
        return ']';
    }

    /** @return non-empty-string */
    public function getClosingTagMarker(): string
    {
        return '/';
    }

    /** @return non-empty-string */
    public function getParameterValueSeparator(): string
    {
        return '=';
    }

    /** @return non-empty-string */
    public function getParameterValueDelimiter(): string
    {
        return '"';
    }
}
