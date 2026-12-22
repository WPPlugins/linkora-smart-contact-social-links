<?php
/**
 * Builds widget markup. Used by the frontend, the shortcode, the block, the
 * Elementor widget and the admin live preview, so output is identical everywhere.
 *
 * @package Linkora
 */

namespace Linkora\Frontend;

use Linkora\Data\Icons;
use Linkora\Data\Platforms;
use Linkora\Data\Store;
use Linkora\Support\UrlBuilder;

defined( 'ABSPATH' ) || exit;

final class Renderer {

	private static int $instance = 0;

	/**
	 * The widget as it will be rendered: defaults filled in, then values outside the
	 * allowed choices replaced by defaults (stored data is never changed here).
	 */
	public static function effective( array $w ): array {
		$d = Store::widget_defaults( (int) ( $w['id'] ?? 1 ) );
		$w = array_merge( $d, $w );

		foreach ( Store::choices() as $key => $allowed ) {
			if ( ! in_array( (string) $w[ $key ], $allowed, true ) ) {
				$w[ $key ] = $d[ $key ];
			}
		}

		/**
		 * Filters the widget about to be rendered. Extensions can map their own values
		 * onto the ones Linkora renders here.
		 *
		 * @param array $w Widget.
		 */
		$w = (array) apply_filters( 'linkora_effective_widget', $w );
		return array_merge( $d, $w );
	}

	/**
	 * Links shown by a widget, in display order.
	 *
	 * @param array      $w     Widget.
	 * @param array|null $links Optional link list (preview passes unsaved links).
	 */
	public static function links_for( array $w, ?array $links = null ): array {
		$links = $links ?? Store::links();
		$links = array_values( array_filter( $links, static fn( $l ) => ! empty( $l['enabled'] ) && '' !== UrlBuilder::href( $l ) ) );

		if ( 'categories' === $w['source'] ) {
			$cats  = (array) $w['categories'];
			$links = array_values( array_filter( $links, static fn( $l ) => in_array( $l['category'], $cats, true ) ) );
		} elseif ( 'selected' === $w['source'] ) {
			$ids   = (array) $w['link_ids'];
			$links = array_values( array_filter( $links, static fn( $l ) => in_array( $l['id'], $ids, true ) ) );
		}

		return (array) apply_filters( 'linkora_widget_links', $links, $w );
	}

	/**
	 * Renders a widget.
	 *
	 * @param array      $w      Widget (raw or effective).
	 * @param bool       $inline Force inline layout (shortcode, block, template tag).
	 * @param array|null $links  Optional links (preview).
	 */
	public static function render( array $w, bool $inline = false, ?array $links = null ): string {
		$w     = self::effective( $w );
		$items = self::links_for( $w, $links );
		if ( ! $items ) {
			return '';
		}

		$mode = $inline ? 'inline' : $w['mode'];
		++self::$instance;

		$html = match ( $mode ) {
			'expandable' => self::expandable( $w, $items ),
			'bar'        => self::bar( $w, $items ),
			'inline'     => self::inline( $w, $items ),
			default      => self::floating( $w, $items ),
		};

		/**
		 * Filters the final widget HTML.
		 */
		return (string) apply_filters( 'linkora_widget_html', $html, $w, $mode );
	}

	/* ---------------------------------------------------------------------
	 * Modes
	 * ------------------------------------------------------------------- */

	private static function floating( array $w, array $items ): string {
		$classes = array_merge(
			array( 'lkra', 'lkra--floating', 'lkra--' . $w['orientation'], 'lkra--tipside-' . self::tip_side( $w, 'floating' )[0] ),
			self::position_classes( $w ),
			self::design_classes( $w )
		);
		$list    = self::list( $w, $items, 'btn' );

		return sprintf(
			'<aside id="%1$s" class="%2$s" style="%3$s" data-lkra-w="%4$d" aria-label="%5$s"><div class="lkra__inner">%6$s</div></aside>',
			esc_attr( 'lkra-w-' . $w['id'] ),
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( self::style_vars( $w, true ) ),
			(int) $w['id'],
			esc_attr__( 'Contact and social links', 'linkora-smart-contact-social-links' ),
			$list
		);
	}

