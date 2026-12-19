<?php
namespace Thunder\Shortcode\Handler;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class UrlHandler
{
    /**
     * [url="http://example.org"]Click![/url]
     * [url="http://example.org" /]
     * [url]http://example.org[/url]
     */
    public function __invoke(ShortcodeInterface $shortcode): string
    {
        $url = null !== $shortcode->getBbCode() ? $shortcode->getBbCode() : $shortcode->getContent();

        return '<a href="'.(string)$url.'">'.(string)$shortcode->getContent().'</a>';
    }
}
