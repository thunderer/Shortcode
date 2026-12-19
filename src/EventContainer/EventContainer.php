<?php
namespace Thunder\Shortcode\EventContainer;

use Thunder\Shortcode\Events;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class EventContainer implements EventContainerInterface
{
    /** @psalm-var array<string,list<callable>> */
    private $listeners = array();

    public function __construct()
    {
    }

    public function addListener(string $event, callable $handler): void
    {
        if(!\in_array($event, Events::getEvents(), true)) {
            throw new \InvalidArgumentException(sprintf('Unsupported event %s!', $event));
        }

        if(!array_key_exists($event, $this->listeners)) {
            $this->listeners[$event] = array();
        }

        $this->listeners[$event][] = $handler;
    }

    /** @psalm-return list<callable> */
    public function getListeners(string $event): array
    {
        return $this->hasEvent($event) ? $this->listeners[$event] : array();
    }

    private function hasEvent(string $name): bool
    {
        return array_key_exists($name, $this->listeners);
    }
}