	private static function expandable( array $w, array $items ): string {
		$panel_id  = 'lkra-p-' . $w['id'];
		$direction = self::direction( $w );
		$align     = self::popup_align( $w );
		$classes   = array_merge(
			array( 'lkra', 'lkra--expandable', 'lkra--' . $w['expand_style'], 'lkra--dir-' . $direction, 'lkra--align-' . $align, 'lkra--tipside-' . self::tip_side( $w, 'expandable' )[0] ),
			self::position_classes( $w ),
			self::design_classes( $w )
		);

		if ( '' !== $w['fab_label'] ) {
			$classes[] = 'lkra--fab-labeled';
		}
		$is_popup = 'popup' === $w['expand_style'];
		$head     = '';
		if ( $is_popup && ( '' !== $w['panel_title'] || '' !== $w['panel_text'] || $w['show_close'] ) ) {
			$head  = '<div class="lkra__head"><div class="lkra__head-text">';
			$head .= '' !== $w['panel_title'] ? '<p class="lkra__heading">' . esc_html( $w['panel_title'] ) . '</p>' : '';
			$head .= '' !== $w['panel_text'] ? '<p class="lkra__sub">' . esc_html( $w['panel_text'] ) . '</p>' : '';
			$head .= '</div>';
			if ( $w['show_close'] ) {
				$head .= '<button type="button" class="lkra__close" data-lkra-close aria-label="' . esc_attr__( 'Close', 'linkora-smart-contact-social-links' ) . '">' . Icons::svg( 'close' ) . '</button>';
			}
			$head .= '</div>';
		}

		$list = self::list( $w, $items, $is_popup ? 'row' : 'btn' );

		$fab_icon = 'custom' === $w['fab_icon'] && '' !== $w['fab_svg']
			? self::svg_with_class( $w['fab_svg'] )
			: Icons::svg( $w['fab_icon'] );
		$label    = '' !== $w['fab_label'] ? $w['fab_label'] : __( 'Contact us', 'linkora-smart-contact-social-links' );

		$fab  = '<button type="button" class="lkra__fab" aria-expanded="false" aria-controls="' . esc_attr( $panel_id ) . '" data-lkra-toggle>';
		$fab .= '<span class="lkra__fab-icon lkra__fab-open">' . $fab_icon . '</span>';
		$fab .= '<span class="lkra__fab-icon lkra__fab-x">' . Icons::svg( 'close' ) . '</span>';
		$fab .= '' !== $w['fab_label']
			? '<span class="lkra__fab-label">' . esc_html( $w['fab_label'] ) . '</span>'
			: '<span class="lkra-sr">' . esc_html( $label ) . '</span>';
		$fab .= '</button>';

		$overlay = $w['overlay'] ? '<div class="lkra__overlay" data-lkra-close></div>' : '';

		return sprintf(
			'<aside id="%1$s" class="%2$s" style="%3$s" data-lkra-w="%4$d" data-lkra-expand aria-label="%5$s">%6$s<div class="lkra__inner"><div class="lkra__panel" id="%7$s" role="group" aria-label="%5$s">%8$s%9$s</div>%10$s</div></aside>',
			esc_attr( 'lkra-w-' . $w['id'] ),
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( self::style_vars( $w, true ) ),
			(int) $w['id'],
			esc_attr( $label ),
			$overlay,
			esc_attr( $panel_id ),
			$head,
			$list,
			$fab
		);
	}

