<?php

namespace AwxHighlighter\Lib\Phiki\Grammar;

use AwxHighlighter\Lib\Phiki\Grammar\Injections\Injection;
use AwxHighlighter\Lib\Phiki\Grammar\Injections\Prefix;

class MatchedInjection
{
    public function __construct(
        public Injection $injection,
        public MatchedPattern $matchedPattern,
        public ?Prefix $prefix,
    ) {}

    /**
     * Get the start position of the matched pattern.
     */
    public function offset(): int
    {
        return $this->matchedPattern->offset();
    }
}
