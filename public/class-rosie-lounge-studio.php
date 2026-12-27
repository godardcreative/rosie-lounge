<?php
/**
 * Phone upload page: rosiemoves.com/add-class/.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * A one-screen page for adding a class from a phone. It stands alone, outside the
 * theme, so it loads fast and works as a home screen icon. Uploading reuses the
 * class editor's endpoint; this class only adds the page and a quick create step.
 */
class Rosie_Lounge_Studio {

	const SLUG       = 'add-class';
	const QUERY_VAR  = 'rosie_lounge_studio';
	const META_LAST  = 'rosie_lounge_last_spaces';
	const CAPABILITY = 'publish_posts';

	/**
	 * Feed announcer.
	 *
	 * @var Rosie_Lounge_Feed
	 */
	private $feed;

	/**
	 * Constructor.
	 *
	 * @param Rosie_Lounge_Feed $feed Feed announcer.
	 */
	public function __construct( Rosie_Lounge_Feed $feed ) {
		$this->feed = $feed;
	}

	/**
	 * Address for the page.
	 *
	 * @return string
	 */
	public static function url() {
		return home_url( '/' . self::SLUG . '/' );
	}

	/**
	 * Register the address. Rewrites are refreshed once after each version change,
	 * since a plugin update does not rerun activation.
	 */
	public function add_rewrite() {
		add_rewrite_rule( '^' . self::SLUG . '/?$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
		if ( get_option( 'rosie_lounge_rewrite_version' ) !== ROSIE_LOUNGE_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'rosie_lounge_rewrite_version', ROSIE_LOUNGE_VERSION, false );
		}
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
		if ( ! get_query_var( self::QUERY_VAR ) ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( self::url() ) );
			exit;
		}
		if ( ! current_user_can( self::CAPABILITY ) ) {
			status_header( 403 );
			wp_die( esc_html__( 'This page is for Rosie and her site team.', 'rosie-lounge' ), '', array( 'response' => 403 ) );
		}

