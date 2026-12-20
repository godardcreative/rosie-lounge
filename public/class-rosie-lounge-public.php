<?php
/**
 * Library page and class pages.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Visitor-facing side: the browsable library and the gated player.
 */
class Rosie_Lounge_Public {

	/**
	 * Filter definitions: query key => taxonomy.
	 *
	 * @return array
	 */
	private function filters() {
		return array(
			'system'    => Rosie_Lounge_Class_Model::TAX_SYSTEM,
			'level'     => Rosie_Lounge_Class_Model::TAX_LEVEL,
			'apparatus' => Rosie_Lounge_Class_Model::TAX_APPARATUS,
			'focus'     => Rosie_Lounge_Class_Model::TAX_FOCUS,
		);
	}

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes() {
		add_shortcode( 'rosie_lounge_library', array( $this, 'library_shortcode' ) );
	}

	/**
	 * Register front-end assets; enqueued only where used.
	 */
	public function register_assets() {
		wp_register_style( 'rosie-lounge', ROSIE_LOUNGE_URL . 'public/css/public.css', array(), ROSIE_LOUNGE_VERSION );
		if ( is_singular( Rosie_Lounge_Class_Model::POST_TYPE ) ) {
			wp_enqueue_style( 'rosie-lounge' );
		}
	}

