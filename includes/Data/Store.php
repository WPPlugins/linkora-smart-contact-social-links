<?php
/**
 * Persistence for links, widgets and settings (WordPress options).
 *
 * All writes go through the sanitisers in this class so data from the admin,
 * the REST API and JSON imports is validated in one place.
 *
 * @package Linkora
 */

namespace Linkora\Data;

use Linkora\Support\SvgSanitizer;
use Linkora\Support\UrlBuilder;

defined( 'ABSPATH' ) || exit;

final class Store {

	public const OPT_LINKS    = 'linkora_links';
	public const OPT_WIDGETS  = 'linkora_widgets';
	public const OPT_SETTINGS = 'linkora_settings';
	public const OPT_BACKUPS  = 'linkora_backups';

	public const POSITIONS   = array( 'bottom-right', 'bottom-left', 'bottom-center', 'middle-right', 'middle-left' );
	public const MODES       = array( 'floating', 'expandable', 'bar', 'inline' );
	public const ICON_STYLES = array( 'brand', 'filled', 'outline', 'minimal' );
	public const SHAPES      = array( 'circle', 'rounded', 'square' );
	public const SIZES       = array( 'sm' => 40, 'md' => 48, 'lg' => 56 );
	public const SHADOWS     = array( 'none', 'soft' );
	public const ANIMATIONS  = array( 'none', 'fade', 'slide' );
	public const DEVICES     = array( 'desktop', 'tablet', 'mobile' );

	/**
	 * Allowed values for the widget settings that extensions may extend.
	 *
	 * @return array{position:string[],shape:string[],size:string[],shadow:string[],animation:string[]}
	 */
	public static function choices(): array {
		$defaults = array(
			'position'  => self::POSITIONS,
			'shape'     => self::SHAPES,
			'size'      => array_keys( self::SIZES ),
			'shadow'    => self::SHADOWS,
			'animation' => self::ANIMATIONS,
		);
		/**
		 * Filters the allowed values of widget settings. Extensions append values here
		 * and provide the matching CSS. Values Linkora ships cannot be removed.
		 *
		 * @param array $choices Setting key => list of allowed values.
		 */
		$choices = (array) apply_filters( 'linkora_widget_choices', $defaults );
		foreach ( $defaults as $key => $values ) {
			$extra            = isset( $choices[ $key ] ) && is_array( $choices[ $key ] ) ? array_map( 'strval', $choices[ $key ] ) : array();
			$defaults[ $key ] = array_values( array_unique( array_merge( $values, $extra ) ) );
		}
		return $defaults;
	}

	/* ---------------------------------------------------------------------
	 * Seeding
	 * ------------------------------------------------------------------- */

	/**
	 * Creates default data on first install. Never overwrites existing data.
	 */
	public static function seed(): void {
		if ( false === get_option( self::OPT_LINKS, false ) ) {
			$links = array();
			foreach ( Platforms::raw() as $id => $row ) {
				$links[] = array_merge(
					self::link_defaults(),
					array(
						'id'       => 'lk_' . str_replace( '_', '', $id ),
						'platform' => $id,
						'category' => $row['category'],
						'value'    => $row['default_url'],
						'country'  => '',
					)
				);
			}
			add_option( self::OPT_LINKS, $links, '', true );
		}
		if ( false === get_option( self::OPT_WIDGETS, false ) ) {
			add_option( self::OPT_WIDGETS, array( self::widget_defaults( 1 ) ), '', true );
		}
		if ( false === get_option( self::OPT_SETTINGS, false ) ) {
			add_option( self::OPT_SETTINGS, self::settings_defaults(), '', true );
		}
	}

	/* ---------------------------------------------------------------------
	 * Defaults
	 * ------------------------------------------------------------------- */

	public static function link_defaults(): array {
		return array(
			'id'             => '',
			'platform'       => 'external',
			'category'       => 'other',
			'category_label' => '',
			'name'           => '',
			'label'          => '',
			'tooltip'        => '',
			'description'    => '',
			'value'          => '',
			'country'        => '',
			'message'        => '',
			'subject'        => '',
			'color'          => '',
			'icon_type'      => 'default',
			'icon_svg'       => '',
			'icon_media'     => 0,
			'new_tab'        => true,
			'enabled'        => false,
		);
	}

