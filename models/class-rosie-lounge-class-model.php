<?php
/**
 * Class model: one movement class video.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Data access for classes. Every read and write of class meta goes through here.
 */
class Rosie_Lounge_Class_Model {

	const POST_TYPE     = 'rosie_lounge_class';
	const TAX_LEVEL     = 'rosie_lounge_level';
	const TAX_APPARATUS = 'rosie_lounge_apparatus';
	const TAX_FOCUS     = 'rosie_lounge_focus';
	const TAX_SYSTEM    = 'rosie_lounge_system';

	const META_UID       = '_rosie_lounge_video_uid';
	const META_STATUS    = '_rosie_lounge_video_status';
	const META_DURATION  = '_rosie_lounge_duration';
	const META_THUMB     = '_rosie_lounge_thumbnail';
	const META_SPACES    = '_rosie_lounge_space_ids';
	const META_ANNOUNCED = '_rosie_lounge_announced_spaces';

	/**
	 * Register the post type and filter taxonomies.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Classes', 'rosie-lounge' ),
					'singular_name'      => __( 'Class', 'rosie-lounge' ),
					'add_new_item'       => __( 'Add New Class', 'rosie-lounge' ),
					'edit_item'          => __( 'Edit Class', 'rosie-lounge' ),
					'new_item'           => __( 'New Class', 'rosie-lounge' ),
					'view_item'          => __( 'View Class', 'rosie-lounge' ),
					'search_items'       => __( 'Search Classes', 'rosie-lounge' ),
					'not_found'          => __( 'No classes yet.', 'rosie-lounge' ),
					'not_found_in_trash' => __( 'No classes in the trash.', 'rosie-lounge' ),
					'menu_name'          => __( 'Movement Library', 'rosie-lounge' ),
				),
				'public'          => true,
				'has_archive'     => false, // The library is a page with [rosie_lounge_library], so Divi can style it.
				'rewrite'         => array(
					'slug'       => 'movement-library',
					'with_front' => false,
				),
				'menu_icon'       => 'dashicons-video-alt3',
				'menu_position'   => 26,
				'supports'        => array( 'title', 'editor', 'excerpt', 'author', 'thumbnail' ),
				'show_in_rest'    => false,
				'capability_type' => 'post',
			)
		);

		$taxonomies = array(
			self::TAX_LEVEL     => array( __( 'Levels', 'rosie-lounge' ), __( 'Level', 'rosie-lounge' ) ),
			self::TAX_APPARATUS => array( __( 'Apparatus', 'rosie-lounge' ), __( 'Apparatus', 'rosie-lounge' ) ),
			self::TAX_FOCUS     => array( __( 'Focus', 'rosie-lounge' ), __( 'Focus', 'rosie-lounge' ) ),
			self::TAX_SYSTEM    => array( __( 'Systems', 'rosie-lounge' ), __( 'System', 'rosie-lounge' ) ),
		);
		foreach ( $taxonomies as $taxonomy => $names ) {
			register_taxonomy(
				$taxonomy,
				self::POST_TYPE,
				array(
					'labels'            => array(
						'name'          => $names[0],
						'singular_name' => $names[1],
					),
					'public'            => false,
					'show_ui'           => true,
					'show_admin_column' => true,
					'hierarchical'      => true,
					'show_in_rest'      => false,
					'rewrite'           => false,
				)
			);
		}
	}

	/**
	 * Cloudflare video UID for a class.
	 *
	 * @param int $post_id Class ID.
	 * @return string
	 */
	public static function get_uid( $post_id ) {
		$uid = (string) get_post_meta( absint( $post_id ), self::META_UID, true );
		return self::clean_uid( $uid );
	}

	/**
	 * Cloudflare UIDs are 32 hex characters. Anything else is rejected.
	 *
	 * @param string $uid Raw value.
	 * @return string Clean UID or empty string.
	 */
	public static function clean_uid( $uid ) {
		$uid = strtolower( trim( (string) $uid ) );
		return preg_match( '/^[a-f0-9]{32}$/', $uid ) ? $uid : '';
	}