	private static function bar( array $w, array $items ): string {
		$classes = array_merge(
			array(
				'lkra',
				'lkra--bar',
				'lkra--bar-' . $w['bar_orientation'],
				'lkra--bar-align-' . $w['bar_align'],
				'lkra--bar-m-' . $w['bar_mobile'],
				'lkra--tipside-' . self::tip_side( $w, 'bar' )[0],
			),
			'vertical' === $w['bar_orientation'] ? array( 'lkra--bar-side-' . $w['bar_side'] ) : array(),
			self::design_classes( $w )
		);

		return sprintf(
			'<aside id="%1$s" class="%2$s" style="%3$s" data-lkra-w="%4$d" aria-label="%5$s"><div class="lkra__inner">%6$s</div></aside>',
			esc_attr( 'lkra-w-' . $w['id'] ),
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( self::style_vars( $w, true ) . '--lkra-mcols:' . self::mobile_columns( count( $items ), (int) $w['bar_mobile_cols'] ) . ';' ),
			(int) $w['id'],
			esc_attr__( 'Contact and social links', 'linkora-smart-contact-social-links' ),
			self::list( $w, $items, 'btn' )
		);
	}

	/**
	 * Columns per row for the full-width mobile bar: at most $max, and rows as
	 * even as possible (with 5: 7 links → 4 + 3, 9 → 5 + 4, 10 → 5 + 5).
	 */
	private static function mobile_columns( int $count, int $max = 5 ): int {
		$max = max( 2, min( 8, $max ) );
		if ( $count <= $max ) {
			return max( 1, $count );
		}
		return (int) ceil( $count / ceil( $count / $max ) );
	}

	private static function inline( array $w, array $items ): string {
		$classes = array_merge(
			array( 'lkra', 'lkra--inline', 'lkra--layout-' . $w['inline_layout'], 'lkra--inline-' . $w['inline_align'], 'lkra--tipside-t' ),
			self::design_classes( $w )
		);
		$title = '' !== $w['inline_title'] ? '<p class="lkra__title">' . esc_html( $w['inline_title'] ) . '</p>' : '';

		return sprintf(
			'<div id="%1$s" class="%2$s" style="%3$s" data-lkra-w="%4$d">%5$s%6$s</div>',
			esc_attr( 'lkra-i-' . $w['id'] . '-' . self::$instance ),
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( self::style_vars( $w, false ) ),
			(int) $w['id'],
			$title,
			self::list( $w, $items, 'btn' )
		);
	}

	/* ---------------------------------------------------------------------
	 * Pieces
	 * ------------------------------------------------------------------- */

	/**
	 * @param string $variant btn (icon button, label visible only with "icon_label") | row (popup rows).
	 */
	private static function list( array $w, array $items, string $variant ): string {
		$html = '<ul class="lkra__list lkra__list--' . esc_attr( $variant ) . '">';
		foreach ( array_values( $items ) as $i => $link ) {
			$html .= '<li class="lkra__item" style="--i:' . (int) $i . '">' . self::item( $link, $w, $variant ) . '</li>';
		}
		return $html . '</ul>';
	}

