<?php

namespace AwxHighlighter\Lib\Phiki\Contracts;

use AwxHighlighter\Lib\Phiki\Theme\ParsedTheme;

interface RequiresThemesInterface
{
    /**
     * Set the parsed themes for the transformer.
     *
     * @param  array<string, ParsedTheme>  $themes
     */
    public function withThemes(array $themes): void;
}
