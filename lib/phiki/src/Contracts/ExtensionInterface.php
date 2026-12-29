<?php

namespace AwxHighlighter\Lib\Phiki\Contracts;

use AwxHighlighter\Lib\Phiki\Environment;

interface ExtensionInterface
{
    public function register(Environment $environment): void;
}