	public static function widget_defaults( int $id = 1 ): array {
		$defaults = array(
			'id'              => $id,
			'name'            => 1 === $id ? 'Main widget' : 'Widget ' . $id,
			'enabled'         => true,
			'mode'            => 'expandable',

			// Links.
			'source'          => 'all',
			'categories'      => array(),
			'link_ids'        => array(),

			// Position.
			'position'        => 'bottom-right',
			'offset_x'        => 24,
			'offset_y'        => 24,
			'offset_x_mobile' => 16,
			'offset_y_mobile' => 16,
			'z_index'         => 99990,
			'orientation'     => 'vertical',

			// Expandable.
			'expand_style'    => 'popup',
			'direction'       => 'auto',
			'popup_align'     => 'auto',
			'fab_icon'        => 'chat',
			'fab_svg'         => '',
			'fab_label'       => '',
			'panel_title'     => 'Need help?',
			'panel_text'      => 'Pick your favourite way to reach us.',
			'overlay'         => false,
			'show_close'      => true,

			// Bar.
			'bar_align'       => 'center',
			'bar_orientation' => 'horizontal',
			'bar_side'        => 'left',
			'bar_mobile'      => 'full',
			'bar_mobile_cols' => 5,
			'bar_bg'          => '#FFFFFF',
			'bar_padding'     => 10,

			// Inline.
			'inline_layout'   => 'row',
			'inline_align'    => 'left',
			'inline_title'    => '',
			'auto_insert'     => 'none',

			// Design.
			'icon_style'      => 'brand',
			'display'         => 'icon',
			'shape'           => 'circle',
			'size'            => 'md',
			'bg_color'        => '#5B45F5',
			'icon_color'      => '#FFFFFF',
			'text_color'      => '#16133D',
			'popup_bg'        => '#FFFFFF',
			'fab_bg'          => '#5B45F5',
			'fab_color'       => '#FFFFFF',
			'spacing'         => 10,
			'shadow'          => 'soft',
			'animation'       => 'fade',
			'hover_effect'    => 'lift',
			'tooltip'         => true,

			// Visibility.
			'show_on'         => 'all',
			'pages'           => array(),
			'devices'         => self::DEVICES,
		);
		/**
		 * Filters widget defaults. Extensions add defaults for their own keys here.
		 *
		 * @param array $defaults Widget defaults.
		 * @param int   $id       Widget ID.
		 */
		return array_merge( (array) apply_filters( 'linkora_widget_defaults', $defaults, $id ), $defaults );
	}

	public static function settings_defaults(): array {
		return array(
			'nofollow'         => false,
			'delete_on_remove' => false,
		);
	}

	/* ---------------------------------------------------------------------
	 * Read
	 * ------------------------------------------------------------------- */

	/**
	 * All links in display order.
	 */
	public static function links(): array {
		$links = get_option( self::OPT_LINKS, array() );
		if ( ! is_array( $links ) ) {
			return array();
		}
		$out = array();
		foreach ( $links as $link ) {
			if ( is_array( $link ) ) {
				$out[] = array_merge( self::link_defaults(), $link );
			}
		}
		return $out;
	}

	public static function link( string $id ): ?array {
		foreach ( self::links() as $link ) {
			if ( $link['id'] === $id ) {
				return $link;
			}
		}
		return null;
	}

	/**
	 * Enabled links with a valid URL.
	 */
	public static function active_links(): array {
		return array_values(
			array_filter(
				self::links(),
				static fn( $l ) => $l['enabled'] && '' !== UrlBuilder::href( $l )
			)
		);
	}

	/**
	 * Every saved widget, in order. All of them can be edited, deleted and shown.
	 * The list is empty when the user has deleted every widget.
	 */
	public static function widgets(): array {
		$widgets = get_option( self::OPT_WIDGETS, false );
		if ( false === $widgets ) {
			return array( self::widget_defaults( 1 ) ); // Not seeded yet.
		}
		if ( ! is_array( $widgets ) ) {
			return array();
		}
		$out = array();
		foreach ( $widgets as $w ) {
			if ( is_array( $w ) && ! empty( $w['id'] ) ) {
				$out[] = array_merge( self::widget_defaults( (int) $w['id'] ), $w );
			}
		}
		return $out;
	}

