<?php
/**
 * Phone upload page markup. Stands alone, outside the theme.
 *
 * @package Rosie_Lounge
 * @var array $data
 * @var array $terms
 * @var array $spaces
 * @var int[] $selected
 * @var int[] $not_in
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$rosie_lounge_icon = get_site_icon_url( 180 );
$rosie_lounge_ver  = rawurlencode( ROSIE_LOUNGE_VERSION );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#e34441">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?php esc_attr_e( 'Add a class', 'rosie-lounge' ); ?>">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<?php if ( $rosie_lounge_icon ) : ?>
<link rel="apple-touch-icon" href="<?php echo esc_url( $rosie_lounge_icon ); ?>">
<link rel="icon" href="<?php echo esc_url( $rosie_lounge_icon ); ?>">
<?php endif; ?>
<title><?php esc_html_e( 'Add a class', 'rosie-lounge' ); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Serif+Text&family=Jost:wght@300;400;500&display=swap"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- standalone page, no wp_head. ?>
<link rel="stylesheet" href="<?php echo esc_url( ROSIE_LOUNGE_URL . 'public/css/studio.css?ver=' . $rosie_lounge_ver ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet ?>
</head>
<body class="rls">
<header class="rls-head">
	<p class="rls-head__eyebrow"><?php esc_html_e( "Rosie's Movement Lounge", 'rosie-lounge' ); ?></p>
	<h1 class="rls-head__title"><?php esc_html_e( 'Add a class', 'rosie-lounge' ); ?></h1>
</header>

<main class="rls-main">
	<?php if ( ! $data['configured'] ) : ?>
		<p class="rls-alert"><?php esc_html_e( 'Cloudflare is not connected yet, so videos cannot be uploaded. Andrea can fix this under Movement Lounge, Settings.', 'rosie-lounge' ); ?></p>
	<?php endif; ?>

	<form class="rls-form" id="rls-form" novalidate>
		<section class="rls-step">
			<label class="rls-label" for="rls-title"><?php esc_html_e( 'Class name', 'rosie-lounge' ); ?></label>
			<input class="rls-input" id="rls-title" name="title" type="text" autocomplete="off" autocapitalize="sentences" enterkeyhint="done" placeholder="<?php esc_attr_e( 'Saturday mat flow', 'rosie-lounge' ); ?>" required>
		</section>

		<fieldset class="rls-step">
			<legend class="rls-label"><?php esc_html_e( 'Video', 'rosie-lounge' ); ?></legend>
			<div class="rls-source" role="radiogroup">
				<label class="rls-chip"><input type="radio" name="source" value="drive" checked><span><?php esc_html_e( 'From Google Drive', 'rosie-lounge' ); ?></span></label>
				<label class="rls-chip"><input type="radio" name="source" value="phone"><span><?php esc_html_e( 'From this phone', 'rosie-lounge' ); ?></span></label>
			</div>

			<div class="rls-panel" id="rls-panel-drive">
				<input class="rls-input" id="rls-drive" name="drive_link" type="url" inputmode="url" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Paste the Drive link', 'rosie-lounge' ); ?>" aria-label="<?php esc_attr_e( 'Google Drive link', 'rosie-lounge' ); ?>">
				<p class="rls-hint"><?php esc_html_e( 'In the Drive app, tap the three dots on the video, then Copy link. The Lounge uploads folder must be set to Anyone with the link.', 'rosie-lounge' ); ?></p>
			</div>

			<div class="rls-panel" id="rls-panel-phone" hidden>
				<label class="rls-picker" for="rls-file">
					<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="15" height="14" rx="2"/><path d="M17 10l5-3v10l-5-3z"/></svg>
					<span class="rls-picker__text" id="rls-file-text"><?php esc_html_e( 'Choose a video', 'rosie-lounge' ); ?></span>
				</label>
				<input class="rls-file" id="rls-file" type="file" accept="video/*" aria-label="<?php esc_attr_e( 'Video file', 'rosie-lounge' ); ?>">
				<p class="rls-hint" id="rls-file-meta" hidden></p>
			</div>
		</fieldset>

		<?php foreach ( $terms as $rosie_lounge_tax => $rosie_lounge_group ) : ?>
			<fieldset class="rls-step rls-chips" data-tax="<?php echo esc_attr( $rosie_lounge_tax ); ?>" data-multi="<?php echo $rosie_lounge_group['multi'] ? '1' : '0'; ?>">
				<legend class="rls-label"><?php echo esc_html( $rosie_lounge_group['label'] ); ?> <span class="rls-optional"><?php echo $rosie_lounge_group['multi'] ? esc_html__( 'pick any', 'rosie-lounge' ) : esc_html__( 'optional', 'rosie-lounge' ); ?></span></legend>
				<div class="rls-chips__row">
					<?php foreach ( $rosie_lounge_group['terms'] as $rosie_lounge_term ) : ?>
						<label class="rls-chip">
							<?php if ( $rosie_lounge_group['multi'] ) : ?>
								<input type="checkbox" name="terms[<?php echo esc_attr( $rosie_lounge_tax ); ?>][]" value="<?php echo esc_attr( $rosie_lounge_term->term_id ); ?>">
							<?php else : ?>
								<input type="radio" name="terms[<?php echo esc_attr( $rosie_lounge_tax ); ?>]" value="<?php echo esc_attr( $rosie_lounge_term->term_id ); ?>">
							<?php endif; ?>
							<span><?php echo esc_html( $rosie_lounge_term->name ); ?></span>
						</label>
					<?php endforeach; ?>
					<?php if ( $rosie_lounge_group['can_add'] ) : ?>
						<button type="button" class="rls-chip-add" aria-expanded="false"><?php esc_html_e( '+ New', 'rosie-lounge' ); ?></button>
					<?php endif; ?>
				</div>
				<?php if ( $rosie_lounge_group['can_add'] ) : ?>
					<div class="rls-new" hidden>
						<input class="rls-input rls-new__input" type="text" autocomplete="off" autocapitalize="words" enterkeyhint="done" maxlength="60"
							placeholder="<?php echo esc_attr( sprintf( /* translators: %s: group name, such as System. */ __( 'New %s', 'rosie-lounge' ), strtolower( $rosie_lounge_group['label'] ) ) ); ?>"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %s: group name, such as System. */ __( 'New %s', 'rosie-lounge' ), strtolower( $rosie_lounge_group['label'] ) ) ); ?>">
						<button type="button" class="rls-new__save"><?php esc_html_e( 'Add', 'rosie-lounge' ); ?></button>
					</div>
				<?php endif; ?>
			</fieldset>
		<?php endforeach; ?>

		<?php if ( $spaces ) : ?>
			<fieldset class="rls-step rls-chips">
				<legend class="rls-label"><?php esc_html_e( 'Who can watch', 'rosie-lounge' ); ?></legend>
				<div class="rls-chips__row">
					<?php foreach ( $spaces as $rosie_lounge_space ) : ?>
						<?php $rosie_lounge_sid = absint( $rosie_lounge_space['id'] ); ?>
						<label class="rls-chip">
							<input type="checkbox" name="spaces[]" value="<?php echo esc_attr( $rosie_lounge_sid ); ?>" <?php checked( in_array( $rosie_lounge_sid, $selected, true ) ); ?>>
							<span><?php echo esc_html( $rosie_lounge_space['title'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<?php if ( $not_in ) : ?>
					<p class="rls-hint"><?php esc_html_e( 'You are not a member of every space yet, so the Lounge post will skip those. Members can still watch.', 'rosie-lounge' ); ?></p>
				<?php endif; ?>
			</fieldset>
		<?php endif; ?>

		<fieldset class="rls-step">
			<legend class="rls-label"><?php esc_html_e( 'When it is ready', 'rosie-lounge' ); ?></legend>
			<label class="rls-option">
				<input type="radio" name="when" value="publish" checked>
				<span class="rls-option__body">
					<strong><?php esc_html_e( 'Go live', 'rosie-lounge' ); ?></strong>
					<span><?php esc_html_e( 'Members can watch, and it is posted in the Lounge.', 'rosie-lounge' ); ?></span>
				</span>
			</label>
			<label class="rls-option">
				<input type="radio" name="when" value="draft">
				<span class="rls-option__body">
					<strong><?php esc_html_e( 'Save as a draft', 'rosie-lounge' ); ?></strong>
					<span><?php esc_html_e( 'Nobody sees it until it is published from the dashboard.', 'rosie-lounge' ); ?></span>
				</span>
			</label>
		</fieldset>

		<p class="rls-error" id="rls-error" role="alert" hidden></p>
		<button class="rls-button" type="submit" id="rls-submit" <?php disabled( ! $data['configured'] ); ?>><?php esc_html_e( 'Upload', 'rosie-lounge' ); ?></button>
	</form>

	<section class="rls-progress" id="rls-progress" hidden aria-live="polite">
		<p class="rls-progress__title" id="rls-progress-title"></p>
		<div class="rls-bar"><span class="rls-bar__fill" id="rls-bar"></span></div>
		<p class="rls-progress__pct" id="rls-pct">0%</p>
		<p class="rls-progress__note" id="rls-note"></p>
	</section>

	<section class="rls-done" id="rls-done" hidden aria-live="polite">
		<svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 12.5l2.5 2.5L16 9.5"/></svg>
		<p class="rls-done__title" id="rls-done-title"></p>
		<p class="rls-done__note" id="rls-done-note"></p>
		<a class="rls-link" id="rls-view" href="#" hidden><?php esc_html_e( 'View the class', 'rosie-lounge' ); ?></a>
		<a class="rls-button rls-button--light" href="<?php echo esc_url( Rosie_Lounge_Studio::url() ); ?>"><?php esc_html_e( 'Add another class', 'rosie-lounge' ); ?></a>
	</section>
</main>

<script>window.RosieLoungeStudio = <?php echo wp_json_encode( $data ); ?>;</script>
<script src="<?php echo esc_url( ROSIE_LOUNGE_URL . 'admin/js/vendor/tus.min.js?ver=4.3.1' ); ?>"></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- standalone page, no wp_footer. ?>
<script src="<?php echo esc_url( ROSIE_LOUNGE_URL . 'public/js/studio.js?ver=' . $rosie_lounge_ver ); ?>"></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
</body>
</html>
