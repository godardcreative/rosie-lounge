<?php
/**
 * Cloudflare Stream client.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Thin client for the Cloudflare Stream API. Every call is logged without secrets.
 *
 * Credentials come from wp-config.php when defined (preferred):
 *   define( 'ROSIE_LOUNGE_CF_ACCOUNT_ID', '...' );
 *   define( 'ROSIE_LOUNGE_CF_API_TOKEN', '...' );
 * and otherwise from the plugin settings screen.
 */
class Rosie_Lounge_Cloudflare {

	const API = 'https://api.cloudflare.com/client/v4/accounts/';

	/**
	 * Account ID.
	 *
	 * @return string
	 */
	public static function account_id() {
		if ( defined( 'ROSIE_LOUNGE_CF_ACCOUNT_ID' ) && ROSIE_LOUNGE_CF_ACCOUNT_ID ) {
			return preg_replace( '/[^a-f0-9]/', '', strtolower( (string) ROSIE_LOUNGE_CF_ACCOUNT_ID ) );
		}
		return preg_replace( '/[^a-f0-9]/', '', strtolower( (string) get_option( 'rosie_lounge_cf_account_id', '' ) ) );
	}

	/**
	 * API token. Never echoed anywhere.
	 *
	 * @return string
	 */
	private static function token() {
		if ( defined( 'ROSIE_LOUNGE_CF_API_TOKEN' ) && ROSIE_LOUNGE_CF_API_TOKEN ) {
			return (string) ROSIE_LOUNGE_CF_API_TOKEN;
		}
		return (string) get_option( 'rosie_lounge_cf_api_token', '' );
	}

