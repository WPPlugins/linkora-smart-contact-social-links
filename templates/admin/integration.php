<?php
/**
 * Shortcode & integration reference.
 *
 * @package Linkora
 */

use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

$lkra_widgets = Store::widgets();
$lkra_first   = $lkra_widgets ? (int) $lkra_widgets[0]['id'] : 1;
$lkra_examples = array(
	'[linkora]'                                         => __( 'Links of the first widget, using its design.', 'linkora-smart-contact-social-links' ),
	'[linkora id="' . $lkra_first . '"]'                => __( 'A specific widget (IDs are shown on the Widgets page).', 'linkora-smart-contact-social-links' ),
	'[linkora category="social" display="icon_label"]'  => __( 'Only social profiles, with labels.', 'linkora-smart-contact-social-links' ),
	'[linkora category="contact" layout="column"]'      => __( 'Contact channels stacked vertically.', 'linkora-smart-contact-social-links' ),
	'[linkora layout="grid" size="lg" title="Find us"]' => __( 'Large grid of buttons with a heading.', 'linkora-smart-contact-social-links' ),
	'[linkora style="outline" align="center"]'          => __( 'Outline icons, centered.', 'linkora-smart-contact-social-links' ),
);
$lkra_atts = array(
	array( 'id', __( 'Widget ID', 'linkora-smart-contact-social-links' ), __( 'first widget', 'linkora-smart-contact-social-links' ) ),
	array( 'layout', 'row | column | grid', __( 'widget setting', 'linkora-smart-contact-social-links' ) ),
	array( 'display', 'icon | icon_label', __( 'widget setting', 'linkora-smart-contact-social-links' ) ),
	array( 'size', 'sm | md | lg', __( 'widget setting', 'linkora-smart-contact-social-links' ) ),
	array( 'style', 'brand | filled | outline | minimal', __( 'widget setting', 'linkora-smart-contact-social-links' ) ),
	array( 'shape', 'circle | rounded | square', __( 'widget setting', 'linkora-smart-contact-social-links' ) ),
	array( 'align', 'left | center | right', __( 'widget setting', 'linkora-smart-contact-social-links' ) ),
	array( 'title', __( 'Any text', 'linkora-smart-contact-social-links' ), __( 'none', 'linkora-smart-contact-social-links' ) ),
	array( 'category', 'contact, social, ai, business, other', __( 'widget setting', 'linkora-smart-contact-social-links' ) ),
	array( 'links', __( 'Link IDs, comma separated (e.g. lk_whatsapp,lk_phone)', 'linkora-smart-contact-social-links' ), __( 'widget setting', 'linkora-smart-contact-social-links' ) ),
);
?>
<div class="lkra-pagehead">
	<div>
		<h1 class="lkra-h1"><?php esc_html_e( 'Shortcode & Integration', 'linkora-smart-contact-social-links' ); ?></h1>
		<p class="lkra-lead"><?php esc_html_e( 'Show your links inside pages, posts, sidebars, footers and page builders.', 'linkora-smart-contact-social-links' ); ?></p>
	</div>
</div>

