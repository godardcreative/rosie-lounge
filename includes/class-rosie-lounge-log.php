<?php
/**
 * Integration log.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Writes one line per integration event. Never logs secrets or tokens.
 *
 * WP Engine serves through Nginx, which ignores .htaccess, so the log lives outside
 * the web root path when possible: in uploads under a hard-to-guess folder, with an
 * index.php guard. The plugin's own logs/ folder is the fallback.
 */
class Rosie_Lounge_Log {

	/**
	 * Resolve the log directory, creating it once.
	 *
	 * @return string Absolute directory path with trailing slash.
	 */
	public static function dir() {
		$secret = get_option( 'rosie_lounge_log_key' );
		if ( ! $secret ) {
			$secret = wp_generate_password( 20, false, false );
			update_option( 'rosie_lounge_log_key', $secret, false );
		}
		$uploads = wp_upload_dir( null, false );
		if ( empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) ) {
			$dir = trailingslashit( $uploads['basedir'] ) . 'rosie-lounge-logs-' . $secret . '/';
			if ( ! is_dir( $dir ) ) {
				wp_mkdir_p( $dir );
				file_put_contents( $dir . 'index.php', "<?php\n// Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
			if ( is_dir( $dir ) && wp_is_writable( $dir ) ) {
				return $dir;
			}
		}
		return ROSIE_LOUNGE_PATH . 'logs/';
	}

	/**
	 * Append a line.
	 *
	 * @param string $channel Short channel name, such as cloudflare or feed.
	 * @param string $message What happened. Never include tokens.
	 */
	public static function write( $channel, $message ) {
		$channel = sanitize_key( $channel );
		$line    = sprintf( "[%s] [%s] %s\n", gmdate( 'Y-m-d H:i:s' ), $channel, wp_strip_all_tags( (string) $message ) );
		error_log( $line, 3, self::dir() . $channel . '.log' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
