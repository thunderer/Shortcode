<?php
namespace Thunder\Shortcode\Handler;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class PlaceholderHandler
{
    /** @var string */
    private $delimiter;

    public function __construct(string $delimiter = '%')
    {
        $this->delimiter = $delimiter;
    }

    /**
     * [placeholder value=18]You age is %value%[/placeholder]
     */
    public function __invoke(ShortcodeInterface $shortcode): string
    {
        $args = $shortcode->getParameters();
        $delimiter = $this->delimiter;
        $keys = array_map(function($key) use($delimiter) { return $delimiter.$key.$delimiter; }, array_keys($args));
        /** @var string[] $values */
        $values = array_values($args);

        return str_replace($keys, $values, (string)$shortcode->getContent());
    }
}
