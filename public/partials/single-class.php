<?php
/**
 * Template for one class: the theme's header and footer around the plugin's class page.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

get_header();

global $rosie_lounge_public;
?>
<div id="main-content" class="rl-main">
	<?php
	while ( have_posts() ) :
		the_post();
		if ( $rosie_lounge_public instanceof Rosie_Lounge_Public ) {
			$rosie_lounge_public->render_class( get_the_ID() );
		}
	endwhile;
	?>
</div>
<?php
get_footer();
