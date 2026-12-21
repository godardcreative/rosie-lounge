<?php
/**
 * Class page body.
 *
 * @package Rosie_Lounge
 * @var int  $post_id
 * @var int  $user_id
 * @var bool $can_watch
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$rosie_lounge_back = $this->library_url();
?>
<div class="rl rl-class">
	<?php if ( $rosie_lounge_back ) : ?>
		<a class="rl-back" href="<?php echo esc_url( $rosie_lounge_back ); ?>">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
			<?php esc_html_e( 'Movement Library', 'rosie-lounge' ); ?>
		</a>
	<?php endif; ?>

	<?php if ( $can_watch ) : ?>
		<?php echo $this->player( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in player(). ?>
	<?php endif; ?>

	<div class="rl-class__body">
		<h1 class="rl-class__title"><?php echo esc_html( get_the_title( $post_id ) ); ?></h1>

		<?php if ( $can_watch ) : ?>
			<?php $rosie_lounge_pills = $this->class_pills( $post_id ); ?>
			<?php if ( $rosie_lounge_pills ) : ?>
				<ul class="rl-tags">
					<?php foreach ( $rosie_lounge_pills as $rosie_lounge_pill ) : ?>
						<li class="rl-tag"><?php echo esc_html( $rosie_lounge_pill ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="rl-class__note">
				<?php echo $this->note_html( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content output. ?>
			</div>
		<?php elseif ( $user_id ) : ?>
			<?php echo $this->members_message(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in members_message(). ?>
		<?php else : ?>
			<?php echo $this->locked_message( (string) get_permalink( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in locked_message(). ?>
		<?php endif; ?>
	</div>
</div>