<div class="lkra-grid lkra-grid--2">
	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Shortcode examples', 'linkora-smart-contact-social-links' ); ?></h2>
		<ul class="lkra-snippets">
			<?php foreach ( $lkra_examples as $lkra_code => $lkra_desc ) : ?>
				<li>
					<div class="lkra-snippet">
						<code><?php echo esc_html( $lkra_code ); ?></code>
						<button type="button" class="lkra-btn lkra-btn--sm" data-lkra-copy="<?php echo esc_attr( $lkra_code ); ?>"><?php esc_html_e( 'Copy', 'linkora-smart-contact-social-links' ); ?></button>
					</div>
					<p class="lkra-help"><?php echo esc_html( $lkra_desc ); ?></p>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Attributes', 'linkora-smart-contact-social-links' ); ?></h2>
		<table class="lkra-table">
			<thead><tr><th><?php esc_html_e( 'Attribute', 'linkora-smart-contact-social-links' ); ?></th><th><?php esc_html_e( 'Values', 'linkora-smart-contact-social-links' ); ?></th><th><?php esc_html_e( 'Default', 'linkora-smart-contact-social-links' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $lkra_atts as $lkra_a ) : ?>
					<tr><td><code><?php echo esc_html( $lkra_a[0] ); ?></code></td><td><?php echo esc_html( $lkra_a[1] ); ?></td><td class="lkra-muted"><?php echo esc_html( $lkra_a[2] ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>
</div>

<div class="lkra-grid lkra-grid--3">
	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Block editor', 'linkora-smart-contact-social-links' ); ?></h2>
		<p><?php esc_html_e( 'In the block editor click “+”, search for “Linkora Links” and insert the block. Choose the widget, layout and category in the block sidebar. The block works in posts, pages, template parts and the Site Editor (e.g. your footer).', 'linkora-smart-contact-social-links' ); ?></p>
	</section>
	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Widget areas', 'linkora-smart-contact-social-links' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: %s: link to the Widgets screen */
				esc_html__( 'Go to %s and add the “Linkora Links” block or classic widget to any sidebar or footer area your theme provides.', 'linkora-smart-contact-social-links' ),
				'<a href="' . esc_url( admin_url( 'widgets.php' ) ) . '">' . esc_html__( 'Appearance → Widgets', 'linkora-smart-contact-social-links' ) . '</a>'
			);
			?>
		</p>
	</section>
	<section class="lkra-card">
		<h2 class="lkra-h2"><?php esc_html_e( 'Elementor', 'linkora-smart-contact-social-links' ); ?></h2>
		<p><?php esc_html_e( 'With Elementor active, search the widget panel for “Linkora Links”. You can also use Elementor’s Shortcode widget with any [linkora] shortcode.', 'linkora-smart-contact-social-links' ); ?></p>
	</section>
</div>

<section class="lkra-card">
	<h2 class="lkra-h2"><?php esc_html_e( 'For developers', 'linkora-smart-contact-social-links' ); ?></h2>
	<p><?php esc_html_e( 'Theme template tag (for example in footer.php):', 'linkora-smart-contact-social-links' ); ?></p>
	<div class="lkra-snippet lkra-snippet--block">
		<code>&lt;?php if ( function_exists( 'linkora_render' ) ) { linkora_render( <?php echo (int) $lkra_first; ?>, array( 'layout' =&gt; 'row' ) ); } ?&gt;</code>
	</div>
	<p><?php esc_html_e( 'Useful filters:', 'linkora-smart-contact-social-links' ); ?></p>
	<ul class="lkra-list">
		<li><code>linkora_platforms</code> — <?php esc_html_e( 'add or change predefined platforms', 'linkora-smart-contact-social-links' ); ?></li>
		<li><code>linkora_widget_links</code> — <?php esc_html_e( 'change the links a widget shows', 'linkora-smart-contact-social-links' ); ?></li>
		<li><code>linkora_widget_visible</code> — <?php esc_html_e( 'custom visibility logic', 'linkora-smart-contact-social-links' ); ?></li>
		<li><code>linkora_widget_html</code> — <?php esc_html_e( 'filter the final markup', 'linkora-smart-contact-social-links' ); ?></li>
		<li><code>linkora_widget_choices</code> — <?php esc_html_e( 'add positions, shapes, sizes, shadows or animations (with your own CSS)', 'linkora-smart-contact-social-links' ); ?></li>
		<li><code>linkora_sanitize_widget</code> — <?php esc_html_e( 'add extra widget settings (validated by Linkora)', 'linkora-smart-contact-social-links' ); ?></li>
		<li><code>linkora_capability</code> — <?php esc_html_e( 'capability needed to manage Linkora (default manage_options)', 'linkora-smart-contact-social-links' ); ?></li>
	</ul>
</section>
