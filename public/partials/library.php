<?php
/**
 * Library: filters and grid.
 *
 * @package Rosie_Lounge
 * @var WP_Post[] $classes
 * @var array     $active
 * @var string    $length
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$rosie_lounge_base   = remove_query_arg( array( 'rl_system', 'rl_level', 'rl_apparatus', 'rl_focus', 'rl_length' ) );
$rosie_lounge_labels = $this->filter_labels();
$rosie_lounge_count  = count( $classes );
$rosie_lounge_any    = $active || $length;
?>
<div class="rl-library">
	<form class="rl-filters" method="get" action="<?php echo esc_url( $rosie_lounge_base ); ?>">
		<details class="rl-filters__more" open>
			<summary class="rl-filters__toggle">
				<?php esc_html_e( 'Filters: system, level, apparatus, focus', 'rosie-lounge' ); ?>
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
			</summary>
			<div class="rl-filters__selects">
				<?php foreach ( $this->filters() as $rosie_lounge_key => $rosie_lounge_tax ) : ?>
					<?php $rosie_lounge_terms = self::filter_terms( $rosie_lounge_tax ); ?>
					<?php if ( $rosie_lounge_terms ) : ?>
						<label class="rl-field">
							<span class="rl-field__label"><?php echo esc_html( $rosie_lounge_labels[ $rosie_lounge_key ] ); ?></span>
							<select class="rl-field__select" name="rl_<?php echo esc_attr( $rosie_lounge_key ); ?>" data-rl-autosubmit>
								<option value=""><?php esc_html_e( 'Any', 'rosie-lounge' ); ?></option>
								<?php foreach ( $rosie_lounge_terms as $rosie_lounge_term ) : ?>
									<option value="<?php echo esc_attr( $rosie_lounge_term->slug ); ?>" <?php selected( isset( $active[ $rosie_lounge_key ] ) ? $active[ $rosie_lounge_key ] : '', $rosie_lounge_term->slug ); ?>><?php echo esc_html( $rosie_lounge_term->name ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( $length ) : ?>
					<input type="hidden" name="rl_length" value="<?php echo esc_attr( $length ); ?>" />
				<?php endif; ?>
				<noscript><button type="submit" class="rl-button rl-button--small"><?php esc_html_e( 'Filter', 'rosie-lounge' ); ?></button></noscript>
			</div>
		</details>

		<div class="rl-field rl-field--pills">
			<span class="rl-field__label" id="rl-length-label"><?php esc_html_e( 'Length', 'rosie-lounge' ); ?></span>
			<div class="rl-pills" role="group" aria-labelledby="rl-length-label">
				<?php foreach ( $this->length_options() as $rosie_lounge_value => $rosie_lounge_label ) : ?>
					<?php $rosie_lounge_on = ( (string) $rosie_lounge_value === $length ); ?>
					<a class="rl-pill<?php echo $rosie_lounge_on ? ' is-active' : ''; ?>" href="<?php echo esc_url( $this->length_url( (string) $rosie_lounge_value ) ); ?>" <?php echo $rosie_lounge_on ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $rosie_lounge_label ); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
	</form>

	<p class="rl-count">
		<?php
		/* translators: %d: number of classes. */
		echo esc_html( sprintf( _n( '%d class', '%d classes', $rosie_lounge_count, 'rosie-lounge' ), $rosie_lounge_count ) );
		?>
		<?php if ( $rosie_lounge_any ) : ?>
			<a class="rl-count__clear" href="<?php echo esc_url( $rosie_lounge_base ); ?>"><?php esc_html_e( 'Clear filters', 'rosie-lounge' ); ?></a>
		<?php endif; ?>
	</p>

	<?php if ( ! $classes ) : ?>
		<p class="rl-empty">
			<?php
			echo $rosie_lounge_any
				? esc_html__( 'No classes match those filters yet.', 'rosie-lounge' )
				: esc_html__( 'Your classes will appear here as Rosie adds them.', 'rosie-lounge' );
			?>
		</p>
	<?php else : ?>
		<ul class="rl-grid">
			<?php foreach ( $classes as $rosie_lounge_class ) : ?>
				<?php
				$rosie_lounge_thumb = Rosie_Lounge_Class_Model::get_thumbnail( $rosie_lounge_class->ID );
				$rosie_lounge_len   = Rosie_Lounge_Class_Model::format_length( Rosie_Lounge_Class_Model::get_duration( $rosie_lounge_class->ID ) );
				$rosie_lounge_tags  = $this->card_tags( $rosie_lounge_class->ID );
				?>
				<li class="rl-card">
					<a class="rl-card__link" href="<?php echo esc_url( get_permalink( $rosie_lounge_class ) ); ?>">
						<span class="rl-card__media">
							<?php if ( $rosie_lounge_thumb ) : ?>
								<img src="<?php echo esc_url( add_query_arg( 'height', 480, $rosie_lounge_thumb ) ); ?>" alt="" loading="lazy" decoding="async" />
							<?php endif; ?>
							<?php if ( $rosie_lounge_len ) : ?>
								<span class="rl-card__length"><?php echo esc_html( $rosie_lounge_len ); ?></span>
							<?php endif; ?>
						</span>
						<span class="rl-card__title"><?php echo esc_html( get_the_title( $rosie_lounge_class ) ); ?></span>
						<?php if ( $rosie_lounge_tags ) : ?>
							<span class="rl-card__tags"><?php echo esc_html( implode( ' · ', $rosie_lounge_tags ) ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
