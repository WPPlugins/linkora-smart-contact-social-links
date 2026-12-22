<?php
/**
 * Form field helpers for the widget editor. All output is escaped here.
 * Extensions may use them to print their own fields in the editor.
 *
 * @package Linkora
 */

namespace Linkora\Admin;

use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

final class Fields {

	private static function name( string $key ): string {
		return 'w[' . $key . ']';
	}

	private static function id( string $key ): string {
		return 'lkra-f-' . str_replace( '_', '-', $key );
	}

	/**
	 * Option labels for a widget setting whose values extensions may extend
	 * (see Store::choices()). Only values that are allowed are returned.
	 *
	 * @param string $key    Setting key: position, shape, size, shadow or animation.
	 * @param array  $labels Value => label for Linkora's own values.
	 */
	public static function choices( string $key, array $labels ): array {
		/**
		 * Filters the labels shown for a widget setting's options.
		 *
		 * @param array  $labels Value => label.
		 * @param string $key    Setting key.
		 */
		$labels  = array_merge( (array) apply_filters( 'linkora_widget_choice_labels', $labels, $key ), $labels );
		$allowed = Store::choices()[ $key ] ?? array_keys( $labels );
		$out     = array();
		foreach ( $allowed as $value ) {
			$out[ $value ] = isset( $labels[ $value ] ) ? (string) $labels[ $value ] : $value;
		}
		return $out;
	}

	private static function help( string $help ): string {
		return '' !== $help ? '<p class="lkra-help">' . esc_html( $help ) . '</p>' : '';
	}

	/**
	 * Opens a field row.
	 *
	 * @param string $label   Label.
	 * @param string $for     Input id ('' for fieldsets).
	 * @param string $extra   Extra HTML after the label.
	 * @param string $show_if Conditional display rule, e.g. "mode:expandable".
	 */
	public static function open( string $label, string $for = '', string $extra = '', string $show_if = '' ): void {
		printf(
			'<div class="lkra-field"%s>%s',
			'' !== $show_if ? ' data-show-if="' . esc_attr( $show_if ) . '"' : '',
			'' !== $for
				? '<label class="lkra-field__label" for="' . esc_attr( $for ) . '">' . esc_html( $label ) . wp_kses_post( $extra ) . '</label>'
				: '<span class="lkra-field__label">' . esc_html( $label ) . wp_kses_post( $extra ) . '</span>'
		);
		echo '<div class="lkra-field__control">';
	}

	public static function close( string $help = '' ): void {
		echo self::help( $help ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in help().
	}

	/**
	 * Select box.
	 */
	public static function select( string $key, string $value, array $options, string $label, string $help = '', string $show_if = '' ): void {
		$id = self::id( $key );
		self::open( $label, $id, '', $show_if );
		printf( '<select class="lkra-select" id="%s" name="%s">', esc_attr( $id ), esc_attr( self::name( $key ) ) );
		foreach ( $options as $opt => $text ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( (string) $opt ),
				selected( $value, (string) $opt, false ),
				esc_html( $text )
			);
		}
		echo '</select>';
		self::close( $help );
	}

