<?php
/**
 * Sign-up link page. Stands alone, outside the theme.
 *
 * @package Rosie_Lounge
 * @var string $state     form or closed.
 * @var array  $spaces    Space rows the person will join.
 * @var array  $errors    Messages to show.
 * @var array  $values    Values to fill back in.
 * @var string $login_url Login address that comes back here.
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$rosie_lounge_icon   = get_site_icon_url( 180 );
$rosie_lounge_ver    = rawurlencode( ROSIE_LOUNGE_VERSION );
$rosie_lounge_titles = wp_list_pluck( $spaces, 'title' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#e34441">
<?php if ( $rosie_lounge_icon ) : ?>
<link rel="icon" href="<?php echo esc_url( $rosie_lounge_icon ); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url( $rosie_lounge_icon ); ?>">
<?php endif; ?>
<title><?php esc_html_e( "Join Rosie's Movement Lounge", 'rosie-lounge' ); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Serif+Text&family=Jost:wght@300;400;500&display=swap"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- standalone page, no wp_head. ?>
<link rel="stylesheet" href="<?php echo esc_url( ROSIE_LOUNGE_URL . 'public/css/studio.css?ver=' . $rosie_lounge_ver ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet ?>
</head>
<body class="rls">
<header class="rls-head">
	<p class="rls-head__eyebrow"><?php esc_html_e( "Rosie's Movement Lounge", 'rosie-lounge' ); ?></p>
	<h1 class="rls-head__title"><?php esc_html_e( 'Join the Lounge', 'rosie-lounge' ); ?></h1>
</header>

<main class="rls-main">
	<?php if ( 'closed' === $state ) : ?>
		<p class="rls-done__title"><?php esc_html_e( 'This link is not active.', 'rosie-lounge' ); ?></p>
		<p class="rls-hint"><?php esc_html_e( 'Ask Rosie for the current sign-up link.', 'rosie-lounge' ); ?></p>
	<?php else : ?>
		<p class="rls-intro">
			<?php
			/* translators: %s: list of community space names. */
			printf( esc_html__( 'Make your account and you will go straight into %s.', 'rosie-lounge' ), esc_html( wp_sprintf( '%l', $rosie_lounge_titles ) ) );
			?>
		</p>

		<?php if ( $errors ) : ?>
			<div class="rls-error" role="alert">
				<?php foreach ( $errors as $rosie_lounge_error ) : ?>
					<p><?php echo esc_html( $rosie_lounge_error ); ?></p>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<form class="rls-form" method="post" novalidate>
			<?php wp_nonce_field( Rosie_Lounge_Join::NONCE, '_rl_join', false ); ?>
			<div class="rls-trap" aria-hidden="true">
				<label for="rls-website">Website</label>
				<input id="rls-website" name="website" type="text" tabindex="-1" autocomplete="off">
			</div>

			<section class="rls-step">
				<label class="rls-label" for="rls-first"><?php esc_html_e( 'First name', 'rosie-lounge' ); ?></label>
				<input class="rls-input" id="rls-first" name="first_name" type="text" autocomplete="given-name" value="<?php echo esc_attr( $values['first'] ); ?>" required>
			</section>
			<section class="rls-step">
				<label class="rls-label" for="rls-last"><?php esc_html_e( 'Last name', 'rosie-lounge' ); ?> <span class="rls-optional"><?php esc_html_e( 'optional', 'rosie-lounge' ); ?></span></label>
				<input class="rls-input" id="rls-last" name="last_name" type="text" autocomplete="family-name" value="<?php echo esc_attr( $values['last'] ); ?>">
			</section>
			<section class="rls-step">
				<label class="rls-label" for="rls-email"><?php esc_html_e( 'Email', 'rosie-lounge' ); ?></label>
				<input class="rls-input" id="rls-email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="off" spellcheck="false" value="<?php echo esc_attr( $values['email'] ); ?>" required>
			</section>
			<section class="rls-step">
				<label class="rls-label" for="rls-password"><?php esc_html_e( 'Password', 'rosie-lounge' ); ?></label>
				<input class="rls-input" id="rls-password" name="password" type="password" autocomplete="new-password" minlength="<?php echo esc_attr( Rosie_Lounge_Join::MIN_LENGTH ); ?>" required>
				<p class="rls-hint">
					<?php
					/* translators: %d: minimum password length. */
					printf( esc_html__( 'At least %d characters.', 'rosie-lounge' ), (int) Rosie_Lounge_Join::MIN_LENGTH );
					?>
				</p>
			</section>

			<button class="rls-button" type="submit"><?php esc_html_e( 'Join', 'rosie-lounge' ); ?></button>
		</form>

		<p class="rls-hint rls-center">
			<?php esc_html_e( 'Already have an account?', 'rosie-lounge' ); ?>
			<a class="rls-link" href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'Log in', 'rosie-lounge' ); ?></a>
		</p>
	<?php endif; ?>
</main>
</body>
</html>
