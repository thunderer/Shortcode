<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Shortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
abstract class AbstractShortcode
{
    /** @var string */
    protected $name;
    /** @psalm-var array<string,string|null> */
    protected $parameters = array();
    /** @var string|null */
    protected $content;
    /** @var string|null */
    protected $bbCode;

    public function hasContent(): bool
    {
        return $this->content !== null;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** @psalm-return array<string,string|null> */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    public function hasParameter(string $name): bool
    {
        return array_key_exists($name, $this->parameters);
    }

    public function hasParameters(): bool
    {
        return (bool)$this->parameters;
    }

    /**
     * @param string|null $default
     *
     * @psalm-return string|null
     */
    public function getParameter(string $name, $default = null)
    {
        return $this->hasParameter($name) ? $this->parameters[$name] : $default;
    }

    public function getParameterAt(int $index): ?string
    {
        $keys = array_keys($this->parameters);

        /** @psalm-suppress RedundantCastGivenDocblockType */
        // @mago-expect analysis:redundant-cast
        return array_key_exists($index, $keys) ? (string)$keys[$index] : null;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function getBbCode(): ?string
    {
        return $this->bbCode;
    }
}