	/**
	 * Segmented radio buttons.
	 */
	public static function segmented( string $key, string $value, array $options, string $label, string $help = '', string $show_if = '' ): void {
		self::open( $label, '', '', $show_if );
		echo '<div class="lkra-seg" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $options as $opt => $text ) {
			printf(
				'<label class="lkra-seg__opt"><input type="radio" name="%1$s" value="%2$s"%3$s><span>%4$s</span></label>',
				esc_attr( self::name( $key ) ),
				esc_attr( (string) $opt ),
				checked( $value, (string) $opt, false ),
				esc_html( $text )
			);
		}
		echo '</div>';
		self::close( $help );
	}

	/**
	 * On/off switch (always submits 0 or 1).
	 */
	public static function toggle( string $key, bool $checked, string $label, string $help = '', string $show_if = '' ): void {
		$id = self::id( $key );
		printf( '<div class="lkra-field lkra-field--toggle"%s>', '' !== $show_if ? ' data-show-if="' . esc_attr( $show_if ) . '"' : '' );
		printf( '<input type="hidden" name="%s" value="0">', esc_attr( self::name( $key ) ) );
		printf(
			'<label class="lkra-switch" for="%1$s"><input type="checkbox" class="lkra-switch__input" id="%1$s" name="%2$s" value="1"%3$s><span class="lkra-switch__track" aria-hidden="true"></span><span class="lkra-switch__label">%4$s</span></label>',
			esc_attr( $id ),
			esc_attr( self::name( $key ) ),
			checked( $checked, true, false ),
			esc_html( $label )
		);
		echo self::help( $help ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in help().
	}

	public static function number( string $key, int $value, int $min, int $max, string $unit, string $label, string $help = '', string $show_if = '' ): void {
		$id = self::id( $key );
		self::open( $label, $id, '', $show_if );
		printf(
			'<div class="lkra-num"><input type="number" class="lkra-input lkra-input--num" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" step="1">%6$s</div>',
			esc_attr( $id ),
			esc_attr( self::name( $key ) ),
			(int) $value,
			(int) $min,
			(int) $max,
			'' !== $unit ? '<span class="lkra-num__unit">' . esc_html( $unit ) . '</span>' : ''
		);
		self::close( $help );
	}

	public static function text( string $key, string $value, string $label, string $help = '', string $show_if = '', string $placeholder = '' ): void {
		$id = self::id( $key );
		self::open( $label, $id, '', $show_if );
		printf(
			'<input type="text" class="lkra-input" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s">',
			esc_attr( $id ),
			esc_attr( self::name( $key ) ),
			esc_attr( $value ),
			esc_attr( $placeholder )
		);
		self::close( $help );
	}

	public static function textarea( string $key, string $value, string $label, string $help = '', string $show_if = '', string $placeholder = '' ): void {
		$id = self::id( $key );
		self::open( $label, $id, '', $show_if );
		printf(
			'<textarea class="lkra-input lkra-input--code" id="%1$s" name="%2$s" rows="4" placeholder="%4$s" spellcheck="false">%3$s</textarea>',
			esc_attr( $id ),
			esc_attr( self::name( $key ) ),
			esc_textarea( $value ),
			esc_attr( $placeholder )
		);
		self::close( $help );
	}

	/**
	 * Colour input: native swatch + hex text kept in sync by admin.js.
	 */
	public static function color( string $key, string $value, string $label, string $help = '', bool $allow_empty = false, string $show_if = '' ): void {
		$id = self::id( $key );
		self::open( $label, $id, '', $show_if );
		printf(
			'<div class="lkra-color" data-allow-empty="%5$s"><input type="color" class="lkra-color__swatch" value="%3$s" aria-label="%4$s"><input type="text" class="lkra-input lkra-color__hex" id="%1$s" name="%2$s" value="%6$s" maxlength="7" pattern="^#?[0-9A-Fa-f]{6}$|^$" placeholder="%7$s"></div>',
			esc_attr( $id ),
			esc_attr( self::name( $key ) ),
			esc_attr( '' !== $value ? $value : '#000000' ),
			esc_attr( $label ),
			$allow_empty ? '1' : '0',
			esc_attr( $value ),
			$allow_empty ? esc_attr__( 'Default', 'linkora-smart-contact-social-links' ) : '#000000'
		);
		self::close( $help );
	}

	/**
	 * Token picker for posts, pages or categories (search via the core REST API).
	 *
	 * @param string $key    Field key.
	 * @param array  $ids    Selected IDs.
	 * @param string $kind   page | post | any | category.
	 * @param string $label  Label.
	 * @param string $help    Help text.
	 * @param string $show_if Conditional display rule.
	 */
	public static function picker( string $key, array $ids, string $kind, string $label, string $help = '', string $show_if = '' ): void {
		$id = self::id( $key );
		self::open( $label, $id, '', $show_if );
		printf( '<div class="lkra-picker" data-kind="%s" data-name="%s">', esc_attr( $kind ), esc_attr( self::name( $key ) . '[]' ) );
		echo '<ul class="lkra-picker__tokens">';
		foreach ( $ids as $item_id ) {
			$item_id = (int) $item_id;
			if ( 'category' === $kind ) {
				$term  = get_term( $item_id, 'category' );
				$title = $term instanceof \WP_Term ? $term->name : '#' . $item_id;
			} else {
				$title = get_the_title( $item_id );
				$title = '' !== $title ? $title : '#' . $item_id;
			}
			printf(
				'<li class="lkra-token"><input type="hidden" name="%1$s" value="%2$d"><span>%3$s</span>%4$s</li>',
				esc_attr( self::name( $key ) . '[]' ),
				(int) $item_id,
				esc_html( $title ),
				'<button type="button" class="lkra-token__x" aria-label="' . esc_attr__( 'Remove', 'linkora-smart-contact-social-links' ) . '">×</button>'
			);
		}
		echo '</ul>';
		printf(
			'<div class="lkra-picker__search"><input type="search" class="lkra-input" id="%1$s" placeholder="%2$s" autocomplete="off" aria-autocomplete="list"><ul class="lkra-picker__results" role="listbox" hidden></ul></div>',
			esc_attr( $id ),
			esc_attr__( 'Type to search…', 'linkora-smart-contact-social-links' )
		);
		echo '</div>';
		self::close( $help );
	}
}
