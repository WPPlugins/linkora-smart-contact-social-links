<?php
/**
 * Page-level visibility rules. Device rules are handled in CSS so pages stay cache-friendly.
 *
 * @package Linkora
 */

namespace Linkora\Frontend;

defined( 'ABSPATH' ) || exit;

final class Visibility {

	/**
	 * Whether a widget should appear on the current request.
	 */
	public static function matches( array $w ): bool {
		if ( empty( $w['enabled'] ) ) {
			return false;
		}

		switch ( $w['show_on'] ) {
			case 'home':
				$visible = is_front_page();
				break;

			case 'selected':
				// The homepage can be picked as a page when a static front page is used.
				$object_id = is_singular() ? (int) get_queried_object_id() : 0;
				$visible   = $object_id && in_array( $object_id, array_map( 'intval', (array) $w['pages'] ), true );
				break;

			default:
				$visible = true;
		}

		/**
		 * Filters whether a widget is visible on the current request.
		 *
		 * @param bool  $visible Visibility.
		 * @param array $w       Widget.
		 */
		return (bool) apply_filters( 'linkora_widget_visible', $visible, $w );
	}
}
