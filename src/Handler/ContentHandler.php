<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Handler;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class ContentHandler
{
    /**
     * [content]text to display[/content]
     */
    public function __invoke(ShortcodeInterface $shortcode): ?string
    {
        return $shortcode->getContent();
    }
}