	/**
	 * The first saved widget, or null when there is none.
	 */
	public static function first_widget(): ?array {
		$widgets = self::widgets();
		return $widgets ? $widgets[0] : null;
	}

	public static function widget( int $id ): ?array {
		foreach ( self::widgets() as $w ) {
			if ( (int) $w['id'] === $id ) {
				return $w;
			}
		}
		return null;
	}

	public static function settings(): array {
		$s = get_option( self::OPT_SETTINGS, array() );
		$s = is_array( $s ) ? $s : array();
		// Only known settings are returned (older data may hold keys that no longer exist).
		return array_merge( self::settings_defaults(), array_intersect_key( $s, self::settings_defaults() ) );
	}

	/* ---------------------------------------------------------------------
	 * Write
	 * ------------------------------------------------------------------- */

	/**
	 * Sanitises and saves the full link list.
	 *
	 * @return true|\WP_Error
	 */
	public static function save_links( array $links ) {
		$clean = self::sanitize_links( $links );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		update_option( self::OPT_LINKS, $clean, true );
		do_action( 'linkora_links_saved', $clean );
		return true;
	}

	/**
	 * @return array|\WP_Error
	 */
	public static function sanitize_links( array $links ) {
		$clean = array();
		$seen  = array();
		foreach ( $links as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$link = self::sanitize_link( $raw );
			if ( isset( $seen[ $link['id'] ] ) ) {
				$link['id'] = self::new_link_id();
			}
			$seen[ $link['id'] ] = true;
			$clean[]             = $link;
			if ( count( $clean ) >= 500 ) {
				break;
			}
		}
		return $clean;
	}

	public static function new_link_id(): string {
		return 'lk_' . strtolower( wp_generate_password( 10, false, false ) );
	}

	public static function sanitize_link( array $raw ): array {
		$d    = self::link_defaults();
		$link = array();

		$id         = self::scalar( $raw['id'] ?? '' );
		$link['id'] = preg_match( '/^lk_[a-z0-9]{1,24}$/', $id ) ? $id : self::new_link_id();

		$platform         = sanitize_key( self::scalar( $raw['platform'] ?? '' ) );
		$def              = Platforms::get( $platform );
		$link['platform'] = $def ? $platform : 'custom';
		$type             = $def['type'] ?? 'url';

		if ( $def ) {
			$link['category']       = $def['category'];
			$link['category_label'] = '';
			$link['name']           = '';
		} else {
			$category = sanitize_key( self::scalar( $raw['category'] ?? 'other' ) );
			$label    = self::text( $raw['category_label'] ?? '', 40 );
			if ( in_array( $category, Platforms::category_keys(), true ) ) {
				$link['category']       = $category;
				$link['category_label'] = '';
			} elseif ( '' !== $label ) {
				$link['category']       = 'c-' . substr( sanitize_title( $label ), 0, 30 );
				$link['category_label'] = $label;
			} else {
				$link['category']       = 'other';
				$link['category_label'] = '';
			}
			$link['name'] = self::text( $raw['name'] ?? '', 60 );
			if ( '' === $link['name'] ) {
				$link['name'] = __( 'Custom link', 'linkora-smart-contact-social-links' );
			}
		}

		$link['label']       = self::text( $raw['label'] ?? '', 80 );
		$link['tooltip']     = self::text( $raw['tooltip'] ?? '', 120 );
		$link['description'] = mb_substr( sanitize_textarea_field( self::scalar( $raw['description'] ?? '' ) ), 0, 300 );

		// Value by type.
		$value = trim( self::scalar( $raw['value'] ?? '' ) );
		switch ( $type ) {
			case 'whatsapp':
			case 'phone':
				$plus          = str_starts_with( $value, '+' ) ? '+' : '';
				$link['value'] = substr( $plus . preg_replace( '/[^\d\s\-().]/', '', $value ), 0, 32 );
				break;
			case 'email':
				$link['value'] = sanitize_email( $value );
				break;
			case 'telegram':
				$link['value'] = substr( sanitize_text_field( $value ), 0, 200 );
				break;
			default:
				$link['value'] = '' === $value ? '' : UrlBuilder::url( $value );
		}

		$country         = strtoupper( self::scalar( $raw['country'] ?? '' ) );
		$link['country'] = preg_match( '/^[A-Z]{2}$/', $country ) && '' !== UrlBuilder::dial_code( $country ) ? $country : '';
		$link['message'] = mb_substr( sanitize_textarea_field( self::scalar( $raw['message'] ?? '' ) ), 0, 500 );
		$link['subject'] = self::text( $raw['subject'] ?? '', 150 );
		$link['color']   = (string) ( sanitize_hex_color( self::scalar( $raw['color'] ?? '' ) ) ?? '' );

		// Icon.
		$icon_type         = self::scalar( $raw['icon_type'] ?? 'default' );
		$link['icon_type'] = in_array( $icon_type, array( 'default', 'svg', 'media' ), true ) ? $icon_type : 'default';
		$link['icon_svg']  = '';
		$link['icon_media'] = 0;
		if ( 'svg' === $link['icon_type'] ) {
			$link['icon_svg'] = SvgSanitizer::sanitize( self::scalar( $raw['icon_svg'] ?? '' ) );
			if ( '' === $link['icon_svg'] ) {
				$link['icon_type'] = 'default';
			}
		} elseif ( 'media' === $link['icon_type'] ) {
			$media = absint( self::scalar( $raw['icon_media'] ?? 0 ) );
			if ( $media && wp_attachment_is_image( $media ) ) {
				$link['icon_media'] = $media;
			} else {
				$link['icon_type'] = 'default';
			}
		}

		$link['new_tab'] = self::bool( $raw['new_tab'] ?? $d['new_tab'] );
		$link['enabled'] = self::bool( $raw['enabled'] ?? false ) && '' !== UrlBuilder::href( $link );

		return $link;
	}

