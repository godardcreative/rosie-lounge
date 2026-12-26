<?php
/**
 * Uninstall: removes settings only. Classes stay as posts so Rosie never loses her library
 * by deleting the plugin; videos stay in Cloudflare.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	die;
}

foreach ( array( 'rosie_lounge_cf_account_id', 'rosie_lounge_cf_api_token', 'rosie_lounge_cf_customer_code', 'rosie_lounge_library_page', 'rosie_lounge_db_version', 'rosie_lounge_log_key', 'rosie_lounge_rewrite_version', 'rosie_lounge_join', 'rosie_lounge_announce_spaces', 'rosie_lounge_announce_author' ) as $rosie_lounge_option ) {
	delete_option( $rosie_lounge_option );
}
