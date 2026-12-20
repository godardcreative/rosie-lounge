<?php
/**
 * Internationalization.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Loads the text domain.
 */
class Rosie_Lounge_I18n {

	/**
	 * Load translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'rosie-lounge', false, dirname( plugin_basename( ROSIE_LOUNGE_FILE ) ) . '/languages/' );
	}
}