	/**
	 * Saves (adds or replaces) one widget.
	 *
	 * The widget is always validated with sanitize_widget() here, even when the
	 * caller has already done so (validation is idempotent), so no code path can
	 * store unvalidated values. Stored extension keys this request does not manage
	 * are kept.
	 *
	 * @param array $widget Widget values (validated again here).
	 * @return array Saved widget.
	 */
	public static function save_widget( array $widget ): array {
		$widget  = self::sanitize_widget( $widget );
		$widgets = self::widgets();
		$found   = false;
		foreach ( $widgets as $i => $w ) {
			if ( (int) $w['id'] === $widget['id'] ) {
				$stored        = get_option( self::OPT_WIDGETS, array() );
				$previous      = self::stored_widget( is_array( $stored ) ? $stored : array(), $widget['id'] );
				$widget        = array_merge( self::extension_values( array_diff_key( $previous, $widget ) ), $widget );
				$widgets[ $i ] = $widget;
				$found         = true;
				break;
			}
		}
		if ( ! $found ) {
			$widgets[] = $widget;
		}
		update_option( self::OPT_WIDGETS, array_values( $widgets ), true );
		update_option( 'linkora_widget_touched', 1, false );
		do_action( 'linkora_widget_saved', $widget );
		return $widget;
	}

	/**
	 * A widget exactly as stored (without defaults merged in).
	 */
	private static function stored_widget( array $stored, int $id ): array {
		foreach ( $stored as $w ) {
			if ( is_array( $w ) && (int) ( $w['id'] ?? 0 ) === $id ) {
				return $w;
			}
		}
		return array();
	}

	public static function next_widget_id(): int {
		$stored = get_option( self::OPT_WIDGETS, array() );
		$ids    = array( 0 );
		foreach ( is_array( $stored ) ? $stored : array() as $w ) {
			$ids[] = is_array( $w ) ? absint( $w['id'] ?? 0 ) : 0;
		}
		return min( 999999, max( $ids ) + 1 );
	}

	/**
	 * Creates a new widget with default settings.
	 *
	 * @return array The new widget.
	 */
	public static function add_widget(): array {
		$id = self::next_widget_id();
		return self::save_widget( array_merge( self::widget_defaults( $id ), array( 'mode' => 'floating' ) ) );
	}

