<?php

namespace AwxHighlighter\Lib\Phiki\Grammar;

use AwxHighlighter\Lib\Phiki\Contracts\GrammarRepositoryInterface;
use AwxHighlighter\Lib\Phiki\Contracts\PatternInterface;
use AwxHighlighter\Lib\Phiki\Support\Str;

class Capture implements PatternInterface
{
    public function __construct(
        public int $id,
        public string $index,
        public ?string $name,
        public CollectionPattern $pattern,
    ) {}

    public function retokenizeCapturedWithRule(): bool
    {
        return count($this->pattern->patterns) > 0;
    }

    public function getScopeName(array $captures): ?string
    {
        if ($this->name === null) {
            return null;
        }

        return Str::replaceScopeNameCapture($this->name, $captures);
    }

    public function compile(ParsedGrammar $grammar, GrammarRepositoryInterface $grammars, bool $allowA, bool $allowG): array
    {
        return $this->pattern->compile($grammar, $grammars, $allowA, $allowG);
    }

    public function getId(): int
    {
        return $this->id;
    }
}
