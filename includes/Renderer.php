<?php
/**
 * Turns source code into highlighted HTML.
 *
 * @package AwxHighlighter
 */

namespace AwxHighlighter;

use AwxHighlighter\Lib\Phiki\Phiki;
use AwxHighlighter\Lib\Phiki\Theme\ParsedTheme;
use AwxHighlighter\Lib\Phiki\Theme\TokenSettings;

defined( 'ABSPATH' ) || exit;

final class Renderer {

	private const MAX_BYTES = 100000;

	private static ?Phiki $phiki = null;

	/** Phiki 2 matches with mbregex, which a few hosts leave out of PHP. */
	public static function available(): bool {
		return function_exists( 'mb_ereg_search_init' );
	}

	/**
	 * Makes text safe to print and inert to every shortcode parser.
	 *
	 * Hex entities are deliberate: WordPress and Awesome both turn `&#91;` back into `[`
	 * after a parse, so a second pass would run the sample. They leave `&#x5B;` alone.
	 * The asterisk is covered because Awesome deletes its comments (slash-slash-star) from anything it parses.
	 */
	public static function escape( string $text ): string {
		$text = htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
		return strtr(
			$text,
			array(
				'[' => '&#x5B;',
				']' => '&#x5D;',
				'*' => '&#x2A;',
			)
		);
	}

	public static function render( string $code, string $label = '', array $options = array() ): string {
		$code     = trim( str_replace( array( "\r\n", "\r" ), "\n", $code ), "\n" );
		$code     = rtrim( $code );
		$settings = Settings::all();
		$language = Language::resolve( $label, $code );
		$options  = array_merge(
			array(
				'title'   => '',
				'mark'    => '',
				'start'   => 1,
				'numbers' => $settings['numbers'],
				'class'   => '',
				'id'      => '',
			),
			$options
		);

		Plugin::enqueue_front();

		[ $lines, $style, $dual ] = self::lines( $code, $language, $settings );

		$marked = self::parse_ranges( (string) $options['mark'] );
		$start  = max( 0, (int) $options['start'] );
		$body   = '';
		foreach ( $lines as $i => $line ) {
			$class = isset( $marked[ $i + 1 ] ) ? 'awxh-line awxh-mark' : 'awxh-line';
			$body .= ( $i ? "\n" : '' ) . '<span class="' . $class . '">' . $line . '</span>';
		}

		$classes = array_filter( array( 'awxh', $options['numbers'] ? 'awxh-numbers' : '', $dual ? 'awxh-dual' : '', $options['class'] ) );
		if ( $options['numbers'] ) {
			$style .= ';--awxh-start:' . ( $start - 1 ) . ';--awxh-digits:' . strlen( (string) ( $start + count( $lines ) ) );
		}

		$attr  = ' class="' . esc_attr( implode( ' ', $classes ) ) . '"';
		$attr .= '' !== $options['id'] ? ' id="' . esc_attr( $options['id'] ) . '"' : '';
		$attr .= ' data-language="' . esc_attr( $language ) . '"';
		$attr .= '' !== trim( (string) $options['title'] ) ? ' data-title="' . self::escape( trim( (string) $options['title'] ) ) . '"' : '';
		$attr .= ' style="' . esc_attr( $style ) . '"';

		// tabindex lets keyboard users scroll long lines.
		return '<pre' . $attr . '><code class="language-' . esc_attr( $language ) . '" tabindex="0">' . $body . '</code></pre>';
	}

	/**
	 * @return array{0: string[], 1: string, 2: bool} Lines of HTML, inline style for <pre>, and whether two themes are present.
	 */
	private static function lines( string $code, string $language, array $settings ): array {
		$plain = array( array_map( array( self::class, 'escape' ), explode( "\n", $code ) ), 'color:#e6edf3;background-color:#0d1117', false );
		if ( ! self::available() ) {
			return $plain;
		}

		$key    = 'awxh_' . md5( wp_json_encode( array( AWXH_VERSION, $language, $settings['theme'], $settings['dark_theme'] ) ) . $code );
		$cached = get_transient( $key );
		if ( is_array( $cached ) && 3 === count( $cached ) ) {
			return $cached;
		}

		try {
			$result = self::highlight( $code, $language, $settings );
		} catch ( \Throwable $e ) {
			// A sample must never take the page down.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'AWX Syntax Highlighter: ' . $language . ': ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
			return $plain;
		}

		set_transient( $key, $result, 30 * DAY_IN_SECONDS );
		return $result;
	}

