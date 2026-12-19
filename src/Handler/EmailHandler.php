<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Handler;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class EmailHandler
{
    /**
     * [email="example@example.org"]Contact me![/email]
     * [email="example@example.org" /]
     * [email]example@example.org[/email]
     */
    public function __invoke(ShortcodeInterface $shortcode): string
    {
        $email = $shortcode->getBbCode() ?? $shortcode->getContent();
        $content = $shortcode->getContent() ?? $email;

        return '<a href="mailto:'.(string)$email.'">'.(string)$content.'</a>';
    }
}
