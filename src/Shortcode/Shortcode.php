<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Shortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class Shortcode extends AbstractShortcode implements ShortcodeInterface
{
    /**
     * @param array $parameters
     * @psalm-param array<string,string|null> $parameters
     */
    public function __construct(string $name, array $parameters, ?string $content, ?string $bbCode = null)
    {
        if('' === $name) {
            throw new \InvalidArgumentException('Shortcode name must be a non-empty string!');
        }

        foreach($parameters as $value) {
            /** @psalm-suppress DocblockTypeContradiction, RedundantConditionGivenDocblockType */
            // @mago-expect analysis:redundant-comparison, analysis:redundant-logical-operation, analysis:impossible-condition
            if(false === is_string($value) && null !== $value) {
                throw new \InvalidArgumentException('Parameter values must be either string or empty (null)!');
            }
        }

        $this->name = $name;
        $this->parameters = $parameters;
        $this->content = $content;
        $this->bbCode = $bbCode;
    }

    /** @return self */
    public function withContent(?string $content): ShortcodeInterface
    {
        return new self($this->name, $this->parameters, $content, $this->bbCode);
    }
}
