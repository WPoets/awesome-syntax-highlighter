<?php
/**
 * Maps language labels to grammars and works out the language of badly labelled samples.
 *
 * @package AwxHighlighter
 */

namespace AwxHighlighter;

defined( 'ABSPATH' ) || exit;

final class Language {

	/** Labels that say nothing reliable. Crayon wrote "xhtml" and "default" on almost everything. */
	private const VAGUE = array( '', 'auto', 'default', 'xhtml', 'html' );

	/** Crayon ids and common names that Phiki does not list as aliases. */
	private const EXTRA_ALIASES = array(
		'awesome'            => 'awx',
		'awesome-enterprise' => 'awx',
		'shortcode'          => 'awx',
		'htm'                => 'html',
		'mysql'              => 'sql',
		'tsql'               => 'sql',
		'pgsql'              => 'sql',
		'plsql'              => 'sql',
		'sh'                 => 'shellscript',
		'shell'              => 'shellscript',
		'bash'               => 'shellscript',
		'zsh'                => 'shellscript',
		'console'            => 'shellscript',
		'batch'              => 'bat',
		'ps'                 => 'powershell',
		'objc'               => 'objective-c',
		'c++'                => 'cpp',
		'c#'                 => 'csharp',
		'gradle'             => 'groovy',
		'plist'              => 'xml',
		'svg'                => 'xml',
		'text'               => 'text',
		'plain'              => 'text',
		'plaintext'          => 'text',
		'txt'                => 'text',
		'none'               => 'text',
	);

	private const AWX_TAG = '~//\*.*?\*//|\[/?[A-Za-z_@][\w@^-]*(?:\.[\w@^-]+)+(?=[\s\]/])[^\]]*\]~s';

	/** @var array<string,string>|null */
	private static ?array $aliases = null;

	/**
	 * Alias => language, for every language in the bundle.
	 */
	private static function aliases(): array {
		if ( null === self::$aliases ) {
			$bundled = json_decode( (string) file_get_contents( AWXH_DIR . 'lib/phiki/languages.json' ), true );
			$map     = array( 'awx' => 'awx' );
			foreach ( (array) $bundled as $language => $aliases ) {
				foreach ( $aliases as $alias ) {
					$map[ $alias ] = $language;
				}
				$map[ $language ] = $language;
			}
			self::$aliases = self::EXTRA_ALIASES + $map;
		}
		return self::$aliases;
	}

	/** @return string[] Language ids for pickers. */
	public static function all(): array {
		$all = array_values( array_unique( array_values( self::aliases() ) ) );
		sort( $all );
		return $all;
	}

	/**
	 * The language to use for a sample. Unknown labels become "text".
	 */
	public static function resolve( string $label, string $code ): string {
		$label = strtolower( trim( $label ) );
		if ( in_array( $label, array( 'js', 'javascript' ), true ) && preg_match( '~^\s*<script\b~i', $code ) ) {
			$label = 'html'; // Markup around the script, so the JavaScript grammar alone would misread it.
		}
		if ( in_array( $label, self::VAGUE, true ) ) {
			$language = self::detect( $code, $label );
		} else {
			$language = self::aliases()[ $label ] ?? 'text';
		}
		/** Filters the language used for a sample. */
		return (string) apply_filters( 'awxh_language', $language, $label, $code );
	}

	private static function detect( string $code, string $label ): string {
		if ( str_contains( $code, '<?php' ) ) {
			return 'php';
		}
		if ( preg_match( self::AWX_TAG, $code ) || str_contains( $code, 'spa/axn' ) ) {
			return 'awx';
		}
		if ( preg_match( '/^\s*\$\w+\s*(?:=|->|\[)|\$\w+->\w+|\w+::\w+\(|\\\\?\baw2\\\\\w+|\bfunction\s+\w+\s*\([^)]*\$/m', $code ) ) {
			return 'php';
		}
		if ( in_array( $label, array( 'xhtml', 'html' ), true ) ) {
			return preg_match( '~</?[a-z!]~i', $code ) ? 'html' : 'text';
		}
		return preg_match( '~^\s*<[a-z!][^>]*>~i', $code ) ? 'html' : 'text';
	}
}