	private static function item( array $link, array $w, string $variant ): string {
		$href = UrlBuilder::href( $link );
		$def  = Platforms::get( $link['platform'] );

		$name    = 'custom' === $link['platform'] ? $link['name'] : ( $def['name'] ?? $link['platform'] );
		$label   = '' !== $link['label'] ? $link['label'] : $name;
		$tooltip = '' !== $link['tooltip'] ? $link['tooltip'] : $label;
		$color   = '' !== $link['color'] ? $link['color'] : ( $def['color'] ?? '#5B45F5' );

		$scheme  = strtolower( (string) wp_parse_url( $href, PHP_URL_SCHEME ) );
		$web     = in_array( $scheme, array( 'http', 'https' ), true );
		$new_tab = $web && ! empty( $link['new_tab'] );

		$rel = array();
		if ( $new_tab ) {
			$rel[] = 'noopener';
			$rel[] = 'noreferrer';
		}
		if ( $web && ! empty( Store::settings()['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}

		$attrs = sprintf(
			'href="%1$s" class="lkra__link" style="--lkra-brand:%2$s" data-lkra-l="%3$s" data-lkra-p="%4$s"%5$s%6$s',
			esc_url( $href, UrlBuilder::URL_PROTOCOLS ),
			esc_attr( $color ),
			esc_attr( $link['id'] ),
			esc_attr( $link['platform'] ),
			$new_tab ? ' target="_blank"' : '',
			$rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : ''
		);

		$icon  = '<span class="lkra__icon">' . self::icon( $link, $def ) . '</span>';
		$extra = $new_tab ? '<span class="lkra-sr">' . esc_html__( '(opens in a new tab)', 'linkora-smart-contact-social-links' ) . '</span>' : '';

		if ( 'row' === $variant ) {
			$desc = '' !== $link['description'] ? '<span class="lkra__desc">' . esc_html( $link['description'] ) . '</span>' : '';
			return '<a ' . $attrs . '>' . $icon . '<span class="lkra__text"><span class="lkra__label">' . esc_html( $label ) . '</span>' . $desc . $extra . '</span></a>';
		}

		$tip = $w['tooltip'] ? '<span class="lkra__tip" aria-hidden="true">' . esc_html( $tooltip ) . '</span>' : '';
		return '<a ' . $attrs . '>' . $icon . '<span class="lkra__label">' . esc_html( $label ) . '</span>' . $extra . $tip . '</a>';
	}

	/**
	 * Icon markup for a link.
	 */
	public static function icon( array $link, ?array $def = null ): string {
		if ( 'svg' === $link['icon_type'] && '' !== $link['icon_svg'] ) {
			return self::svg_with_class( $link['icon_svg'] );
		}
		if ( 'media' === $link['icon_type'] && $link['icon_media'] ) {
			$src = wp_get_attachment_image_url( (int) $link['icon_media'], 'thumbnail' );
			if ( $src ) {
				return '<img class="lkra-img" src="' . esc_url( $src ) . '" alt="" width="24" height="24" loading="lazy" decoding="async">';
			}
		}
		$def  = $def ?? Platforms::get( $link['platform'] );
		$icon = (string) ( $def['icon'] ?? 'link' );
		if ( Icons::exists( $icon ) ) {
			return Icons::svg( $icon );
		}
		// Icons registered by extensions as raw SVG.
		if ( str_starts_with( trim( $icon ), '<svg' ) ) {
			return self::svg_with_class( \Linkora\Support\SvgSanitizer::sanitize( $icon ) );
		}
		return Icons::svg( 'link' );
	}

	/**
	 * Adds the icon class to an already sanitised SVG string.
	 */
	private static function svg_with_class( string $svg ): string {
		return preg_replace( '/^<svg\b/', '<svg class="lkra-svg"', $svg, 1 ) ?? '';
	}

	/* ---------------------------------------------------------------------
	 * Classes and CSS variables
	 * ------------------------------------------------------------------- */

	/**
	 * Position classes. The same position is used on desktop (d), tablet (t) and mobile (m).
	 */
	private static function position_classes( array $w ): array {
		$pos     = $w['position'];
		$side    = str_ends_with( $pos, 'left' ) ? 'l' : ( str_ends_with( $pos, 'right' ) ? 'r' : 'c' );
		$classes = array( 'lkra--fixed', 'lkra--d-' . $pos, 'lkra--t-' . $pos, 'lkra--m-' . $pos, 'lkra--side-' . $side );
		/**
		 * Filters the position classes of a fixed widget.
		 *
		 * @param string[] $classes Classes.
		 * @param array    $w       Widget.
		 */
		return array_map( 'strval', (array) apply_filters( 'linkora_position_classes', $classes, $w ) );
	}

	private static function design_classes( array $w ): array {
		$classes = array(
			'lkra--style-' . $w['icon_style'],
			'lkra--shape-' . $w['shape'],
			'lkra--display-' . $w['display'],
			'lkra--anim-' . $w['animation'],
			'lkra--hover-' . $w['hover_effect'],
			'lkra--shadow-' . $w['shadow'],
		);
		if ( $w['tooltip'] ) {
			$classes[] = 'lkra--tips';
		}
		$map = array(
			'desktop' => 'd',
			'tablet'  => 't',
			'mobile'  => 'm',
		);
		foreach ( $map as $device => $short ) {
			if ( ! in_array( $device, (array) $w['devices'], true ) ) {
				$classes[] = 'lkra--hide-' . $short;
			}
		}
		/**
		 * Filters the design classes of a widget.
		 *
		 * @param string[] $classes Classes.
		 * @param array    $w       Widget.
		 */
		return array_map( 'strval', (array) apply_filters( 'linkora_widget_classes', $classes, $w ) );
	}

	private static function style_vars( array $w, bool $fixed ): string {
		$size   = Store::SIZES[ $w['size'] ] ?? 48;
		$radius = match ( $w['shape'] ) {
			'circle' => '999px',
			'square' => '4px',
			default  => (int) round( $size * 0.3 ) . 'px',
		};

		$vars = array(
			'--lkra-size'   => $size . 'px',
			'--lkra-radius' => $radius,
			'--lkra-gap'    => (int) $w['spacing'] . 'px',
			'--lkra-bg'     => $w['bg_color'],
			'--lkra-fg'     => $w['icon_color'],
			'--lkra-text'   => $w['text_color'],
			'--lkra-popup'  => $w['popup_bg'],
			'--lkra-fab-bg' => $w['fab_bg'],
			'--lkra-fab-fg' => $w['fab_color'],
		);

		if ( $fixed ) {
			$vars['--lkra-z']    = (string) (int) $w['z_index'];
			$vars['--lkra-ox']   = (int) $w['offset_x'] . 'px';
			$vars['--lkra-oy']   = (int) $w['offset_y'] . 'px';
			$vars['--lkra-oxm']  = (int) $w['offset_x_mobile'] . 'px';
			$vars['--lkra-oym']  = (int) $w['offset_y_mobile'] . 'px';
			$vars['--lkra-bar']  = $w['bar_bg'];
			$vars['--lkra-barp'] = (int) $w['bar_padding'] . 'px';
		}

		/**
		 * Filters the CSS custom properties of a widget. Names must start with --lkra-.
		 *
		 * @param array $vars  Property => value.
		 * @param array $w     Widget.
		 * @param bool  $fixed Whether the widget is fixed on screen (not inline).
		 */
		$vars = (array) apply_filters( 'linkora_widget_style_vars', $vars, $w, $fixed );

		$out = '';
		foreach ( $vars as $k => $v ) {
			$k = (string) $k;
			$v = (string) $v;
			if ( ! preg_match( '/^--lkra-[a-z0-9-]+$/', $k ) || preg_match( '/[;{}<>"\\\\]/', $v ) ) {
				continue;
			}
			$out .= $k . ':' . $v . ';';
		}
		return $out;
	}

	private static function direction( array $w ): string {
		if ( 'auto' !== $w['direction'] ) {
			return $w['direction'];
		}
		$pos = $w['position'];
		if ( str_starts_with( $pos, 'top' ) ) {
			return 'down';
		}
		if ( 'middle-right' === $pos ) {
			return 'left';
		}
		if ( 'middle-left' === $pos ) {
			return 'right';
		}
		return 'up';
	}

	/**
	 * Which side tooltips open on: top | bottom | left | right.
	 */
	private static function tip_side( array $w, string $mode ): string {
		$pos   = $w['position'];
		$right = str_ends_with( $pos, 'right' );
		$left  = str_ends_with( $pos, 'left' );
		$top   = str_starts_with( $pos, 'top' );

		if ( 'bar' === $mode ) {
			if ( 'vertical' === $w['bar_orientation'] ) {
				return 'left' === $w['bar_side'] ? 'right' : 'left';
			}
			return 'top';
		}
		$vertical_list = 'floating' === $mode ? 'vertical' === $w['orientation'] : in_array( self::direction( $w ), array( 'up', 'down' ), true );
		if ( $vertical_list ) {
			return $left ? 'right' : 'left';
		}
		if ( $right || $left || ! $top ) {
			return $top ? 'bottom' : 'top';
		}
		return 'bottom';
	}

	private static function popup_align( array $w ): string {
		if ( 'auto' !== $w['popup_align'] ) {
			return $w['popup_align'];
		}
		$pos = $w['position'];
		if ( str_ends_with( $pos, 'center' ) ) {
			return 'center';
		}
		// Physical alignment: start = left edges, end = right edges.
		return str_ends_with( $pos, 'left' ) ? 'start' : 'end';
	}
}
