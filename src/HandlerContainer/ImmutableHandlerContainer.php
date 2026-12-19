<?php
declare(strict_types=1);
namespace Thunder\Shortcode\HandlerContainer;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class ImmutableHandlerContainer implements HandlerContainerInterface
{
    /** @var HandlerContainer */
    private $handlers;

    public function __construct(HandlerContainer $handlers)
    {
        $this->handlers = clone $handlers;
    }

    /** @psalm-return (callable(ShortcodeInterface):string)|null */
    public function get(string $name): ?callable
    {
        return $this->handlers->get($name);
    }
}
