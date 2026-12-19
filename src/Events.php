<?php
declare(strict_types=1);
namespace Thunder\Shortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class Events
{
    const FILTER_SHORTCODES = 'event.filter-shortcodes';
    const REPLACE_SHORTCODES = 'event.replace-shortcodes';

    /** @return string[] */
    public static function getEvents(): array
    {
        return array(static::FILTER_SHORTCODES, static::REPLACE_SHORTCODES);
    }
}
