<?php
/**
 * Library markup.
 *
 * @package Rosie_Lounge
 * @var WP_Post[] $classes
 * @var array     $active
 * @var string    $length
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$rosie_lounge_labels  = array(
	'system'    => __( 'System', 'rosie-lounge' ),
	'level'     => __( 'Level', 'rosie-lounge' ),
	'apparatus' => __( 'Apparatus', 'rosie-lounge' ),
	'focus'     => __( 'Focus', 'rosie-lounge' ),
);
$rosie_lounge_lengths = array(
	'under-20' => __( 'Under 20 min', 'rosie-lounge' ),
	'20-40'    => __( '20 to 40 min', 'rosie-lounge' ),
	'40-plus'  => __( '40 min or more', 'rosie-lounge' ),
);
$rosie_lounge_base    = remove_query_arg( array( 'rl_system', 'rl_level', 'rl_apparatus', 'rl_focus', 'rl_length' ) );
?>
<div class="rosie-lounge-library">
	<form class="rosie-lounge-filters" method="get" action="<?php echo esc_url( $rosie_lounge_base ); ?>">
		<?php foreach ( $this->filters() as $rosie_lounge_key => $rosie_lounge_tax ) : ?>
			<?php $rosie_lounge_terms = self::filter_terms( $rosie_lounge_tax ); ?>
			<?php if ( $rosie_lounge_terms ) : ?>
				<label>
					<span><?php echo esc_html( $rosie_lounge_labels[ $rosie_lounge_key ] ); ?></span>
					<select name="rl_<?php echo esc_attr( $rosie_lounge_key ); ?>" onchange="this.form.submit()">
						<option value=""><?php esc_html_e( 'Any', 'rosie-lounge' ); ?></option>
						<?php foreach ( $rosie_lounge_terms as $rosie_lounge_term ) : ?>
							<option value="<?php echo esc_attr( $rosie_lounge_term->slug ); ?>" <?php selected( isset( $active[ $rosie_lounge_key ] ) ? $active[ $rosie_lounge_key ] : '', $rosie_lounge_term->slug ); ?>><?php echo esc_html( $rosie_lounge_term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
		<?php endforeach; ?>
		<label>
			<span><?php esc_html_e( 'Length', 'rosie-lounge' ); ?></span>
			<select name="rl_length" onchange="this.form.submit()">
				<option value=""><?php esc_html_e( 'Any', 'rosie-lounge' ); ?></option>
				<?php foreach ( $rosie_lounge_lengths as $rosie_lounge_value => $rosie_lounge_label ) : ?>
					<option value="<?php echo esc_attr( $rosie_lounge_value ); ?>" <?php selected( $length, $rosie_lounge_value ); ?>><?php echo esc_html( $rosie_lounge_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<noscript><button type="submit"><?php esc_html_e( 'Filter', 'rosie-lounge' ); ?></button></noscript>
		<?php if ( $active || $length ) : ?>
			<a class="rosie-lounge-filters__clear" href="<?php echo esc_url( $rosie_lounge_base ); ?>"><?php esc_html_e( 'Clear', 'rosie-lounge' ); ?></a>
		<?php endif; ?>
	</form>

	<?php if ( ! $classes ) : ?>
		<p class="rosie-lounge-note">
			<?php
			echo ( $active || $length )
				? esc_html__( 'No classes match those filters yet.', 'rosie-lounge' )
				: esc_html__( 'Your classes will appear here as Rosie adds them.', 'rosie-lounge' );
			?>
		</p>
	<?php else : ?>
		<ul class="rosie-lounge-grid">
			<?php foreach ( $classes as $rosie_lounge_class ) : ?>
				<?php
				$rosie_lounge_thumb  = Rosie_Lounge_Class_Model::get_thumbnail( $rosie_lounge_class->ID );
				$rosie_lounge_len    = Rosie_Lounge_Class_Model::format_length( Rosie_Lounge_Class_Model::get_duration( $rosie_lounge_class->ID ) );
				$rosie_lounge_levels = get_the_terms( $rosie_lounge_class->ID, Rosie_Lounge_Class_Model::TAX_LEVEL );
				?>
				<li class="rosie-lounge-card">
					<a href="<?php echo esc_url( get_permalink( $rosie_lounge_class ) ); ?>">
						<?php if ( $rosie_lounge_thumb ) : ?>
							<img src="<?php echo esc_url( $rosie_lounge_thumb ); ?>" alt="" loading="lazy" />
						<?php else : ?>
							<span class="rosie-lounge-card__placeholder" aria-hidden="true"></span>
						<?php endif; ?>
						<span class="rosie-lounge-card__title"><?php echo esc_html( get_the_title( $rosie_lounge_class ) ); ?></span>
						<span class="rosie-lounge-card__meta">
							<?php
							$rosie_lounge_bits = array();
							if ( $rosie_lounge_len ) {
								$rosie_lounge_bits[] = $rosie_lounge_len;
							}
							if ( is_array( $rosie_lounge_levels ) && $rosie_lounge_levels ) {
								$rosie_lounge_bits[] = $rosie_lounge_levels[0]->name;
							}
							echo esc_html( implode( ' · ', $rosie_lounge_bits ) );
							?>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
