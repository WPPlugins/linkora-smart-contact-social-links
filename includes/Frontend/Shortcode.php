<?php
/**
 * [linkora] shortcode.
 *
 * Attributes (all optional):
 *  id        Widget ID. Default: first widget.
 *  layout    row | column | grid
 *  display   icon | icon_label
 *  size      sm | md | lg
 *  style     brand | filled | outline | minimal
 *  shape     circle | rounded | square
 *  align     left | center | right
 *  title     Heading shown above the links.
 *  category  Comma separated categories: contact,social,ai,business,other
 *  links     Comma separated link IDs (see Manage Links).
 *
 * @package Linkora
 */

namespace Linkora\Frontend;

use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

final class Shortcode {

	public static function register(): void {
		add_shortcode( 'linkora', array( self::class, 'shortcode' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function shortcode( $atts ): string {
		return self::render( is_array( $atts ) ? $atts : array() );
	}

	/**
	 * Renders an inline widget with optional overrides.
	 */
	public static function render( array $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'       => 0,
				'layout'   => '',
				'display'  => '',
				'size'     => '',
				'style'    => '',
				'shape'    => '',
				'align'    => '',
				'title'    => null,
				'category' => '',
				'links'    => '',
			),
			$atts,
			'linkora'
		);

		$widgets = Store::widgets();
		$id      = absint( $atts['id'] );
		$widget  = null;
		foreach ( $widgets as $w ) {
			if ( 0 === $id || (int) $w['id'] === $id ) {
				$widget = $w;
				break;
			}
		}
		if ( ! $widget || empty( $widget['enabled'] ) ) {
			return '';
		}

		$map = array(
			'layout'  => array( 'inline_layout', array( 'row', 'column', 'grid' ) ),
			'display' => array( 'display', array( 'icon', 'icon_label' ) ),
			'size'    => array( 'size', array( 'sm', 'md', 'lg' ) ),
			'style'   => array( 'icon_style', Store::ICON_STYLES ),
			'shape'   => array( 'shape', array( 'circle', 'rounded', 'square' ) ),
			'align'   => array( 'inline_align', array( 'left', 'center', 'right' ) ),
		);
		foreach ( $map as $att => [ $key, $allowed ] ) {
			$value = sanitize_key( (string) $atts[ $att ] );
			if ( in_array( $value, $allowed, true ) ) {
				$widget[ $key ] = $value;
			}
		}
		if ( null !== $atts['title'] ) {
			$widget['inline_title'] = sanitize_text_field( (string) $atts['title'] );
		}
		if ( '' !== $atts['category'] ) {
			$widget['source']     = 'categories';
			$widget['categories'] = array_filter( array_map( 'sanitize_key', explode( ',', (string) $atts['category'] ) ) );
		}
		if ( '' !== $atts['links'] ) {
			$widget['source']   = 'selected';
			$widget['link_ids'] = array_filter( array_map( 'sanitize_key', explode( ',', (string) $atts['links'] ) ) );
		}

		$html = Renderer::render( $widget, true );
		if ( '' !== $html ) {
			Frontend::ensure_assets();
		}
		return $html;
	}
}
