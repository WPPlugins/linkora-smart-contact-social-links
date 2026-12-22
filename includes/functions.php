<?php
/**
 * Public template tags for theme and plugin developers.
 *
 * @package Linkora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the inline HTML for a Linkora widget.
 *
 * @param int   $widget_id Widget ID. 0 uses the first widget.
 * @param array $args      Optional overrides, same keys as the [linkora] shortcode attributes.
 */
function linkora_get_widget_html( int $widget_id = 0, array $args = array() ): string {
	if ( ! class_exists( \Linkora\Frontend\Shortcode::class ) ) {
		return '';
	}
	$args['id'] = $widget_id;
	return \Linkora\Frontend\Shortcode::render( $args );
}

/**
 * Echoes a Linkora widget inline, e.g. in footer.php: <?php if ( function_exists( 'linkora_render' ) ) linkora_render( 1 ); ?>
 *
 * @param int   $widget_id Widget ID. 0 uses the first widget.
 * @param array $args      Optional overrides.
 */
function linkora_render( int $widget_id = 0, array $args = array() ): void {
	echo linkora_get_widget_html( $widget_id, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts in the renderer.
}
