<?php

namespace AwxHighlighter\Lib\Phiki\Contracts;

use AwxHighlighter\Lib\Phiki\Grammar\ParsedGrammar;

interface RequiresGrammarInterface
{
    /**
     * Set the parsed grammar for the transformer.
     */
    public function withGrammar(ParsedGrammar $grammar): void;
}
