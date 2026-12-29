<?php
/**
 * Finds code samples in post content and replaces them with highlighted ones.
 *
 * @package AwxHighlighter
 */

namespace AwxHighlighter;

defined( 'ABSPATH' ) || exit;

final class Content {

	public static function boot(): void {
		// Priority 1: ahead of blocks (9), autop (10) and shortcodes (11).
		add_filter( 'the_content', array( self::class, 'filter' ), 1 );
		// Blocks are handled here, which also covers Awesome's own content path because it calls do_blocks().
		add_filter( 'render_block_core/code', array( self::class, 'block' ), 10, 2 );
	}

	/**
	 * Highlights the samples in classic (non-block) content.
	 */
	public static function filter( $html ) {
		$html = (string) $html;
		return self::walk(
			$html,
			static fn( array $sample ): string => Renderer::render( $sample['code'], $sample['label'], $sample['options'] )
		);
	}

	/**
	 * Calls $replace for every sample and returns the content with the replacements made.
	 *
	 * @param callable $replace Receives label, code and options; returns HTML.
	 */
	public static function walk( string $html, callable $replace ): string {
		if ( false !== stripos( $html, '[crayon' ) ) {
			$html = self::replace(
				'#\[crayon\b([^\]]*)\](.*?)\[/crayon\]#si',
				$html,
				static function ( array $m ) use ( $replace ): string {
					$atts = (array) shortcode_parse_atts( $m[1] );
					return $replace(
						array(
							'label'   => (string) ( $atts['lang'] ?? '' ),
							'code'    => self::decode( $m[2], ( $atts['decode'] ?? '' ) ),
							'options' => array_filter(
								array(
									'title' => $atts['title'] ?? '',
									'mark'  => $atts['mark'] ?? ( $atts['highlight'] ?? '' ),
									'start' => $atts['start-line'] ?? '',
								)
							),
						)
					);
				}
			);
		}

		if ( false !== stripos( $html, '<pre' ) ) {
			$html = self::replace(
				'#(<!--\s+wp:(?:code|preformatted|verse)\b(?:(?!-->).)*-->\s*)?<pre\b([^>]*)>(.*?)</pre\s*>#si',
				$html,
				static function ( array $m ) use ( $replace ): string {
					// Core blocks go through render_block; preformatted and verse are not code.
					if ( '' !== $m[1] ) {
						return $m[0];
					}
					$sample = self::parse_pre( $m[2], $m[3] );
					return $sample ? $replace( $sample ) : $m[0];
				}
			);
		}

		if ( false !== stripos( $html, '<code' ) || false !== stripos( $html, 'crayon-inline' ) ) {
			$html = self::protect_inline( $html );
		}

		return $html;
	}