	/**
	 * Store video details from Cloudflare.
	 *
	 * @param int   $post_id Class ID.
	 * @param array $details Keys: uid, status, duration, thumbnail.
	 */
	public static function save_video( $post_id, array $details ) {
		$post_id = absint( $post_id );
		if ( isset( $details['uid'] ) ) {
			$uid = self::clean_uid( $details['uid'] );
			if ( $uid ) {
				update_post_meta( $post_id, self::META_UID, $uid );
			}
		}
		if ( isset( $details['status'] ) ) {
			update_post_meta( $post_id, self::META_STATUS, sanitize_key( $details['status'] ) );
		}
		if ( isset( $details['duration'] ) ) {
			update_post_meta( $post_id, self::META_DURATION, max( 0, (int) round( (float) $details['duration'] ) ) );
		}
		if ( isset( $details['thumbnail'] ) ) {
			update_post_meta( $post_id, self::META_THUMB, esc_url_raw( $details['thumbnail'] ) );
		}
	}

	/**
	 * Video status: none, uploading, processing, ready, error.
	 *
	 * @param int $post_id Class ID.
	 * @return string
	 */
	public static function get_status( $post_id ) {
		$status = (string) get_post_meta( absint( $post_id ), self::META_STATUS, true );
		return $status ? $status : ( self::get_uid( $post_id ) ? 'processing' : 'none' );
	}

	/**
	 * Duration in whole seconds.
	 *
	 * @param int $post_id Class ID.
	 * @return int
	 */
	public static function get_duration( $post_id ) {
		return absint( get_post_meta( absint( $post_id ), self::META_DURATION, true ) );
	}

	/**
	 * Signed thumbnail URL from Cloudflare, once the video is ready.
	 *
	 * @param int $post_id Class ID.
	 * @param int $height  Pixel height to request.
	 * @return string
	 */
	public static function get_thumbnail( $post_id, $height = 480 ) {
		$uid = self::get_uid( $post_id );
		if ( ! $uid || 'ready' !== self::get_status( $post_id ) ) {
			return '';
		}
		return Rosie_Lounge_Cloudflare::thumbnail_url( $uid, $height );
	}

	/**
	 * FluentCommunity space IDs allowed to watch. Normalized on read: meta may come
	 * back as a scalar, a CSV string or an array depending on how it was saved.
	 *
	 * @param int    $post_id Class ID.
	 * @param string $key     Meta key, defaults to the allowed spaces.
	 * @return int[]
	 */
	public static function get_space_ids( $post_id, $key = self::META_SPACES ) {
		$raw = get_post_meta( absint( $post_id ), $key, true );
		if ( is_string( $raw ) ) {
			$raw = maybe_unserialize( $raw );
		}
		if ( is_string( $raw ) || is_numeric( $raw ) ) {
			$raw = explode( ',', (string) $raw );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) );
	}

	/**
	 * Save allowed space IDs.
	 *
	 * @param int    $post_id   Class ID.
	 * @param int[]  $space_ids Space IDs.
	 * @param string $key      Meta key.
	 */
	public static function set_space_ids( $post_id, array $space_ids, $key = self::META_SPACES ) {
		$clean = array_values( array_unique( array_filter( array_map( 'absint', $space_ids ) ) ) );
		update_post_meta( absint( $post_id ), $key, $clean );
	}

	/**
	 * Length bucket used by the library filter.
	 *
	 * @param int $seconds Duration.
	 * @return string under-20, 20-40, 40-plus, or unknown.
	 */
	public static function length_bucket( $seconds ) {
		$minutes = absint( $seconds ) / 60;
		if ( ! $seconds ) {
			return 'unknown';
		}
		if ( $minutes < 20 ) {
			return 'under-20';
		}
		if ( $minutes < 40 ) {
			return '20-40';
		}
		return '40-plus';
	}

	/**
	 * Human length, such as 32 min.
	 *
	 * @param int $seconds Duration.
	 * @return string
	 */
	public static function format_length( $seconds ) {
		$seconds = absint( $seconds );
		if ( ! $seconds ) {
			return '';
		}
		/* translators: %d: minutes. */
		return sprintf( __( '%d min', 'rosie-lounge' ), max( 1, (int) round( $seconds / 60 ) ) );
	}
}
