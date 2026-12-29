<?php
/**
 * Plugin Name:       AWX Syntax Highlighter
 * Description:       Server-side syntax highlighting for documentation sites, with first-class support for Awesome Enterprise (AWX) shortcodes. Reads old Crayon markup as it is.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            WPoets
 * Author URI:        https://www.wpoets.com
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       awx-syntax-highlighter
 *
 * @package AwxHighlighter
 */

defined( 'ABSPATH' ) || exit;

define( 'AWXH_VERSION', '1.0.0' );
define( 'AWXH_FILE', __FILE__ );
define( 'AWXH_DIR', plugin_dir_path( __FILE__ ) );

// WordPress blocks activation on older PHP. This covers a later server downgrade.
if ( PHP_VERSION_ID < 80200 ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'AWX Syntax Highlighter needs PHP 8.2 or newer and is not running.', 'awx-syntax-highlighter' ) . '</p></div>';
		}
	);
	return;
}

spl_autoload_register(
	function ( $class ) {
		$map = array(
			'AwxHighlighter\\Lib\\Phiki\\' => AWXH_DIR . 'lib/phiki/src/',
			'AwxHighlighter\\Lib\\Psr\\'   => AWXH_DIR . 'lib/phiki/psr/',
			'AwxHighlighter\\'             => AWXH_DIR . 'includes/',
		);
		foreach ( $map as $prefix => $dir ) {
			if ( 0 === strpos( $class, $prefix ) ) {
				$file = $dir . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				if ( is_file( $file ) ) {
					require $file;
				}
				return;
			}
		}
	}
);

AwxHighlighter\Plugin::boot();

/**
 * Highlight every code sample in a piece of HTML.
 *
 * For templates that print post content without WordPress's `the_content` filter,
 * for example through Awesome's own `m.the_content` modifier.
 *
 * @param string $html Post content.
 * @return string
 */
function awx_highlight_content( $html ) {
	return AwxHighlighter\Content::filter( (string) $html );
}

/**
 * Highlight one piece of raw (unescaped) source code.
 *
 * @param string $code     Source code.
 * @param string $language Language or alias. Empty means auto-detect.
 * @param array  $options  title, mark (e.g. "2,5-7"), start, numbers.
 * @return string
 */
function awx_highlight_code( $code, $language = '', $options = array() ) {
	return AwxHighlighter\Renderer::render( (string) $code, (string) $language, (array) $options );
}
