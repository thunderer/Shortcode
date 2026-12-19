<?php
declare(strict_types=1);
namespace Thunder\Shortcode\Parser;

use Thunder\Shortcode\Shortcode\ParsedShortcode;
use Thunder\Shortcode\Shortcode\Shortcode;
use Thunder\Shortcode\Syntax\CommonSyntax;
use Thunder\Shortcode\Syntax\SyntaxInterface;
use Thunder\Shortcode\Utility\RegexBuilderUtility;

/**
 * @author Tomasz Kowalczyk <tomasz@kowalczyk.cc>
 * @psalm-suppress PossiblyUndefinedArrayOffset
 * @psalm-suppress PossiblyUndefinedVariable
 */
// @mago-expect lint:kan-defect
final class RegularParser implements ParserInterface
{
    /** @var non-empty-string */
    private $lexerRegex;
    /** @var non-empty-string */
    private $nameRegex;
    /** @psalm-var list<array{0:int,1:string,2:int}> */
    private $tokens = [];
    /** @var int */
    private $tokensCount = 0;
    /** @var int */
    private $position = 0;
    /** @var int[] */
    private $backtracks = [];
    /** @var int */
    private $lastBacktrack = 0;
    /** @var array<int,int> */
    private static $tokenTypes = [
        2 => self::TOKEN_STRING,
        3 => self::TOKEN_WS,
        4 => self::TOKEN_MARKER,
        5 => self::TOKEN_DELIMITER,
        6 => self::TOKEN_SEPARATOR,
        7 => self::TOKEN_OPEN,
        8 => self::TOKEN_CLOSE,
    ];

    private const TOKEN_OPEN = 1;
    private const TOKEN_CLOSE = 2;
    private const TOKEN_MARKER = 3;
    private const TOKEN_SEPARATOR = 4;
    private const TOKEN_DELIMITER = 5;
    private const TOKEN_STRING = 6;
    private const TOKEN_WS = 7;

    public function __construct(?SyntaxInterface $syntax = null)
    {
        $this->lexerRegex = $this->prepareLexer($syntax ?? new CommonSyntax());
        $this->nameRegex = '~^'.RegexBuilderUtility::buildNameRegex().'$~us';
    }

    /** @return ParsedShortcode[] */
    public function parse(string $text): array
    {
        $this->tokens = $this->tokenize($text);
        // @mago-expect lint:no-ini-set
        $nestingLevel = ini_set('xdebug.max_nesting_level', '-1');
        $this->backtracks = [];
        $this->lastBacktrack = 0;
        $this->position = 0;
        $this->tokensCount = \count($this->tokens);

        $shortcodes = [];
        try {
            while($this->position < $this->tokensCount) {
                while($this->position < $this->tokensCount && false === $this->lookahead(self::TOKEN_OPEN)) {
                    $this->position++;
                }
                $names = [];
                $this->beginBacktrack();
                $matches = $this->shortcode($names);
                if(false === $matches) {
                    $this->backtrack();
                    $this->match(null, true);
                    continue;
                }
                if(\is_array($matches)) {
                    foreach($matches as $shortcode) {
                        $shortcodes[] = $shortcode;
                    }
                }
            }
        } finally {
            if(false !== $nestingLevel) {
                // @mago-expect lint:no-ini-set
                ini_set('xdebug.max_nesting_level', $nestingLevel);
            }
        }

        return $shortcodes;
    }

    /** @psalm-param array<string,string|null> $parameters */
    // @mago-expect lint:excessive-parameter-list
    private function getObject(string $name, array $parameters, ?string $bbCode, int $offset, ?string $content, string $text): ParsedShortcode
    {
        return new ParsedShortcode(new Shortcode($name, $parameters, $content, $bbCode), $text, $offset);
    }

    /* --- RULES ----------------------------------------------------------- */