	private static function highlight( string $code, string $language, array $settings ): array {
		$phiki  = self::phiki();
		$themes = array( 'a' => $phiki->environment()->themes->resolve( $settings['theme'] ) );
		if ( '' !== $settings['dark_theme'] && $settings['dark_theme'] !== $settings['theme'] ) {
			$themes['b'] = $phiki->environment()->themes->resolve( $settings['dark_theme'] );
		}
		$dual  = isset( $themes['b'] );
		$style = self::base_style( $themes );

		if ( 'text' === $language || strlen( $code ) > self::MAX_BYTES ) {
			return array( array_map( array( self::class, 'escape' ), explode( "\n", $code ) ), $style, $dual );
		}

		$base  = $themes['a']->base()->foreground;
		$lines = array();
		foreach ( $phiki->tokensToHighlightedTokens( $phiki->codeToTokens( $code, $language ), $themes ) as $tokens ) {
			// Neighbours with the same look share one span, which cuts the markup a lot.
			$runs = array();
			foreach ( $tokens as $token ) {
				$text = rtrim( $token->token->text, "\n" );
				if ( '' === $text ) {
					continue;
				}
				$css  = self::token_style( $token->settings, $base, $dual );
				$last = count( $runs ) - 1;
				if ( $last >= 0 && ( $runs[ $last ][0] === $css || '' === trim( $text ) ) ) {
					$runs[ $last ][1] .= $text;
				} else {
					$runs[] = array( $css, $text );
				}
			}
			$html = '';
			foreach ( $runs as [ $css, $text ] ) {
				$html .= '' === $css ? self::escape( $text ) : '<span style="' . esc_attr( $css ) . '">' . self::escape( $text ) . '</span>';
			}
			$lines[] = $html;
		}

		return array( array_slice( $lines, 0, substr_count( $code, "\n" ) + 1 ), $style, $dual );
	}

	/** @param array<string,ParsedTheme> $themes */
	private static function base_style( array $themes ): string {
		$base  = $themes['a']->base();
		$style = 'color:' . self::foreground( $base ) . ';background-color:' . $base->background;
		if ( isset( $themes['b'] ) ) {
			$dark   = $themes['b']->base();
			$style .= ';--awxh-c:' . self::foreground( $dark ) . ';--awxh-bg:' . $dark->background;
		}
		return $style;
	}

	/** A few themes leave the text colour to the editor, so pick one that suits the background. */
	private static function foreground( TokenSettings $base ): string {
		if ( $base->foreground ) {
			return $base->foreground;
		}
		$red = hexdec( substr( ltrim( (string) $base->background, '#' ), 0, 2 ) );
		return $red > 127 ? '#24292f' : '#e6edf3';
	}

	private static function token_style( array $settings, ?string $base, bool $dual ): string {
		$light = $settings['a'] ?? null;
		$css   = array();
		if ( $light?->foreground && ( $dual || $light->foreground !== $base ) ) {
			$css[] = 'color:' . $light->foreground;
		}
		if ( str_contains( (string) $light?->fontStyle, 'italic' ) ) {
			$css[] = 'font-style:italic';
		}
		if ( str_contains( (string) $light?->fontStyle, 'bold' ) ) {
			$css[] = 'font-weight:bold';
		}
		if ( $dual && ! empty( $settings['b']->foreground ) ) {
			$css[] = '--awxh-c:' . $settings['b']->foreground;
		}
		return implode( ';', $css );
	}

	private static function phiki(): Phiki {
		if ( null === self::$phiki ) {
			self::$phiki = ( new Phiki() )->grammar( 'awx', AWXH_DIR . 'grammars/awx.tmLanguage.json' );
		}
		return self::$phiki;
	}

	/**
	 * "2,5-7" => [2 => true, 5 => true, 6 => true, 7 => true].
	 */
	private static function parse_ranges( string $ranges ): array {
		$out = array();
		foreach ( explode( ',', $ranges ) as $part ) {
			if ( preg_match( '/^\s*(\d{1,5})\s*(?:-\s*(\d{1,5}))?\s*$/', $part, $m ) ) {
				for ( $i = (int) $m[1], $to = (int) ( $m[2] ?? $m[1] ); $i <= $to; $i++ ) {
					$out[ $i ] = true;
				}
			}
		}
		return $out;
	}
}