	/**
	 * Deletes a widget. Any widget can be deleted, including the last one.
	 */
	public static function delete_widget( int $id ): bool {
		$widgets = self::widgets();
		$left    = array_values( array_filter( $widgets, static fn( $w ) => (int) $w['id'] !== $id ) );
		if ( count( $left ) === count( $widgets ) ) {
			return false; // No such widget.
		}
		update_option( self::OPT_WIDGETS, $left, true );
		do_action( 'linkora_widget_deleted', $id );
		return true;
	}

	/**
	 * Validates one widget against Linkora's widget schema.
	 *
	 * Only the keys listed below are read; every other key is dropped. Each key is
	 * checked for its own type: allowed-value lists for choices, clamped integers,
	 * strict booleans, hex colours, plain text with a length limit, ID lists and
	 * sanitised SVG. Values of the wrong type (for example an array where text is
	 * expected) fall back to the default.
	 */
	public static function sanitize_widget( array $raw ): array {
		$id = min( 999999, max( 1, absint( self::scalar( $raw['id'] ?? 1 ) ) ) );
		$d  = self::widget_defaults( $id );
		$w  = array( 'id' => $id );

		$w['name']    = self::text( $raw['name'] ?? $d['name'], 60 ) ?: $d['name'];
		$w['enabled'] = self::bool( $raw['enabled'] ?? false );
		$w['mode']    = self::pick( $raw['mode'] ?? '', self::MODES, $d['mode'] );

		$w['source']     = self::pick( $raw['source'] ?? '', array( 'all', 'categories', 'selected' ), 'all' );
		$w['categories'] = self::keys( $raw['categories'] ?? array() );
		$w['link_ids']   = array_values( array_filter( self::keys( $raw['link_ids'] ?? array(), '/^lk_[a-z0-9]{1,24}$/' ) ) );

		$choices              = self::choices();
		$w['position']        = self::pick( $raw['position'] ?? '', $choices['position'], $d['position'] );
		$w['offset_x']        = self::int( $raw['offset_x'] ?? $d['offset_x'], 0, 500 );
		$w['offset_y']        = self::int( $raw['offset_y'] ?? $d['offset_y'], 0, 500 );
		$w['offset_x_mobile'] = self::int( $raw['offset_x_mobile'] ?? $d['offset_x_mobile'], 0, 200 );
		$w['offset_y_mobile'] = self::int( $raw['offset_y_mobile'] ?? $d['offset_y_mobile'], 0, 400 );
		$w['z_index']         = self::int( $raw['z_index'] ?? $d['z_index'], 1, 2147483000 );
		$w['orientation']     = self::pick( $raw['orientation'] ?? '', array( 'vertical', 'horizontal' ), 'vertical' );

		$w['expand_style'] = self::pick( $raw['expand_style'] ?? '', array( 'popup', 'stack' ), 'popup' );
		$w['direction']    = self::pick( $raw['direction'] ?? '', array( 'auto', 'up', 'down', 'left', 'right' ), 'auto' );
		$w['popup_align']  = self::pick( $raw['popup_align'] ?? '', array( 'auto', 'start', 'center', 'end' ), 'auto' );
		$w['fab_icon']     = self::pick( $raw['fab_icon'] ?? '', array_merge( array_keys( Icons::fab_choices() ), array( 'custom' ) ), 'chat' );
		$w['fab_svg']      = SvgSanitizer::sanitize( self::scalar( $raw['fab_svg'] ?? '' ) );
		if ( 'custom' === $w['fab_icon'] && '' === $w['fab_svg'] ) {
			$w['fab_icon'] = 'chat';
		}
		$w['fab_label']   = self::text( $raw['fab_label'] ?? '', 40 );
		$w['panel_title'] = self::text( $raw['panel_title'] ?? '', 80 );
		$w['panel_text']  = self::text( $raw['panel_text'] ?? '', 200 );
		$w['overlay']     = self::bool( $raw['overlay'] ?? false );
		$w['show_close']  = self::bool( $raw['show_close'] ?? false );

		$w['bar_align']       = self::pick( $raw['bar_align'] ?? '', array( 'left', 'center', 'right', 'stretch' ), 'center' );
		$w['bar_orientation'] = self::pick( $raw['bar_orientation'] ?? '', array( 'horizontal', 'vertical' ), 'horizontal' );
		$w['bar_side']        = self::pick( $raw['bar_side'] ?? '', array( 'left', 'right' ), 'left' );
		$w['bar_mobile']      = self::pick( $raw['bar_mobile'] ?? '', array( 'full', 'same', 'hide' ), 'full' );
		$w['bar_bg']          = self::color( $raw['bar_bg'] ?? '', $d['bar_bg'] );
		$w['bar_padding']     = self::int( $raw['bar_padding'] ?? $d['bar_padding'], 0, 40 );
		$cols                 = self::scalar( $raw['bar_mobile_cols'] ?? '' );
		// Anything that is not a number (empty, text, arrays) means "use the default".
		$w['bar_mobile_cols'] = is_numeric( $cols ) ? self::int( $cols, 2, 8 ) : $d['bar_mobile_cols'];

		$w['inline_layout'] = self::pick( $raw['inline_layout'] ?? '', array( 'row', 'column', 'grid' ), 'row' );
		$w['inline_align']  = self::pick( $raw['inline_align'] ?? '', array( 'left', 'center', 'right' ), 'left' );
		$w['inline_title']  = self::text( $raw['inline_title'] ?? '', 80 );
		$w['auto_insert']   = self::pick( $raw['auto_insert'] ?? '', array( 'none', 'before', 'after' ), 'none' );

		$w['icon_style']   = self::pick( $raw['icon_style'] ?? '', self::ICON_STYLES, 'brand' );
		$w['display']      = self::pick( $raw['display'] ?? '', array( 'icon', 'icon_label' ), 'icon' );
		$w['shape']        = self::pick( $raw['shape'] ?? '', $choices['shape'], 'circle' );
		$w['size']         = self::pick( $raw['size'] ?? '', $choices['size'], 'md' );
		$w['bg_color']     = self::color( $raw['bg_color'] ?? '', $d['bg_color'] );
		$w['icon_color']   = self::color( $raw['icon_color'] ?? '', $d['icon_color'] );
		$w['text_color']   = self::color( $raw['text_color'] ?? '', $d['text_color'] );
		$w['popup_bg']     = self::color( $raw['popup_bg'] ?? '', $d['popup_bg'] );
		$w['fab_bg']       = self::color( $raw['fab_bg'] ?? '', $d['fab_bg'] );
		$w['fab_color']    = self::color( $raw['fab_color'] ?? '', $d['fab_color'] );
		$w['spacing']      = self::int( $raw['spacing'] ?? $d['spacing'], 0, 40 );
		$w['shadow']       = self::pick( $raw['shadow'] ?? '', $choices['shadow'], 'soft' );
		$w['animation']    = self::pick( $raw['animation'] ?? '', $choices['animation'], 'fade' );
		$w['hover_effect'] = self::pick( $raw['hover_effect'] ?? '', array( 'none', 'lift', 'scale', 'glow' ), 'lift' );
		$w['tooltip']      = self::bool( $raw['tooltip'] ?? false );

		$w['show_on'] = self::pick( $raw['show_on'] ?? '', array( 'all', 'home', 'selected' ), 'all' );
		$w['pages']   = self::ids( $raw['pages'] ?? array() );
		$devices      = array_values( array_intersect( self::DEVICES, self::keys( $raw['devices'] ?? array() ) ) );
		$w['devices'] = $devices ?: self::DEVICES;

		/**
		 * Filters a widget after Linkora has validated it. Callbacks receive validated
		 * data only. They may add their own keys (lowercase names; scalar values or
		 * flat lists of scalars), which are checked again below; they cannot change
		 * the keys validated above.
		 *
		 * @param array $w Validated widget.
		 */
		$filtered = apply_filters( 'linkora_sanitize_widget', $w );
		$extra    = self::extension_values( is_array( $filtered ) ? array_diff_key( $filtered, $w ) : array() );
		return array_merge( $extra, $w );
	}

