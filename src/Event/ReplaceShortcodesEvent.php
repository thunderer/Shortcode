<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Event;

use Thunder\Shortcode\Shortcode\ReplacedShortcode;
use Thunder\Shortcode\Shortcode\ShortcodeInterface;

/**
 * This event is called just before returning processed text result at each
 * processing level to alter the way shortcodes are replaced with their handlers
 * results in the source text.
 *
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 */
final class ReplaceShortcodesEvent
{
    /** @var ShortcodeInterface|null */
    private $shortcode;
    /** @var string */
    private $text;
    /** @var ReplacedShortcode[] */
    private $replacements = array();
    /** @var string|null */
    private $result;

    /** @param ReplacedShortcode[] $replacements */
    public function __construct(string $text, array $replacements, ?ShortcodeInterface $shortcode = null)
    {
        $this->shortcode = $shortcode;
        $this->text = $text;

        $this->setReplacements($replacements);
    }

    /** @param ReplacedShortcode[] $replacements */
    private function setReplacements(array $replacements): void
    {
        foreach($replacements as $replacement) {
            $this->addReplacement($replacement);
        }
    }

    private function addReplacement(ReplacedShortcode $replacement): void
    {
        $this->replacements[] = $replacement;
    }

    public function getText(): string
    {
        return $this->text;
    }

    /** @return ReplacedShortcode[] */
    public function getReplacements(): array
    {
        return $this->replacements;
    }

    public function getShortcode(): ?ShortcodeInterface
    {
        return $this->shortcode;
    }

    public function setResult(string $result): void
    {
        $this->result = $result;
    }

    public function getResult(): ?string
    {
        return $this->result;
    }

    public function hasResult(): bool
    {
        return null !== $this->result;
    }
}
