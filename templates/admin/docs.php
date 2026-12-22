<?php
/**
 * In-dashboard documentation.
 *
 * @package Linkora
 */

defined( 'ABSPATH' ) || exit;

$lkra_url = static fn( string $page ) => esc_url( admin_url( 'admin.php?page=' . $page ) );
?>
<div class="lkra-pagehead">
	<div>
		<h1 class="lkra-h1"><?php esc_html_e( 'Documentation', 'linkora-smart-contact-social-links' ); ?></h1>
		<p class="lkra-lead"><?php esc_html_e( 'Everything you need to set up Linkora in a few minutes.', 'linkora-smart-contact-social-links' ); ?></p>
	</div>
</div>

<div class="lkra-docs">
	<nav class="lkra-docs__toc lkra-card" aria-label="<?php esc_attr_e( 'Contents', 'linkora-smart-contact-social-links' ); ?>">
		<ol>
			<li><a href="#doc-start"><?php esc_html_e( 'Getting started', 'linkora-smart-contact-social-links' ); ?></a></li>
			<li><a href="#doc-contact"><?php esc_html_e( 'Contact channels', 'linkora-smart-contact-social-links' ); ?></a></li>
			<li><a href="#doc-social"><?php esc_html_e( 'Social, AI and business links', 'linkora-smart-contact-social-links' ); ?></a></li>
			<li><a href="#doc-custom"><?php esc_html_e( 'Custom links and icons', 'linkora-smart-contact-social-links' ); ?></a></li>
			<li><a href="#doc-display"><?php esc_html_e( 'Display modes and positions', 'linkora-smart-contact-social-links' ); ?></a></li>
			<li><a href="#doc-design"><?php esc_html_e( 'Design', 'linkora-smart-contact-social-links' ); ?></a></li>
			<li><a href="#doc-visibility"><?php esc_html_e( 'Visibility rules', 'linkora-smart-contact-social-links' ); ?></a></li>
			<li><a href="#doc-shortcode"><?php esc_html_e( 'Shortcode, block and builders', 'linkora-smart-contact-social-links' ); ?></a></li>
			<li><a href="#doc-import"><?php esc_html_e( 'Import and export', 'linkora-smart-contact-social-links' ); ?></a></li>
			<li><a href="#doc-trouble"><?php esc_html_e( 'Troubleshooting', 'linkora-smart-contact-social-links' ); ?></a></li>
		</ol>
	</nav>

	<div class="lkra-docs__body">
		<section class="lkra-card" id="doc-start">
			<h2 class="lkra-h2"><?php esc_html_e( 'Getting started', 'linkora-smart-contact-social-links' ); ?></h2>
			<ol class="lkra-list">
				<li><?php printf( /* translators: %s: link to a Linkora admin page */ esc_html__( 'Open %s. Every supported platform is already listed — fill in the ones you use.', 'linkora-smart-contact-social-links' ), '<a href="' . $lkra_url( 'linkora-links' ) . '">' . esc_html__( 'Manage Links', 'linkora-smart-contact-social-links' ) . '</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?></li>
				<li><?php esc_html_e( 'Switch each link on with its toggle and drag the handle to change the order. Click “Save changes”.', 'linkora-smart-contact-social-links' ); ?></li>
				<li><?php printf( /* translators: %s: link to a Linkora admin page */ esc_html__( 'Open %s, pick a display mode and a position, then save. The live preview shows the result as you change settings.', 'linkora-smart-contact-social-links' ), '<a href="' . $lkra_url( 'linkora-display' ) . '">' . esc_html__( 'Display Settings', 'linkora-smart-contact-social-links' ) . '</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?></li>
				<li><?php esc_html_e( 'Visit your site. The widget appears on every page unless you set Visibility rules.', 'linkora-smart-contact-social-links' ); ?></li>
			</ol>
		</section>

		<section class="lkra-card" id="doc-contact">
			<h2 class="lkra-h2"><?php esc_html_e( 'Contact channels', 'linkora-smart-contact-social-links' ); ?></h2>
			<dl class="lkra-dl">
				<dt>WhatsApp</dt>
				<dd><?php esc_html_e( 'Choose the country code and type the number without the leading 0 (a leading 0 is removed automatically). You can also type a full number starting with +. Add an optional pre-filled message. Linkora builds a https://wa.me/ link that opens WhatsApp on phones and WhatsApp Web on computers.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt><?php esc_html_e( 'Phone', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'Same number rules as WhatsApp. Creates a tel: link that starts a call on phones; on computers it opens the default calling app if one is installed.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt>Telegram</dt>
				<dd><?php esc_html_e( 'Enter your username (with or without @) or paste a https://t.me/… link.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt>imo</dt>
				<dd><?php esc_html_e( 'imo does not publish a direct-chat URL format, so Linkora uses the link you paste: in the imo app open your profile, use “Share” and copy the link.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt><?php esc_html_e( 'Email', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'Opens the visitor’s email app with your address and an optional subject.', 'linkora-smart-contact-social-links' ); ?></dd>
			</dl>
			<p class="lkra-help"><?php esc_html_e( 'Each link shows the exact URL it will open and a “Test” button, so you can check it before saving.', 'linkora-smart-contact-social-links' ); ?></p>
		</section>

		<section class="lkra-card" id="doc-social">
			<h2 class="lkra-h2"><?php esc_html_e( 'Social, AI and business links', 'linkora-smart-contact-social-links' ); ?></h2>
			<p><?php esc_html_e( 'Paste the full profile, page or channel URL. AI tools come pre-filled with their official home pages; replace them with a link to your custom GPT, project or shared page if you like. For Google Reviews use the “Ask for reviews” link from your Business Profile.', 'linkora-smart-contact-social-links' ); ?></p>
			<p><?php esc_html_e( 'Each link has a label (shown next to icons and in popups), a tooltip, a description (shown in popup panels), an optional brand colour override and an “open in new tab” option.', 'linkora-smart-contact-social-links' ); ?></p>
		</section>

		<section class="lkra-card" id="doc-custom">
			<h2 class="lkra-h2"><?php esc_html_e( 'Custom links and icons', 'linkora-smart-contact-social-links' ); ?></h2>
			<p><?php esc_html_e( 'Click “Add link” and choose “Custom platform” to add any service: give it a name, a URL, a category (or a new category name) and an icon. Predefined platforms can also be added more than once (for example two WhatsApp numbers).', 'linkora-smart-contact-social-links' ); ?></p>
			<p><?php esc_html_e( 'Any link can use its default icon, pasted SVG code or an image from the Media Library. Pasted SVG is cleaned automatically: scripts, event handlers, styles, external references and unknown elements are removed. Uploading SVG files to the Media Library is not enabled by Linkora.', 'linkora-smart-contact-social-links' ); ?></p>
		</section>

		<section class="lkra-card" id="doc-display">
			<h2 class="lkra-h2"><?php esc_html_e( 'Display modes and positions', 'linkora-smart-contact-social-links' ); ?></h2>
			<dl class="lkra-dl">
				<dt><?php esc_html_e( 'Expandable button', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'A single round button. Clicking it opens a popup panel (with title, text, labels and descriptions) or an icon stack. Closes with the close button, the Escape key or a click outside.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt><?php esc_html_e( 'Floating icons', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'All icons always visible, stacked vertically or horizontally.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt><?php esc_html_e( 'Floating bar', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'A horizontal bar along the bottom or a vertical bar on a side. On mobile it can become a full-width app-style bar, stay the same or hide.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt><?php esc_html_e( 'Inline only', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'Nothing floats; the links appear only where you place the shortcode, block or widget, or automatically before/after content.', 'linkora-smart-contact-social-links' ); ?></dd>
			</dl>
			<p><?php esc_html_e( 'Positions: bottom right, left or center, and middle right or left. Offsets move the widget away from the screen edge; mobile has its own offsets.', 'linkora-smart-contact-social-links' ); ?></p>
		</section>

		<section class="lkra-card" id="doc-design">
			<h2 class="lkra-h2"><?php esc_html_e( 'Design', 'linkora-smart-contact-social-links' ); ?></h2>
			<p><?php esc_html_e( 'Choose brand colours, one filled colour, outline or icon-only style; icon only or icon with label; circle, rounded or square shape; small, medium or large size; spacing, hover effect, shadow, animation and tooltips.', 'linkora-smart-contact-social-links' ); ?></p>
		</section>

		<section class="lkra-card" id="doc-visibility">
			<h2 class="lkra-h2"><?php esc_html_e( 'Visibility rules', 'linkora-smart-contact-social-links' ); ?></h2>
			<p><?php esc_html_e( 'Show the widget on the entire site, the homepage only, or selected pages. Choose which devices see it (desktop, tablet, mobile). Device rules use CSS screen widths, so they work with page caching plugins.', 'linkora-smart-contact-social-links' ); ?></p>
		</section>

		<section class="lkra-card" id="doc-shortcode">
			<h2 class="lkra-h2"><?php esc_html_e( 'Shortcode, block and builders', 'linkora-smart-contact-social-links' ); ?></h2>
			<p><?php printf( /* translators: %s: link to a Linkora admin page */ esc_html__( 'Use [linkora] or [linkora id="1"] anywhere shortcodes work. All attributes are listed on %s. The “Linkora Links” block, the classic “Linkora Links” widget and the Elementor “Linkora Links” widget use the same options.', 'linkora-smart-contact-social-links' ), '<a href="' . $lkra_url( 'linkora-integration' ) . '">' . esc_html__( 'Shortcode & Integration', 'linkora-smart-contact-social-links' ) . '</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?></p>
		</section>

		<section class="lkra-card" id="doc-import">
			<h2 class="lkra-h2"><?php esc_html_e( 'Import and export', 'linkora-smart-contact-social-links' ); ?></h2>
			<p><?php esc_html_e( 'Export downloads a JSON file with all links, widgets and settings. Import validates the file, sanitises every value and creates a backup of your current configuration first. Restore any of the last five backups from the same page.', 'linkora-smart-contact-social-links' ); ?></p>
		</section>

		<section class="lkra-card" id="doc-trouble">
			<h2 class="lkra-h2"><?php esc_html_e( 'Troubleshooting', 'linkora-smart-contact-social-links' ); ?></h2>
			<dl class="lkra-dl">
				<dt><?php esc_html_e( 'The widget does not appear', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'Check that at least one link is enabled (a link can only be enabled when its URL or number is valid), the widget is enabled, the display mode is not “Inline only”, and the Visibility and device rules include the page you are viewing. Clear your page cache after changes.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt><?php esc_html_e( 'Something covers the widget', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'Raise the z-index under Display Settings → Layering, or change the offsets.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt><?php esc_html_e( 'WhatsApp opens the wrong number', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'Look at the generated URL under the number field: it must contain the country code followed by the number, with no leading 0.', 'linkora-smart-contact-social-links' ); ?></dd>
				<dt><?php esc_html_e( 'Styles look different in my theme', 'linkora-smart-contact-social-links' ); ?></dt>
				<dd><?php esc_html_e( 'Linkora resets its own elements, but very aggressive theme CSS can still win. Add a rule for the .lkra classes in your theme or in the Additional CSS option of WordPress.', 'linkora-smart-contact-social-links' ); ?></dd>
			</dl>
		</section>
	</div>
</div>
