<?php
/**
 * Finishes classes on its own once Cloudflare is done with the video.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * One place that checks a class's video with Cloudflare and acts on the result:
 * saves the status, publishes the class if it was set to go live when ready, and
 * announces it. The class editor, the phone upload page and a background check all
 * call settle(), so a class finishes even when nobody keeps a page open.
 */
class Rosie_Lounge_Watcher {

	const HOOK              = 'rosie_lounge_check_video';
	const META_PUBLISH_WHEN = '_rosie_lounge_publish_when_ready';
	const MAX_ATTEMPTS      = 40;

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
	 * Queue a background check. Safe to call often: an existing check for the class stays.
	 *
	 * @param int $post_id Class ID.
	 * @param int $attempt Attempt number, from 1.
	 */
	public static function schedule( $post_id, $attempt = 1 ) {
		$post_id = absint( $post_id );
		$attempt = max( 1, absint( $attempt ) );
		if ( wp_next_scheduled( self::HOOK, array( $post_id, $attempt ) ) ) {
			return;
		}
		// 2 minutes, then a little longer each time, never more than 10: about four hours in all.
		$delay = min( 10, 1 + $attempt ) * MINUTE_IN_SECONDS;
		wp_schedule_single_event( time() + $delay, self::HOOK, array( $post_id, $attempt ) );
	}

	/**
	 * Background check handler.
	 *
	 * @param int $post_id Class ID.
	 * @param int $attempt Attempt number.
	 */
	public function run_check( $post_id, $attempt = 1 ) {
		$post_id = absint( $post_id );
		$attempt = absint( $attempt );
		if ( Rosie_Lounge_Class_Model::POST_TYPE !== get_post_type( $post_id ) || 'trash' === get_post_status( $post_id ) ) {
			return;
		}

		$video = $this->settle( $post_id, 1 === $attempt );

		if ( is_wp_error( $video ) ) {
			Rosie_Lounge_Log::write( 'watcher', sprintf( 'Class %d, check %d: %s', $post_id, $attempt, $video->get_error_message() ) );
		} elseif ( in_array( $video['status'], array( 'ready', 'error' ), true ) ) {
			Rosie_Lounge_Log::write( 'watcher', sprintf( 'Class %d settled as %s after %d checks.', $post_id, $video['status'], $attempt ) );
			return;
		}

		if ( $attempt < self::MAX_ATTEMPTS ) {
			self::schedule( $post_id, $attempt + 1 );
		} else {
			// Fail safe, never silent.
			Rosie_Lounge_Log::write( 'watcher', sprintf( 'Class %d still not ready after %d checks; stopped. Use Check status in the editor.', $post_id, $attempt ) );
		}
	}

	/**
	 * Check the video and act on it.
	 *
	 * @param int  $post_id Class ID.
	 * @param bool $lock    Also enforce signed playback and allowed origins.
	 * @return array|WP_Error Video details.
	 */
	public function settle( $post_id, $lock = false ) {
		$post_id = absint( $post_id );
		$uid     = Rosie_Lounge_Class_Model::get_uid( $post_id );
		if ( ! $uid ) {
			return new WP_Error( 'rosie_lounge_no_video', __( 'This class has no video yet.', 'rosie-lounge' ) );
		}
		if ( $lock ) {
			$locked = Rosie_Lounge_Cloudflare::lock_video( $uid, get_the_title( $post_id ) );
			if ( is_wp_error( $locked ) ) {
				Rosie_Lounge_Log::write( 'cloudflare', sprintf( 'Class %d: could not lock video: %s', $post_id, $locked->get_error_message() ) );
			}
		}
		$video = Rosie_Lounge_Cloudflare::get_video( $uid );
		if ( is_wp_error( $video ) ) {
			return $video;
		}
		Rosie_Lounge_Class_Model::save_video( $post_id, $video );

		if ( 'ready' === $video['status'] ) {
			if ( get_post_meta( $post_id, self::META_PUBLISH_WHEN, true ) && 'publish' !== get_post_status( $post_id ) ) {
				delete_post_meta( $post_id, self::META_PUBLISH_WHEN );
				wp_update_post(
					array(
						'ID'          => $post_id,
						'post_status' => 'publish',
					)
				);
				Rosie_Lounge_Log::write( 'watcher', sprintf( 'Class %d published: video ready.', $post_id ) );
				// Publishing fires the transition hook, which announces.
			} else {
				$this->feed->maybe_announce( $post_id );
			}
		}
		return $video;
	}
}