	/**
	 * Whether credentials are present.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		return '' !== self::account_id() && '' !== self::token();
	}

	/**
	 * Ask Cloudflare whether the saved credentials work. Cached briefly so the settings page stays quick.
	 *
	 * @param bool $fresh Skip the cache.
	 * @return true|WP_Error
	 */
	public static function check_connection( $fresh = false ) {
		if ( ! self::is_configured() ) {
			return new WP_Error( 'rosie_lounge_not_configured', __( 'Not connected yet.', 'rosie-lounge' ) );
		}
		$key = 'rosie_lounge_conn_' . md5( self::account_id() . '|' . self::token() );
		if ( ! $fresh ) {
			$cached = get_transient( $key );
			if ( 'ok' === $cached ) {
				return true;
			}
		}
		$result = self::request( 'GET', 'stream?limit=1' );
		if ( is_wp_error( $result ) ) {
			delete_transient( $key );
			return $result;
		}
		set_transient( $key, 'ok', 5 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Whether the credentials live in wp-config.php.
	 *
	 * @return bool
	 */
	public static function uses_constants() {
		return defined( 'ROSIE_LOUNGE_CF_ACCOUNT_ID' ) && defined( 'ROSIE_LOUNGE_CF_API_TOKEN' );
	}

	/**
	 * Domains allowed to embed the player.
	 *
	 * @return string[]
	 */
	public static function allowed_origins() {
		$host    = wp_parse_url( home_url(), PHP_URL_HOST );
		$origins = array( $host );
		if ( $host && 0 !== strpos( $host, 'www.' ) ) {
			$origins[] = 'www.' . $host;
		}
		return array_values( array_filter( apply_filters( 'rosie_lounge_allowed_origins', $origins ) ) );
	}

	/**
	 * Make an API request.
	 *
	 * @param string $method  HTTP method.
	 * @param string $path    Path after the account, such as stream/abc.
	 * @param array  $body    JSON body.
	 * @param array  $headers Extra headers.
	 * @param bool   $raw     Return the raw response instead of decoded JSON.
	 * @return array|WP_Error
	 */
	private static function request( $method, $path, array $body = array(), array $headers = array(), $raw = false ) {
		if ( ! self::is_configured() ) {
			return new WP_Error( 'rosie_lounge_not_configured', __( 'Cloudflare is not connected yet. Add the account ID and API token under Movement Library, Settings.', 'rosie-lounge' ) );
		}

		$args = array(
			'method'  => $method,
			'timeout' => 20,
			'headers' => array_merge(
				array( 'Authorization' => 'Bearer ' . self::token() ),
				$headers
			),
		);
		if ( $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}

		$url      = self::API . self::account_id() . '/' . ltrim( $path, '/' );
		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			Rosie_Lounge_Log::write( 'cloudflare', sprintf( '%s %s failed: %s', $method, $path, $response->get_error_message() ) );
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		Rosie_Lounge_Log::write( 'cloudflare', sprintf( '%s %s -> %d', $method, $path, $code ) );

		if ( $raw ) {
			return $response;
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 || empty( $data['success'] ) ) {
			$message = isset( $data['errors'][0]['message'] ) ? $data['errors'][0]['message'] : sprintf( 'HTTP %d', $code );
			Rosie_Lounge_Log::write( 'cloudflare', sprintf( '%s %s error: %s', $method, $path, $message ) );
			return new WP_Error( 'rosie_lounge_cloudflare', $message, array( 'status' => $code ) );
		}
		return isset( $data['result'] ) ? (array) $data['result'] : array();
	}

	/**
	 * Create a one-time resumable (tus) upload URL so the browser sends the file
	 * straight to Cloudflare. The video never passes through WP Engine.
	 *
	 * @param int    $size         File size in bytes.
	 * @param string $name         Display name.
	 * @param int    $max_duration Max length in seconds.
	 * @return array|WP_Error Keys: upload_url, uid.
	 */
	public static function create_upload( $size, $name, $max_duration = 10800 ) {
		$meta = array(
			'name ' . base64_encode( sanitize_text_field( $name ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			'requiresignedurls',
			'maxdurationseconds ' . base64_encode( (string) absint( $max_duration ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			'allowedorigins ' . base64_encode( implode( ',', self::allowed_origins() ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		);

		$response = self::request(
			'POST',
			'stream?direct_user=true',
			array(),
			array(
				'Tus-Resumable'   => '1.0.0',
				'Upload-Length'   => (string) absint( $size ),
				'Upload-Metadata' => implode( ',', $meta ),
			),
			true
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code     = (int) wp_remote_retrieve_response_code( $response );
		$location = (string) wp_remote_retrieve_header( $response, 'location' );
		$uid      = Rosie_Lounge_Class_Model::clean_uid( (string) wp_remote_retrieve_header( $response, 'stream-media-id' ) );

		if ( 201 !== $code || ! $location || ! $uid ) {
			$data    = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			$message = isset( $data['errors'][0]['message'] ) ? $data['errors'][0]['message'] : sprintf( 'HTTP %d', $code );
			Rosie_Lounge_Log::write( 'cloudflare', 'Upload URL not created: ' . $message );
			return new WP_Error( 'rosie_lounge_upload', $message );
		}

		return array(
			'upload_url' => esc_url_raw( $location ),
			'uid'        => $uid,
		);
	}

	/**
	 * Turn a Google Drive share link into a direct download address.
	 *
	 * Accepts the links the Drive app copies (file/d/ID/view, open?id=ID, uc?id=ID).
	 *
	 * @param string $link Link as pasted.
	 * @return string|WP_Error
	 */
	public static function drive_download_url( $link ) {
		$link = trim( (string) $link );
		$host = (string) wp_parse_url( $link, PHP_URL_HOST );
		if ( ! preg_match( '/(^|\.)(drive|docs)\.google\.com$|^drive\.usercontent\.google\.com$/', $host ) ) {
			return new WP_Error( 'rosie_lounge_drive_link', __( 'That does not look like a Google Drive link. In the Drive app, tap the three dots on the video, then Copy link.', 'rosie-lounge' ) );
		}
		if ( preg_match( '#/d/([A-Za-z0-9_-]{20,})#', $link, $m ) || preg_match( '#[?&]id=([A-Za-z0-9_-]{20,})#', $link, $m ) ) {
			return 'https://drive.usercontent.google.com/download?id=' . rawurlencode( $m[1] ) . '&export=download&confirm=t';
		}
		return new WP_Error( 'rosie_lounge_drive_link', __( 'That Drive link is missing the video part. Copy the link to the video itself, not the folder.', 'rosie-lounge' ) );
	}

	/**
	 * Check that Google will hand the file over without a sign-in, and that it is a video.
	 *
	 * @param string $url Direct download address from drive_download_url().
	 * @return true|WP_Error
	 */
	public static function check_drive_file( $url ) {
		$response = wp_remote_head(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 5,
			)
		);
		if ( is_wp_error( $response ) ) {
			Rosie_Lounge_Log::write( 'cloudflare', 'Drive check failed: ' . $response->get_error_message() );
			return new WP_Error( 'rosie_lounge_drive_unreachable', __( 'Google Drive did not answer. Try again in a minute.', 'rosie-lounge' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$type = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
		Rosie_Lounge_Log::write( 'cloudflare', sprintf( 'Drive check -> %d %s', $code, $type ) );
		if ( 200 !== $code || false !== strpos( $type, 'text/html' ) ) {
			return new WP_Error( 'rosie_lounge_drive_private', __( 'Google will not share this video yet. In Drive, set the video or its folder to Anyone with the link, then try again.', 'rosie-lounge' ) );
		}
		if ( 0 !== strpos( $type, 'video/' ) && false === strpos( $type, 'octet-stream' ) ) {
			return new WP_Error( 'rosie_lounge_drive_type', __( 'That link is not a video.', 'rosie-lounge' ) );
		}
		return true;
	}

	/**
	 * Have Cloudflare fetch a video from an address, with the same locks as a direct upload.
	 *
	 * @param string $url  Address Cloudflare downloads from.
	 * @param string $name Display name.
	 * @return string|WP_Error Video UID.
	 */
	public static function copy_from_url( $url, $name ) {
		$result = self::request(
			'POST',
			'stream/copy',
			array(
				'url'               => esc_url_raw( $url ),
				'meta'              => array( 'name' => sanitize_text_field( $name ) ),
				'requireSignedURLs' => true,
				'allowedOrigins'    => self::allowed_origins(),
			)
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$uid = isset( $result['uid'] ) ? Rosie_Lounge_Class_Model::clean_uid( (string) $result['uid'] ) : '';
		if ( ! $uid ) {
			return new WP_Error( 'rosie_lounge_copy', __( 'Cloudflare did not accept the video link.', 'rosie-lounge' ) );
		}
		return $uid;
	}

	/**
	 * Video details, normalized.
	 *
	 * @param string $uid Video UID.
	 * @return array|WP_Error Keys: uid, status, duration, thumbnail, ready.
	 */
	public static function get_video( $uid ) {
		$uid = Rosie_Lounge_Class_Model::clean_uid( $uid );
		if ( ! $uid ) {
			return new WP_Error( 'rosie_lounge_bad_uid', __( 'That is not a valid Cloudflare video ID.', 'rosie-lounge' ) );
		}
		$result = self::request( 'GET', 'stream/' . $uid );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$state = isset( $result['status']['state'] ) ? (string) $result['status']['state'] : '';
		$ready = ! empty( $result['readyToStream'] );
		if ( $ready ) {
			$status = 'ready';
		} elseif ( 'error' === $state ) {
			$status = 'error';
		} elseif ( in_array( $state, array( 'pendingupload', 'downloading' ), true ) ) {
			$status = 'uploading';
		} else {
			$status = 'processing';
		}

		return array(
			'uid'       => $uid,
			'status'    => $status,
			'duration'  => isset( $result['duration'] ) ? (float) $result['duration'] : 0,
			'thumbnail' => isset( $result['thumbnail'] ) ? (string) $result['thumbnail'] : '',
			'ready'     => $ready,
		);
	}

	/**
	 * Make sure an existing video requires signed playback and only embeds on this site.
	 *
	 * @param string $uid  Video UID.
	 * @param string $name Display name.
	 * @return array|WP_Error
	 */
	public static function lock_video( $uid, $name = '' ) {
		$uid = Rosie_Lounge_Class_Model::clean_uid( $uid );
		if ( ! $uid ) {
			return new WP_Error( 'rosie_lounge_bad_uid', __( 'That is not a valid Cloudflare video ID.', 'rosie-lounge' ) );
		}
		$body = array(
			'uid'               => $uid,
			'requireSignedURLs' => true,
			'allowedOrigins'    => self::allowed_origins(),
		);
		if ( $name ) {
			$body['meta'] = array( 'name' => sanitize_text_field( $name ) );
		}
		return self::request( 'POST', 'stream/' . $uid, $body );
	}

	/**
	 * Short-lived signed playback token, cached so a busy page does not hammer the API.
	 *
	 * @param string $uid Video UID.
	 * @return string|WP_Error
	 */
	public static function playback_token( $uid ) {
		$uid = Rosie_Lounge_Class_Model::clean_uid( $uid );
		if ( ! $uid ) {
			return new WP_Error( 'rosie_lounge_bad_uid', __( 'That is not a valid Cloudflare video ID.', 'rosie-lounge' ) );
		}
		$cache_key = 'rosie_lounge_tok_' . $uid;
		$cached    = get_transient( $cache_key );
		if ( $cached ) {
			return (string) $cached;
		}

		$ttl    = 4 * HOUR_IN_SECONDS;
		$result = self::request(
			'POST',
			'stream/' . $uid . '/token',
			array(
				'exp'          => time() + $ttl,
				'downloadable' => false,
			)
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( empty( $result['token'] ) ) {
			return new WP_Error( 'rosie_lounge_token', __( 'Cloudflare did not return a playback token.', 'rosie-lounge' ) );
		}

		// Cache for less than the token lives, so a cached token always has time left.
		set_transient( $cache_key, (string) $result['token'], $ttl - HOUR_IN_SECONDS );
		return (string) $result['token'];
	}

	/**
	 * Signed thumbnail URL. Videos require signed URLs, and that covers their thumbnails too,
	 * so the stored plain thumbnail address shows as a broken image.
	 *
	 * @param string $uid    Video UID.
	 * @param int    $height Pixel height to request.
	 * @return string Empty when no token could be made.
	 */
	public static function thumbnail_url( $uid, $height = 480 ) {
		$token = self::playback_token( $uid );
		if ( is_wp_error( $token ) ) {
			return '';
		}
		$code = preg_replace( '/^customer-/', '', sanitize_key( (string) get_option( 'rosie_lounge_cf_customer_code', '' ) ) );
		$base = $code ? 'https://customer-' . $code . '.cloudflarestream.com/' : 'https://videodelivery.net/';
		return esc_url_raw( $base . rawurlencode( $token ) . '/thumbnails/thumbnail.jpg?height=' . absint( $height ) );
	}

	/**
	 * Player iframe URL for a token.
	 *
	 * @param string $token Signed token.
	 * @return string
	 */
	public static function iframe_url( $token ) {
		$code = sanitize_key( (string) get_option( 'rosie_lounge_cf_customer_code', '' ) );
		$code = preg_replace( '/^customer-/', '', $code );
		$base = $code ? 'https://customer-' . $code . '.cloudflarestream.com/' : 'https://iframe.videodelivery.net/';
		$url  = $code ? $base . rawurlencode( $token ) . '/iframe' : $base . rawurlencode( $token );
		return esc_url_raw( $url );
	}
}
