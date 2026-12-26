<?php
/**
 * Settings screen.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Cloudflare connection settings under Movement Library, Settings.
 */
class Rosie_Lounge_Settings {

	const SLUG = 'rosie-lounge-settings';

	/**
	 * Add the submenu page.
	 */
	public function add_page() {
		add_submenu_page(
			'edit.php?post_type=' . Rosie_Lounge_Class_Model::POST_TYPE,
			__( 'Movement Library Settings', 'rosie-lounge' ),
			__( 'Settings', 'rosie-lounge' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Render the page.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'rosie-lounge' ) );
		}
		require ROSIE_LOUNGE_PATH . 'admin/partials/settings-page.php';
	}

	/**
	 * Save the sign-up link settings.
	 */
	public function save_join() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'rosie-lounge' ) );
		}
		check_admin_referer( 'rosie_lounge_save_join', 'rosie_lounge_join_nonce' );

		$current = Rosie_Lounge_Join::settings();
		$valid   = array_map( 'absint', wp_list_pluck( Rosie_Lounge_Access::get_spaces(), 'id' ) );
		$spaces  = isset( $_POST['rosie_lounge_join_spaces'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['rosie_lounge_join_spaces'] ) ) : array();
		$spaces  = array_values( array_intersect( $spaces, $valid ) );
		$renew   = ! empty( $_POST['rosie_lounge_join_renew'] ) || '' === $current['key'];

		Rosie_Lounge_Join::save_settings(
			array(
				'enabled' => ! empty( $_POST['rosie_lounge_join_enabled'] ),
				'key'     => $renew ? Rosie_Lounge_Join::new_key() : $current['key'],
				'spaces'  => $spaces,
			)
		);
		Rosie_Lounge_Log::write( 'settings', sprintf( 'Sign-up link settings saved by user %d%s.', get_current_user_id(), $renew ? ' (new link)' : '' ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type' => Rosie_Lounge_Class_Model::POST_TYPE,
					'page'      => self::SLUG,
					'updated'   => 1,
				),
				admin_url( 'edit.php' )
			) . '#rosie-lounge-join'
		);
		exit;
	}

	/**
	 * Save settings.
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'rosie-lounge' ) );
		}
		check_admin_referer( 'rosie_lounge_save_settings', 'rosie_lounge_nonce' );

		if ( ! Rosie_Lounge_Cloudflare::uses_constants() ) {
			$account = isset( $_POST['rosie_lounge_cf_account_id'] ) ? sanitize_text_field( wp_unslash( $_POST['rosie_lounge_cf_account_id'] ) ) : '';
			update_option( 'rosie_lounge_cf_account_id', preg_replace( '/[^a-f0-9]/', '', strtolower( $account ) ), false );

			// Blank token field means keep the saved token. Never echoed back.
			$token = isset( $_POST['rosie_lounge_cf_api_token'] ) ? sanitize_text_field( wp_unslash( $_POST['rosie_lounge_cf_api_token'] ) ) : '';
			if ( '' !== $token ) {
				update_option( 'rosie_lounge_cf_api_token', $token, false );
			}
			if ( ! empty( $_POST['rosie_lounge_cf_clear_token'] ) ) {
				delete_option( 'rosie_lounge_cf_api_token' );
			}
		}

		$code = isset( $_POST['rosie_lounge_cf_customer_code'] ) ? sanitize_key( wp_unslash( $_POST['rosie_lounge_cf_customer_code'] ) ) : '';
		update_option( 'rosie_lounge_cf_customer_code', preg_replace( '/^customer-/', '', $code ), false );

		$library = isset( $_POST['rosie_lounge_library_page'] ) ? absint( $_POST['rosie_lounge_library_page'] ) : 0;
		update_option( 'rosie_lounge_library_page', $library, false );

		$valid    = array_map( 'absint', wp_list_pluck( Rosie_Lounge_Access::get_spaces(), 'id' ) );
		$announce = isset( $_POST['rosie_lounge_announce_spaces'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['rosie_lounge_announce_spaces'] ) ) : array();
		update_option( 'rosie_lounge_announce_spaces', array_values( array_intersect( $announce, $valid ) ), false );
		$author = isset( $_POST['rosie_lounge_announce_author'] ) ? absint( $_POST['rosie_lounge_announce_author'] ) : 0;
		update_option( 'rosie_lounge_announce_author', ( $author && user_can( $author, 'publish_posts' ) ) ? $author : 0, false );

		Rosie_Lounge_Log::write( 'settings', sprintf( 'Settings saved by user %d.', get_current_user_id() ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type' => Rosie_Lounge_Class_Model::POST_TYPE,
					'page'      => self::SLUG,
					'updated'   => 1,
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}
}
