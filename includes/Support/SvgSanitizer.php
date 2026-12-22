<?php
/**
 * Allow-list SVG sanitiser for user supplied icons.
 *
 * Keeps only basic shape elements and presentation attributes. Removes scripts,
 * event handlers, external references, styles, foreignObject, <use>, <image> and
 * anything else not on the list. Returns '' when the input is not a usable SVG.
 *
 * @package Linkora
 */

namespace Linkora\Support;

defined( 'ABSPATH' ) || exit;

final class SvgSanitizer {

	public const MAX_BYTES = 30720;

	private const ELEMENTS = array(
		'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon',
		'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'title', 'desc',
	);

	private const ATTRIBUTES = array(
		'viewbox', 'xmlns', 'width', 'height', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y',
		'x1', 'y1', 'x2', 'y2', 'points', 'transform', 'fill', 'fill-rule', 'fill-opacity',
		'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit',
		'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'opacity', 'clip-rule',
		'clip-path', 'id', 'offset', 'stop-color', 'stop-opacity', 'gradientunits',
		'gradienttransform', 'fx', 'fy', 'preserveaspectratio',
	);

	public static function sanitize( string $svg ): string {
		$svg = trim( $svg );
		if ( '' === $svg || strlen( $svg ) > self::MAX_BYTES || ! class_exists( \DOMDocument::class ) ) {
			return '';
		}
		// No DTDs or entities at all (XXE / billion laughs).
		if ( preg_match( '/<!(DOCTYPE|ENTITY)/i', $svg ) ) {
			return '';
		}
		// Drop XML declaration and comments.
		$svg = preg_replace( array( '/<\?xml.*?\?>/is', '/<!--.*?-->/s' ), '', $svg );

		$dom       = new \DOMDocument();
		$prev      = libxml_use_internal_errors( true );
		$loaded    = $dom->loadXML( $svg, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		if ( ! $loaded || ! $dom->documentElement || 'svg' !== strtolower( $dom->documentElement->localName ) ) {
			return '';
		}

		self::clean_node( $dom->documentElement );

		$root = $dom->documentElement;
		$root->setAttribute( 'xmlns', 'http://www.w3.org/2000/svg' );
		$root->removeAttribute( 'width' );
		$root->removeAttribute( 'height' );
		if ( ! $root->hasAttribute( 'viewBox' ) ) {
			$root->setAttribute( 'viewBox', '0 0 24 24' );
		}
		$root->setAttribute( 'aria-hidden', 'true' );
		$root->setAttribute( 'focusable', 'false' );

		$out = $dom->saveXML( $root );
		return is_string( $out ) ? $out : '';
	}

	private static function clean_node( \DOMElement $el ): void {
		// Attributes.
		$remove = array();
		foreach ( $el->attributes as $attr ) {
			$name  = strtolower( $attr->nodeName );
			$value = trim( (string) $attr->nodeValue );

			if ( ! in_array( $name, self::ATTRIBUTES, true ) ) {
				$remove[] = $attr->nodeName;
				continue;
			}
			if ( preg_match( '/(javascript|data|vbscript)\s*:|expression\s*\(|@import|<|>/i', $value ) ) {
				$remove[] = $attr->nodeName;
				continue;
			}
			// url() only for internal references such as url(#gradient).
			if ( stripos( $value, 'url(' ) !== false && ! preg_match( '/^url\(\s*#[A-Za-z0-9_\-]+\s*\)$/', $value ) ) {
				$remove[] = $attr->nodeName;
			}
		}
		foreach ( $remove as $name ) {
			$el->removeAttribute( $name );
		}

		// Children.
		$children = array();
		foreach ( $el->childNodes as $child ) {
			$children[] = $child;
		}
		foreach ( $children as $child ) {
			if ( $child instanceof \DOMElement ) {
				if ( ! in_array( strtolower( $child->localName ), self::ELEMENTS, true ) || 'svg' === strtolower( $child->localName ) ) {
					$el->removeChild( $child );
					continue;
				}
				self::clean_node( $child );
			} elseif ( $child instanceof \DOMText ) {
				// Text only inside <title>/<desc>.
				if ( ! in_array( strtolower( $el->localName ), array( 'title', 'desc' ), true ) ) {
					$el->removeChild( $child );
				}
			} else {
				// Comments, CDATA, processing instructions.
				$el->removeChild( $child );
			}
		}
	}
}
