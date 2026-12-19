<?php
declare(strict_types=1);
namespace Thunder\Shortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class Events
{
    public const FILTER_SHORTCODES = 'event.filter-shortcodes';
    public const REPLACE_SHORTCODES = 'event.replace-shortcodes';

    /** @return string[] */
    public static function getEvents(): array
    {
        return [static::FILTER_SHORTCODES, static::REPLACE_SHORTCODES];
    }
}