    // @mago-expect lint:tagged-fixme
    /**
     * @param string[] $names
     * @psalm-param list<string> $names
     * FIXME: investigate the reason Psalm complains about references
     * @psalm-suppress ReferenceConstraintViolation
     *
     * @return ParsedShortcode[]|string|false
     */
    private function shortcode(array &$names)
    {
        if(!$this->match(self::TOKEN_OPEN, false)) { return false; }
        $offset = $this->tokens[$this->position - 1][2];
        $this->match(self::TOKEN_WS, false);
        if('' === $name = $this->match(self::TOKEN_STRING, false)) { return false; }
        if($this->lookahead(self::TOKEN_STRING)) { return false; }
        // @mago-expect analysis:reference-to-undefined-variable
        if(1 !== preg_match($this->nameRegex, $name, $matches)) { return false; }
        $this->match(self::TOKEN_WS, false);
        // bbCode
        $bbCode = $this->match(self::TOKEN_SEPARATOR, true) ? $this->value() : null;
        if(false === $bbCode) { return false; }
        // parameters
        if(false === ($parameters = $this->parameters())) { return false; }

        // self-closing
        if($this->match(self::TOKEN_MARKER, true)) {
            if(!$this->match(self::TOKEN_CLOSE, false)) { return false; }

            return [$this->getObject($name, $parameters, $bbCode, $offset, null, $this->getBacktrack())];
        }

        // just-closed or with-content
        if(!$this->match(self::TOKEN_CLOSE, false)) { return false; }
        $this->beginBacktrack();
        $names[] = $name;

        // begin inlined content()
        $content = '';
        $shortcodes = [];
        $closingName = null;

        while($this->position < $this->tokensCount) {
            while($this->position < $this->tokensCount && false === $this->lookahead(self::TOKEN_OPEN)) {
                $content .= $this->match(null, true);
            }

            $this->beginBacktrack();
            // @mago-expect analysis:possibly-invalid-argument
            /** @psalm-suppress ArgumentTypeCoercion */
            $contentMatchedShortcodes = $this->shortcode($names);
            if(\is_string($contentMatchedShortcodes)) {
                $closingName = $contentMatchedShortcodes;
                break;
            }
            if(\is_array($contentMatchedShortcodes)) {
                foreach($contentMatchedShortcodes as $matchedShortcode) {
                    $shortcodes[] = $matchedShortcode;
                }
                continue;
            }
            $this->backtrack();

            $this->beginBacktrack();
            // @mago-expect analysis:conflicting-reference-constraint
            // @mago-expect analysis:reference-constraint-violation
            if(false !== ($closingName = $this->close($names))) {
                $this->backtrack();
                $shortcodes = [];
                break;
            }
            $closingName = null;
            $this->backtrack();

            $content .= $this->match(null, false);
        }
        $content = $this->position < $this->tokensCount ? $content : false;
        // end inlined content()

        if(null !== $closingName && $closingName !== $name) {
            // @mago-expect analysis:reference-constraint-violation
            array_pop($names);
            array_pop($this->backtracks);
            array_pop($this->backtracks);

            return $closingName;
        }
        if(false === $content || $closingName !== $name) {
            $this->backtrack(false);
            $text = $this->backtrack(false);
            // @mago-expect analysis:reference-constraint-violation
            array_pop($names);

            return array_merge([$this->getObject($name, $parameters, $bbCode, $offset, null, $text)], $shortcodes);
        }
        $content = $this->getBacktrack();
        /** @psalm-suppress RiskyTruthyFalsyComparison */
        // @mago-expect analysis:reference-constraint-violation
        if(!$this->close($names)) { return false; }
        array_pop($names);

        return [$this->getObject($name, $parameters, $bbCode, $offset, $content, $this->getBacktrack())];
    }

    /**
     * @param string[] $names
     *
     * @return string|false
     */
    private function close(array &$names)
    {
        if(!$this->match(self::TOKEN_OPEN, true)) { return false; }
        if(!$this->match(self::TOKEN_MARKER, true)) { return false; }
        if(!$closingName = $this->match(self::TOKEN_STRING, true)) { return false; }
        if(!$this->match(self::TOKEN_CLOSE, false)) { return false; }

        return \in_array($closingName, $names, true) ? $closingName : false;
    }

    /** @psalm-return array<string,string|null>|false */
    private function parameters()
    {
        $parameters = [];

        while(true) {
            $this->match(self::TOKEN_WS, false);
            if($this->lookahead(self::TOKEN_MARKER) || $this->lookahead(self::TOKEN_CLOSE)) { break; }
            if(!$name = $this->match(self::TOKEN_STRING, true)) { return false; }
            if(!$this->match(self::TOKEN_SEPARATOR, true)) { $parameters[$name] = null; continue; }
            if(false === ($value = $this->value())) { return false; }
            $this->match(self::TOKEN_WS, false);

            $parameters[$name] = $value;
        }

        return $parameters;
    }

    /** @return false|string */
    private function value()
    {
        $value = '';

        if($this->match(self::TOKEN_DELIMITER, false)) {
            while($this->position < $this->tokensCount && false === $this->lookahead(self::TOKEN_DELIMITER)) {
                $value .= $this->match(null, false);
            }

            return $this->match(self::TOKEN_DELIMITER, false) ? $value : false;
        }

        if('' !== $tmp = $this->match(self::TOKEN_STRING, false)) {
            $value .= $tmp;
            while('' !== $tmp = $this->match(self::TOKEN_STRING, false)) {
                $value .= $tmp;
            }

            return $value;
        }

        return false;
    }

    /* --- PARSER ---------------------------------------------------------- */

