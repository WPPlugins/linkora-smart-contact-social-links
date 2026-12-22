<?php
/**
 * Manage Links (rendered by assets/js/admin.js).
 *
 * @package Linkora
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="lkra-pagehead">
	<div>
		<h1 class="lkra-h1"><?php esc_html_e( 'Manage Links', 'linkora-smart-contact-social-links' ); ?></h1>
		<p class="lkra-lead"><?php esc_html_e( 'Fill in the channels you use, switch them on and drag to set the order visitors see.', 'linkora-smart-contact-social-links' ); ?></p>
	</div>
	<button type="button" class="lkra-btn lkra-btn--primary" data-lkra-add>
		<span aria-hidden="true">+</span> <?php esc_html_e( 'Add link', 'linkora-smart-contact-social-links' ); ?>
	</button>
</div>

<div id="lkra-links-app" class="lkra-links" aria-busy="true">
	<div class="lkra-card lkra-empty">
		<p><?php esc_html_e( 'Loading your links…', 'linkora-smart-contact-social-links' ); ?></p>
		<noscript><p><?php esc_html_e( 'The link manager needs JavaScript. Please enable it in your browser.', 'linkora-smart-contact-social-links' ); ?></p></noscript>
	</div>
</div>
