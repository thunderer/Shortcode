<?php
declare(strict_types=1);
namespace Thunder\Shortcode\HandlerContainer;

use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class HandlerContainer implements HandlerContainerInterface
{
    /** @psalm-var array<string,callable(ShortcodeInterface):string> */
    private $handlers = array();
    /** @psalm-var (callable(ShortcodeInterface):string)|null */
    private $default = null;

    /**
     * @psalm-param callable(ShortcodeInterface):string $handler
     *
     * @return $this
     */
    public function add(string $name, callable $handler): self
    {
        if (empty($name) || $this->has($name)) {
            $msg = 'Invalid name or duplicate shortcode handler for %s!';
            throw new \RuntimeException(sprintf($msg, $name));
        }

        $this->handlers[$name] = $handler;

        return $this;
    }

    /** @return $this */
    public function addAlias(string $alias, string $name): self
    {
        if (false === $this->has($name)) {
            $msg = 'Failed to add an alias %s to non existent handler %s!';
            throw new \RuntimeException(sprintf($msg, $alias, $name));
        }

        /** @psalm-suppress PossiblyNullArgument */
        // @mago-expect analysis:possibly-null-argument
        return $this->add($alias, $this->get($name));
    }

    public function remove(string $name): void
    {
        if (false === $this->has($name)) {
            $msg = 'Failed to remove non existent handler %s!';
            throw new \RuntimeException(sprintf($msg, $name));
        }

        unset($this->handlers[$name]);
    }

    /**
     * @psalm-param callable(ShortcodeInterface):string $handler
     *
     * @return $this
     */
    public function setDefault(callable $handler): self
    {
        $this->default = $handler;

        return $this;
    }

    /** @return string[] */
    public function getNames(): array
    {
        return array_keys($this->handlers);
    }

    /** @psalm-return (callable(ShortcodeInterface):string)|null */
    public function get(string $name): ?callable
    {
        return $this->handlers[$name] ?? $this->default;
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->handlers);
    }
}
