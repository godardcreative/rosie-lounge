<?php
/**
 * Activation.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Runs on activation. No custom tables yet: classes are a post type, filters are taxonomies.
 * When the booking phase adds tables, dbDelta lives here.
 */
class Rosie_Lounge_Activator {

	/**
	 * Register the post type and taxonomies, then flush rewrites so /movement-lounge/ resolves.
	 */
	public static function activate() {
		require_once ROSIE_LOUNGE_PATH . 'models/class-rosie-lounge-class-model.php';
		Rosie_Lounge_Class_Model::register();
		self::seed_terms();
		flush_rewrite_rules();
		add_option( 'rosie_lounge_db_version', ROSIE_LOUNGE_VERSION );
	}

	/**
	 * Starter filter terms. Rosie can rename or add more under Classes in the dashboard.
	 */
	private static function seed_terms() {
		$seed = array(
			Rosie_Lounge_Class_Model::TAX_LEVEL     => array( 'Beginner', 'Intermediate', 'Advanced', 'All levels' ),
			Rosie_Lounge_Class_Model::TAX_APPARATUS => array( 'Mat', 'Chair', 'Reformer', 'Props', 'No equipment' ),
			Rosie_Lounge_Class_Model::TAX_FOCUS     => array( 'Core', 'Spine', 'Hips', 'Shoulders', 'Breath', 'Full body' ),
			Rosie_Lounge_Class_Model::TAX_SYSTEM    => array( 'Pilates', 'Gyrokinesis', 'Stretch' ),
		);
		foreach ( $seed as $taxonomy => $terms ) {
			foreach ( $terms as $term ) {
				if ( ! term_exists( $term, $taxonomy ) ) {
					wp_insert_term( $term, $taxonomy );
				}
			}
		}
	}
}