	/**
	 * Validates extra widget keys added by extensions: lowercase names, and only
	 * booleans, integers, plain-text strings or short flat lists of those.
	 *
	 * @param array $values Extra keys and values.
	 * @return array Valid extra keys.
	 */
	private static function extension_values( array $values ): array {
		$extra = array();
		foreach ( $values as $key => $value ) {
			if ( ! is_string( $key ) || ! preg_match( '/^[a-z][a-z0-9_]{0,39}$/', $key ) ) {
				continue;
			}
			if ( is_bool( $value ) || is_int( $value ) ) {
				$extra[ $key ] = $value;
			} elseif ( is_string( $value ) ) {
				$extra[ $key ] = mb_substr( sanitize_text_field( $value ), 0, 500 );
			} elseif ( is_array( $value ) && self::is_list( $value ) && count( $value ) <= 200 ) {
				$extra[ $key ] = array_values( array_filter( array_map( static fn( $v ) => is_int( $v ) ? $v : ( is_string( $v ) ? mb_substr( sanitize_text_field( $v ), 0, 200 ) : null ), $value ), static fn( $v ) => null !== $v ) );
			}
		}
		return $extra;
	}

	public static function save_settings( array $raw ): array {
		$s = self::sanitize_settings( $raw );
		update_option( self::OPT_SETTINGS, $s, true );
		return $s;
	}