	/**
	 * Read one filter value from the query string.
	 *
	 * @param string $key Query key.
	 * @return string Term slug or length bucket.
	 */
	private function request_value( $key ) {
		// Read-only filtering of a listing; no state changes, so no nonce.
		return isset( $_GET[ 'rl_' . $key ] ) ? sanitize_title( wp_unslash( $_GET[ 'rl_' . $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * The library: filter bar plus a grid of the classes this visitor can watch.
	 *
	 * @return string
	 */
	public function library_shortcode() {
		wp_enqueue_style( 'rosie-lounge' );

		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return $this->locked_message( get_permalink() );
		}

		$tax_query = array( 'relation' => 'AND' );
		$active    = array();
		foreach ( $this->filters() as $key => $taxonomy ) {
			$value = $this->request_value( $key );
			if ( $value ) {
				$active[ $key ] = $value;
				$tax_query[]    = array(
					'taxonomy' => $taxonomy,
					'field'    => 'slug',
					'terms'    => $value,
				);
			}
		}
		$length = $this->request_value( 'length' );

		$query = new WP_Query(
			array(
				'post_type'      => Rosie_Lounge_Class_Model::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'no_found_rows'  => true,
				'tax_query'      => count( $tax_query ) > 1 ? $tax_query : array(), // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$classes = array();
		foreach ( $query->posts as $class ) {
			if ( ! Rosie_Lounge_Access::can_watch( $user_id, $class->ID ) ) {
				continue;
			}
			if ( $length && Rosie_Lounge_Class_Model::length_bucket( Rosie_Lounge_Class_Model::get_duration( $class->ID ) ) !== $length ) {
				continue;
			}
			$classes[] = $class;
		}

		ob_start();
		require ROSIE_LOUNGE_PATH . 'public/partials/library.php';
		return (string) ob_get_clean();
	}

	/**
	 * Class page: player for people who can watch, a sign-in or members note for everyone else.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function single_content( $content ) {
		if ( ! is_singular( Rosie_Lounge_Class_Model::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post_id = get_the_ID();
		$user_id = get_current_user_id();

		if ( ! Rosie_Lounge_Access::can_watch( $user_id, $post_id ) ) {
			return $user_id ? $this->members_message() : $this->locked_message( get_permalink( $post_id ) );
		}

		return $this->player( $post_id ) . $this->meta_line( $post_id ) . $content . $this->back_link();
	}

	/**
	 * Keep class notes out of excerpts for people who cannot watch.
	 *
	 * @param string  $excerpt Excerpt.
	 * @param WP_Post $post    Post.
	 * @return string
	 */
	public function guard_excerpt( $excerpt, $post = null ) {
		if ( $post && Rosie_Lounge_Class_Model::POST_TYPE === $post->post_type && ! Rosie_Lounge_Access::can_watch( get_current_user_id(), $post->ID ) && ! is_admin() ) {
			return '';
		}
		return $excerpt;
	}

	/**
	 * Class pages stay out of search engines: core robots tag.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public function noindex_core( $robots ) {
		if ( is_singular( Rosie_Lounge_Class_Model::POST_TYPE ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
			unset( $robots['index'], $robots['follow'] );
		}
		return $robots;
	}

	/**
	 * Class pages stay out of search engines: Rank Math prints its own tag, so tell it too.
	 *
	 * @param array $robots Rank Math robots directives.
	 * @return array
	 */
	public function noindex_rank_math( $robots ) {
		if ( is_singular( Rosie_Lounge_Class_Model::POST_TYPE ) ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'nofollow';
		}
		return $robots;
	}

	/**
	 * Player markup.
	 *
	 * @param int $post_id Class ID.
	 * @return string
	 */
	private function player( $post_id ) {
		$uid = Rosie_Lounge_Class_Model::get_uid( $post_id );
		if ( ! $uid ) {
			return '<p class="rosie-lounge-note">' . esc_html__( 'The video for this class is on its way.', 'rosie-lounge' ) . '</p>';
		}
		if ( 'ready' !== Rosie_Lounge_Class_Model::get_status( $post_id ) ) {
			return '<p class="rosie-lounge-note">' . esc_html__( 'This video is still being prepared. Check back soon.', 'rosie-lounge' ) . '</p>';
		}
		$token = Rosie_Lounge_Cloudflare::playback_token( $uid );
		if ( is_wp_error( $token ) ) {
			Rosie_Lounge_Log::write( 'player', sprintf( 'Class %d: no token: %s', $post_id, $token->get_error_message() ) );
			return '<p class="rosie-lounge-note">' . esc_html__( 'The video could not load right now. Please try again in a minute.', 'rosie-lounge' ) . '</p>';
		}
		$src = add_query_arg(
			array(
				'preload' => 'metadata',
				'poster'  => rawurlencode( Rosie_Lounge_Class_Model::get_thumbnail( $post_id ) ),
			),
			Rosie_Lounge_Cloudflare::iframe_url( $token )
		);
		return sprintf(
			'<div class="rosie-lounge-player"><iframe src="%s" title="%s" loading="lazy" allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>',
			esc_url( $src ),
			esc_attr( get_the_title( $post_id ) )
		);
	}

	/**
	 * Length and filter terms under the player.
	 *
	 * @param int $post_id Class ID.
	 * @return string
	 */
	private function meta_line( $post_id ) {
		$bits   = array();
		$length = Rosie_Lounge_Class_Model::format_length( Rosie_Lounge_Class_Model::get_duration( $post_id ) );
		if ( $length ) {
			$bits[] = $length;
		}
		foreach ( $this->filters() as $taxonomy ) {
			$terms = get_the_terms( $post_id, $taxonomy );
			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					$bits[] = $term->name;
				}
			}
		}
		if ( ! $bits ) {
			return '';
		}
		return '<p class="rosie-lounge-meta">' . esc_html( implode( ' · ', $bits ) ) . '</p>';
	}

	/**
	 * Link back to the library page.
	 *
	 * @return string
	 */
	private function back_link() {
		$page = absint( get_option( 'rosie_lounge_library_page', 0 ) );
		if ( ! $page || 'publish' !== get_post_status( $page ) ) {
			return '';
		}
		return '<p class="rosie-lounge-back"><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html__( 'Back to the Movement Library', 'rosie-lounge' ) . '</a></p>';
	}

	/**
	 * Message for logged-out visitors.
	 *
	 * @param string $return_to Where to come back after signing in.
	 * @return string
	 */
	private function locked_message( $return_to ) {
		return '<div class="rosie-lounge-locked"><p>' . esc_html__( 'This class is for Movement Lounge members.', 'rosie-lounge' ) . '</p><p><a class="rosie-lounge-button" href="' . esc_url( Rosie_Lounge_Access::login_url( (string) $return_to ) ) . '">' . esc_html__( 'Sign in to watch', 'rosie-lounge' ) . '</a></p></div>';
	}

	/**
	 * Message for signed-in people without access.
	 *
	 * @return string
	 */
	private function members_message() {
		return '<div class="rosie-lounge-locked"><p>' . esc_html__( 'This class is not part of your membership yet. Reach out to Rosie if you think it should be.', 'rosie-lounge' ) . '</p></div>';
	}

	/**
	 * Options for one filter, for the library partial.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return WP_Term[]
	 */
	public static function filter_terms( $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);
		return is_array( $terms ) ? $terms : array();
	}
}
