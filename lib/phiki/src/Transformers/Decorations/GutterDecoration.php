<?php

namespace AwxHighlighter\Lib\Phiki\Transformers\Decorations;

use AwxHighlighter\Lib\Phiki\Phast\ClassList;

class GutterDecoration
{
    public function __construct(
        public ClassList $classes,
    ) {}

    public static function make(): self
    {
        return new self(new ClassList);
    }

    public function class(string ...$classes): self
    {
        $this->classes->add(...$classes);

        return $this;
    }
}
