<?php

namespace AwxHighlighter\Lib\Phiki\Grammar\Injections;

use AwxHighlighter\Lib\Phiki\Contracts\GrammarRepositoryInterface;
use AwxHighlighter\Lib\Phiki\Contracts\InjectionMatcherInterface;
use AwxHighlighter\Lib\Phiki\Contracts\PatternInterface;
use AwxHighlighter\Lib\Phiki\Grammar\ParsedGrammar;

class Injection implements InjectionMatcherInterface, PatternInterface
{
    public function __construct(
        public int $id,
        public Selector $selector,
        public PatternInterface $pattern,
    ) {}

    public function getSelector(): Selector
    {
        return $this->selector;
    }

    public function getPrefix(array $scopes): ?Prefix
    {
        return $this->selector->getPrefix($scopes);
    }

    public function matches(array $scopes): bool
    {
        return $this->selector->matches($scopes);
    }

    public function getScopeName(array $captures): ?string
    {
        return $this->pattern->getScopeName($captures);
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
