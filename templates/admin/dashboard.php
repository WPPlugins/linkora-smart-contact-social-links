<?php
/**
 * Dashboard.
 *
 * @package Linkora
 */

use Linkora\Data\Platforms;
use Linkora\Data\Store;
use Linkora\Frontend\Renderer;

defined( 'ABSPATH' ) || exit;

$lkra_links   = Store::links();
$lkra_active  = Store::active_links();
$lkra_widgets = Store::widgets();
$lkra_cats    = Platforms::categories();

$lkra_count = static function ( array $links, string $cat ): int {
	return count( array_filter( $links, static fn( $l ) => $l['category'] === $cat || ( 'other' === $cat && str_starts_with( $l['category'], 'c-' ) ) ) );
};

$lkra_stats = array(
	array( __( 'Total links', 'linkora-smart-contact-social-links' ), count( $lkra_links ), 'total' ),
	array( __( 'Active', 'linkora-smart-contact-social-links' ), count( $lkra_active ), 'active' ),
	array( __( 'Inactive', 'linkora-smart-contact-social-links' ), count( $lkra_links ) - count( $lkra_active ), 'inactive' ),
);
$lkra_cat_icons = array(
	'contact'  => 'whatsapp',
	'social'   => 'instagram',
	'ai'       => 'sparkles',
	'business' => 'googlemaps',
	'other'    => 'link',
);

$lkra_has_links = count( $lkra_active ) > 0;
$lkra_touched   = (bool) get_option( 'linkora_widget_touched' );
$lkra_steps     = array(
	array( __( 'Add and enable your contact details and profiles', 'linkora-smart-contact-social-links' ), $lkra_has_links, admin_url( 'admin.php?page=linkora-links' ) ),
	array( __( 'Pick a display mode, position and design', 'linkora-smart-contact-social-links' ), $lkra_touched, admin_url( 'admin.php?page=linkora-display' ) ),
	array( __( 'Check it on your website', 'linkora-smart-contact-social-links' ), $lkra_has_links && $lkra_touched, home_url( '/' ) ),
);
$lkra_mode_names = array(
	'floating'   => __( 'Floating icons', 'linkora-smart-contact-social-links' ),
	'expandable' => __( 'Expandable button', 'linkora-smart-contact-social-links' ),
	'bar'        => __( 'Floating bar', 'linkora-smart-contact-social-links' ),
	'inline'     => __( 'Inline only', 'linkora-smart-contact-social-links' ),
);
?>
<section class="lkra-hero">
	<div class="lkra-hero__text">
		<h1 class="lkra-h1">
			<?php
			echo count( $lkra_active )
				? esc_html__( 'Your connections at a glance', 'linkora-smart-contact-social-links' )
				: esc_html__( 'Welcome to Linkora', 'linkora-smart-contact-social-links' );
			?>
		</h1>
		<p class="lkra-lead">
			<?php esc_html_e( 'Manage every way visitors can reach you — WhatsApp, phone, social profiles, AI tools and business listings — and show them exactly where you want.', 'linkora-smart-contact-social-links' ); ?>
		</p>
		<div class="lkra-actions">
			<a class="lkra-btn lkra-btn--primary" href="<?php echo esc_url( admin_url( 'admin.php?page=linkora-links' ) ); ?>"><?php esc_html_e( 'Manage links', 'linkora-smart-contact-social-links' ); ?></a>
			<a class="lkra-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=linkora-display' ) ); ?>"><?php esc_html_e( 'Configure widget', 'linkora-smart-contact-social-links' ); ?></a>
			<a class="lkra-btn lkra-btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View site', 'linkora-smart-contact-social-links' ); ?></a>
		</div>
	</div>
	<?php if ( ! ( $lkra_has_links && $lkra_touched ) ) : ?>
		<ol class="lkra-steps">
			<?php foreach ( $lkra_steps as $lkra_i => $lkra_step ) : ?>
				<li class="lkra-steps__item<?php echo $lkra_step[1] ? ' is-done' : ''; ?>">
					<span class="lkra-steps__num"><?php echo (int) $lkra_i + 1; ?></span>
					<a href="<?php echo esc_url( $lkra_step[2] ); ?>"><?php echo esc_html( $lkra_step[0] ); ?></a>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
</section>

<section class="lkra-stats" aria-label="<?php esc_attr_e( 'Link statistics', 'linkora-smart-contact-social-links' ); ?>">
	<?php foreach ( $lkra_stats as $lkra_stat ) : ?>
		<div class="lkra-stat lkra-stat--<?php echo esc_attr( $lkra_stat[2] ); ?>">
			<span class="lkra-stat__label"><?php echo esc_html( $lkra_stat[0] ); ?></span>
			<span class="lkra-stat__value"><?php echo (int) $lkra_stat[1]; ?></span>
		</div>
	<?php endforeach; ?>
