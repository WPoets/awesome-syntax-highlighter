<?php
/**
 * Removes the settings and cached output.
 *
 * @package AwxHighlighter
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
delete_option( 'awxh_settings' );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_awxh\\_%' OR option_name LIKE '\\_transient\\_timeout\\_awxh\\_%'" ); // phpcs:ignore WordPress.DB
