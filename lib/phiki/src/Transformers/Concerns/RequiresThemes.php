<?php

namespace AwxHighlighter\Lib\Phiki\Transformers\Concerns;

trait RequiresThemes
{
    /**
     * @var array<string, \AwxHighlighter\Lib\Phiki\Theme\ParsedTheme>
     */
    protected array $themes;

    /**
     * @param  array<string, \AwxHighlighter\Lib\Phiki\Theme\ParsedTheme>  $themes
     */
    public function withThemes(array $themes): void
    {
        $this->themes = $themes;
    }
}
