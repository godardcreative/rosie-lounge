<?php
/**
 * Class editor: upload, video status, spaces.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Dashboard side of the library.
 */
class Rosie_Lounge_Admin {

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
	 * Register meta boxes.
	 */
	public function add_meta_boxes() {
		add_meta_box( 'rosie_lounge_video', __( 'Class video', 'rosie-lounge' ), array( $this, 'render_video_box' ), Rosie_Lounge_Class_Model::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'rosie_lounge_access', __( 'Who can watch', 'rosie-lounge' ), array( $this, 'render_access_box' ), Rosie_Lounge_Class_Model::POST_TYPE, 'side', 'high' );
	}

	/**
	 * Video box.
	 *
	 * @param WP_Post $post Class.
	 */
	public function render_video_box( $post ) {
		require ROSIE_LOUNGE_PATH . 'admin/partials/video-box.php';
	}

	/**
	 * Access box.
	 *
	 * @param WP_Post $post Class.
	 */
	public function render_access_box( $post ) {
		require ROSIE_LOUNGE_PATH . 'admin/partials/access-box.php';
	}

	/**
	 * Save meta from the editor.
	 *
	 * @param int     $post_id Class ID.
	 * @param WP_Post $post    Class.
	 */
	public function save_meta( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['rosie_lounge_meta_nonce'] ) ) {
			return;
		}
		check_admin_referer( 'rosie_lounge_save_meta_' . $post_id, 'rosie_lounge_meta_nonce' );
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Spaces.
		$spaces = isset( $_POST['rosie_lounge_spaces'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['rosie_lounge_spaces'] ) ) : array();
		Rosie_Lounge_Class_Model::set_space_ids( $post_id, $spaces );

		// Announce toggle.
		if ( empty( $_POST['rosie_lounge_announce'] ) ) {
			update_post_meta( $post_id, Rosie_Lounge_Feed::META_OPT_OUT, 1 );
		} else {
			delete_post_meta( $post_id, Rosie_Lounge_Feed::META_OPT_OUT );
		}

		// An existing Cloudflare video, linked by ID.
		$new_uid = isset( $_POST['rosie_lounge_video_uid'] ) ? Rosie_Lounge_Class_Model::clean_uid( sanitize_text_field( wp_unslash( $_POST['rosie_lounge_video_uid'] ) ) ) : '';
		$old_uid = Rosie_Lounge_Class_Model::get_uid( $post_id );
		if ( $new_uid && $new_uid !== $old_uid ) {
			Rosie_Lounge_Class_Model::save_video(
				$post_id,
				array(
					'uid'    => $new_uid,
					'status' => 'processing',
				)
			);
			$this->sync_video( $post_id, true );
		}
	}

	/**
	 * Pull status from Cloudflare and, once ready, announce.
	 *
	 * @param int  $post_id Class ID.
	 * @param bool $lock    Also enforce signed playback and allowed origins.
	 * @return array|WP_Error Video details.
	 */
	private function sync_video( $post_id, $lock = false ) {
		$uid = Rosie_Lounge_Class_Model::get_uid( $post_id );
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
			$this->feed->maybe_announce( $post_id );
		}
		return $video;
	}

	/**
	 * Load scripts on the class editor only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || Rosie_Lounge_Class_Model::POST_TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'rosie-lounge-admin', ROSIE_LOUNGE_URL . 'admin/css/admin.css', array(), ROSIE_LOUNGE_VERSION );
		wp_enqueue_script( 'rosie-lounge-tus', ROSIE_LOUNGE_URL . 'admin/js/vendor/tus.min.js', array(), '4.3.1', true );
		wp_enqueue_script( 'rosie-lounge-admin', ROSIE_LOUNGE_URL . 'admin/js/admin.js', array( 'rosie-lounge-tus' ), ROSIE_LOUNGE_VERSION, true );
		wp_localize_script(
			'rosie-lounge-admin',
			'RosieLounge',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'rosie_lounge_ajax' ),
				'i18n'    => array(
					'uploading'  => __( 'Uploading', 'rosie-lounge' ),
					'processing' => __( 'Uploaded. Cloudflare is preparing the video. This can take a few minutes for a long class.', 'rosie-lounge' ),
					'ready'      => __( 'Ready to watch.', 'rosie-lounge' ),
					'failed'     => __( 'The upload stopped. Choose the same file again to pick up where it left off.', 'rosie-lounge' ),
					'saveFirst'  => __( 'Save the class as a draft first, then upload.', 'rosie-lounge' ),
					'leave'      => __( 'A video is still uploading. Leaving now will pause it.', 'rosie-lounge' ),
				),
			)
		);
	}

	/**
	 * AJAX: create a one-time Cloudflare upload URL for this class.
	 */
	public function ajax_create_upload() {
		check_ajax_referer( 'rosie_lounge_ajax', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || Rosie_Lounge_Class_Model::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'rosie-lounge' ) ), 403 );
		}
		$size = isset( $_POST['size'] ) ? absint( $_POST['size'] ) : 0;
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( ! $size ) {
			wp_send_json_error( array( 'message' => __( 'That file looks empty.', 'rosie-lounge' ) ), 400 );
		}

		$title  = get_the_title( $post_id );
		$upload = Rosie_Lounge_Cloudflare::create_upload( $size, $title ? $title : $name );
		if ( is_wp_error( $upload ) ) {
			wp_send_json_error( array( 'message' => $upload->get_error_message() ), 502 );
		}

		Rosie_Lounge_Class_Model::save_video(
			$post_id,
			array(
				'uid'    => $upload['uid'],
				'status' => 'uploading',
			)
		);
		Rosie_Lounge_Log::write( 'cloudflare', sprintf( 'Class %d: upload started by user %d (%d bytes).', $post_id, get_current_user_id(), $size ) );

		wp_send_json_success(
			array(
				'uploadUrl' => $upload['upload_url'],
				'uid'       => $upload['uid'],
			)
		);
	}

	/**
	 * AJAX: refresh the video status from Cloudflare.
	 */
	public function ajax_refresh_video() {
		check_ajax_referer( 'rosie_lounge_ajax', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || Rosie_Lounge_Class_Model::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'rosie-lounge' ) ), 403 );
		}
		$lock  = ! empty( $_POST['lock'] );
		$video = $this->sync_video( $post_id, $lock );
		if ( is_wp_error( $video ) ) {
			wp_send_json_error( array( 'message' => $video->get_error_message() ), 502 );
		}
		wp_send_json_success(
			array(
				'status'    => $video['status'],
				'duration'  => Rosie_Lounge_Class_Model::format_length( (int) $video['duration'] ),
				'thumbnail' => esc_url_raw( 'ready' === $video['status'] ? Rosie_Lounge_Cloudflare::thumbnail_url( $video['uid'], 360 ) : '' ),
			)
		);
	}

	/**
	 * Editor notices: missing Cloudflare or Fluent, and announce problems.
	 */
	public function notices() {
		$screen = get_current_screen();
		if ( ! $screen || Rosie_Lounge_Class_Model::POST_TYPE !== $screen->post_type ) {
			return;
		}
		if ( ! Rosie_Lounge_Cloudflare::is_configured() && current_user_can( 'manage_options' ) ) {
			$url = admin_url( 'edit.php?post_type=' . Rosie_Lounge_Class_Model::POST_TYPE . '&page=' . Rosie_Lounge_Settings::SLUG );
			printf(
				'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'Cloudflare Stream is not connected, so videos cannot be uploaded yet.', 'rosie-lounge' ),
				esc_url( $url ),
				esc_html__( 'Connect it', 'rosie-lounge' )
			);
		}
		if ( ! Rosie_Lounge_Access::fluent_active() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'FluentCommunity is not active. Classes are visible only to people who can edit them.', 'rosie-lounge' ) . '</p></div>';
		}
	}

	/**
	 * List table columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['rosie_lounge_video']  = __( 'Video', 'rosie-lounge' );
				$new['rosie_lounge_spaces'] = __( 'Who can watch', 'rosie-lounge' );
			}
		}
		return $new;
	}

	/**
	 * List table values.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Class ID.
	 */
	public function column_value( $column, $post_id ) {
		if ( 'rosie_lounge_video' === $column ) {
			$status = Rosie_Lounge_Class_Model::get_status( $post_id );
			$labels = array(
				'none'       => __( 'No video', 'rosie-lounge' ),
				'uploading'  => __( 'Uploading', 'rosie-lounge' ),
				'processing' => __( 'Processing', 'rosie-lounge' ),
				'ready'      => __( 'Ready', 'rosie-lounge' ),
				'error'      => __( 'Error', 'rosie-lounge' ),
			);
			$label  = isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
			$length = Rosie_Lounge_Class_Model::format_length( Rosie_Lounge_Class_Model::get_duration( $post_id ) );
			echo esc_html( $length ? $label . ', ' . $length : $label );
		}
		if ( 'rosie_lounge_spaces' === $column ) {
			$names = array();
			$ids   = Rosie_Lounge_Class_Model::get_space_ids( $post_id );
			foreach ( Rosie_Lounge_Access::get_spaces() as $space ) {
				if ( in_array( absint( $space['id'] ), $ids, true ) ) {
					$names[] = $space['title'];
				}
			}
			echo esc_html( $names ? implode( ', ', $names ) : __( 'Nobody yet', 'rosie-lounge' ) );
		}
	}
}
