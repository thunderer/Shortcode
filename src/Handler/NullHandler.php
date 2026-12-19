<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Handler;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class NullHandler
{
    /**
     * Special shortcode to discard any input and return empty text
     *
     * @return null
     */
    public function __invoke(ShortcodeInterface $shortcode): ?string
    {
        return null;
    }
}