</section>

<section class="lkra-grid lkra-grid--cats">
	<?php foreach ( $lkra_cats as $lkra_key => $lkra_label ) : ?>
		<a class="lkra-catcard" href="<?php echo esc_url( admin_url( 'admin.php?page=linkora-links&category=' . $lkra_key ) ); ?>">
			<span class="lkra-catcard__icon"><?php echo \Linkora\Data\Icons::svg( $lkra_cat_icons[ $lkra_key ] ?? 'link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
			<span class="lkra-catcard__name"><?php echo esc_html( $lkra_label ); ?></span>
			<span class="lkra-catcard__count">
				<?php
				printf(
					/* translators: 1: active links, 2: total links */
					esc_html__( '%1$d active of %2$d', 'linkora-smart-contact-social-links' ),
					(int) $lkra_count( $lkra_active, $lkra_key ),
					(int) $lkra_count( $lkra_links, $lkra_key )
				);
				?>
			</span>
		</a>
	<?php endforeach; ?>
</section>

<div class="lkra-grid lkra-grid--2">
	<section class="lkra-card">
		<div class="lkra-card__head">
			<h2 class="lkra-h2"><?php echo esc_html( _n( 'Widget', 'Widgets', count( $lkra_widgets ), 'linkora-smart-contact-social-links' ) ); ?></h2>
			<a class="lkra-link" href="<?php echo esc_url( admin_url( 'admin.php?page=linkora-display' ) ); ?>"><?php esc_html_e( 'Edit', 'linkora-smart-contact-social-links' ); ?></a>
		</div>
		<?php if ( ! $lkra_widgets ) : ?>
			<p class="lkra-muted"><?php esc_html_e( 'No widgets yet. Create one under Widgets.', 'linkora-smart-contact-social-links' ); ?></p>
		<?php endif; ?>
		<ul class="lkra-widgetlist">
			<?php foreach ( $lkra_widgets as $lkra_w ) : ?>
				<?php $lkra_eff = Renderer::effective( $lkra_w ); ?>
				<li>
					<span class="lkra-dot<?php echo $lkra_w['enabled'] ? ' is-on' : ''; ?>" aria-hidden="true"></span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=linkora-display&widget=' . (int) $lkra_w['id'] ) ); ?>"><strong><?php echo esc_html( $lkra_w['name'] ); ?></strong></a>
					<span class="lkra-muted">
						<?php
						echo esc_html( $lkra_mode_names[ $lkra_eff['mode'] ] ?? $lkra_eff['mode'] );
						echo ' · ';
						echo esc_html(
							sprintf(
								/* translators: %d: number of links */
								_n( '%d link', '%d links', count( Renderer::links_for( $lkra_eff ) ), 'linkora-smart-contact-social-links' ),
								count( Renderer::links_for( $lkra_eff ) )
							)
						);
						echo ' · ';
						echo $lkra_w['enabled'] ? esc_html__( 'Enabled', 'linkora-smart-contact-social-links' ) : esc_html__( 'Disabled', 'linkora-smart-contact-social-links' );
						?>
					</span>
					<code class="lkra-code">[linkora id="<?php echo (int) $lkra_w['id']; ?>"]</code>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="lkra-card">
		<div class="lkra-card__head">
			<h2 class="lkra-h2"><?php esc_html_e( 'Show your links anywhere', 'linkora-smart-contact-social-links' ); ?></h2>
			<a class="lkra-link" href="<?php echo esc_url( admin_url( 'admin.php?page=linkora-integration' ) ); ?>"><?php esc_html_e( 'How to', 'linkora-smart-contact-social-links' ); ?></a>
		</div>
		<ul class="lkra-checks">
			<?php
			$lkra_places = array(
				__( 'Shortcode [linkora] in any post, page or text widget', 'linkora-smart-contact-social-links' ),
				__( 'Linkora Links block in the block editor', 'linkora-smart-contact-social-links' ),
				__( 'Linkora Links widget for classic sidebars and footers', 'linkora-smart-contact-social-links' ),
				__( 'Linkora Links widget in Elementor', 'linkora-smart-contact-social-links' ),
				__( 'Template tag linkora_render() in theme files', 'linkora-smart-contact-social-links' ),
			);
			foreach ( $lkra_places as $lkra_place ) :
				?>
				<li class="is-on"><?php echo esc_html( $lkra_place ); ?></li>
			<?php endforeach; ?>
		</ul>
	</section>
</div>
