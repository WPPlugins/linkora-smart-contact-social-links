<?php
/**
 * Widget editor: Display, Design and Visibility tabs with live preview.
 *
 * @package Linkora
 *
 * @var string $tab  Active tab (display | design | visibility).
 * @var string $page Current page slug.
 */

use Linkora\Admin\Admin;
use Linkora\Admin\Fields;
use Linkora\Data\Icons;
use Linkora\Data\Platforms;
use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

$w       = Admin::current_widget();
$widgets = Store::widgets();

if ( null === $w ) :
	?>
	<section class="lkra-card lkra-empty">
		<h2 class="lkra-h2"><?php esc_html_e( 'No widgets yet', 'linkora-smart-contact-social-links' ); ?></h2>
		<p class="lkra-help"><?php esc_html_e( 'A widget decides which links are shown, how they look and where they appear. You can create as many widgets as you need.', 'linkora-smart-contact-social-links' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="linkora_add_widget">
			<?php wp_nonce_field( 'linkora_add_widget' ); ?>
			<button type="submit" class="lkra-btn lkra-btn--primary"><?php esc_html_e( 'Create widget', 'linkora-smart-contact-social-links' ); ?></button>
		</form>
	</section>
	<?php
	return;
endif;

$tabs = array(
	'display'    => array( 'linkora-display', __( 'Display', 'linkora-smart-contact-social-links' ) ),
	'design'     => array( 'linkora-design', __( 'Design', 'linkora-smart-contact-social-links' ) ),
	'visibility' => array( 'linkora-visibility', __( 'Visibility', 'linkora-smart-contact-social-links' ) ),
);

// Screen grid, row by row. Cells appear only for positions in Store::choices().
$grid      = array(
	array( 'top-left', 'top-center', 'top-right' ),
	array( 'middle-left', '', 'middle-right' ),
	array( 'bottom-left', 'bottom-center', 'bottom-right' ),
);
$positions = Fields::choices(
	'position',
	array(
		'middle-left'   => __( 'Middle left', 'linkora-smart-contact-social-links' ),
		'middle-right'  => __( 'Middle right', 'linkora-smart-contact-social-links' ),
		'bottom-left'   => __( 'Bottom left', 'linkora-smart-contact-social-links' ),
		'bottom-center' => __( 'Bottom center', 'linkora-smart-contact-social-links' ),
		'bottom-right'  => __( 'Bottom right', 'linkora-smart-contact-social-links' ),
	)
);

$links = Store::links();
?>
<form id="lkra-add-widget-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" hidden>
	<input type="hidden" name="action" value="linkora_add_widget">
	<?php wp_nonce_field( 'linkora_add_widget' ); ?>
</form>
<form id="lkra-delete-widget-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" hidden>
	<input type="hidden" name="action" value="linkora_delete_widget">
	<input type="hidden" name="widget" value="<?php echo (int) $w['id']; ?>">
	<?php wp_nonce_field( 'linkora_delete_widget' ); ?>
</form>
<form id="lkra-widget-form" class="lkra-editor" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-widget="<?php echo (int) $w['id']; ?>">
	<input type="hidden" name="action" value="linkora_save_widget">
	<input type="hidden" name="_lkra_page" value="<?php echo esc_attr( $page ); ?>" data-lkra-return>
	<input type="hidden" name="w[id]" value="<?php echo (int) $w['id']; ?>">
	<?php wp_nonce_field( 'linkora_widget' ); ?>

	<div class="lkra-editor__bar lkra-card">
		<div class="lkra-editor__ident">
			<?php if ( count( $widgets ) > 1 ) : ?>
				<label class="screen-reader-text" for="lkra-widget-switch"><?php esc_html_e( 'Widget to edit', 'linkora-smart-contact-social-links' ); ?></label>
				<select id="lkra-widget-switch" class="lkra-select" data-lkra-switch>
					<?php foreach ( $widgets as $lkra_item ) : ?>
						<option value="<?php echo (int) $lkra_item['id']; ?>" <?php selected( (int) $lkra_item['id'], (int) $w['id'] ); ?>><?php echo esc_html( $lkra_item['name'] . ' (#' . $lkra_item['id'] . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<label class="screen-reader-text" for="lkra-f-name"><?php esc_html_e( 'Widget name', 'linkora-smart-contact-social-links' ); ?></label>
			<input type="text" id="lkra-f-name" class="lkra-input lkra-input--title" name="w[name]" value="<?php echo esc_attr( $w['name'] ); ?>" maxlength="60">
			<code class="lkra-code" title="<?php esc_attr_e( 'Shortcode for this widget', 'linkora-smart-contact-social-links' ); ?>">[linkora id="<?php echo (int) $w['id']; ?>"]</code>
		</div>
		<div class="lkra-editor__actions">
			<?php Fields::toggle( 'enabled', (bool) $w['enabled'], __( 'Enabled', 'linkora-smart-contact-social-links' ) ); ?>
			<button type="submit" form="lkra-add-widget-form" class="lkra-btn lkra-btn--ghost"><?php esc_html_e( 'New widget', 'linkora-smart-contact-social-links' ); ?></button>
			<button type="submit" form="lkra-delete-widget-form" class="lkra-btn lkra-btn--ghost lkra-btn--danger" data-lkra-confirm="<?php esc_attr_e( 'Delete this widget? Its settings will be removed. Shortcodes and blocks that use its ID will show nothing.', 'linkora-smart-contact-social-links' ); ?>"><?php esc_html_e( 'Delete', 'linkora-smart-contact-social-links' ); ?></button>
			<button type="submit" class="lkra-btn lkra-btn--primary"><?php esc_html_e( 'Save changes', 'linkora-smart-contact-social-links' ); ?></button>
		</div>
	</div>

	<nav class="lkra-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Widget settings', 'linkora-smart-contact-social-links' ); ?>">
		<?php foreach ( $tabs as $key => $t ) : ?>
			<a role="tab" id="lkra-tab-<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $t[0] . '&widget=' . (int) $w['id'] ) ); ?>" class="lkra-tabs__tab<?php echo $tab === $key ? ' is-active' : ''; ?>" aria-selected="<?php echo $tab === $key ? 'true' : 'false'; ?>" aria-controls="lkra-panel-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>" data-page="<?php echo esc_attr( $t[0] ); ?>"><?php echo esc_html( $t[1] ); ?></a>
		<?php endforeach; ?>
	</nav>

	<div class="lkra-editor__body">
		<div class="lkra-editor__panels">

			<!-- ============================ DISPLAY ============================ -->
			<section id="lkra-panel-display" class="lkra-panel" role="tabpanel" aria-labelledby="lkra-tab-display"<?php echo 'display' === $tab ? '' : ' hidden'; ?>>
				<div class="lkra-card">
					<h2 class="lkra-h2"><?php esc_html_e( 'Display mode', 'linkora-smart-contact-social-links' ); ?></h2>
					<div class="lkra-modes" role="radiogroup" aria-label="<?php esc_attr_e( 'Display mode', 'linkora-smart-contact-social-links' ); ?>">
						<?php
						$modes = array(
							'expandable' => array( __( 'Expandable button', 'linkora-smart-contact-social-links' ), __( 'One button that opens a panel with your links.', 'linkora-smart-contact-social-links' ) ),
							'floating'   => array( __( 'Floating icons', 'linkora-smart-contact-social-links' ), __( 'Icons always visible at the edge of the screen.', 'linkora-smart-contact-social-links' ) ),
							'bar'        => array( __( 'Floating bar', 'linkora-smart-contact-social-links' ), __( 'A bar along the bottom or side of the screen.', 'linkora-smart-contact-social-links' ) ),
							'inline'     => array( __( 'Inline only', 'linkora-smart-contact-social-links' ), __( 'Only where you place the shortcode, block or widget.', 'linkora-smart-contact-social-links' ) ),
						);
						foreach ( $modes as $mode => $m ) :
							?>
							<label class="lkra-mode">
								<input type="radio" name="w[mode]" value="<?php echo esc_attr( $mode ); ?>" <?php checked( $w['mode'], $mode ); ?>>
								<span class="lkra-mode__card">
									<span class="lkra-mode__art lkra-mode__art--<?php echo esc_attr( $mode ); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
									<strong><?php echo esc_html( $m[0] ); ?></strong>
									<span><?php echo esc_html( $m[1] ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="lkra-card">
					<h2 class="lkra-h2"><?php esc_html_e( 'Links in this widget', 'linkora-smart-contact-social-links' ); ?></h2>
					<?php
					Fields::segmented(
						'source',
						$w['source'],
						array(
							'all'        => __( 'All active links', 'linkora-smart-contact-social-links' ),
							'categories' => __( 'By category', 'linkora-smart-contact-social-links' ),
							'selected'   => __( 'Pick links', 'linkora-smart-contact-social-links' ),
						),
						__( 'Show', 'linkora-smart-contact-social-links' )
					);
					?>
					<div class="lkra-field" data-show-if="source:categories">
						<span class="lkra-field__label"><?php esc_html_e( 'Categories', 'linkora-smart-contact-social-links' ); ?></span>
						<div class="lkra-field__control lkra-checks-inline">
							<?php foreach ( Platforms::categories() as $key => $label ) : ?>
								<label class="lkra-check"><input type="checkbox" name="w[categories][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $w['categories'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
							<?php endforeach; ?>
							<?php
							$custom_cats = array();
							foreach ( $links as $l ) {
								if ( str_starts_with( $l['category'], 'c-' ) ) {
									$custom_cats[ $l['category'] ] = $l['category_label'];
								}
							}
							foreach ( $custom_cats as $key => $label ) :
								?>
								<label class="lkra-check"><input type="checkbox" name="w[categories][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $w['categories'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
							<?php endforeach; ?>
						</div>
					</div>
					<div class="lkra-field" data-show-if="source:selected">
						<span class="lkra-field__label"><?php esc_html_e( 'Links', 'linkora-smart-contact-social-links' ); ?></span>
						<div class="lkra-field__control">
							<div class="lkra-linkpick">
								<?php foreach ( $links as $l ) : ?>
									<?php
									$def   = Platforms::get( $l['platform'] );
									$name  = '' !== $l['label'] ? $l['label'] : ( 'custom' === $l['platform'] ? $l['name'] : ( $def['name'] ?? $l['platform'] ) );
									$color = '' !== $l['color'] ? $l['color'] : ( $def['color'] ?? '#5B45F5' );
									?>
									<label class="lkra-linkpick__item<?php echo $l['enabled'] ? '' : ' is-inactive'; ?>">
										<input type="checkbox" name="w[link_ids][]" value="<?php echo esc_attr( $l['id'] ); ?>" <?php checked( in_array( $l['id'], (array) $w['link_ids'], true ) ); ?>>
										<span class="lkra-tile" style="--c:<?php echo esc_attr( $color ); ?>"><?php echo \Linkora\Frontend\Renderer::icon( $l, $def ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitised SVG. ?></span>
										<span><?php echo esc_html( $name ); ?><?php echo $l['enabled'] ? '' : ' <em>' . esc_html__( '(inactive)', 'linkora-smart-contact-social-links' ) . '</em>'; ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<p class="lkra-help"><?php esc_html_e( 'Only active links appear on the site. Order follows Manage Links.', 'linkora-smart-contact-social-links' ); ?></p>
						</div>
					</div>
				</div>

				<div class="lkra-card" data-show-if="mode:floating,expandable">
					<h2 class="lkra-h2"><?php esc_html_e( 'Position', 'linkora-smart-contact-social-links' ); ?></h2>
					<div class="lkra-field">
						<span class="lkra-field__label"><?php esc_html_e( 'Screen position', 'linkora-smart-contact-social-links' ); ?></span>
						<div class="lkra-field__control">
							<div class="lkra-posgrid" role="radiogroup" aria-label="<?php esc_attr_e( 'Screen position', 'linkora-smart-contact-social-links' ); ?>">
								<?php foreach ( $grid as $row ) : ?>
									<?php
									if ( ! array_intersect( $row, array_keys( $positions ) ) ) {
										continue; // Hide rows with no available position.
									}
									?>
									<?php foreach ( $row as $pos ) : ?>
										<?php if ( '' === $pos ) : ?>
											<span class="lkra-posgrid__screen" aria-hidden="true"></span>
										<?php elseif ( ! isset( $positions[ $pos ] ) ) : ?>
											<span class="lkra-posgrid__gap" aria-hidden="true"></span>
										<?php else : ?>
											<label class="lkra-posgrid__cell lkra-posgrid__cell--<?php echo esc_attr( $pos ); ?>" title="<?php echo esc_attr( $positions[ $pos ] ); ?>">
												<input type="radio" name="w[position]" value="<?php echo esc_attr( $pos ); ?>" <?php checked( $w['position'], $pos ); ?>>
												<span class="screen-reader-text"><?php echo esc_html( $positions[ $pos ] ); ?></span>
											</label>
										<?php endif; ?>
									<?php endforeach; ?>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
					<?php
					/**
					 * Fires after the screen position grid. Extensions add position fields here.
					 *
					 * @param array $w Widget being edited.
					 */
					do_action( 'linkora_widget_editor_fields', 'position', $w );
					?>
					<div class="lkra-row2">
						<?php
						Fields::number( 'offset_x', (int) $w['offset_x'], 0, 500, 'px', __( 'Horizontal offset', 'linkora-smart-contact-social-links' ) );
						Fields::number( 'offset_y', (int) $w['offset_y'], 0, 500, 'px', __( 'Vertical offset', 'linkora-smart-contact-social-links' ) );
						?>
					</div>
					<div class="lkra-row2">
						<?php
						Fields::number( 'offset_x_mobile', (int) $w['offset_x_mobile'], 0, 200, 'px', __( 'Mobile horizontal offset', 'linkora-smart-contact-social-links' ) );
						Fields::number( 'offset_y_mobile', (int) $w['offset_y_mobile'], 0, 400, 'px', __( 'Mobile vertical offset', 'linkora-smart-contact-social-links' ) );
						?>
					</div>
					<?php
					Fields::segmented( 'orientation', $w['orientation'], array( 'vertical' => __( 'Vertical', 'linkora-smart-contact-social-links' ), 'horizontal' => __( 'Horizontal', 'linkora-smart-contact-social-links' ) ), __( 'Icon direction', 'linkora-smart-contact-social-links' ), __( 'Used in the corners. Bottom centre always shows a row; middle left and right always show a column.', 'linkora-smart-contact-social-links' ), 'mode:floating' );
					?>
				</div>

				<div class="lkra-card" data-show-if="mode:expandable">
					<h2 class="lkra-h2"><?php esc_html_e( 'Expandable button', 'linkora-smart-contact-social-links' ); ?></h2>
					<?php
					Fields::segmented( 'expand_style', $w['expand_style'], array( 'popup' => __( 'Popup panel', 'linkora-smart-contact-social-links' ), 'stack' => __( 'Icon stack', 'linkora-smart-contact-social-links' ) ), __( 'Opens as', 'linkora-smart-contact-social-links' ) );
					?>
					<div class="lkra-field">
						<span class="lkra-field__label"><?php esc_html_e( 'Button icon', 'linkora-smart-contact-social-links' ); ?></span>
						<div class="lkra-field__control">
							<div class="lkra-iconpick" role="radiogroup" aria-label="<?php esc_attr_e( 'Button icon', 'linkora-smart-contact-social-links' ); ?>">
								<?php foreach ( Icons::fab_choices() as $key => $label ) : ?>
									<label class="lkra-iconpick__opt" title="<?php echo esc_attr( $label ); ?>">
										<input type="radio" name="w[fab_icon]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $w['fab_icon'], $key ); ?>>
										<span><?php echo Icons::svg( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span class="screen-reader-text"><?php echo esc_html( $label ); ?></span></span>
									</label>
								<?php endforeach; ?>
								<label class="lkra-iconpick__opt" title="<?php esc_attr_e( 'Custom SVG', 'linkora-smart-contact-social-links' ); ?>">
									<input type="radio" name="w[fab_icon]" value="custom" <?php checked( $w['fab_icon'], 'custom' ); ?>>
									<span class="lkra-iconpick__txt">SVG</span>
								</label>
							</div>
						</div>
					</div>
					<?php
					Fields::textarea( 'fab_svg', $w['fab_svg'], __( 'Custom button SVG', 'linkora-smart-contact-social-links' ), __( 'Paste SVG code. Scripts, styles and external references are removed automatically.', 'linkora-smart-contact-social-links' ), 'fab_icon:custom', '<svg viewBox="0 0 24 24">…</svg>' );
					Fields::text( 'fab_label', $w['fab_label'], __( 'Button label', 'linkora-smart-contact-social-links' ), __( 'Optional text next to the button, e.g. “Chat with us”.', 'linkora-smart-contact-social-links' ), '', __( 'No label', 'linkora-smart-contact-social-links' ) );
					Fields::text( 'panel_title', $w['panel_title'], __( 'Panel title', 'linkora-smart-contact-social-links' ), '', 'expand_style:popup' );
					Fields::text( 'panel_text', $w['panel_text'], __( 'Panel text', 'linkora-smart-contact-social-links' ), '', 'expand_style:popup' );
					?>
					<div class="lkra-row2">
						<?php
						Fields::select(
							'direction',
							$w['direction'],
							array(
								'auto'  => __( 'Automatic', 'linkora-smart-contact-social-links' ),
								'up'    => __( 'Up', 'linkora-smart-contact-social-links' ),
								'down'  => __( 'Down', 'linkora-smart-contact-social-links' ),
								'left'  => __( 'Left', 'linkora-smart-contact-social-links' ),
								'right' => __( 'Right', 'linkora-smart-contact-social-links' ),
							),
							__( 'Expand direction', 'linkora-smart-contact-social-links' )
						);
						Fields::select(
							'popup_align',
							$w['popup_align'],
							array(
								'auto'   => __( 'Automatic', 'linkora-smart-contact-social-links' ),
								'start'  => __( 'Left edges', 'linkora-smart-contact-social-links' ),
								'center' => __( 'Centered', 'linkora-smart-contact-social-links' ),
								'end'    => __( 'Right edges', 'linkora-smart-contact-social-links' ),
							),
							__( 'Popup alignment', 'linkora-smart-contact-social-links' ),
							'',
							'expand_style:popup'
						);
						?>
					</div>
					<?php
					Fields::toggle( 'show_close', (bool) $w['show_close'], __( 'Show a close button in the panel', 'linkora-smart-contact-social-links' ), '', 'expand_style:popup' );
					Fields::toggle( 'overlay', (bool) $w['overlay'], __( 'Dim the page while open', 'linkora-smart-contact-social-links' ) );
					?>
				</div>

				<div class="lkra-card" data-show-if="mode:bar">
					<h2 class="lkra-h2"><?php esc_html_e( 'Floating bar', 'linkora-smart-contact-social-links' ); ?></h2>
					<?php
					Fields::segmented( 'bar_orientation', $w['bar_orientation'], array( 'horizontal' => __( 'Horizontal (bottom)', 'linkora-smart-contact-social-links' ), 'vertical' => __( 'Vertical (side)', 'linkora-smart-contact-social-links' ) ), __( 'Layout', 'linkora-smart-contact-social-links' ) );
					Fields::segmented( 'bar_side', $w['bar_side'], array( 'left' => __( 'Left side', 'linkora-smart-contact-social-links' ), 'right' => __( 'Right side', 'linkora-smart-contact-social-links' ) ), __( 'Side', 'linkora-smart-contact-social-links' ), '', 'bar_orientation:vertical' );
					Fields::segmented(
						'bar_align',
						$w['bar_align'],
						array(
							'left'    => __( 'Start', 'linkora-smart-contact-social-links' ),
							'center'  => __( 'Center', 'linkora-smart-contact-social-links' ),
							'right'   => __( 'End', 'linkora-smart-contact-social-links' ),
							'stretch' => __( 'Full width', 'linkora-smart-contact-social-links' ),
						),
						__( 'Alignment', 'linkora-smart-contact-social-links' ),
						__( 'Start/End mean left/right for a horizontal bar and top/bottom for a vertical bar.', 'linkora-smart-contact-social-links' )
					);
					Fields::segmented(
						'bar_mobile',
						$w['bar_mobile'],
						array(
							'full' => __( 'Full-width app bar', 'linkora-smart-contact-social-links' ),
							'same' => __( 'Same as desktop', 'linkora-smart-contact-social-links' ),
							'hide' => __( 'Hide', 'linkora-smart-contact-social-links' ),
						),
						__( 'On mobile', 'linkora-smart-contact-social-links' )
					);
					Fields::number( 'bar_mobile_cols', (int) $w['bar_mobile_cols'], 2, 8, '', __( 'Max buttons per row on mobile', 'linkora-smart-contact-social-links' ), __( 'Extra buttons wrap onto more rows, which are kept as even as possible. Fewer columns give bigger buttons.', 'linkora-smart-contact-social-links' ), 'bar_mobile:full' );
					?>
					<div class="lkra-row2">
						<?php
						Fields::color( 'bar_bg', $w['bar_bg'], __( 'Bar background', 'linkora-smart-contact-social-links' ) );
						Fields::number( 'bar_padding', (int) $w['bar_padding'], 0, 40, 'px', __( 'Bar padding', 'linkora-smart-contact-social-links' ) );
						?>
					</div>
				</div>

				<div class="lkra-card" data-show-if="mode:floating,expandable,bar">
					<h2 class="lkra-h2"><?php esc_html_e( 'Layering', 'linkora-smart-contact-social-links' ); ?></h2>
					<?php Fields::number( 'z_index', (int) $w['z_index'], 1, 2147483000, '', __( 'Z-index', 'linkora-smart-contact-social-links' ), __( 'Raise this if a theme element (header, cookie banner, chat) covers the widget.', 'linkora-smart-contact-social-links' ) ); ?>
				</div>

				<div class="lkra-card" data-show-if="mode:inline">
					<h2 class="lkra-h2"><?php esc_html_e( 'Inline layout', 'linkora-smart-contact-social-links' ); ?></h2>
					<?php
					Fields::segmented( 'inline_layout', $w['inline_layout'], array( 'row' => __( 'Row', 'linkora-smart-contact-social-links' ), 'column' => __( 'Column', 'linkora-smart-contact-social-links' ), 'grid' => __( 'Grid', 'linkora-smart-contact-social-links' ) ), __( 'Layout', 'linkora-smart-contact-social-links' ) );
					Fields::segmented( 'inline_align', $w['inline_align'], array( 'left' => __( 'Left', 'linkora-smart-contact-social-links' ), 'center' => __( 'Center', 'linkora-smart-contact-social-links' ), 'right' => __( 'Right', 'linkora-smart-contact-social-links' ) ), __( 'Alignment', 'linkora-smart-contact-social-links' ) );
					Fields::text( 'inline_title', $w['inline_title'], __( 'Heading', 'linkora-smart-contact-social-links' ), __( 'Optional heading above the links.', 'linkora-smart-contact-social-links' ) );
					Fields::select(
						'auto_insert',
						$w['auto_insert'],
						array(
							'none'   => __( 'Only where I place it', 'linkora-smart-contact-social-links' ),
							'before' => __( 'Before post and page content', 'linkora-smart-contact-social-links' ),
							'after'  => __( 'After post and page content', 'linkora-smart-contact-social-links' ),
						),
						__( 'Automatic placement', 'linkora-smart-contact-social-links' ),
						__( 'Uses the Visibility rules. You can always add it manually with the shortcode, block or widget.', 'linkora-smart-contact-social-links' )
					);
					?>
				</div>
			</section>

			<!-- ============================ DESIGN ============================ -->
			<section id="lkra-panel-design" class="lkra-panel" role="tabpanel" aria-labelledby="lkra-tab-design"<?php echo 'design' === $tab ? '' : ' hidden'; ?>>
				<div class="lkra-card">
					<h2 class="lkra-h2"><?php esc_html_e( 'Icons', 'linkora-smart-contact-social-links' ); ?></h2>
					<?php
					Fields::segmented(
						'icon_style',
						$w['icon_style'],
						array(
							'brand'   => __( 'Brand colours', 'linkora-smart-contact-social-links' ),
							'filled'  => __( 'Filled (one colour)', 'linkora-smart-contact-social-links' ),
							'outline' => __( 'Outline', 'linkora-smart-contact-social-links' ),
							'minimal' => __( 'Icon only', 'linkora-smart-contact-social-links' ),
						),
						__( 'Style', 'linkora-smart-contact-social-links' )
					);
					Fields::segmented( 'display', $w['display'], array( 'icon' => __( 'Icon only', 'linkora-smart-contact-social-links' ), 'icon_label' => __( 'Icon with label', 'linkora-smart-contact-social-links' ) ), __( 'Content', 'linkora-smart-contact-social-links' ), __( 'Popup panels always show labels.', 'linkora-smart-contact-social-links' ) );
					Fields::segmented(
						'shape',
						$w['shape'],
						Fields::choices(
							'shape',
							array(
								'circle'  => __( 'Circle', 'linkora-smart-contact-social-links' ),
								'rounded' => __( 'Rounded', 'linkora-smart-contact-social-links' ),
								'square'  => __( 'Square', 'linkora-smart-contact-social-links' ),
							)
						),
						__( 'Shape', 'linkora-smart-contact-social-links' )
					);
					Fields::segmented(
						'size',
						$w['size'],
						Fields::choices(
							'size',
							array(
								'sm' => __( 'Small', 'linkora-smart-contact-social-links' ),
								'md' => __( 'Medium', 'linkora-smart-contact-social-links' ),
								'lg' => __( 'Large', 'linkora-smart-contact-social-links' ),
							)
						),
						__( 'Size', 'linkora-smart-contact-social-links' )
					);
					Fields::number( 'spacing', (int) $w['spacing'], 0, 40, 'px', __( 'Spacing between icons', 'linkora-smart-contact-social-links' ) );
					/** This action is documented in templates/admin/widget-editor.php */
					do_action( 'linkora_widget_editor_fields', 'icons', $w );
					?>
				</div>

				<div class="lkra-card">
					<h2 class="lkra-h2"><?php esc_html_e( 'Colours', 'linkora-smart-contact-social-links' ); ?></h2>
					<div class="lkra-row2">
						<?php
						Fields::color( 'bg_color', $w['bg_color'], __( 'Background', 'linkora-smart-contact-social-links' ), __( 'Used by the Filled style.', 'linkora-smart-contact-social-links' ) );
						Fields::color( 'icon_color', $w['icon_color'], __( 'Icon colour', 'linkora-smart-contact-social-links' ), __( 'Used by the Filled style.', 'linkora-smart-contact-social-links' ) );
						Fields::color( 'text_color', $w['text_color'], __( 'Text colour', 'linkora-smart-contact-social-links' ), __( 'Labels, panel text and tooltips.', 'linkora-smart-contact-social-links' ) );
						Fields::color( 'popup_bg', $w['popup_bg'], __( 'Popup background', 'linkora-smart-contact-social-links' ), '', false, 'mode:expandable' );
						Fields::color( 'fab_bg', $w['fab_bg'], __( 'Main button background', 'linkora-smart-contact-social-links' ), '', false, 'mode:expandable' );
						Fields::color( 'fab_color', $w['fab_color'], __( 'Main button icon', 'linkora-smart-contact-social-links' ), '', false, 'mode:expandable' );
						/** This action is documented in templates/admin/widget-editor.php */
						do_action( 'linkora_widget_editor_fields', 'colours', $w );
						?>
					</div>
				</div>

				<div class="lkra-card">
					<h2 class="lkra-h2"><?php esc_html_e( 'Effects', 'linkora-smart-contact-social-links' ); ?></h2>
					<?php
					Fields::select(
						'animation',
						$w['animation'],
						Fields::choices(
							'animation',
							array(
								'none'  => __( 'None', 'linkora-smart-contact-social-links' ),
								'fade'  => __( 'Fade in', 'linkora-smart-contact-social-links' ),
								'slide' => __( 'Slide in', 'linkora-smart-contact-social-links' ),
							)
						),
						__( 'Animation', 'linkora-smart-contact-social-links' ),
						__( 'Animations are skipped for visitors who prefer reduced motion.', 'linkora-smart-contact-social-links' )
					);
					Fields::segmented(
						'hover_effect',
						$w['hover_effect'],
						array(
							'none'  => __( 'None', 'linkora-smart-contact-social-links' ),
							'lift'  => __( 'Lift', 'linkora-smart-contact-social-links' ),
							'scale' => __( 'Grow', 'linkora-smart-contact-social-links' ),
							'glow'  => __( 'Glow', 'linkora-smart-contact-social-links' ),
						),
						__( 'Hover effect', 'linkora-smart-contact-social-links' )
					);
					Fields::segmented(
						'shadow',
						$w['shadow'],
						Fields::choices(
							'shadow',
							array(
								'none' => __( 'None', 'linkora-smart-contact-social-links' ),
								'soft' => __( 'Soft', 'linkora-smart-contact-social-links' ),
							)
						),
						__( 'Shadow', 'linkora-smart-contact-social-links' )
					);
					Fields::toggle( 'tooltip', (bool) $w['tooltip'], __( 'Show tooltips on hover', 'linkora-smart-contact-social-links' ), __( 'Tooltip text comes from each link’s Tooltip field, or its label.', 'linkora-smart-contact-social-links' ) );
					/** This action is documented in templates/admin/widget-editor.php */
					do_action( 'linkora_widget_editor_fields', 'effects', $w );
					?>
					<p class="lkra-help">
						<?php
						printf(
							/* translators: %s: Settings page link */
							esc_html__( 'Need more control? Add your own CSS under %s.', 'linkora-smart-contact-social-links' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=linkora-settings' ) ) . '">' . esc_html__( 'Settings', 'linkora-smart-contact-social-links' ) . '</a>'
						);
						?>
					</p>
				</div>
			</section>

			<!-- ========================== VISIBILITY =========================== -->
			<section id="lkra-panel-visibility" class="lkra-panel" role="tabpanel" aria-labelledby="lkra-tab-visibility"<?php echo 'visibility' === $tab ? '' : ' hidden'; ?>>
				<div class="lkra-card">
					<h2 class="lkra-h2"><?php esc_html_e( 'Where to show', 'linkora-smart-contact-social-links' ); ?></h2>
					<?php
					Fields::segmented(
						'show_on',
						$w['show_on'],
						array(
							'all'      => __( 'Entire website', 'linkora-smart-contact-social-links' ),
							'home'     => __( 'Homepage only', 'linkora-smart-contact-social-links' ),
							'selected' => __( 'Selected pages', 'linkora-smart-contact-social-links' ),
						),
						__( 'Show on', 'linkora-smart-contact-social-links' )
					);
					Fields::picker( 'pages', (array) $w['pages'], 'page', __( 'Pages', 'linkora-smart-contact-social-links' ), '', 'show_on:selected' );
					/** This action is documented in templates/admin/widget-editor.php */
					do_action( 'linkora_widget_editor_fields', 'visibility', $w );
					?>
				</div>
				<div class="lkra-card">
					<h2 class="lkra-h2"><?php esc_html_e( 'Devices', 'linkora-smart-contact-social-links' ); ?></h2>
					<div class="lkra-field">
						<span class="lkra-field__label"><?php esc_html_e( 'Show on', 'linkora-smart-contact-social-links' ); ?></span>
						<div class="lkra-field__control lkra-checks-inline">
							<?php
							$devices = array(
								'desktop' => __( 'Desktop (1025px and wider)', 'linkora-smart-contact-social-links' ),
								'tablet'  => __( 'Tablet (768–1024px)', 'linkora-smart-contact-social-links' ),
								'mobile'  => __( 'Mobile (up to 767px)', 'linkora-smart-contact-social-links' ),
							);
							foreach ( $devices as $key => $label ) :
								?>
								<label class="lkra-check"><input type="checkbox" name="w[devices][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $w['devices'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
							<?php endforeach; ?>
							<p class="lkra-help"><?php esc_html_e( 'Device rules use screen width in CSS, so they work with page caching.', 'linkora-smart-contact-social-links' ); ?></p>
						</div>
					</div>
				</div>
			</section>
		</div>

		<aside class="lkra-preview" aria-label="<?php esc_attr_e( 'Live preview', 'linkora-smart-contact-social-links' ); ?>">
			<div class="lkra-preview__head">
				<strong><?php esc_html_e( 'Live preview', 'linkora-smart-contact-social-links' ); ?></strong>
				<div class="lkra-seg lkra-seg--sm" role="group" aria-label="<?php esc_attr_e( 'Preview device', 'linkora-smart-contact-social-links' ); ?>">
					<button type="button" class="lkra-seg__btn is-active" data-device="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'linkora-smart-contact-social-links' ); ?></button>
					<button type="button" class="lkra-seg__btn" data-device="tablet" aria-pressed="false"><?php esc_html_e( 'Tablet', 'linkora-smart-contact-social-links' ); ?></button>
					<button type="button" class="lkra-seg__btn" data-device="mobile" aria-pressed="false"><?php esc_html_e( 'Mobile', 'linkora-smart-contact-social-links' ); ?></button>
				</div>
			</div>
			<div class="lkra-preview__stage" data-device="desktop">
				<iframe class="lkra-preview__frame" title="<?php esc_attr_e( 'Widget preview', 'linkora-smart-contact-social-links' ); ?>" sandbox="allow-scripts" loading="lazy"></iframe>
			</div>
			<p class="lkra-preview__note" data-lkra-preview-note></p>
		</aside>
	</div>

	<div class="lkra-savebar" data-lkra-savebar hidden>
		<span><?php esc_html_e( 'You have unsaved changes.', 'linkora-smart-contact-social-links' ); ?></span>
		<button type="submit" class="lkra-btn lkra-btn--primary"><?php esc_html_e( 'Save changes', 'linkora-smart-contact-social-links' ); ?></button>
	</div>
</form>
