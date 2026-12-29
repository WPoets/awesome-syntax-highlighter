<?php
/**
 * wp awx-highlight
 *
 * @package AwxHighlighter
 */

namespace AwxHighlighter;

defined( 'ABSPATH' ) || exit;

final class Cli {

	/**
	 * Lists the code samples in classic content: stored label, and the language that will be used.
	 *
	 * Reads only. Code blocks made in the block editor are not listed.
	 *
	 * ## OPTIONS
	 *
	 * [--posts]
	 * : One row per post instead of totals.
	 *
	 * [--format=<format>]
	 * : table, csv or json.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp awx-highlight scan
	 *     wp awx-highlight scan --posts --format=csv
	 */
	public function scan( $args, $assoc ) {
		global $wpdb;
		$rows = array();
		$last = 0;
		do {
			$posts = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT ID, post_title, post_content FROM {$wpdb->posts}
					WHERE ID > %d AND post_status IN ('publish','draft','private','future','pending') AND post_type NOT IN ('revision','attachment')
					AND (post_content LIKE '%%<pre%%' OR post_content LIKE '%%[crayon%%')
					ORDER BY ID LIMIT 200",
					$last
				)
			);
			foreach ( $posts as $post ) {
				$last = (int) $post->ID;
				Content::walk(
					$post->post_content,
					static function ( array $sample ) use ( &$rows, $post, $assoc ): string {
						$row = array(
							'label'    => '' === $sample['label'] ? '(none)' : $sample['label'],
							'language' => Language::resolve( $sample['label'], $sample['code'] ),
						);
						if ( isset( $assoc['posts'] ) ) {
							$row = array(
								'ID'    => $post->ID,
								'title' => $post->post_title,
							) + $row;
						}
						$key                     = implode( '|', $row );
						$rows[ $key ]            = $rows[ $key ] ?? $row + array( 'samples' => 0 );
						$rows[ $key ]['samples'] += 1;
						return '';
					}
				);
			}
		} while ( $posts );

		if ( ! $rows ) {
			\WP_CLI::success( 'No code samples found in classic content.' );
			return;
		}
		$rows = array_values( $rows );
		\WP_CLI\Utils\format_items( $assoc['format'] ?? 'table', $rows, array_keys( $rows[0] ) );
	}
}
