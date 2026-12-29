<?php
/**
 * Wires the plugin into WordPress.
 *
 * @package AwxHighlighter
 */

namespace AwxHighlighter;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public static function boot(): void {
		Content::boot();
		Settings::boot();
		add_action( 'init', array( self::class, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'maybe_enqueue_early' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor' ) );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'awx-highlight', Cli::class );
		}
	}

	public static function register_assets(): void {
		wp_register_style( 'awxh', plugins_url( 'assets/front.css', AWXH_FILE ), array(), AWXH_VERSION );
		wp_register_script(
			'awxh',
			plugins_url( 'assets/front.js', AWXH_FILE ),
			array(),
			AWXH_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/** Puts the stylesheet in <head> when the page is known to hold code, so nothing shifts. */
	public static function maybe_enqueue_early(): void {
		$post = is_singular() ? get_post() : null;
		$has  = $post && preg_match( '/<pre\b|\[crayon\b/i', $post->post_content );
		/** Return true to load the assets everywhere, e.g. when rendered pages are cached as fragments. */
		if ( apply_filters( 'awxh_enqueue', (bool) $has ) ) {
			self::enqueue_front();
		}
	}

	public static function enqueue_front(): void {
		if ( ! did_action( 'init' ) ) {
			return;
		}
		wp_enqueue_style( 'awxh' );
		if ( Settings::all()['copy'] && ! wp_script_is( 'awxh', 'enqueued' ) ) {
			wp_enqueue_script( 'awxh' );
			wp_localize_script(
				'awxh',
				'awxhText',
				array(
					'copy'   => __( 'Copy', 'awx-syntax-highlighter' ),
					'copied' => __( 'Copied', 'awx-syntax-highlighter' ),
					'failed' => __( 'Press Ctrl+C', 'awx-syntax-highlighter' ),
				)
			);
		}
	}

	public static function editor(): void {
		wp_enqueue_script(
			'awxh-editor',
			plugins_url( 'assets/editor.js', AWXH_FILE ),
			array( 'wp-hooks', 'wp-compose', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ),
			AWXH_VERSION,
			true
		);
		wp_localize_script( 'awxh-editor', 'awxhLanguages', Language::all() );
	}
}
