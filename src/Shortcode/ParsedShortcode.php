<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Shortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class ParsedShortcode extends AbstractShortcode implements ParsedShortcodeInterface
{
    /** @var string */
    private $text;
    /** @var int */
    private $offset;

    public function __construct(ShortcodeInterface $shortcode, string $text, int $offset)
    {
        $this->name = $shortcode->getName();
        $this->parameters = $shortcode->getParameters();
        $this->content = $shortcode->getContent();
        $this->bbCode = $shortcode->getBbCode();
        $this->text = $text;
        $this->offset = $offset;
    }

    /** @return self */
    public function withContent(?string $content): ShortcodeInterface
    {
        $self = clone $this;
        $self->content = $content;

        return $self;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }
}
