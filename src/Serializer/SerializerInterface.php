<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Serializer;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
interface SerializerInterface
{
    /**
     * Serializes Shortcode class instance into given format
     *
     * @param ShortcodeInterface $shortcode Instance to serialize
     */
    public function serialize(ShortcodeInterface $shortcode): string;

    /**
     * Loads back Shortcode instance from serialized format
     *
     * @return ShortcodeInterface
     */
    public function unserialize(string $text): ShortcodeInterface;
}
