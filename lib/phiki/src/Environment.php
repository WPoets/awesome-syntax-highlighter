<?php

namespace AwxHighlighter\Lib\Phiki;

use AwxHighlighter\Lib\Phiki\Contracts\ExtensionInterface;
use AwxHighlighter\Lib\Phiki\Grammar\GrammarRepository;
use AwxHighlighter\Lib\Phiki\Grammar\ParsedGrammar;
use AwxHighlighter\Lib\Phiki\Theme\ParsedTheme;
use AwxHighlighter\Lib\Phiki\Theme\ThemeRepository;
use AwxHighlighter\Lib\Psr\CacheInterface;

class Environment
{
    public readonly GrammarRepository $grammars;

    public readonly ThemeRepository $themes;

    public ?CacheInterface $cache = null;

    public function __construct()
    {
        $this->grammars = new GrammarRepository;
        $this->themes = new ThemeRepository;
    }

    public function extend(ExtensionInterface $extension): static
    {
        $extension->register($this);

        return $this;
    }

    public function grammar(string $slug, string|ParsedGrammar $grammar): static
    {
        $this->grammars->register($slug, $grammar);

        return $this;
    }

    public function theme(string $slug, string|ParsedTheme $theme): static
    {
        $this->themes->register($slug, $theme);

        return $this;
    }

    public function cache(CacheInterface $cache): static
    {
        $this->cache = $cache;

        return $this;
    }
}
