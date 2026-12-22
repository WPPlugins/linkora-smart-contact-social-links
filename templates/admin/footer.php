<?php
/**
 * Admin page footer.
 *
 * @package Linkora
 */

defined( 'ABSPATH' ) || exit;
?>
		</main>
		<footer class="lkra-foot">
			<?php
			printf(
				/* translators: %s: LayoutForge */
				esc_html__( 'Linkora is crafted by %s.', 'linkora-smart-contact-social-links' ),
				'<a href="https://layoutforge.net" target="_blank" rel="noopener noreferrer">LayoutForge</a>'
			);
			?>
		</footer>
	</div>
	<div class="lkra-toasts" aria-live="polite" aria-atomic="true"></div>
</div>
