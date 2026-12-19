<?php
namespace Thunder\Shortcode\Shortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
interface ParsedShortcodeInterface extends ShortcodeInterface
{
    /**
     * Returns exact shortcode text
     */
    public function getText(): string;

    /**
     * Returns string position in the parent text
     */
    public function getOffset(): int;
}
