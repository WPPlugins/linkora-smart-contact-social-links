<?php
/**
 * Import / export and backups.
 *
 * @package Linkora
 */

use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

$lkra_backups = Store::backups();
$lkra_post    = admin_url( 'admin-post.php' );
?>
<div class="lkra-pagehead">
	<div>
		<h1 class="lkra-h1"><?php esc_html_e( 'Import / Export', 'linkora-smart-contact-social-links' ); ?></h1>
		<p class="lkra-lead"><?php esc_html_e( 'Back up your links and widgets as a JSON file, move them to another site or restore an earlier configuration.', 'linkora-smart-contact-social-links' ); ?></p>
	</div>
</div>

<div class="lkra-grid lkra-grid--2">
	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Export', 'linkora-smart-contact-social-links' ); ?></h2>
		<p><?php esc_html_e( 'Downloads all links, widgets and settings.', 'linkora-smart-contact-social-links' ); ?></p>
		<form method="post" action="<?php echo esc_url( $lkra_post ); ?>">
			<input type="hidden" name="action" value="linkora_export">
			<?php wp_nonce_field( 'linkora_export' ); ?>
			<button type="submit" class="lkra-btn lkra-btn--primary"><?php esc_html_e( 'Download JSON backup', 'linkora-smart-contact-social-links' ); ?></button>
		</form>
	</section>

	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Import', 'linkora-smart-contact-social-links' ); ?></h2>
		<form method="post" action="<?php echo esc_url( $lkra_post ); ?>" enctype="multipart/form-data" class="lkra-stack">
			<input type="hidden" name="action" value="linkora_import">
			<?php wp_nonce_field( 'linkora_import' ); ?>
			<label class="lkra-file">
				<input type="file" name="linkora_file" accept=".json,application/json" required>
			</label>
			<fieldset class="lkra-seg">
				<legend class="screen-reader-text"><?php esc_html_e( 'Import mode', 'linkora-smart-contact-social-links' ); ?></legend>
				<label class="lkra-seg__opt"><input type="radio" name="mode" value="replace" checked><span><?php esc_html_e( 'Replace everything', 'linkora-smart-contact-social-links' ); ?></span></label>
				<label class="lkra-seg__opt"><input type="radio" name="mode" value="merge"><span><?php esc_html_e( 'Add missing links only', 'linkora-smart-contact-social-links' ); ?></span></label>
			</fieldset>
			<p class="lkra-help"><?php esc_html_e( 'Every value is validated before saving. Custom SVG icons are sanitised. A backup is created automatically first.', 'linkora-smart-contact-social-links' ); ?></p>
			<div><button type="submit" class="lkra-btn"><?php esc_html_e( 'Import file', 'linkora-smart-contact-social-links' ); ?></button></div>
		</form>
	</section>
</div>

<section class="lkra-card">
	<h2 class="lkra-h2"><?php esc_html_e( 'Backups', 'linkora-smart-contact-social-links' ); ?></h2>
	<?php if ( ! $lkra_backups ) : ?>
		<p class="lkra-muted"><?php esc_html_e( 'No backups yet. Linkora keeps the last 5 configurations automatically before every import or reset.', 'linkora-smart-contact-social-links' ); ?></p>
	<?php else : ?>
		<table class="lkra-table">
			<thead><tr><th><?php esc_html_e( 'Date', 'linkora-smart-contact-social-links' ); ?></th><th><?php esc_html_e( 'Reason', 'linkora-smart-contact-social-links' ); ?></th><th><?php esc_html_e( 'Links', 'linkora-smart-contact-social-links' ); ?></th><th></th></tr></thead>
			<tbody>
				<?php foreach ( $lkra_backups as $lkra_b ) : ?>
					<tr>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $lkra_b['time'] ) ); ?></td>
						<td><?php echo esc_html( (string) $lkra_b['reason'] ); ?></td>
						<td><?php echo (int) count( (array) ( $lkra_b['payload']['links'] ?? array() ) ); ?></td>
						<td class="lkra-right">
							<form method="post" action="<?php echo esc_url( $lkra_post ); ?>">
								<input type="hidden" name="action" value="linkora_restore_backup">
								<input type="hidden" name="backup" value="<?php echo esc_attr( (string) $lkra_b['id'] ); ?>">
								<?php wp_nonce_field( 'linkora_restore_backup' ); ?>
								<button type="submit" class="lkra-btn lkra-btn--sm" data-lkra-confirm="<?php esc_attr_e( 'Restore this configuration? Your current one will be backed up first.', 'linkora-smart-contact-social-links' ); ?>"><?php esc_html_e( 'Restore', 'linkora-smart-contact-social-links' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</section>

<section class="lkra-card lkra-card--danger">
	<h2 class="lkra-h2"><?php esc_html_e( 'Reset to defaults', 'linkora-smart-contact-social-links' ); ?></h2>
	<p><?php esc_html_e( 'Removes all links, widgets and settings and starts fresh. A backup is created first, so you can undo this above.', 'linkora-smart-contact-social-links' ); ?></p>
	<form method="post" action="<?php echo esc_url( $lkra_post ); ?>">
		<input type="hidden" name="action" value="linkora_reset">
		<?php wp_nonce_field( 'linkora_reset' ); ?>
		<button type="submit" class="lkra-btn lkra-btn--danger" data-lkra-confirm="<?php esc_attr_e( 'Reset Linkora to its defaults?', 'linkora-smart-contact-social-links' ); ?>"><?php esc_html_e( 'Reset Linkora', 'linkora-smart-contact-social-links' ); ?></button>
	</form>
</section>
