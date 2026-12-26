<?php
/**
 * Settings page markup.
 *
 * @package Rosie_Lounge
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$rosie_lounge_constants = Rosie_Lounge_Cloudflare::uses_constants();
$rosie_lounge_has_token = '' !== (string) get_option( 'rosie_lounge_cf_api_token', '' ) || $rosie_lounge_constants;
$rosie_lounge_library   = absint( get_option( 'rosie_lounge_library_page', 0 ) );
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Movement Library Settings', 'rosie-lounge' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'rosie-lounge' ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! Rosie_Lounge_Access::fluent_active() ) : ?>
		<div class="notice notice-warning"><p><?php esc_html_e( 'FluentCommunity is not active. Until it is, only people who can edit classes can watch them.', 'rosie-lounge' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="rosie_lounge_save_settings" />
		<?php wp_nonce_field( 'rosie_lounge_save_settings', 'rosie_lounge_nonce' ); ?>

		<h2><?php esc_html_e( 'Cloudflare Stream', 'rosie-lounge' ); ?></h2>
		<?php $rosie_lounge_check = Rosie_Lounge_Cloudflare::check_connection(); ?>
		<?php if ( true === $rosie_lounge_check ) : ?>
			<div class="notice notice-success inline"><p><strong><?php esc_html_e( 'Connected to Cloudflare Stream.', 'rosie-lounge' ); ?></strong></p></div>
		<?php elseif ( is_wp_error( $rosie_lounge_check ) && 'rosie_lounge_not_configured' === $rosie_lounge_check->get_error_code() ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Not connected yet. Add the account ID and API token below.', 'rosie-lounge' ); ?></p></div>
		<?php else : ?>
			<div class="notice notice-error inline"><p>
				<?php
				/* translators: %s: Cloudflare's error message. */
				printf( esc_html__( 'Cloudflare refused the connection: %s', 'rosie-lounge' ), esc_html( is_wp_error( $rosie_lounge_check ) ? $rosie_lounge_check->get_error_message() : '' ) );
				?>
			</p></div>
		<?php endif; ?>

		<?php if ( $rosie_lounge_constants ) : ?>
			<p><?php esc_html_e( 'The account ID and API token are set in wp-config.php, so they cannot be changed here.', 'rosie-lounge' ); ?></p>
		<?php endif; ?>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="rosie_lounge_cf_account_id"><?php esc_html_e( 'Account ID', 'rosie-lounge' ); ?></label></th>
				<td>
					<input name="rosie_lounge_cf_account_id" id="rosie_lounge_cf_account_id" type="text" class="regular-text code"
						value="<?php echo esc_attr( Rosie_Lounge_Cloudflare::account_id() ); ?>" <?php disabled( $rosie_lounge_constants ); ?> autocomplete="off" />
					<p class="description"><?php esc_html_e( 'In Cloudflare, open Stream. The account ID is in the right-hand column.', 'rosie-lounge' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="rosie_lounge_cf_api_token"><?php esc_html_e( 'API token', 'rosie-lounge' ); ?></label></th>
				<td>
					<input name="rosie_lounge_cf_api_token" id="rosie_lounge_cf_api_token" type="password" class="regular-text code"
						value="" placeholder="<?php echo $rosie_lounge_has_token ? esc_attr__( 'Saved. Leave blank to keep it.', 'rosie-lounge' ) : ''; ?>" <?php disabled( $rosie_lounge_constants ); ?> autocomplete="new-password" />
					<p class="description"><?php esc_html_e( 'A token with only the Stream: Edit permission, for this one account.', 'rosie-lounge' ); ?></p>
					<?php if ( $rosie_lounge_has_token && ! $rosie_lounge_constants ) : ?>
						<label><input type="checkbox" name="rosie_lounge_cf_clear_token" value="1" /> <?php esc_html_e( 'Remove the saved token', 'rosie-lounge' ); ?></label>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="rosie_lounge_cf_customer_code"><?php esc_html_e( 'Customer subdomain code', 'rosie-lounge' ); ?></label></th>
				<td>
					<input name="rosie_lounge_cf_customer_code" id="rosie_lounge_cf_customer_code" type="text" class="regular-text code"
						value="<?php echo esc_attr( (string) get_option( 'rosie_lounge_cf_customer_code', '' ) ); ?>" autocomplete="off" />
					<p class="description"><?php esc_html_e( 'Optional. The part after customer- in a Stream embed address. Leave blank to use the default player address.', 'rosie-lounge' ); ?></p>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Library page', 'rosie-lounge' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="rosie_lounge_library_page"><?php esc_html_e( 'Page with the library', 'rosie-lounge' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 'rosie_lounge_library_page',
							'id'                => 'rosie_lounge_library_page',
							'selected'          => $rosie_lounge_library, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							'show_option_none'  => esc_html__( 'Choose a page', 'rosie-lounge' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							'option_none_value' => '0',
							'post_status'       => array( 'publish', 'draft', 'private', 'pending' ),
						)
					);
					?>
					<p class="description"><?php esc_html_e( 'Put the shortcode [rosie_lounge_library] on this page. Class pages link back to it.', 'rosie-lounge' ); ?></p>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Lounge announcements', 'rosie-lounge' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Post new classes in', 'rosie-lounge' ); ?></th>
				<td>
					<?php $rosie_lounge_announce = Rosie_Lounge_Feed::announce_spaces(); ?>
					<?php foreach ( Rosie_Lounge_Access::get_spaces() as $rosie_lounge_space ) : ?>
						<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="rosie_lounge_announce_spaces[]" value="<?php echo esc_attr( $rosie_lounge_space['id'] ); ?>" <?php checked( in_array( absint( $rosie_lounge_space['id'] ), $rosie_lounge_announce, true ) ); ?> /> <?php echo esc_html( $rosie_lounge_space['title'] ); ?></label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'Members of every space checked on a class can still watch it. This only decides where the post appears. Leave all unchecked to post in every space the class is in.', 'rosie-lounge' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="rosie_lounge_announce_author"><?php esc_html_e( 'Posted by', 'rosie-lounge' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_users(
						array(
							'name'              => 'rosie_lounge_announce_author',
							'id'                => 'rosie_lounge_announce_author',
							'selected'          => Rosie_Lounge_Feed::announce_author(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							'capability'        => array( 'publish_posts' ),
							'show_option_none'  => esc_html__( 'Whoever made the class', 'rosie-lounge' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							'option_none_value' => '0',
						)
					);
					?>
					<p class="description"><?php esc_html_e( 'They must be a member of the space, or the post is skipped and logged.', 'rosie-lounge' ); ?></p>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Phone upload page', 'rosie-lounge' ); ?></h2>
		<p>
			<?php esc_html_e( 'Rosie can add a class from her phone at:', 'rosie-lounge' ); ?>
			<a href="<?php echo esc_url( Rosie_Lounge_Studio::url() ); ?>"><?php echo esc_html( Rosie_Lounge_Studio::url() ); ?></a>
		</p>
		<p class="description"><?php esc_html_e( 'On an iPhone, open it in Safari, tap Share, then Add to Home Screen. Only people who can publish can use it.', 'rosie-lounge' ); ?></p>

		<?php submit_button( __( 'Save settings', 'rosie-lounge' ) ); ?>
	</form>

	<hr />
	<?php $rosie_lounge_join = Rosie_Lounge_Join::settings(); ?>
	<h2 id="rosie-lounge-join"><?php esc_html_e( 'Sign-up link', 'rosie-lounge' ); ?></h2>
	<p><?php esc_html_e( 'One private link Rosie can text or email. People who open it make an account and go straight into the spaces checked below. Registration stays closed everywhere else.', 'rosie-lounge' ); ?></p>
	<?php if ( $rosie_lounge_join['enabled'] && Rosie_Lounge_Join::url() ) : ?>
		<p><strong><?php esc_html_e( 'Link to share:', 'rosie-lounge' ); ?></strong><br />
			<input type="text" class="large-text code" readonly value="<?php echo esc_attr( Rosie_Lounge_Join::url() ); ?>" onfocus="this.select();" />
		</p>
	<?php elseif ( Rosie_Lounge_Join::url() ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'The sign-up link is turned off. Anyone who opens it sees that it is not active.', 'rosie-lounge' ); ?></p></div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="rosie_lounge_save_join" />
		<?php wp_nonce_field( 'rosie_lounge_save_join', 'rosie_lounge_join_nonce' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Link is on', 'rosie-lounge' ); ?></th>
				<td><label><input type="checkbox" name="rosie_lounge_join_enabled" value="1" <?php checked( $rosie_lounge_join['enabled'] ); ?> /> <?php esc_html_e( 'People can sign up with the link', 'rosie-lounge' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'New members join', 'rosie-lounge' ); ?></th>
				<td>
					<?php foreach ( Rosie_Lounge_Access::get_spaces() as $rosie_lounge_space ) : ?>
						<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="rosie_lounge_join_spaces[]" value="<?php echo esc_attr( $rosie_lounge_space['id'] ); ?>" <?php checked( in_array( absint( $rosie_lounge_space['id'] ), $rosie_lounge_join['spaces'], true ) ); ?> /> <?php echo esc_html( $rosie_lounge_space['title'] ); ?></label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'New members land in the first space checked.', 'rosie-lounge' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'New link', 'rosie-lounge' ); ?></th>
				<td><label><input type="checkbox" name="rosie_lounge_join_renew" value="1" /> <?php esc_html_e( 'Replace the link. The old one stops working right away.', 'rosie-lounge' ); ?></label></td>
			</tr>
		</table>
		<?php submit_button( __( 'Save sign-up link', 'rosie-lounge' ), 'secondary' ); ?>
	</form>
</div>
