<?php
/**
 * Access rules, read from FluentCommunity spaces.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Decides who may watch a class. FluentCommunity owns membership; this class only asks it.
 * Fails closed: no Fluent, no spaces on the class, or no login means no playback,
 * except for people who can edit the class.
 */
class Rosie_Lounge_Access {

	/**
	 * Whether FluentCommunity is active.
	 *
	 * @return bool
	 */
	public static function fluent_active() {
		return class_exists( '\FluentCommunity\App\Services\Helper' );
	}

	/**
	 * All community spaces, for the class editor.
	 *
	 * @return array[] Each: id, title, privacy.
	 */
	public static function get_spaces() {
		if ( ! self::fluent_active() ) {
			return array();
		}
		global $wpdb;
		$table = $wpdb->prefix . 'fcom_spaces';
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT id, title, slug, privacy FROM {$table} WHERE type = %s ORDER BY title ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'community'
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Whether a user may watch a class.
	 *
	 * @param int $user_id User ID, 0 for logged out.
	 * @param int $post_id Class ID.
	 * @return bool
	 */
	public static function can_watch( $user_id, $post_id ) {
		$user_id = absint( $user_id );
		$post_id = absint( $post_id );

		if ( ! $user_id || ! $post_id ) {
			return false;
		}
		if ( user_can( $user_id, 'edit_post', $post_id ) ) {
			return true;
		}
		if ( 'publish' !== get_post_status( $post_id ) || ! self::fluent_active() ) {
			return false;
		}

		$space_ids = Rosie_Lounge_Class_Model::get_space_ids( $post_id );
		foreach ( $space_ids as $space_id ) {
			if ( \FluentCommunity\App\Services\Helper::isUserInSpace( $user_id, $space_id ) ) {
				return (bool) apply_filters( 'rosie_lounge_can_watch', true, $user_id, $post_id );
			}
		}
		return (bool) apply_filters( 'rosie_lounge_can_watch', false, $user_id, $post_id );
	}

	/**
	 * Login URL that returns the visitor to where they were. Uses the Lounge login when Fluent is active.
	 *
	 * @param string $return_to URL to come back to.
	 * @return string
	 */
	public static function login_url( $return_to ) {
		if ( self::fluent_active() && class_exists( '\FluentCommunity\App\Services\Helper' ) && method_exists( '\FluentCommunity\App\Services\Helper', 'baseUrl' ) ) {
			return add_query_arg( 'redirect_to', rawurlencode( $return_to ), \FluentCommunity\App\Services\Helper::baseUrl( 'login' ) );
		}
		return wp_login_url( $return_to );
	}
}
