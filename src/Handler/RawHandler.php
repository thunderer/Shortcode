<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Handler;

use Thunder\Shortcode\Shortcode\ProcessedShortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class RawHandler
{
    public function __construct()
    {
    }

    /**
     * [raw]any content [with] or [without /] shortcodes[/raw]
     */
    public function __invoke(ProcessedShortcode $shortcode): string
    {
        return $shortcode->getTextContent();
    }
}
