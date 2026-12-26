<?php
/**
 * Announce new classes in FluentCommunity.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Posts a short "new class" note into each space that can watch a class, once,
 * when the class is published and its video is ready. People talk in the feed and
 * watch in the library.
 */
class Rosie_Lounge_Feed {

	const META_OPT_OUT = '_rosie_lounge_skip_announce';

	/**
	 * Publish transition hook.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Old status.
	 * @param WP_Post $post       Post.
	 */
	public function on_transition( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || Rosie_Lounge_Class_Model::POST_TYPE !== $post->post_type ) {
			return;
		}
		$this->maybe_announce( $post->ID );
	}

	/**
	 * Spaces new classes are announced in. Empty means every space the class is in.
	 *
	 * @return int[]
	 */
	public static function announce_spaces() {
		return array_values( array_filter( array_map( 'absint', (array) get_option( 'rosie_lounge_announce_spaces', array() ) ) ) );
	}

	/**
	 * Who announcements are posted as. 0 means the class author.
	 *
	 * @return int
	 */
	public static function announce_author() {
		return absint( get_option( 'rosie_lounge_announce_author', 0 ) );
	}

	/**
	 * Announce to every allowed space not yet announced. Safe to call repeatedly.
	 *
	 * @param int $post_id Class ID.
	 * @return array Per-space results, for the editor notice.
	 */
	public function maybe_announce( $post_id ) {
		$post_id = absint( $post_id );
		$post    = get_post( $post_id );
		$results = array();

		if ( ! $post || 'publish' !== $post->post_status || ! Rosie_Lounge_Access::fluent_active() ) {
			return $results;
		}
		if ( get_post_meta( $post_id, self::META_OPT_OUT, true ) ) {
			return $results;
		}
		if ( 'ready' !== Rosie_Lounge_Class_Model::get_status( $post_id ) ) {
			// Wait for Cloudflare to finish. The status refresh calls this again once ready.
			return $results;
		}
		if ( ! class_exists( '\FluentCommunity\App\Services\FeedsHelper' ) ) {
			Rosie_Lounge_Log::write( 'feed', 'FeedsHelper missing; FluentCommunity may have changed.' );
			return $results;
		}

		$allowed = Rosie_Lounge_Class_Model::get_space_ids( $post_id );
		// Members of every checked space can watch; the post goes only where announcements belong.
		$targets = self::announce_spaces();
		if ( $targets && array_intersect( $allowed, $targets ) ) {
			$allowed = array_values( array_intersect( $allowed, $targets ) );
		}
		$announced = Rosie_Lounge_Class_Model::get_space_ids( $post_id, Rosie_Lounge_Class_Model::META_ANNOUNCED );
		$author_id = self::announce_author() && get_userdata( self::announce_author() ) ? self::announce_author() : absint( $post->post_author );

		foreach ( array_diff( $allowed, $announced ) as $space_id ) {
			if ( ! \FluentCommunity\App\Services\Helper::isUserInSpace( $author_id, $space_id ) ) {
				// Fail safe, never silent.
				Rosie_Lounge_Log::write( 'feed', sprintf( 'Class %d not announced in space %d: author %d is not a member.', $post_id, $space_id, $author_id ) );
				$results[ $space_id ] = 'author-not-member';
				continue;
			}

			$feed = \FluentCommunity\App\Services\FeedsHelper::createFeed(
				array(
					'user_id'  => $author_id,
					'space_id' => $space_id,
					'title'    => get_the_title( $post_id ),
					'message'  => $this->message( $post ),
				)
			);

			if ( is_wp_error( $feed ) ) {
				Rosie_Lounge_Log::write( 'feed', sprintf( 'Class %d in space %d failed: %s', $post_id, $space_id, $feed->get_error_message() ) );
				$results[ $space_id ] = 'error';
				continue;
			}

			$announced[] = $space_id;
			Rosie_Lounge_Class_Model::set_space_ids( $post_id, $announced, Rosie_Lounge_Class_Model::META_ANNOUNCED );
			Rosie_Lounge_Log::write( 'feed', sprintf( 'Class %d announced in space %d.', $post_id, $space_id ) );
			$results[ $space_id ] = 'posted';
		}

		return $results;
	}

	/**
	 * Feed message in Markdown.
	 *
	 * @param WP_Post $post Class.
	 * @return string
	 */
	private function message( $post ) {
		$length  = Rosie_Lounge_Class_Model::format_length( Rosie_Lounge_Class_Model::get_duration( $post->ID ) );
		$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 );
		$lines   = array();

		$lines[] = sprintf(
			/* translators: 1: class title, 2: class link. */
			__( 'New class in the Movement Library: [%1$s](%2$s)', 'rosie-lounge' ),
			wp_strip_all_tags( get_the_title( $post ) ),
			esc_url( get_permalink( $post ) )
		);
		if ( $length ) {
			$lines[] = $length;
		}
		if ( $excerpt ) {
			$lines[] = wp_strip_all_tags( $excerpt );
		}
		return implode( "\n\n", $lines );
	}
}
