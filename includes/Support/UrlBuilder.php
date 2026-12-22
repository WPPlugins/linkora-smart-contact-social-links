<?php
/**
 * Builds the final href of a link from its type-specific fields.
 *
 * @package Linkora
 */

namespace Linkora\Support;

use Linkora\Data\Countries;
use Linkora\Data\Platforms;

defined( 'ABSPATH' ) || exit;

final class UrlBuilder {

	/**
	 * Protocols allowed for generic URL links.
	 */
	public const URL_PROTOCOLS = array( 'https', 'http', 'mailto', 'tel', 'sms' );

	/**
	 * Returns the href for a sanitised link, or '' when it cannot be built.
	 */
	public static function href( array $link ): string {
		$type = self::type_of( $link );

		switch ( $type ) {
			case 'whatsapp':
				$digits = self::international_digits( (string) ( $link['value'] ?? '' ), (string) ( $link['country'] ?? '' ) );
				if ( '' === $digits ) {
					return '';
				}
				$url     = 'https://wa.me/' . $digits;
				$message = trim( (string) ( $link['message'] ?? '' ) );
				if ( '' !== $message ) {
					$url .= '?text=' . rawurlencode( $message );
				}
				return $url;

			case 'phone':
				$digits = self::international_digits( (string) ( $link['value'] ?? '' ), (string) ( $link['country'] ?? '' ) );
				return '' === $digits ? '' : 'tel:+' . $digits;

			case 'email':
				$email = sanitize_email( (string) ( $link['value'] ?? '' ) );
				if ( ! is_email( $email ) ) {
					return '';
				}
				$url     = 'mailto:' . $email;
				$subject = trim( (string) ( $link['subject'] ?? '' ) );
				if ( '' !== $subject ) {
					$url .= '?subject=' . rawurlencode( $subject );
				}
				return $url;

			case 'telegram':
				return self::telegram( (string) ( $link['value'] ?? '' ) );

			default:
				return self::url( (string) ( $link['value'] ?? '' ) );
		}
	}

	/**
	 * Link type, falling back to "url" for custom platforms.
	 */
	public static function type_of( array $link ): string {
		$platform = (string) ( $link['platform'] ?? 'custom' );
		if ( 'custom' === $platform ) {
			return 'url';
		}
		$def = Platforms::get( $platform );
		return $def['type'] ?? 'url';
	}

	/**
	 * Digits of an international number (no "+"), e.g. "8801712345678".
	 *
	 * A number typed with a leading "+" or "00" is treated as already international
	 * and the country field is ignored. Otherwise the country code is prefixed and
	 * one national trunk "0" is removed.
	 *
	 * @param string $number  Number as typed.
	 * @param string $country ISO country code (e.g. "BD") or a dial code.
	 */
	public static function international_digits( string $number, string $country ): string {
		$number = trim( $number );
		if ( '' === $number ) {
			return '';
		}

		$digits           = (string) preg_replace( '/\D/', '', $number );
		$is_international = str_starts_with( $number, '+' ) || str_starts_with( $digits, '00' );

		if ( $is_international ) {
			$digits = ltrim( $digits, '0' );
		} else {
			$code = self::dial_code( $country );
			if ( '' === $code ) {
				// No country: assume the number already contains its country code.
				$digits = ltrim( $digits, '0' );
			} else {
				if ( str_starts_with( $digits, '0' ) ) {
					$digits = substr( $digits, 1 );
				}
				$digits = $code . $digits;
			}
		}

		// E.164 allows at most 15 digits; anything shorter than 7 is not a real number.
		$len = strlen( $digits );
		return ( $len >= 7 && $len <= 15 ) ? $digits : '';
	}

	/**
	 * Dial code for an ISO country (or passes a numeric code through).
	 */
	public static function dial_code( string $country ): string {
		$country = strtoupper( trim( $country ) );
		if ( '' === $country ) {
			return '';
		}
		if ( ctype_digit( $country ) ) {
			return in_array( $country, Countries::codes(), true ) ? $country : '';
		}
		foreach ( Countries::all() as $row ) {
			if ( $row['iso'] === $country ) {
				return $row['code'];
			}
		}
		return '';
	}

	/**
	 * Telegram username or t.me URL to https://t.me/… .
	 */
	public static function telegram( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		if ( preg_match( '#^(?:https?://)?(?:www\.)?(?:t\.me|telegram\.me|telegram\.dog)/(.+)$#i', $value, $m ) ) {
			$path = preg_replace( '#[^A-Za-z0-9_/+\-]#', '', $m[1] );
			return '' === $path ? '' : 'https://t.me/' . $path;
		}
		$username = ltrim( $value, '@' );
		if ( preg_match( '/^[A-Za-z0-9_]{4,32}$/', $username ) ) {
			return 'https://t.me/' . $username;
		}
		return '';
	}

	/**
	 * Validates a generic URL. Only safe protocols are kept.
	 */
	public static function url( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		// Bare domains such as "example.com/page" become https URLs.
		if ( ! preg_match( '#^[a-z][a-z0-9+.\-]*:#i', $value ) && preg_match( '#^[a-z0-9\-]+(\.[a-z0-9\-]+)+(/.*)?$#i', $value ) ) {
			$value = 'https://' . $value;
		}
		$clean = esc_url_raw( $value, self::URL_PROTOCOLS );
		if ( '' === $clean ) {
			return '';
		}
		$scheme = strtolower( (string) wp_parse_url( $clean, PHP_URL_SCHEME ) );
		if ( in_array( $scheme, array( 'http', 'https' ), true ) && ! wp_parse_url( $clean, PHP_URL_HOST ) ) {
			return '';
		}
		return $clean;
	}
}
