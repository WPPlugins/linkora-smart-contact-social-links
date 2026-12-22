<?php
/**
 * Admin page header.
 *
 * @package Linkora
 *
 * @var array  $pages Admin pages.
 * @var string $page  Current page slug.
 */

use Linkora\Admin\Actions;

defined( 'ABSPATH' ) || exit;

$lkra_nav = array(
	'linkora'             => array( __( 'Dashboard', 'linkora-smart-contact-social-links' ), array( 'linkora' ) ),
	'linkora-links'       => array( __( 'Links', 'linkora-smart-contact-social-links' ), array( 'linkora-links' ) ),
	'linkora-display'     => array( __( 'Widgets', 'linkora-smart-contact-social-links' ), array( 'linkora-display', 'linkora-design', 'linkora-visibility' ) ),
	'linkora-integration' => array( __( 'Shortcode & Integration', 'linkora-smart-contact-social-links' ), array( 'linkora-integration' ) ),
);
// Pages added by extensions through the linkora_admin_pages filter.
$lkra_core = array( 'linkora', 'linkora-links', 'linkora-display', 'linkora-design', 'linkora-visibility', 'linkora-integration', 'linkora-tools', 'linkora-settings', 'linkora-docs' );
foreach ( $pages as $lkra_slug => $lkra_page ) {
	if ( ! in_array( $lkra_slug, $lkra_core, true ) ) {
		$lkra_nav[ $lkra_slug ] = array( $lkra_page[0], array( $lkra_slug ) );
	}
}
$lkra_nav['linkora-tools']    = array( __( 'Import / Export', 'linkora-smart-contact-social-links' ), array( 'linkora-tools' ) );
$lkra_nav['linkora-settings'] = array( __( 'Settings', 'linkora-smart-contact-social-links' ), array( 'linkora-settings' ) );
$lkra_nav['linkora-docs']     = array( __( 'Docs', 'linkora-smart-contact-social-links' ), array( 'linkora-docs' ) );

$lkra_notice = Actions::take_flash();
?>
<div class="wrap lkra-wrap">
	<div class="lkra-app" data-lkra-page="<?php echo esc_attr( $page ); ?>">
		<header class="lkra-top">
			<a class="lkra-brand" href="<?php echo esc_url( admin_url( 'admin.php?page=linkora' ) ); ?>">
				<img src="<?php echo esc_url( LINKORA_URL . 'assets/logo.svg' ); ?>" alt="Linkora" width="160" height="35">
			</a>
			<span class="lkra-top__meta">
				<span class="lkra-chip"><?php echo esc_html( 'v' . LINKORA_VERSION ); ?></span>
			</span>
			<span class="lkra-top__tagline"><?php esc_html_e( 'One Plugin. Every Connection.', 'linkora-smart-contact-social-links' ); ?></span>
		</header>

		<nav class="lkra-nav" aria-label="<?php esc_attr_e( 'Linkora sections', 'linkora-smart-contact-social-links' ); ?>">
			<?php foreach ( $lkra_nav as $lkra_slug => $lkra_item ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $lkra_slug ) ); ?>" class="lkra-nav__item<?php echo in_array( $page, $lkra_item[1], true ) ? ' is-active' : ''; ?>"<?php echo in_array( $page, $lkra_item[1], true ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $lkra_item[0] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<hr class="wp-header-end">

		<?php if ( $lkra_notice ) : ?>
			<div class="lkra-notice lkra-notice--<?php echo esc_attr( 'error' === $lkra_notice[0] ? 'error' : 'success' ); ?>" role="<?php echo 'error' === $lkra_notice[0] ? 'alert' : 'status'; ?>">
				<p><?php echo esc_html( (string) $lkra_notice[1] ); ?></p>
			</div>
		<?php endif; ?>

		<main class="lkra-main">