    private function beginBacktrack(): void
    {
        $this->backtracks[] = $this->position;
        $this->lastBacktrack = $this->position;
    }

    private function getBacktrack(): string
    {
        $position = array_pop($this->backtracks);
        $backtrack = '';
        /** @psalm-suppress PossiblyNullOperand */
        // @mago-expect analysis:possibly-null-operand
        for($i = $position; $i < $this->position; $i++) {
            /** @psalm-suppress PossiblyNullArrayOffset */
            // @mago-expect analysis:possibly-null-array-index
            $backtrack .= $this->tokens[$i][1];
        }

        return $backtrack;
    }

    private function backtrack(bool $modifyPosition = true): string
    {
        $position = array_pop($this->backtracks);
        if($modifyPosition) {
            /** @psalm-suppress PossiblyNullPropertyAssignmentValue */
            // @mago-expect analysis:invalid-property-assignment-value
            $this->position = $position;
        }

        $backtrack = '';
        /** @psalm-suppress PossiblyNullOperand */
        // @mago-expect analysis:possibly-null-operand
        for($i = $position; $i < $this->lastBacktrack; $i++) {
            /** @psalm-suppress PossiblyNullArrayOffset */
            // @mago-expect analysis:possibly-null-array-index
            $backtrack .= $this->tokens[$i][1];
        }
        /** @psalm-suppress PossiblyNullPropertyAssignmentValue */
        // @mago-expect analysis:invalid-property-assignment-value
        $this->lastBacktrack = $position;

        return $backtrack;
    }

    private function lookahead(int $type): bool
    {
        return $this->position < $this->tokensCount && $this->tokens[$this->position][0] === $type;
    }

    private function match(?int $type, bool $ws): string
    {
        if($this->position >= $this->tokensCount) {
            return '';
        }

        $token = $this->tokens[$this->position];
        /** @psalm-suppress RiskyTruthyFalsyComparison */
        if(!empty($type) && $token[0] !== $type) {
            return '';
        }

        $this->position++;
        if($ws && $this->position < $this->tokensCount && $this->tokens[$this->position][0] === self::TOKEN_WS) {
            $this->position++;
        }

        return $token[1];
    }

    /* --- LEXER ----------------------------------------------------------- */

    /** @psalm-return list<array{0:int,1:string,2:int}> */
    private function tokenize(string $text): array
    {
        // @mago-expect analysis:reference-to-undefined-variable
        $count = preg_match_all($this->lexerRegex, $text, $matches, PREG_SET_ORDER);
        if(false === $count || preg_last_error() !== PREG_NO_ERROR) {
            throw new \RuntimeException(sprintf('PCRE failure `%s`.', preg_last_error()));
        }

        $tokens = [];
        $position = 0;

        foreach($matches as $match) {
            $index = count($match) - 1;
            $type = self::$tokenTypes[$index];
            $token = $match[$index];
            $tokens[] = [$type, $token, $position];
            $position += mb_strlen($token, 'utf-8');
        }

        return $tokens;
    }

    /** @return non-empty-string */
    private function prepareLexer(SyntaxInterface $syntax): string
    {
        // @mago-expect lint:tagged-fixme
        // FIXME: for some reason Psalm does not understand the `@psalm-var callable() $var` annotation
        /** @psalm-suppress MissingClosureParamType,MissingClosureReturnType */
        $group = function($text) {
            return '('.preg_quote((string)$text, '~').')';
        };
        /** @psalm-suppress MissingClosureParamType,MissingClosureReturnType */
        $quote = function($text) {
            return preg_quote((string)$text, '~');
        };

        // a character that starts an opening tag is text when another opening tag starts before it ends,
        // so in a run like `[[[a]]` for `[[` the opening tag token is the last one, right before the name
        $length = mb_strlen($syntax->getOpeningTag(), 'utf-8');
        $overlap = $length > 1 ? '|(?='.$quote($syntax->getOpeningTag()).').(?=.{0,'.($length - 2).'}'.$quote($syntax->getOpeningTag()).')' : '';

        $rules = [
            '(\\\\.|(?:(?!'.implode('|', [
                $quote($syntax->getOpeningTag()),
                $quote($syntax->getClosingTag()),
                $quote($syntax->getClosingTagMarker()),
                $quote($syntax->getParameterValueSeparator()),
                $quote($syntax->getParameterValueDelimiter()),
                '\\\\',
                '\s+',
            ]).').'.$overlap.')++)',
            '(\s+)',
            $group($syntax->getClosingTagMarker()),
            $group($syntax->getParameterValueDelimiter()),
            $group($syntax->getParameterValueSeparator()),
            $group($syntax->getOpeningTag()),
            $group($syntax->getClosingTag()),
        ];

        return '~('.implode('|', $rules).')~us';
    }
}