	public static function sanitize_settings( array $raw ): array {
		return array(
			'nofollow'         => self::bool( $raw['nofollow'] ?? false ),
			'delete_on_remove' => self::bool( $raw['delete_on_remove'] ?? false ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Backups (snapshots taken before imports and resets)
	 * ------------------------------------------------------------------- */

	public static function export_data(): array {
		$data = array(
			'plugin'      => 'linkora',
			'version'     => LINKORA_VERSION,
			'exported_at' => gmdate( 'c' ),
			'links'       => self::links(),
			'widgets'     => self::widgets(),
			'settings'    => self::settings(),
		);
		/**
		 * Filters the export payload. Extensions may add their own data under their own
		 * key. Imports only read Linkora's own keys (links, widgets, settings).
		 *
		 * @param array $data Export payload.
		 */
		return (array) apply_filters( 'linkora_export_data', $data );
	}

	public static function backups(): array {
		$b = get_option( self::OPT_BACKUPS, array() );
		return is_array( $b ) ? $b : array();
	}

	public static function create_backup( string $reason ): void {
		$backups = self::backups();
		array_unshift(
			$backups,
			array(
				'id'      => strtolower( wp_generate_password( 10, false, false ) ),
				'time'    => time(),
				'reason'  => self::text( $reason, 60 ),
				'payload' => self::export_data(),
			)
		);
		update_option( self::OPT_BACKUPS, array_slice( $backups, 0, 5 ), false );
	}

	/**
	 * Validates an export payload and writes it.
	 *
	 * @param array $data    Decoded JSON.
	 * @param bool  $replace Replace links (true) or append missing ones (false).
	 * @return true|\WP_Error
	 */
	public static function import( array $data, bool $replace = true ) {
		$check = self::validate_import( $data );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$links = $data['links'];
		if ( ! $replace ) {
			$existing = self::links();
			$ids      = array_column( $existing, 'id' );
			foreach ( $links as $l ) {
				if ( is_array( $l ) && ! in_array( self::scalar( $l['id'] ?? '' ), $ids, true ) ) {
					$existing[] = $l;
				}
			}
			$links = $existing;
		}

		$clean_links = self::sanitize_links( $links );
		if ( is_wp_error( $clean_links ) ) {
			return $clean_links;
		}

		$clean_widgets = null;
		if ( $replace && isset( $data['widgets'] ) ) {
			$clean_widgets = array();
			foreach ( $data['widgets'] as $w ) {
				if ( is_array( $w ) ) {
					$w = self::sanitize_widget( $w );
					$clean_widgets[ $w['id'] ] = $w; // One entry per ID.
				}
			}
			$clean_widgets = array_values( $clean_widgets );
		}

		$clean_settings = null;
		if ( $replace && isset( $data['settings'] ) ) {
			$clean_settings = self::sanitize_settings( $data['settings'] );
		}

		self::create_backup( __( 'Before import', 'linkora-smart-contact-social-links' ) );
		update_option( self::OPT_LINKS, $clean_links, true );
		if ( null !== $clean_widgets ) {
			update_option( self::OPT_WIDGETS, $clean_widgets, true );
		}
		if ( null !== $clean_settings ) {
			update_option( self::OPT_SETTINGS, $clean_settings, true );
		}

		/**
		 * Fires after an import. Receives only the validated values that were saved,
		 * never the imported file's contents.
		 *
		 * @param array $saved {links: array, widgets: array|null, settings: array|null, replace: bool}
		 */
		do_action(
			'linkora_imported',
			array(
				'links'    => $clean_links,
				'widgets'  => $clean_widgets,
				'settings' => $clean_settings,
				'replace'  => $replace,
			)
		);
		return true;
	}

	/**
	 * Checks the structure of an export file before anything is read from it.
	 *
	 * @return true|\WP_Error
	 */
	public static function validate_import( array $data ) {
		$invalid = new \WP_Error( 'linkora_import_invalid', __( 'This file is not a Linkora export.', 'linkora-smart-contact-social-links' ) );
		if ( 'linkora' !== ( $data['plugin'] ?? '' ) ) {
			return $invalid;
		}
		$version = $data['version'] ?? '';
		if ( ! is_string( $version ) || ! preg_match( '/^\d{1,3}\.\d{1,3}(\.\d{1,3})?$/', $version ) ) {
			return $invalid;
		}
		if ( version_compare( $version, LINKORA_VERSION, '>' ) ) {
			return new \WP_Error( 'linkora_import_version', __( 'This file was exported from a newer version of Linkora. Update Linkora first.', 'linkora-smart-contact-social-links' ) );
		}
		if ( ! isset( $data['links'] ) || ! is_array( $data['links'] ) || ! self::is_list( $data['links'] ) || count( $data['links'] ) > 500 ) {
			return $invalid;
		}
		if ( isset( $data['widgets'] ) && ( ! is_array( $data['widgets'] ) || ! self::is_list( $data['widgets'] ) || count( $data['widgets'] ) > 50 ) ) {
			return $invalid;
		}
		if ( isset( $data['settings'] ) && ! is_array( $data['settings'] ) ) {
			return $invalid;
		}
		return true;
	}

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------- */

	public static function bool( $v ): bool {
		return in_array( $v, array( true, 1, '1', 'true', 'on', 'yes' ), true );
	}

	/**
	 * True for a list (sequential keys 0..n-1). Same as PHP 8.1's array_is_list().
	 */
	private static function is_list( array $a ): bool {
		return array_values( $a ) === $a;
	}

	/**
	 * A scalar value as a string; arrays, objects and null become ''.
	 */
	private static function scalar( $v ): string {
		return is_scalar( $v ) ? (string) $v : '';
	}

	private static function text( $v, int $max ): string {
		return mb_substr( sanitize_text_field( self::scalar( $v ) ), 0, $max );
	}

	private static function int( $v, int $min, int $max ): int {
		$v = self::scalar( $v );
		return max( $min, min( $max, is_numeric( $v ) ? (int) $v : $min ) );
	}

	private static function pick( $v, array $allowed, string $fallback ): string {
		$v = self::scalar( $v );
		return in_array( $v, $allowed, true ) ? $v : $fallback;
	}

	private static function color( $v, string $fallback ): string {
		$c = sanitize_hex_color( self::scalar( $v ) );
		return $c ? strtoupper( $c ) : $fallback;
	}

	private static function ids( $v ): array {
		$out = array();
		foreach ( is_array( $v ) ? $v : array() as $id ) {
			if ( ( is_int( $id ) && $id > 0 ) || ( is_string( $id ) && ctype_digit( $id ) ) ) {
				$out[] = (int) $id;
			}
		}
		return array_slice( array_values( array_unique( array_filter( $out ) ) ), 0, 500 );
	}

	private static function keys( $v, string $pattern = '/^[a-z0-9_\-]{1,40}$/' ): array {
		$out = array();
		foreach ( is_array( $v ) ? $v : array() as $k ) {
			if ( is_string( $k ) && preg_match( $pattern, $k ) ) {
				$out[] = $k;
			}
		}
		return array_slice( array_values( array_unique( $out ) ), 0, 500 );
	}

}
