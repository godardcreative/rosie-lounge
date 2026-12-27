<?php
/**
 * Orchestrator.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Loads dependencies and wires hooks.
 */
class Rosie_Lounge {

	/**
	 * Hook registry.
	 *
	 * @var Rosie_Lounge_Loader
	 */
	protected $loader;

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->load_dependencies();
		$this->loader = new Rosie_Lounge_Loader();
		$this->define_shared_hooks();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Require class files.
	 */
	private function load_dependencies() {
		$files = array(
			'includes/class-rosie-lounge-loader.php',
			'includes/class-rosie-lounge-i18n.php',
			'includes/class-rosie-lounge-log.php',
			'models/class-rosie-lounge-class-model.php',
			'includes/class-rosie-lounge-cloudflare.php',
			'includes/class-rosie-lounge-access.php',
			'includes/class-rosie-lounge-feed.php',
			'includes/class-rosie-lounge-watcher.php',
			'admin/class-rosie-lounge-settings.php',
			'admin/class-rosie-lounge-admin.php',
			'public/class-rosie-lounge-public.php',
			'public/class-rosie-lounge-studio.php',
			'public/class-rosie-lounge-join.php',
		);
		foreach ( $files as $file ) {
			require_once ROSIE_LOUNGE_PATH . $file;
		}
	}

	/**
	 * Hooks used on both sides.
	 */
	private function define_shared_hooks() {
		$i18n = new Rosie_Lounge_I18n();
		$this->loader->add_action( 'init', $i18n, 'load_textdomain' );
		add_action( 'init', array( 'Rosie_Lounge_Class_Model', 'register' ) );

		$feed = new Rosie_Lounge_Feed();
		$this->loader->add_action( 'transition_post_status', $feed, 'on_transition', 20, 3 );
		$GLOBALS['rosie_lounge_feed'] = $feed;

		$watcher = new Rosie_Lounge_Watcher( $feed );
		$this->loader->add_action( Rosie_Lounge_Watcher::HOOK, $watcher, 'run_check', 10, 2 );

		$join = new Rosie_Lounge_Join();
		$this->loader->add_action( 'init', $join, 'add_rewrite', 10 );
		$this->loader->add_filter( 'query_vars', $join, 'query_vars' );
		$this->loader->add_action( 'template_redirect', $join, 'maybe_render', 1 );

		$studio = new Rosie_Lounge_Studio( $feed );
		$this->loader->add_action( 'init', $studio, 'add_rewrite', 20 );
		$this->loader->add_filter( 'query_vars', $studio, 'query_vars' );
		$this->loader->add_action( 'template_redirect', $studio, 'maybe_render', 1 );
		$this->loader->add_action( 'wp_ajax_rosie_lounge_quick_create', $studio, 'ajax_quick_create' );
		$this->loader->add_action( 'wp_ajax_rosie_lounge_quick_status', $studio, 'ajax_quick_status' );
		$this->loader->add_action( 'wp_ajax_rosie_lounge_quick_term', $studio, 'ajax_quick_term' );
	}

	/**
	 * Dashboard hooks.
	 */
	private function define_admin_hooks() {
		$settings = new Rosie_Lounge_Settings();
		$this->loader->add_action( 'admin_menu', $settings, 'add_page' );
		$this->loader->add_action( 'admin_post_rosie_lounge_save_settings', $settings, 'save' );
		$this->loader->add_action( 'admin_post_rosie_lounge_save_join', $settings, 'save_join' );

		$admin = new Rosie_Lounge_Admin( $GLOBALS['rosie_lounge_feed'] );
		$this->loader->add_action( 'add_meta_boxes', $admin, 'add_meta_boxes' );
		$this->loader->add_action( 'save_post_' . Rosie_Lounge_Class_Model::POST_TYPE, $admin, 'save_meta', 10, 2 );
		$this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue' );
		$this->loader->add_action( 'admin_notices', $admin, 'notices' );
		$this->loader->add_action( 'wp_ajax_rosie_lounge_create_upload', $admin, 'ajax_create_upload' );
		$this->loader->add_action( 'wp_ajax_rosie_lounge_refresh_video', $admin, 'ajax_refresh_video' );
		$this->loader->add_action( 'wp_ajax_rosie_lounge_drive_copy', $admin, 'ajax_drive_copy' );
		$this->loader->add_filter( 'manage_' . Rosie_Lounge_Class_Model::POST_TYPE . '_posts_columns', $admin, 'columns' );
		$this->loader->add_action( 'manage_' . Rosie_Lounge_Class_Model::POST_TYPE . '_posts_custom_column', $admin, 'column_value', 10, 2 );
	}

	/**
	 * Visitor-facing hooks.
	 */
	private function define_public_hooks() {
		$public                         = new Rosie_Lounge_Public();
		$GLOBALS['rosie_lounge_public'] = $public;
		$this->loader->add_filter( 'template_include', $public, 'class_template', 99 );
		$this->loader->add_action( 'template_redirect', $public, 'redirect_old_paths', 0 );
		$this->loader->add_filter( 'wp_nav_menu_objects', $public, 'account_menu_item' );
		$this->loader->add_action( 'wp_enqueue_scripts', $public, 'site_styles' );
		$this->loader->add_action( 'init', $public, 'register_shortcodes' );
		$this->loader->add_action( 'wp_enqueue_scripts', $public, 'register_assets' );
		$this->loader->add_filter( 'the_content', $public, 'single_content', 20 );
		$this->loader->add_filter( 'get_the_excerpt', $public, 'guard_excerpt', 20, 2 );
		$this->loader->add_filter( 'wp_robots', $public, 'noindex_core', 99 );
		$this->loader->add_filter( 'rank_math/frontend/robots', $public, 'noindex_rank_math', 99 );
	}

	/**
	 * Register hooks with WordPress.
	 */
	public function run() {
		$this->loader->run();
	}
}
