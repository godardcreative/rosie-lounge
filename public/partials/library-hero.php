<?php
/**
 * Library header band.
 *
 * @package Rosie_Lounge
 * @var array $atts
 * @var bool  $hero
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! $hero ) {
	return;
}
?>
<header class="rl-hero">
	<div class="rl-hero__inner">
		<?php if ( '' !== trim( (string) $atts['eyebrow'] ) ) : ?>
			<p class="rl-hero__eyebrow"><?php echo esc_html( $atts['eyebrow'] ); ?></p>
		<?php endif; ?>
		<h1 class="rl-hero__title"><?php echo esc_html( $atts['title'] ); ?></h1>
		<?php if ( '' !== trim( (string) $atts['intro'] ) ) : ?>
			<p class="rl-hero__intro"><?php echo esc_html( $atts['intro'] ); ?></p>
		<?php endif; ?>
	</div>
</header>
