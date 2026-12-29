<?php
/**
 * Settings > AWX Highlighter.
 *
 * @package AwxHighlighter
 */

namespace AwxHighlighter;

defined( 'ABSPATH' ) || exit;

final class Settings {

	private const OPTION   = 'awxh_settings';
	private const DEFAULTS = array(
		'theme'      => 'github-dark-default',
		'dark_theme' => '',
		'numbers'    => true,
		'copy'       => true,
		'plain_pre'  => true,
	);

	public static function boot(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'register' ) );
		add_action( 'admin_notices', array( self::class, 'notices' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AWXH_FILE ), array( self::class, 'link' ) );
	}

	public static function all(): array {
		$settings = array_merge( self::DEFAULTS, (array) get_option( self::OPTION, array() ) );
		/** Filters the settings, for example to fix the theme in code. */
		$settings = array_merge( self::DEFAULTS, (array) apply_filters( 'awxh_settings', $settings ) );
		$themes   = self::themes();
		if ( ! in_array( $settings['theme'], $themes, true ) ) {
			$settings['theme'] = self::DEFAULTS['theme'];
		}
		if ( ! in_array( $settings['dark_theme'], $themes, true ) ) {
			$settings['dark_theme'] = '';
		}
		return $settings;
	}

	/** @return string[] */
	private static function themes(): array {
		static $themes = null;
		if ( null === $themes ) {
			$themes = array_map( static fn( $file ) => basename( $file, '.json' ), (array) glob( AWXH_DIR . 'lib/phiki/resources/themes/*.json' ) );
		}
		return $themes;
	}

	public static function link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=awxh' ) ) . '">' . esc_html__( 'Settings', 'awx-syntax-highlighter' ) . '</a>' );
		return $links;
	}

	public static function menu(): void {
		add_options_page( 'AWX Syntax Highlighter', 'AWX Highlighter', 'manage_options', 'awxh', array( self::class, 'page' ) );
	}

	public static function register(): void {
		register_setting(
			'awxh',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $input ): array {
		$input  = (array) $input;
		$themes = self::themes();
		$pick   = static fn( string $key, string $default ): string => in_array( $input[ $key ] ?? '', $themes, true ) ? $input[ $key ] : $default;
		return array(
			'theme'      => $pick( 'theme', self::DEFAULTS['theme'] ),
			'dark_theme' => $pick( 'dark_theme', '' ),
			'numbers'    => ! empty( $input['numbers'] ),
			'copy'       => ! empty( $input['copy'] ),
			'plain_pre'  => ! empty( $input['plain_pre'] ),
		);
	}

	public static function notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! Renderer::available() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'AWX Syntax Highlighter: PHP on this server was built without mbregex, so code shows without colours. Ask your host to enable it in mbstring.', 'awx-syntax-highlighter' ) . '</p></div>';
		}
		if ( class_exists( 'CrayonWP', false ) || class_exists( 'Urvanov_Syntax_Highlighter_Plugin', false ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'AWX Syntax Highlighter: Crayon (or its Urvanov fork) is still active and handles code first. Deactivate it to switch over. Your posts need no changes.', 'awx-syntax-highlighter' ) . '</p></div>';
		}
	}

	private static function theme_select( string $key, string $value, string $empty = '' ): void {
		echo '<select id="awxh-' . esc_attr( $key ) . '" name="' . esc_attr( self::OPTION . '[' . $key . ']' ) . '">';
		if ( '' !== $empty ) {
			echo '<option value="">' . esc_html( $empty ) . '</option>';
		}
		foreach ( self::themes() as $theme ) {
			echo '<option value="' . esc_attr( $theme ) . '"' . selected( $value, $theme, false ) . '>' . esc_html( ucwords( str_replace( '-', ' ', $theme ) ) ) . '</option>';
		}
		echo '</select>';
	}

	private static function checkbox( string $key, bool $value, string $label ): void {
		echo '<p><label><input type="checkbox" name="' . esc_attr( self::OPTION . '[' . $key . ']' ) . '" value="1"' . checked( $value, true, false ) . '> ' . esc_html( $label ) . '</label></p>';
	}

	public static function page(): void {
		$s = self::all();
		?>
		<div class="wrap">
			<h1>AWX Syntax Highlighter</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'awxh' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="awxh-theme"><?php esc_html_e( 'Theme', 'awx-syntax-highlighter' ); ?></label></th>
						<td><?php self::theme_select( 'theme', $s['theme'] ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="awxh-dark_theme"><?php esc_html_e( 'Theme in dark mode', 'awx-syntax-highlighter' ); ?></label></th>
						<td>
							<?php self::theme_select( 'dark_theme', $s['dark_theme'], __( 'Same as above', 'awx-syntax-highlighter' ) ); ?>
							<p class="description"><?php esc_html_e( "Used when the visitor's device is in dark mode.", 'awx-syntax-highlighter' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Display', 'awx-syntax-highlighter' ); ?></th>
						<td>
							<?php
							self::checkbox( 'numbers', (bool) $s['numbers'], __( 'Show line numbers', 'awx-syntax-highlighter' ) );
							self::checkbox( 'copy', (bool) $s['copy'], __( 'Show a copy button', 'awx-syntax-highlighter' ) );
							self::checkbox( 'plain_pre', (bool) $s['plain_pre'], __( 'Highlight every <pre> in classic content, even without a language', 'awx-syntax-highlighter' ) );
							?>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<h2><?php esc_html_e( 'Preview', 'awx-syntax-highlighter' ); ?></h2>
			<?php
			$sample = "//* Latest posts *//\n[mysqli.multi.fetch.rows o.set=\"template.posts\"]\n  SELECT ID, post_title FROM [esc.table template.posts_table /] WHERE post_status = 'publish' LIMIT 5;\n[/mysqli.multi.fetch.rows]\n[loop.@i template.posts]\n  <h3 class=\"title\">[env.@i.item.post_title m.words=int:10 /]</h3>\n[/loop.@i]";
			echo Renderer::render( $sample, 'awx', array( 'title' => 'posts.awx' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in Renderer.
			?>
		</div>
		<?php
	}
}
