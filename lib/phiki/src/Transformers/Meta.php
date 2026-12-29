<?php

namespace AwxHighlighter\Lib\Phiki\Transformers;

readonly class Meta
{
    public function __construct(
        public ?string $markdownInfo = null,
    ) {}
}
