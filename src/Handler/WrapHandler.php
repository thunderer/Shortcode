<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Handler;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class WrapHandler
{
    /** @var string */
    private $before;
    /** @var string */
    private $after;

    public function __construct(string $before, string $after)
    {
        $this->before = $before;
        $this->after = $after;
    }

    public static function createBold(): self
    {
        return new self('<b>', '</b>');
    }

    /**
     * [b]content[b]
     * [strong]content[/strong]
     */
    public function __invoke(ShortcodeInterface $shortcode): string
    {
        return $this->before.(string)$shortcode->getContent().$this->after;
    }
}