		$data = array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'rosie_lounge_ajax' ),
			'configured' => Rosie_Lounge_Cloudflare::is_configured(),
			'i18n'       => array(
				'needTitle'  => __( 'Give the class a name first.', 'rosie-lounge' ),
				'needVideo'  => __( 'Choose a video first.', 'rosie-lounge' ),
				'creating'   => __( 'Getting ready…', 'rosie-lounge' ),
				'uploading'  => __( 'Uploading', 'rosie-lounge' ),
				'keepOpen'   => __( 'Keep this screen open until it finishes.', 'rosie-lounge' ),
				'paused'     => __( 'The upload paused. Choose the same video again to pick up where it left off.', 'rosie-lounge' ),
				'processing' => __( 'Uploaded. Cloudflare is preparing the video.', 'rosie-lounge' ),
				'goLive'     => __( 'It will go live by itself when it is ready, usually within a few minutes. You can close this page.', 'rosie-lounge' ),
				'drafted'    => __( 'It is saved as a draft. Publish it from the dashboard when you are ready.', 'rosie-lounge' ),
				'live'       => __( 'Live now.', 'rosie-lounge' ),
				'needName'   => __( 'Type a name first.', 'rosie-lounge' ),
				'copying'    => __( 'Got it. Cloudflare is copying the video from Google Drive.', 'rosie-lounge' ),
				'checking'   => __( 'Checking the Drive link…', 'rosie-lounge' ),
				'needLink'   => __( 'Paste the Google Drive link to the video first.', 'rosie-lounge' ),
				'bigFile'    => __( 'This is a big file. Google Drive is the steadier way to send it.', 'rosie-lounge' ),
				'minutes'    => __( 'min', 'rosie-lounge' ),
				'leave'      => __( 'A video is still uploading. Leaving now will pause it.', 'rosie-lounge' ),
			),
		);

		$groups = array(
			Rosie_Lounge_Class_Model::TAX_SYSTEM    => __( 'System', 'rosie-lounge' ),
			Rosie_Lounge_Class_Model::TAX_LEVEL     => __( 'Level', 'rosie-lounge' ),
			Rosie_Lounge_Class_Model::TAX_APPARATUS => __( 'Apparatus', 'rosie-lounge' ),
			Rosie_Lounge_Class_Model::TAX_FOCUS     => __( 'Focus', 'rosie-lounge' ),
		);
		$terms  = array();
		foreach ( $groups as $taxonomy => $label ) {
			$list = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);
			$terms[ $taxonomy ] = array(
				'label' => $label,
				'terms' => is_array( $list ) ? $list : array(),
				// A class can be Pilates and Gyrokinesis, on the mat with props. Level stays one choice.
				'multi'   => Rosie_Lounge_Class_Model::TAX_LEVEL !== $taxonomy,
				'can_add' => $this->can_add_term( $taxonomy ),
			);
		}

		$spaces   = Rosie_Lounge_Access::get_spaces();
		$user_id  = get_current_user_id();
		$last     = get_user_meta( $user_id, self::META_LAST, true );
		$selected = is_array( $last ) ? array_map( 'absint', $last ) : wp_list_pluck( $spaces, 'id' );
		$selected = array_map( 'absint', $selected );
		$not_in   = array();
		if ( Rosie_Lounge_Access::fluent_active() ) {
			foreach ( $spaces as $space ) {
				if ( ! \FluentCommunity\App\Services\Helper::isUserInSpace( $user_id, absint( $space['id'] ) ) ) {
					$not_in[] = absint( $space['id'] );
				}
			}
		}

		require ROSIE_LOUNGE_PATH . 'public/partials/studio.php';
		exit;
	}

	/**
	 * AJAX: make the draft class the video will attach to.
	 */
	public function ajax_quick_create() {
		check_ajax_referer( 'rosie_lounge_ajax', 'nonce' );
		$type = get_post_type_object( Rosie_Lounge_Class_Model::POST_TYPE );
		if ( ! current_user_can( self::CAPABILITY ) || ! $type || ! current_user_can( $type->cap->create_posts ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'rosie-lounge' ) ), 403 );
		}

		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		if ( '' === $title ) {
			wp_send_json_error( array( 'message' => __( 'Give the class a name first.', 'rosie-lounge' ) ), 400 );
		}
		$publish = isset( $_POST['when'] ) && 'publish' === sanitize_key( wp_unslash( $_POST['when'] ) );

		// From Google Drive: check the link before a class exists, so a bad link leaves nothing behind.
		$drive_url = '';
		if ( isset( $_POST['source'] ) && 'drive' === sanitize_key( wp_unslash( $_POST['source'] ) ) ) {
			$link      = isset( $_POST['drive_link'] ) ? esc_url_raw( wp_unslash( $_POST['drive_link'] ) ) : '';
			$drive_url = Rosie_Lounge_Cloudflare::drive_download_url( $link );
			if ( ! is_wp_error( $drive_url ) ) {
				$check = Rosie_Lounge_Cloudflare::check_drive_file( $drive_url );
				if ( is_wp_error( $check ) ) {
					$drive_url = $check;
				}
			}
			if ( is_wp_error( $drive_url ) ) {
				wp_send_json_error( array( 'message' => $drive_url->get_error_message() ), 400 );
			}
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => Rosie_Lounge_Class_Model::POST_TYPE,
				'post_status' => 'draft',
				'post_title'  => $title,
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			Rosie_Lounge_Log::write( 'studio', 'Class not created: ' . $post_id->get_error_message() );
			wp_send_json_error( array( 'message' => $post_id->get_error_message() ), 500 );
		}

		// One term per group, by ID, and only terms of our own taxonomies.
		$picked = isset( $_POST['terms'] ) ? (array) wp_unslash( $_POST['terms'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is cast with absint below.
		foreach ( array( Rosie_Lounge_Class_Model::TAX_SYSTEM, Rosie_Lounge_Class_Model::TAX_LEVEL, Rosie_Lounge_Class_Model::TAX_APPARATUS, Rosie_Lounge_Class_Model::TAX_FOCUS ) as $taxonomy ) {
			$ids = isset( $picked[ $taxonomy ] ) ? array_map( 'absint', (array) $picked[ $taxonomy ] ) : array();
			if ( Rosie_Lounge_Class_Model::TAX_LEVEL === $taxonomy ) {
				$ids = array_slice( $ids, 0, 1 );
			}
			$ids = array_values(
				array_filter(
					$ids,
					function ( $id ) use ( $taxonomy ) {
						return $id && term_exists( $id, $taxonomy );
					}
				)
			);
			if ( $ids ) {
				wp_set_object_terms( $post_id, $ids, $taxonomy, false );
			}
		}

		$valid  = array_map( 'absint', wp_list_pluck( Rosie_Lounge_Access::get_spaces(), 'id' ) );
		$spaces = isset( $_POST['spaces'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['spaces'] ) ) : array();
		$spaces = array_values( array_intersect( $spaces, $valid ) );
		Rosie_Lounge_Class_Model::set_space_ids( $post_id, $spaces );
		update_user_meta( get_current_user_id(), self::META_LAST, $spaces );

		if ( $publish ) {
			update_post_meta( $post_id, Rosie_Lounge_Watcher::META_PUBLISH_WHEN, 1 );
		} else {
			update_post_meta( $post_id, Rosie_Lounge_Feed::META_OPT_OUT, 1 );
		}

		if ( $drive_url ) {
			$uid = Rosie_Lounge_Cloudflare::copy_from_url( $drive_url, $title );
			if ( is_wp_error( $uid ) ) {
				wp_delete_post( $post_id, true );
				wp_send_json_error( array( 'message' => $uid->get_error_message() ), 502 );
			}
			Rosie_Lounge_Class_Model::save_video(
				$post_id,
				array(
					'uid'    => $uid,
					'status' => 'uploading',
				)
			);
			Rosie_Lounge_Watcher::schedule( $post_id );
		}

		Rosie_Lounge_Log::write( 'studio', sprintf( 'Class %d created from the phone page by user %d (%s, %s).', $post_id, get_current_user_id(), $publish ? 'go live when ready' : 'draft', $drive_url ? 'from Google Drive' : 'direct upload' ) );
		wp_send_json_success(
			array(
				'postId'  => $post_id,
				'editUrl' => get_edit_post_link( $post_id, 'raw' ),
			)
		);
	}

	/**
	 * Whether the current user may add terms to one of our groups.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return bool
	 */
	private function can_add_term( $taxonomy ) {
		$tax = get_taxonomy( $taxonomy );
		return $tax && current_user_can( self::CAPABILITY ) && current_user_can( $tax->cap->edit_terms );
	}

	/**
	 * AJAX: add a new choice to System, Level, Apparatus or Focus. Returns the existing one if the name is taken.
	 */
	public function ajax_quick_term() {
		check_ajax_referer( 'rosie_lounge_ajax', 'nonce' );
		$taxonomy = isset( $_POST['taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['taxonomy'] ) ) : '';
		$allowed  = array( Rosie_Lounge_Class_Model::TAX_SYSTEM, Rosie_Lounge_Class_Model::TAX_LEVEL, Rosie_Lounge_Class_Model::TAX_APPARATUS, Rosie_Lounge_Class_Model::TAX_FOCUS );
		if ( ! in_array( $taxonomy, $allowed, true ) || ! $this->can_add_term( $taxonomy ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'rosie-lounge' ) ), 403 );
		}
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$name = trim( mb_substr( $name, 0, 60 ) );
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Type a name first.', 'rosie-lounge' ) ), 400 );
		}

		$existing = get_term_by( 'name', $name, $taxonomy );
		if ( $existing ) {
			wp_send_json_success(
				array(
					'termId' => (int) $existing->term_id,
					'name'   => $existing->name,
					'isNew'  => false,
				)
			);
		}

		$term = wp_insert_term( $name, $taxonomy );
		if ( is_wp_error( $term ) ) {
			wp_send_json_error( array( 'message' => $term->get_error_message() ), 400 );
		}
		Rosie_Lounge_Log::write( 'studio', sprintf( 'Term %d added to %s from the phone page by user %d.', $term['term_id'], $taxonomy, get_current_user_id() ) );
		wp_send_json_success(
			array(
				'termId' => (int) $term['term_id'],
				'name'   => $name,
				'isNew'  => true,
			)
		);
	}

	/**
	 * AJAX: where is this class now. Also nudges it along, the same as the background check.
	 */
	public function ajax_quick_status() {
		check_ajax_referer( 'rosie_lounge_ajax', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || Rosie_Lounge_Class_Model::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'rosie-lounge' ) ), 403 );
		}
		$lock    = ! empty( $_POST['lock'] );
		$watcher = new Rosie_Lounge_Watcher( $this->feed );
		$video   = $watcher->settle( $post_id, $lock );
		if ( is_wp_error( $video ) ) {
			wp_send_json_error( array( 'message' => $video->get_error_message() ), 502 );
		}
		wp_send_json_success(
			array(
				'status'    => $video['status'],
				'published' => 'publish' === get_post_status( $post_id ),
				'url'       => get_permalink( $post_id ),
			)
		);
	}
}
