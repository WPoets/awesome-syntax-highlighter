<?php

namespace AwxHighlighter\Lib\Phiki\Grammar;

use AwxHighlighter\Lib\Phiki\Contracts\GrammarRepositoryInterface;
use AwxHighlighter\Lib\Phiki\Contracts\PatternInterface;
use AwxHighlighter\Lib\Phiki\Support\Regex;
use AwxHighlighter\Lib\Phiki\Support\Str;

class MatchPattern implements PatternInterface
{
    /**
     * @param  Capture[]  $captures
     */
    public function __construct(
        public int $id,
        public Regex $match,
        public ?string $name,
        public array $captures = [],
        public bool $injection = false,
    ) {}

    public function getScopeName(array $captures): ?string
    {
        if ($this->name === null) {
            return null;
        }

        return Str::replaceScopeNameCapture($this->name, $captures);
    }

    /**
     * Compile the pattern into a list of matchable patterns.
     *
     * @return array<array{ 0: PatternInterface, 1: string }>
     */
    public function compile(ParsedGrammar $grammar, GrammarRepositoryInterface $grammars, bool $allowA, bool $allowG): array
    {
        return [
            [$this, $this->match->get($allowA, $allowG)],
        ];
    }

    public function getId(): int
    {
        return $this->id;
    }
}
