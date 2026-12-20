<?php
/**
 * Plugin Name:       Rosie's Movement Lounge
 * Plugin URI:        https://limantourdesign.com/
 * Description:       A members-only movement video library for Rosie's Movement Lounge, gated by FluentCommunity spaces and streamed from Cloudflare Stream.
 * Version:           0.1.1
 * Author:            Godardcreative
 * Author URI:        https://godardcreative.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       rosie-lounge
 * Domain Path:       /languages
 * Requires at least: 6.4
 * Requires PHP:      8.0
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'ROSIE_LOUNGE_VERSION', '0.1.1' );
define( 'ROSIE_LOUNGE_FILE', __FILE__ );
define( 'ROSIE_LOUNGE_PATH', plugin_dir_path( __FILE__ ) );
define( 'ROSIE_LOUNGE_URL', plugin_dir_url( __FILE__ ) );

/*
 * Scoped error logging: only issues raised from this plugin's own files,
 * never displayed to visitors, never touching the site's global settings.
 */
set_error_handler( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
	function ( $errno, $errstr, $errfile, $errline ) {
		if ( strpos( (string) $errfile, ROSIE_LOUNGE_PATH ) !== 0 ) {
			return false; // Not our code. Let the site handle it.
		}
		error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			sprintf( "[%s] %s:%d %s\n", gmdate( 'Y-m-d H:i:s' ), $errfile, $errline, $errstr ),
			3,
			ROSIE_LOUNGE_PATH . 'logs/php-issues.log'
		);
		return true;
	}
);

require_once ROSIE_LOUNGE_PATH . 'includes/class-rosie-lounge-activator.php';
require_once ROSIE_LOUNGE_PATH . 'includes/class-rosie-lounge-deactivator.php';

register_activation_hook( __FILE__, array( 'Rosie_Lounge_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Rosie_Lounge_Deactivator', 'deactivate' ) );

add_action( 'plugins_loaded', 'rosie_lounge_bootstrap' );

/**
 * Boot the plugin once all plugins are loaded, so FluentCommunity can be detected.
 */
function rosie_lounge_bootstrap() {
	require_once ROSIE_LOUNGE_PATH . 'includes/class-rosie-lounge.php';
	( new Rosie_Lounge() )->run();
}
