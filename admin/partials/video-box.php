<?php
/**
 * Class video meta box.
 *
 * @package Rosie_Lounge
 * @var WP_Post $post
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$rosie_lounge_uid      = Rosie_Lounge_Class_Model::get_uid( $post->ID );
$rosie_lounge_status   = Rosie_Lounge_Class_Model::get_status( $post->ID );
$rosie_lounge_thumb    = Rosie_Lounge_Class_Model::get_thumbnail( $post->ID );
$rosie_lounge_length   = Rosie_Lounge_Class_Model::format_length( Rosie_Lounge_Class_Model::get_duration( $post->ID ) );
$rosie_lounge_is_saved = 'auto-draft' !== $post->post_status;

wp_nonce_field( 'rosie_lounge_save_meta_' . $post->ID, 'rosie_lounge_meta_nonce' );
?>
<div class="rosie-lounge-video" data-post-id="<?php echo esc_attr( $post->ID ); ?>" data-status="<?php echo esc_attr( $rosie_lounge_status ); ?>" data-saved="<?php echo $rosie_lounge_is_saved ? '1' : '0'; ?>">

	<div class="rosie-lounge-video__preview">
		<?php if ( $rosie_lounge_thumb ) : ?>
			<img src="<?php echo esc_url( $rosie_lounge_thumb ); ?>" alt="" class="rosie-lounge-video__thumb" />
		<?php else : ?>
			<div class="rosie-lounge-video__thumb rosie-lounge-video__thumb--empty"><?php esc_html_e( 'No video yet', 'rosie-lounge' ); ?></div>
		<?php endif; ?>
		<p class="rosie-lounge-video__status" aria-live="polite">
			<?php
			$rosie_lounge_labels = array(
				'none'       => __( 'Choose a video file to upload.', 'rosie-lounge' ),
				'uploading'  => __( 'An upload was started. If it stopped, choose the same file again.', 'rosie-lounge' ),
				'processing' => __( 'Cloudflare is preparing the video.', 'rosie-lounge' ),
				'ready'      => __( 'Ready to watch.', 'rosie-lounge' ),
				'error'      => __( 'Cloudflare could not process this video. Try uploading it again.', 'rosie-lounge' ),
			);
			echo esc_html( isset( $rosie_lounge_labels[ $rosie_lounge_status ] ) ? $rosie_lounge_labels[ $rosie_lounge_status ] : '' );
			if ( $rosie_lounge_length ) {
				echo ' ' . esc_html( $rosie_lounge_length );
			}
			?>
		</p>
	</div>

	<div class="rosie-lounge-video__upload">
		<label class="button button-primary" for="rosie-lounge-file">
			<?php echo $rosie_lounge_uid ? esc_html__( 'Replace video', 'rosie-lounge' ) : esc_html__( 'Upload video', 'rosie-lounge' ); ?>
		</label>
		<input type="file" id="rosie-lounge-file" accept="video/*" class="screen-reader-text" <?php disabled( ! Rosie_Lounge_Cloudflare::is_configured() ); ?> />
		<button type="button" class="button rosie-lounge-video__refresh" <?php disabled( ! $rosie_lounge_uid ); ?>><?php esc_html_e( 'Check status', 'rosie-lounge' ); ?></button>
		<progress class="rosie-lounge-video__progress" max="100" value="0" hidden></progress>
		<p class="description"><?php esc_html_e( 'The file goes straight to Cloudflare. Keep this tab open until the bar fills. If it stops, choose the same file again and it picks up where it left off.', 'rosie-lounge' ); ?></p>
	</div>

	<div class="rosie-lounge-video__drive">
		<p>
			<label for="rosie-lounge-drive"><strong><?php esc_html_e( 'Or copy it from Google Drive', 'rosie-lounge' ); ?></strong></label><br />
			<input type="url" id="rosie-lounge-drive" class="large-text" placeholder="https://drive.google.com/file/d/…" autocomplete="off" spellcheck="false" />
		</p>
		<p>
			<button type="button" class="button rosie-lounge-video__drive-go" <?php disabled( ! Rosie_Lounge_Cloudflare::is_configured() ); ?>><?php esc_html_e( 'Copy from Drive', 'rosie-lounge' ); ?></button>
		</p>
		<p class="description"><?php esc_html_e( 'Best for long classes. Put the video in Drive, set it (or its folder) to Anyone with the link, and paste the link here. Cloudflare copies it straight from Google, so this page can be closed.', 'rosie-lounge' ); ?></p>
	</div>

	<details class="rosie-lounge-video__existing">
		<summary><?php esc_html_e( 'Use a video already in Cloudflare', 'rosie-lounge' ); ?></summary>
		<p>
			<label for="rosie_lounge_video_uid"><?php esc_html_e( 'Cloudflare video ID', 'rosie-lounge' ); ?></label><br />
			<input type="text" id="rosie_lounge_video_uid" name="rosie_lounge_video_uid" class="regular-text code" value="<?php echo esc_attr( $rosie_lounge_uid ); ?>" pattern="[a-fA-F0-9]{32}" autocomplete="off" />
		</p>
		<p class="description"><?php esc_html_e( 'Saving locks the video so it only plays here, for members.', 'rosie-lounge' ); ?></p>
	</details>
</div>
