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
 * Visitor-facing side: the browsable library and the gated class page.
 */
class Rosie_Lounge_Public {

	/**
	 * True while the plugin's own class template renders the note, so the_content
	 * filters do not wrap it in a second player.
	 *
	 * @var bool
	 */
	private $rendering_note = false;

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
	 * Filter labels.
	 *
	 * @return array
	 */
	private function filter_labels() {
		return array(
			'system'    => __( 'System', 'rosie-lounge' ),
			'level'     => __( 'Level', 'rosie-lounge' ),
			'apparatus' => __( 'Apparatus', 'rosie-lounge' ),
			'focus'     => __( 'Focus', 'rosie-lounge' ),
		);
	}

	/**
	 * Length buckets for the pills.
	 *
	 * @return array
	 */
	private function length_options() {
		return array(
			''         => __( 'Any', 'rosie-lounge' ),
			'under-20' => __( 'Under 20 min', 'rosie-lounge' ),
			'20-40'    => __( '20 to 40', 'rosie-lounge' ),
			'40-plus'  => __( '40+', 'rosie-lounge' ),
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
		// The site already uses these two families; loading them here keeps the library right on pages that do not.
		wp_register_style( 'rosie-lounge-fonts', 'https://fonts.googleapis.com/css2?family=DM+Serif+Text&family=Jost:wght@300;400;500&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_register_style( 'rosie-lounge', ROSIE_LOUNGE_URL . 'public/css/public.css', array( 'rosie-lounge-fonts' ), ROSIE_LOUNGE_VERSION );
		wp_register_script( 'rosie-lounge-library', ROSIE_LOUNGE_URL . 'public/js/library.js', array(), ROSIE_LOUNGE_VERSION, true );
		if ( is_singular( Rosie_Lounge_Class_Model::POST_TYPE ) ) {
			wp_enqueue_style( 'rosie-lounge' );
		}
	}

	/**
	 * Use the plugin's own class page template, so the player sits above the title
	 * whatever the theme does with single posts. Theme header and footer stay.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public function class_template( $template ) {
		if ( is_singular( Rosie_Lounge_Class_Model::POST_TYPE ) ) {
			$custom = ROSIE_LOUNGE_PATH . 'public/partials/single-class.php';
			if ( file_exists( $custom ) ) {
				return (string) apply_filters( 'rosie_lounge_class_template', $custom );
			}
		}
		return $template;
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
	 * The library: header band, filter bar, and a grid of the classes this visitor can watch.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function library_shortcode( $atts = array() ) {
		wp_enqueue_style( 'rosie-lounge' );
		wp_enqueue_script( 'rosie-lounge-library' );

		$atts = shortcode_atts(
			array(
				'hero'    => 'yes',
				'eyebrow' => __( "Rosie's Movement Lounge", 'rosie-lounge' ),
				'title'   => __( 'Movement Lounge', 'rosie-lounge' ),
				'intro'   => __( 'Classes with Rosie, whenever you have the time. Pick a length, a level, and press play.', 'rosie-lounge' ),
			),
			(array) $atts,
			'rosie_lounge_library'
		);
		$hero = 'no' !== strtolower( (string) $atts['hero'] );

		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			ob_start();
			require ROSIE_LOUNGE_PATH . 'public/partials/library-hero.php';
			echo $this->locked_message( get_permalink() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in locked_message().
			return '<div class="rl">' . (string) ob_get_clean() . '</div>';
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
		if ( ! array_key_exists( $length, $this->length_options() ) ) {
			$length = '';
		}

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
		require ROSIE_LOUNGE_PATH . 'public/partials/library-hero.php';
		require ROSIE_LOUNGE_PATH . 'public/partials/library.php';
		return '<div class="rl">' . (string) ob_get_clean() . '</div>';
	}

	/**
	 * URL for a length pill, keeping the other filters.
	 *
	 * @param string $bucket Length bucket, empty for any.
	 * @return string
	 */
	private function length_url( $bucket ) {
		$url = remove_query_arg( 'rl_length' );
		return $bucket ? add_query_arg( 'rl_length', $bucket, $url ) : $url;
	}

	/**
	 * Tag line for a card: system, apparatus, level, focus, first term of each.
	 *
	 * @param int $post_id Class ID.
	 * @return string[]
	 */
	public function card_tags( $post_id ) {
		$order = array(
			Rosie_Lounge_Class_Model::TAX_SYSTEM,
			Rosie_Lounge_Class_Model::TAX_APPARATUS,
			Rosie_Lounge_Class_Model::TAX_LEVEL,
			Rosie_Lounge_Class_Model::TAX_FOCUS,
		);
		$tags = array();
		foreach ( $order as $taxonomy ) {
			$terms = get_the_terms( $post_id, $taxonomy );
			if ( is_array( $terms ) && $terms ) {
				$tags[] = $terms[0]->name;
			}
		}
		return $tags;
	}

	/**
	 * Class page body, used by the plugin's template. Also serves themes that ignore
	 * the template and print the_content (see single_content()).
	 *
	 * @param int $post_id Class ID.
	 */
	public function render_class( $post_id ) {
		$post_id   = absint( $post_id );
		$user_id   = get_current_user_id();
		$can_watch = Rosie_Lounge_Access::can_watch( $user_id, $post_id );
		require ROSIE_LOUNGE_PATH . 'public/partials/class.php';
	}

	/**
	 * Rosie's note, run through the usual content filters without re-entering this plugin's.
	 *
	 * @param int $post_id Class ID.
	 * @return string
	 */
	public function note_html( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || '' === trim( (string) $post->post_content ) ) {
			return '';
		}
		$this->rendering_note = true;
		$html                 = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
		$this->rendering_note = false;
		return (string) $html;
	}

	/**
	 * Fallback for themes that skip the plugin template and print the_content.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function single_content( $content ) {
		if ( $this->rendering_note || ! is_singular( Rosie_Lounge_Class_Model::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		ob_start();
		$this->render_class( get_the_ID() );
		return (string) ob_get_clean();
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
	 * Player markup, or a note in the same frame while the video is not ready.
	 *
	 * @param int $post_id Class ID.
	 * @return string
	 */
	public function player( $post_id ) {
		$uid = Rosie_Lounge_Class_Model::get_uid( $post_id );
		if ( ! $uid ) {
			return $this->player_note( __( 'The video for this class is on its way.', 'rosie-lounge' ) );
		}
		if ( 'ready' !== Rosie_Lounge_Class_Model::get_status( $post_id ) ) {
			return $this->player_note( __( 'This video is still being prepared. Check back soon.', 'rosie-lounge' ) );
		}
		$token = Rosie_Lounge_Cloudflare::playback_token( $uid );
		if ( is_wp_error( $token ) ) {
			Rosie_Lounge_Log::write( 'player', sprintf( 'Class %d: no token: %s', $post_id, $token->get_error_message() ) );
			return $this->player_note( __( 'The video could not load right now. Please try again in a minute.', 'rosie-lounge' ) );
		}
		$src = add_query_arg(
			array(
				'preload' => 'metadata',
				'poster'  => rawurlencode( Rosie_Lounge_Class_Model::get_thumbnail( $post_id, 1080 ) ),
			),
			Rosie_Lounge_Cloudflare::iframe_url( $token )
		);
		return sprintf(
			'<div class="rl-player"><iframe src="%s" title="%s" loading="lazy" allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>',
			esc_url( $src ),
			esc_attr( get_the_title( $post_id ) )
		);
	}

	/**
	 * A message inside the player frame.
	 *
	 * @param string $text Message.
	 * @return string
	 */
	private function player_note( $text ) {
		return '<div class="rl-player rl-player--note"><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * Pills under the title: length, then each term.
	 *
	 * @param int $post_id Class ID.
	 * @return string[]
	 */
	public function class_pills( $post_id ) {
		$pills  = array();
		$length = Rosie_Lounge_Class_Model::format_length( Rosie_Lounge_Class_Model::get_duration( $post_id ) );
		if ( $length ) {
			$pills[] = $length;
		}
		foreach ( $this->card_tags( $post_id ) as $tag ) {
			$pills[] = $tag;
		}
		return $pills;
	}

	/**
	 * Header and footer styles, on every page.
	 */
	public function site_styles() {
		wp_enqueue_style( 'rosie-lounge-site', ROSIE_LOUNGE_URL . 'public/css/site.css', array(), ROSIE_LOUNGE_VERSION );
	}

	/**
	 * A menu item pointing at #lounge-account becomes "Log in" for visitors and "My Lounge" for members.
	 *
	 * @param WP_Post[] $items Menu items.
	 * @return WP_Post[]
	 */
	public function account_menu_item( $items ) {
		foreach ( $items as $item ) {
			if ( false === strpos( (string) $item->url, '#lounge-account' ) ) {
				continue;
			}
			$item->classes   = array_merge( (array) $item->classes, array( 'rl-account' ) );
			$lounge          = Rosie_Lounge_Access::fluent_active() ? \FluentCommunity\App\Services\Helper::baseUrl( '' ) : home_url( '/' );
			if ( is_user_logged_in() ) {
				$item->title = __( 'My Lounge', 'rosie-lounge' );
				$item->url   = $lounge;
			} else {
				$item->title = __( 'Log in', 'rosie-lounge' );
				$item->url   = Rosie_Lounge_Access::login_url( $lounge );
			}
		}
		return $items;
	}

	/**
	 * Send the old /movement-library/ addresses to /movement-lounge/.
	 */
	public function redirect_old_paths() {
		if ( ! is_404() ) {
			return;
		}
		$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
		if ( preg_match( '#^/movement-library(/.*)?$#', $path, $m ) ) {
			wp_safe_redirect( home_url( '/movement-lounge' . ( isset( $m[1] ) ? $m[1] : '/' ) ), 301 );
			exit;
		}
	}

	/**
	 * Library page address, or '' when it is not published.
	 *
	 * @return string
	 */
	public function library_url() {
		$page = absint( get_option( 'rosie_lounge_library_page', 0 ) );
		if ( ! $page || 'publish' !== get_post_status( $page ) ) {
			return '';
		}
		return (string) get_permalink( $page );
	}

	/**
	 * Message for logged-out visitors.
	 *
	 * @param string $return_to Where to come back after signing in.
	 * @return string
	 */
	public function locked_message( $return_to ) {
		return '<div class="rl-locked"><p class="rl-locked__lead">' . esc_html__( 'This class is for Movement Lounge members.', 'rosie-lounge' ) . '</p><p><a class="rl-button" href="' . esc_url( Rosie_Lounge_Access::login_url( (string) $return_to ) ) . '">' . esc_html__( 'Sign in to watch', 'rosie-lounge' ) . '</a></p></div>';
	}

	/**
	 * Message for signed-in people without access.
	 *
	 * @return string
	 */
	public function members_message() {
		return '<div class="rl-locked"><p class="rl-locked__lead">' . esc_html__( 'This class is not part of your membership yet.', 'rosie-lounge' ) . '</p><p>' . esc_html__( 'Reach out to Rosie if you think it should be.', 'rosie-lounge' ) . '</p></div>';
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
