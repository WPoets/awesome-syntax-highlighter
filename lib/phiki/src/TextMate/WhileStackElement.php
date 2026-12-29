<?php

namespace AwxHighlighter\Lib\Phiki\TextMate;

use AwxHighlighter\Lib\Phiki\Grammar\WhilePattern;

class WhileStackElement
{
    public function __construct(
        public StateStack $stack,
        public WhilePattern $rule,
    ) {}
}
