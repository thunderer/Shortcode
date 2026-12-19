<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Shortcode;

use Thunder\Shortcode\Processor\ProcessorContext;
use Thunder\Shortcode\Processor\ProcessorInterface;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
// @mago-expect lint:too-many-properties
final class ProcessedShortcode extends AbstractShortcode implements ParsedShortcodeInterface
{
    /** @var ProcessedShortcode|null */
    private $parent;
    /** @var int */
    private $position;
    /** @var int */
    private $namePosition;
    /** @var string */
    private $text;
    /** @var string */
    private $textContent;
    /** @var int */
    private $offset;
    /** @var int */
    private $baseOffset;
    /** @var string */
    private $shortcodeText;
    /** @var int */
    private $iterationNumber;
    /** @var int */
    private $recursionLevel;
    /** @var ProcessorInterface */
    private $processor;

    private function __construct(ProcessorContext $context)
    {
        // basic properties
        $this->name = $context->shortcode->getName();
        $this->parameters = $context->shortcode->getParameters();
        $this->content = $context->shortcode->getContent();
        $this->bbCode = $context->shortcode->getBbCode();
        $this->textContent = $context->textContent;

        // runtime context
        $this->parent = $context->parent;
        $this->position = $context->position;
        $this->namePosition = $context->namePosition[$this->name];
        $this->text = $context->text;
        $this->shortcodeText = $context->shortcodeText;

        // processor state
        $this->iterationNumber = $context->iterationNumber;
        $this->recursionLevel = $context->recursionLevel;
        $this->processor = $context->processor;

        // text context
        $this->offset = $context->offset;
        $this->baseOffset = $context->baseOffset;
    }

    /** @internal */
    public static function createFromContext(ProcessorContext $context): self
    {
        return new self($context);
    }

    /** @return self */
    public function withContent(?string $content): ShortcodeInterface
    {
        $self = clone $this;
        $self->content = $content;

        return $self;
    }

    public function hasAncestor(string $name): bool
    {
        $self = $this;

        // @mago-expect lint:no-assign-in-condition
        while($self = $self->getParent()) {
            if($self->getName() === $name) {
                return true;
            }
        }

        return false;
    }

    public function getParent(): ?ProcessedShortcode
    {
        return $this->parent;
    }

    public function getTextContent(): string
    {
        return $this->textContent;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getNamePosition(): int
    {
        return $this->namePosition;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function getShortcodeText(): string
    {
        return $this->shortcodeText;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    public function getBaseOffset(): int
    {
        return $this->baseOffset;
    }

    public function getIterationNumber(): int
    {
        return $this->iterationNumber;
    }

    public function getRecursionLevel(): int
    {
        return $this->recursionLevel;
    }

    public function getProcessor(): ProcessorInterface
    {
        return $this->processor;
    }
}
