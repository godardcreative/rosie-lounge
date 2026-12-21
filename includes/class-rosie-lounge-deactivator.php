<?php
/**
 * Deactivation.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Runs on deactivation. Content and settings stay; only rewrites and cached tokens are cleared.
 */
class Rosie_Lounge_Deactivator {

	/**
	 * Clear rewrites and cached playback tokens.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
		wp_unschedule_hook( 'rosie_lounge_check_video' );
		delete_option( 'rosie_lounge_rewrite_version' );
		global $wpdb;
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_rosie_lounge_tok_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_rosie_lounge_tok_' ) . '%'
			)
		);
	}
}