	/**
	 * core/code block.
	 */
	public static function block( $html, $block ) {
		$html = (string) $html;
		if ( ! preg_match( '#^(.*?)<pre\b([^>]*)>(.*?)</pre\s*>(.*)$#si', $html, $m ) || str_contains( $m[2], 'awxh' ) ) {
			return $html;
		}
		$attrs = (array) ( $block['attrs'] ?? array() );
		// Rich text stores code escaped, so any real tag in here is formatting.
		$code    = preg_replace( '#<br\s*/?>#i', "\n", $m[3] );
		$code    = html_entity_decode( strip_tags( $code ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$label   = $attrs['awxhLanguage'] ?? $attrs['language'] ?? self::class_language( $m[2] . ' ' . $m[3] );
		$options = array(
			'title' => (string) ( $attrs['awxhTitle'] ?? '' ),
			'mark'  => (string) ( $attrs['awxhMark'] ?? $attrs['highlightedLines'] ?? '' ),
			'start' => (int) ( $attrs['awxhStart'] ?? 1 ),
			'class' => self::attribute( $m[2], 'class' ),
			'id'    => self::attribute( $m[2], 'id' ),
		);
		if ( isset( $attrs['awxhNumbers'] ) && '' !== $attrs['awxhNumbers'] ) {
			$options['numbers'] = 'on' === $attrs['awxhNumbers'];
		}
		return $m[1] . Renderer::render( self::clean( $code ), (string) $label, $options ) . $m[4];
	}

	/**
	 * Reads one <pre>. Returns null when it should be left alone.
	 */
	private static function parse_pre( string $attributes, string $inner ): ?array {
		$class = self::attribute( $attributes, 'class' );
		if ( preg_match( '/(?:^|\s)awxh(?:\s|$)/', $class ) ) {
			return null;
		}

		$has_code = (bool) preg_match( '#^\s*<code\b([^>]*)>(.*)</code>\s*$#si', $inner, $code );
		// Crayon keeps its settings in the class: "lang:php decode:true mark:2,5-7 start-line:10 nums:false".
		$is_crayon = (bool) preg_match( '/\b(?:lang|decode):/', $class );
		$label     = preg_match( '/\blang:([^\s]+)/', $class, $l ) ? $l[1] : self::class_language( $attributes . ' ' . ( $code[1] ?? '' ) );

		if ( ! $is_crayon && ! $has_code && '' === $label && ! Settings::all()['plain_pre'] ) {
			return null;
		}

		$options = array( 'title' => html_entity_decode( self::attribute( $attributes, 'title' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( preg_match( '/\bmark:([\d,-]+)/', $class, $x ) ) {
			$options['mark'] = $x[1];
		}
		if ( preg_match( '/\bstart-line:(\d+)/', $class, $x ) ) {
			$options['start'] = (int) $x[1];
		}
		if ( preg_match( '/\bnums:(true|false)/', $class, $x ) ) {
			$options['numbers'] = 'true' === $x[1];
		}
		if ( ! $is_crayon ) {
			$options['class'] = $class;
			$options['id']    = self::attribute( $attributes, 'id' );
		}

		$decode = preg_match( '/\bdecode:(true|false)/', $class, $x ) ? $x[1] : '';
		return array(
			'label'   => $label,
			'code'    => self::decode( $has_code ? $code[2] : $inner, $decode ),
			'options' => $options,
		);
	}

	/**
	 * Gets the original source back from what the editor saved.
	 */
	private static function decode( string $code, string $decode ): string {
		if ( 'false' !== $decode ) {
			$without_breaks = preg_replace( '#<br\s*/?>\n?#i', "\n", $code );
			// Real tags mean the sample was saved unescaped, so its entities are part of the code.
			$is_raw = 'true' !== $decode && preg_match( '~<[a-z/!?]~i', $without_breaks );
			if ( ! $is_raw ) {
				$code = html_entity_decode( $without_breaks, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}
		}
		return self::clean( $code );
	}

	/** Editors sprinkle non-breaking and zero-width spaces, which break pasted code. */
	private static function clean( string $code ): string {
		return str_replace( array( "\u{00A0}", "\u{200B}", "\u{FEFF}" ), array( ' ', '', '' ), $code );
	}

	/**
	 * Stops AWX tags inside inline <code> from running. Ordinary shortcodes in there still work.
	 */
	private static function protect_inline( string $html ): string {
		return self::replace(
			'#<pre\b.*?</pre\s*>(*SKIP)(*FAIL)|(<code\b[^>]*>|<span\b[^>]*\bcrayon-inline\b[^>]*>)(.*?)(</code>|</span>)#si',
			$html,
			static function ( array $m ): string {
				$inline = 0 === stripos( $m[1], '<span' );
				$body   = $m[2];
				if ( preg_match( '~\[/?[\w@-]+\.[\w@.-]+|//\*~', $body ) ) {
					$body = strtr(
						$body,
						array(
							'[' => '&#x5B;',
							']' => '&#x5D;',
							'*' => '&#x2A;',
						)
					);
				}
				return $inline ? '<code>' . $body . '</code>' : $m[1] . $body . $m[3];
			}
		);
	}

	private static function class_language( string $html ): string {
		return preg_match( '/\blang(?:uage)?-([\w+#-]+)/', $html, $m ) ? $m[1] : '';
	}

	private static function attribute( string $attributes, string $name ): string {
		return preg_match( '/(?:^|\s)' . $name . '\s*=\s*(["\'])(.*?)\1/si', $attributes, $m ) ? $m[2] : '';
	}

	/** preg_replace_callback that keeps the original text if PCRE gives up. */
	private static function replace( string $pattern, string $html, callable $callback ): string {
		return preg_replace_callback( $pattern, $callback, $html ) ?? $html;
	}
}
