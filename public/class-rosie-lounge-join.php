<?php
/**
 * Private sign-up link: one address that makes an account and adds it to chosen spaces.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Serves /join/<key>/. Registration stays closed everywhere else.
 */
class Rosie_Lounge_Join {

	const SLUG       = 'join';
	const QUERY_VAR  = 'rosie_lounge_join';
	const OPTION     = 'rosie_lounge_join';
	const MAX_TRIES  = 5;
	const NONCE      = 'rosie_lounge_join_form';
	const MIN_LENGTH = 8;

	/**
	 * Saved settings, normalized.
	 *
	 * @return array Keys: enabled (bool), key (string), spaces (int[]).
	 */
	public static function settings() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'enabled' => ! empty( $saved['enabled'] ),
			'key'     => isset( $saved['key'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) $saved['key'] ) : '',
			'spaces'  => isset( $saved['spaces'] ) ? array_values( array_filter( array_map( 'absint', (array) $saved['spaces'] ) ) ) : array(),
		);
	}

	/**
	 * Save settings.
	 *
	 * @param array $settings Same keys as settings().
	 */
	public static function save_settings( array $settings ) {
		update_option( self::OPTION, $settings, false );
	}

	/**
	 * A fresh random key.
	 *
	 * @return string
	 */
	public static function new_key() {
		return wp_generate_password( 24, false, false );
	}

	/**
	 * The link to share, or '' when there is no key yet.
	 *
	 * @return string
	 */
	public static function url() {
		$settings = self::settings();
		return $settings['key'] ? home_url( '/' . self::SLUG . '/' . $settings['key'] . '/' ) : '';
	}

	/**
	 * Rewrite rule. Runs before the upload page's rule flush.
	 */
	public function add_rewrite() {
		add_rewrite_rule( '^' . self::SLUG . '/([A-Za-z0-9]{12,64})/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top' );
	}

	/**
	 * Allow the query var.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Serve the page.
	 */
	public function maybe_render() {
		$given = (string) get_query_var( self::QUERY_VAR );
		if ( '' === $given ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		$settings = self::settings();
		$valid    = $settings['enabled'] && $settings['key'] && hash_equals( $settings['key'], $given ) && Rosie_Lounge_Access::fluent_active();
		$spaces   = $valid ? $this->target_spaces( $settings['spaces'] ) : array();
		$state    = $valid && $spaces ? 'form' : 'closed';
		$errors   = array();
		$values   = array(
			'first' => '',
			'last'  => '',
			'email' => '',
		);

		// Already signed in: add them and send them in.
		if ( 'form' === $state && is_user_logged_in() ) {
			$this->add_to_spaces( get_current_user_id(), $spaces );
			wp_safe_redirect( $this->landing_url( $spaces ) );
			exit;
		}

		if ( 'form' === $state && 'post' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
			$result = $this->handle_signup( $spaces );
			if ( is_int( $result ) ) {
				wp_safe_redirect( $this->landing_url( $spaces ) );
				exit;
			}
			$errors = $result['errors'];
			$values = $result['values'];
		}

		$join_url  = home_url( '/' . self::SLUG . '/' . $given . '/' );
		$login_url = add_query_arg( 'redirect_to', rawurlencode( $join_url ), \FluentCommunity\App\Services\Helper::baseUrl( 'login' ) );
		if ( 'closed' === $state ) {
			status_header( 404 );
		}

		require ROSIE_LOUNGE_PATH . 'public/partials/join.php';
		exit;
	}

	/**
	 * Keep only spaces that still exist.
	 *
	 * @param int[] $ids Saved space IDs.
	 * @return array Space rows (id, title, slug).
	 */
	private function target_spaces( array $ids ) {
		$by_id = array();
		foreach ( Rosie_Lounge_Access::get_spaces() as $space ) {
			$by_id[ absint( $space['id'] ) ] = $space;
		}
		// Keep the saved order, so the first space is where people land.
		$out = array();
		foreach ( $ids as $id ) {
			if ( isset( $by_id[ $id ] ) ) {
				$out[] = $by_id[ $id ];
			}
		}
		return $out;
	}

	/**
	 * Where a new member lands: the first space's feed.
	 *
	 * @param array $spaces Space rows.
	 * @return string
	 */
	private function landing_url( array $spaces ) {
		$first = reset( $spaces );
		$slug  = $first && ! empty( $first['slug'] ) ? $first['slug'] : '';
		return $slug ? \FluentCommunity\App\Services\Helper::baseUrl( 'space/' . $slug . '/home' ) : \FluentCommunity\App\Services\Helper::baseUrl( '' );
	}

	/**
	 * Add a user to each space as a member. Existing memberships are left alone.
	 *
	 * @param int   $user_id User.
	 * @param array $spaces  Space rows.
	 */
	private function add_to_spaces( $user_id, array $spaces ) {
		foreach ( $spaces as $space ) {
			$space_id = absint( $space['id'] );
			if ( \FluentCommunity\App\Services\Helper::isUserInSpace( $user_id, $space_id ) ) {
				continue;
			}
			\FluentCommunity\App\Services\Helper::addToSpace( $space_id, $user_id, 'member', 'self' );
			Rosie_Lounge_Log::write( 'join', sprintf( 'User %d joined space %d through the sign-up link.', $user_id, $space_id ) );
		}
	}

	/**
	 * Check and create the account.
	 *
	 * @param array $spaces Space rows.
	 * @return int|array New user ID, or array with errors and values to show again.
	 */
	private function handle_signup( array $spaces ) {
		$values = array(
			'first' => isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified below before anything is saved.
			'last'  => isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'email' => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		);
		$errors = array();

		$nonce = isset( $_POST['_rl_join'] ) ? sanitize_text_field( wp_unslash( $_POST['_rl_join'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			$errors[] = __( 'That form timed out. Please try again.', 'rosie-lounge' );
			return compact( 'errors', 'values' );
		}

		// A field people never see. Bots fill it in.
		if ( ! empty( $_POST['website'] ) ) {
			Rosie_Lounge_Log::write( 'join', 'Sign-up blocked: hidden field filled.' );
			$errors[] = __( 'Something went wrong. Please try again.', 'rosie-lounge' );
			return compact( 'errors', 'values' );
		}

		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$limit = 'rosie_lounge_join_' . md5( $ip );
		$tries = (int) get_transient( $limit );
		if ( $tries >= self::MAX_TRIES ) {
			Rosie_Lounge_Log::write( 'join', 'Sign-up blocked: too many tries from one address.' );
			$errors[] = __( 'Too many tries for now. Please wait an hour, or ask Rosie for help.', 'rosie-lounge' );
			return compact( 'errors', 'values' );
		}
		set_transient( $limit, $tries + 1, HOUR_IN_SECONDS );

		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are used as typed and never stored in plain text.

		if ( '' === $values['first'] ) {
			$errors[] = __( 'Add your first name.', 'rosie-lounge' );
		}
		if ( ! is_email( $values['email'] ) ) {
			$errors[] = __( 'Add a working email address.', 'rosie-lounge' );
		} elseif ( email_exists( $values['email'] ) ) {
			$errors[] = __( 'That email already has an account. Log in below and you will be added.', 'rosie-lounge' );
		}
		if ( strlen( $password ) < self::MIN_LENGTH ) {
			/* translators: %d: minimum password length. */
			$errors[] = sprintf( __( 'Choose a password with at least %d characters.', 'rosie-lounge' ), self::MIN_LENGTH );
		}
		if ( $errors ) {
			return compact( 'errors', 'values' );
		}

		$user_id = wp_insert_user(
			array(
				'user_login'   => $values['email'],
				'user_email'   => $values['email'],
				'user_pass'    => $password,
				'first_name'   => $values['first'],
				'last_name'    => $values['last'],
				'display_name' => trim( $values['first'] . ' ' . $values['last'] ),
				'role'         => 'subscriber',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			Rosie_Lounge_Log::write( 'join', 'Sign-up failed: ' . $user_id->get_error_message() );
			$errors[] = __( 'The account could not be created. Please try again, or ask Rosie for help.', 'rosie-lounge' );
			return compact( 'errors', 'values' );
		}

		Rosie_Lounge_Log::write( 'join', sprintf( 'Account %d created through the sign-up link.', $user_id ) );
		$this->add_to_spaces( $user_id, $spaces );

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );
		return (int) $user_id;
	}
}
