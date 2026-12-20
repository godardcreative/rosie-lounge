<?php
/**
 * Who-can-watch meta box.
 *
 * @package Rosie_Lounge
 * @var WP_Post $post
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$rosie_lounge_selected  = Rosie_Lounge_Class_Model::get_space_ids( $post->ID );
$rosie_lounge_announced = Rosie_Lounge_Class_Model::get_space_ids( $post->ID, Rosie_Lounge_Class_Model::META_ANNOUNCED );
$rosie_lounge_spaces    = Rosie_Lounge_Access::get_spaces();
$rosie_lounge_skip      = (bool) get_post_meta( $post->ID, Rosie_Lounge_Feed::META_OPT_OUT, true );
?>
<?php if ( ! Rosie_Lounge_Access::fluent_active() ) : ?>
	<p><?php esc_html_e( 'FluentCommunity is not active.', 'rosie-lounge' ); ?></p>
<?php elseif ( ! $rosie_lounge_spaces ) : ?>
	<p><?php esc_html_e( 'No community spaces yet. Create one in the Lounge first.', 'rosie-lounge' ); ?></p>
<?php else : ?>
	<p class="description"><?php esc_html_e( 'Members of any space checked here can watch this class.', 'rosie-lounge' ); ?></p>
	<ul class="rosie-lounge-spaces">
		<?php foreach ( $rosie_lounge_spaces as $rosie_lounge_space ) : ?>
			<?php $rosie_lounge_id = absint( $rosie_lounge_space['id'] ); ?>
			<li>
				<label>
					<input type="checkbox" name="rosie_lounge_spaces[]" value="<?php echo esc_attr( $rosie_lounge_id ); ?>" <?php checked( in_array( $rosie_lounge_id, $rosie_lounge_selected, true ) ); ?> />
					<?php echo esc_html( $rosie_lounge_space['title'] ); ?>
				</label>
				<?php if ( in_array( $rosie_lounge_id, $rosie_lounge_announced, true ) ) : ?>
					<span class="rosie-lounge-spaces__posted"><?php esc_html_e( 'posted', 'rosie-lounge' ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<p>
		<label>
			<input type="checkbox" name="rosie_lounge_announce" value="1" <?php checked( ! $rosie_lounge_skip ); ?> />
			<?php esc_html_e( 'Post it in those spaces when it goes live', 'rosie-lounge' ); ?>
		</label>
	</p>
	<p class="description"><?php esc_html_e( 'The post goes up under the class author, once per space, after the video is ready. The author must belong to the space.', 'rosie-lounge' ); ?></p>
<?php endif; ?>
