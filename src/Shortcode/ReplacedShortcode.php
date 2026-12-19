<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Shortcode;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class ReplacedShortcode extends AbstractShortcode
{
    /** @var string */
    private $replacement;
    /** @var string */
    private $text;
    /** @var int */
    private $offset;

    /** @param string $replacement */
    public function __construct(ParsedShortcodeInterface $shortcode, $replacement)
    {
        $this->name = $shortcode->getName();
        $this->parameters = $shortcode->getParameters();
        $this->content = $shortcode->getContent();
        $this->bbCode = $shortcode->getBbCode();
        $this->text = $shortcode->getText();
        $this->offset = $shortcode->getOffset();

        $this->replacement = $replacement;
    }

    /** @return string */
    public function getReplacement()
    {
        return $this->replacement;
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
