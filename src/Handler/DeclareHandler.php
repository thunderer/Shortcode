<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Handler;

use Thunder\Shortcode\HandlerContainer\HandlerContainer;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class DeclareHandler
{
    /** @var HandlerContainer */
    private $handlers;
    /** @var string */
    private $delimiter;

    public function __construct(HandlerContainer $container, string $delimiter = '%')
    {
        $this->handlers = $container;
        $this->delimiter = $delimiter;
    }

    /**
     * [declare name]Your name is %value%[/declare]
     * [name value="Thomas" /]
     */
    public function __invoke(ShortcodeInterface $shortcode): void
    {
        $args = $shortcode->getParameters();
        if(empty($args)) {
            return;
        }
        $keys = array_keys($args);
        /** @psalm-suppress RedundantCast */
        // @mago-expect analysis:redundant-cast
        $name = (string)array_shift($keys);
        $content = (string)$shortcode->getContent();

        $this->handlers->add($name, function(ShortcodeInterface $shortcode) use($content): string {
            $args = $shortcode->getParameters();
            $keys = array_map(function(string $key): string { return $this->delimiter.$key.$this->delimiter; }, array_keys($args));
            /** @var string[] $values */
            $values = array_values($args);

            return str_replace($keys, $values, $content);
        });
    }
}
