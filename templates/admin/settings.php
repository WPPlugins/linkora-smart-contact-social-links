<?php
/**
 * Global settings.
 *
 * @package Linkora
 */

use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

$lkra_s = Store::settings();
?>
<div class="lkra-pagehead">
	<div>
		<h1 class="lkra-h1"><?php esc_html_e( 'Settings', 'linkora-smart-contact-social-links' ); ?></h1>
		<p class="lkra-lead"><?php esc_html_e( 'Options that apply to every widget.', 'linkora-smart-contact-social-links' ); ?></p>
	</div>
</div>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="linkora_save_settings">
	<?php wp_nonce_field( 'linkora_settings' ); ?>

	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Links', 'linkora-smart-contact-social-links' ); ?></h2>
		<div class="lkra-field lkra-field--toggle">
			<input type="hidden" name="s[nofollow]" value="0">
			<label class="lkra-switch"><input type="checkbox" class="lkra-switch__input" name="s[nofollow]" value="1" <?php checked( $lkra_s['nofollow'] ); ?>><span class="lkra-switch__track" aria-hidden="true"></span><span class="lkra-switch__label"><?php esc_html_e( 'Add rel="nofollow" to website links', 'linkora-smart-contact-social-links' ); ?></span></label>
			<p class="lkra-help"><?php esc_html_e( 'Tells search engines not to pass ranking to the linked sites. Off by default.', 'linkora-smart-contact-social-links' ); ?></p>
		</div>
	</section>

	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Privacy', 'linkora-smart-contact-social-links' ); ?></h2>
		<p class="lkra-help">
			<?php esc_html_e( 'Linkora stores no data about visitors: it records no clicks, sets no cookies, loads no third-party scripts and makes no requests to other servers. Your links, widget and settings are saved in your WordPress database only.', 'linkora-smart-contact-social-links' ); ?>
		</p>
	</section>

	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Uninstall', 'linkora-smart-contact-social-links' ); ?></h2>
		<div class="lkra-field lkra-field--toggle">
			<input type="hidden" name="s[delete_on_remove]" value="0">
			<label class="lkra-switch"><input type="checkbox" class="lkra-switch__input" name="s[delete_on_remove]" value="1" <?php checked( $lkra_s['delete_on_remove'] ); ?>><span class="lkra-switch__track" aria-hidden="true"></span><span class="lkra-switch__label"><?php esc_html_e( 'Delete all Linkora data when the plugin is deleted', 'linkora-smart-contact-social-links' ); ?></span></label>
			<p class="lkra-help"><?php esc_html_e( 'Off by default, so a reinstall keeps your links. Deactivating never deletes data.', 'linkora-smart-contact-social-links' ); ?></p>
		</div>
	</section>

	<p><button type="submit" class="lkra-btn lkra-btn--primary"><?php esc_html_e( 'Save settings', 'linkora-smart-contact-social-links' ); ?></button></p>
</form>

<?php
/**
 * Fires after Linkora's settings form. Extensions print their own settings
 * section here, with their own form, nonce and option.
 */
do_action( 'linkora_settings_after' );
