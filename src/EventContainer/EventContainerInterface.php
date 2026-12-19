<?php
declare(strict_types=1);
namespace Thunder\Shortcode\EventContainer;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
interface EventContainerInterface
{
    /** @return callable[] */
    public function getListeners(string $event): array;
}
