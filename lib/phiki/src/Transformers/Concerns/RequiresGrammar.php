<?php

namespace AwxHighlighter\Lib\Phiki\Transformers\Concerns;

use AwxHighlighter\Lib\Phiki\Grammar\ParsedGrammar;

trait RequiresGrammar
{
    protected ParsedGrammar $grammar;

    public function withGrammar(ParsedGrammar $grammar): void
    {
        $this->grammar = $grammar;
    }
}
