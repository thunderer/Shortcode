<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Handler;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class NameHandler
{
    /**
     * [name /]
     * [name]content is ignored[/name]
     */
    public function __invoke(ShortcodeInterface $shortcode): string
    {
        return $shortcode->getName();
    }
}
