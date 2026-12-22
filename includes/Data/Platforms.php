<?php
/**
 * Registry of link categories and predefined platforms.
 *
 * Extend with the `linkora_platforms` and `linkora_categories` filters.
 *
 * @package Linkora
 */

namespace Linkora\Data;

defined( 'ABSPATH' ) || exit;

final class Platforms {

	/**
	 * Link types decide which fields a link has and how its URL is built.
	 *  - whatsapp: country code + number + optional pre-filled message.
	 *  - phone:    country code + number => tel: link.
	 *  - email:    address + optional subject => mailto: link.
	 *  - telegram: username or t.me URL.
	 *  - url:      any http(s) URL.
	 */
	public const TYPES = array( 'whatsapp', 'phone', 'email', 'telegram', 'url' );

	/**
	 * Untranslated platform data: category, type, icon key, brand colour, default URL.
	 * Order here is the default display order.
	 */
	private const RAW = array(
		// Contact channels.
		'whatsapp'        => array( 'contact', 'whatsapp', 'whatsapp', '#25D366', '' ),
		'telegram'        => array( 'contact', 'telegram', 'telegram', '#26A5E4', '' ),
		'imo'             => array( 'contact', 'url', 'imo', '#1C8CF2', '' ),
		'phone'           => array( 'contact', 'phone', 'phone', '#12A150', '' ),
		'email'           => array( 'contact', 'email', 'mail', '#5B45F5', '' ),
		// Social media.
		'linkedin'        => array( 'social', 'url', 'linkedin', '#0A66C2', '' ),
		'facebook'        => array( 'social', 'url', 'facebook', '#0866FF', '' ),
		'x'               => array( 'social', 'url', 'x', '#000000', '' ),
		'instagram'       => array( 'social', 'url', 'instagram', '#FF0069', '' ),
		'youtube'         => array( 'social', 'url', 'youtube', '#FF0000', '' ),
		// AI tools.
		'chatgpt'         => array( 'ai', 'url', 'openai', '#10A37F', 'https://chatgpt.com/' ),
		'grok'            => array( 'ai', 'url', 'grok', '#000000', 'https://grok.com/' ),
		'claude'          => array( 'ai', 'url', 'claude', '#D97757', 'https://claude.ai/' ),
		'perplexity'      => array( 'ai', 'url', 'perplexity', '#1FB8CD', 'https://www.perplexity.ai/' ),
		// Search & business profiles.
		'google_business' => array( 'business', 'url', 'googlemybusiness', '#4285F4', '' ),
		'google_reviews'  => array( 'business', 'url', 'star', '#F4B400', '' ),
		'google_maps'     => array( 'business', 'url', 'googlemaps', '#34A853', '' ),
		// Other platforms.
		'designrush'      => array( 'other', 'url', 'designrush', '#E5322D', '' ),
		'clutch'          => array( 'other', 'url', 'clutch', '#17313B', '' ),
		'goodfirms'       => array( 'other', 'url', 'goodfirms', '#1E5BB8', '' ),
		'trustpilot'      => array( 'other', 'url', 'trustpilot', '#00B67A', '' ),
		'behance'         => array( 'other', 'url', 'behance', '#1769FF', '' ),
		'dribbble'        => array( 'other', 'url', 'dribbble', '#EA4C89', '' ),
		'github'          => array( 'other', 'url', 'github', '#181717', '' ),
		'website'         => array( 'other', 'url', 'globe', '#475569', '' ),
		'external'        => array( 'other', 'url', 'link', '#6A45FF', '' ),
	);

	private static ?array $platforms  = null;
	private static ?array $categories = null;

	/**
	 * Category keys in display order (no translation needed).
	 */
	public static function category_keys(): array {
		return array( 'contact', 'social', 'ai', 'business', 'other' );
	}

	/**
	 * Categories with translated labels.
	 */
	public static function categories(): array {
		if ( null === self::$categories ) {
			self::$categories = (array) apply_filters(
				'linkora_categories',
				array(
					'contact'  => __( 'Contact Channels', 'linkora-smart-contact-social-links' ),
					'social'   => __( 'Social Media', 'linkora-smart-contact-social-links' ),
					'ai'       => __( 'AI Tools', 'linkora-smart-contact-social-links' ),
					'business' => __( 'Search & Business', 'linkora-smart-contact-social-links' ),
					'other'    => __( 'Other Platforms', 'linkora-smart-contact-social-links' ),
				)
			);
		}
		return self::$categories;
	}

	/**
	 * Minimal untranslated data for seeding (safe before `init`).
	 *
	 * @return array<string, array{category:string,type:string,icon:string,color:string,default_url:string}>
	 */
	public static function raw(): array {
		$out = array();
		foreach ( self::RAW as $id => $row ) {
			$out[ $id ] = array(
				'category'    => $row[0],
				'type'        => $row[1],
				'icon'        => $row[2],
				'color'       => $row[3],
				'default_url' => $row[4],
			);
		}
		return $out;
	}

	/**
	 * Full platform registry with translated names and field help.
	 */
	public static function all(): array {
		if ( null !== self::$platforms ) {
			return self::$platforms;
		}

		$meta = array(
			'whatsapp'        => array( 'WhatsApp', __( '1712 345678', 'linkora-smart-contact-social-links' ), __( 'Opens a direct WhatsApp chat. Pick the country code and enter the number without the leading 0.', 'linkora-smart-contact-social-links' ) ),
			'telegram'        => array( 'Telegram', 'yourusername', __( 'Your Telegram username (without @) or a full https://t.me/… link.', 'linkora-smart-contact-social-links' ) ),
			'imo'             => array( 'imo', 'https://', __( 'imo has no public chat URL format. In the imo app use “Share profile” and paste the link it gives you.', 'linkora-smart-contact-social-links' ) ),
			'phone'           => array( __( 'Phone', 'linkora-smart-contact-social-links' ), __( '20 7946 0958', 'linkora-smart-contact-social-links' ), __( 'Click-to-call number. Pick the country code and enter the number without the leading 0.', 'linkora-smart-contact-social-links' ) ),
			'email'           => array( __( 'Email', 'linkora-smart-contact-social-links' ), 'hello@example.com', __( 'Opens the visitor’s email app.', 'linkora-smart-contact-social-links' ) ),
			'linkedin'        => array( 'LinkedIn', 'https://www.linkedin.com/in/…', __( 'Profile or company page URL.', 'linkora-smart-contact-social-links' ) ),
			'facebook'        => array( 'Facebook', 'https://www.facebook.com/…', __( 'Page or profile URL.', 'linkora-smart-contact-social-links' ) ),
			'x'               => array( 'X (Twitter)', 'https://x.com/…', __( 'Profile URL.', 'linkora-smart-contact-social-links' ) ),
			'instagram'       => array( 'Instagram', 'https://www.instagram.com/…', __( 'Profile URL.', 'linkora-smart-contact-social-links' ) ),
			'youtube'         => array( 'YouTube', 'https://www.youtube.com/@…', __( 'Channel URL.', 'linkora-smart-contact-social-links' ) ),
			'chatgpt'         => array( 'ChatGPT', 'https://chatgpt.com/', __( 'ChatGPT home or a link to your custom GPT.', 'linkora-smart-contact-social-links' ) ),
			'grok'            => array( 'Grok', 'https://grok.com/', __( 'Grok home or any shared Grok link.', 'linkora-smart-contact-social-links' ) ),
			'claude'          => array( 'Claude', 'https://claude.ai/', __( 'Claude home or any shared Claude link.', 'linkora-smart-contact-social-links' ) ),
			'perplexity'      => array( 'Perplexity', 'https://www.perplexity.ai/', __( 'Perplexity home or a shared Perplexity page.', 'linkora-smart-contact-social-links' ) ),
			'google_business' => array( __( 'Google Business Profile', 'linkora-smart-contact-social-links' ), 'https://g.page/…', __( 'Your Business Profile link (share link from Google Maps or Search).', 'linkora-smart-contact-social-links' ) ),
			'google_reviews'  => array( __( 'Google Reviews', 'linkora-smart-contact-social-links' ), 'https://g.page/r/…/review', __( 'Your “Ask for reviews” link from Business Profile.', 'linkora-smart-contact-social-links' ) ),
			'google_maps'     => array( __( 'Google Maps', 'linkora-smart-contact-social-links' ), 'https://www.google.com/maps/place/…', __( 'Share link to your location on Google Maps.', 'linkora-smart-contact-social-links' ) ),
			'designrush'      => array( 'DesignRush', 'https://www.designrush.com/agency/profile/…', __( 'Agency profile URL.', 'linkora-smart-contact-social-links' ) ),
			'clutch'          => array( 'Clutch', 'https://clutch.co/profile/…', __( 'Company profile URL.', 'linkora-smart-contact-social-links' ) ),
			'goodfirms'       => array( 'GoodFirms', 'https://www.goodfirms.co/company/…', __( 'Company profile URL.', 'linkora-smart-contact-social-links' ) ),
			'trustpilot'      => array( 'Trustpilot', 'https://www.trustpilot.com/review/…', __( 'Review page URL.', 'linkora-smart-contact-social-links' ) ),
			'behance'         => array( 'Behance', 'https://www.behance.net/…', __( 'Portfolio URL.', 'linkora-smart-contact-social-links' ) ),
			'dribbble'        => array( 'Dribbble', 'https://dribbble.com/…', __( 'Profile URL.', 'linkora-smart-contact-social-links' ) ),
			'github'          => array( 'GitHub', 'https://github.com/…', __( 'Profile or organisation URL.', 'linkora-smart-contact-social-links' ) ),
			'website'         => array( __( 'Website', 'linkora-smart-contact-social-links' ), 'https://', __( 'Any website, e.g. a second site or a landing page.', 'linkora-smart-contact-social-links' ) ),
			'external'        => array( __( 'External Link', 'linkora-smart-contact-social-links' ), 'https://', __( 'Any external link: booking page, shop, menu, catalogue…', 'linkora-smart-contact-social-links' ) ),
		);

		$platforms = array();
		foreach ( self::raw() as $id => $row ) {
			$platforms[ $id ] = array_merge(
				$row,
				array(
					'id'          => $id,
					'name'        => $meta[ $id ][0] ?? $id,
					'placeholder' => $meta[ $id ][1] ?? '',
					'help'        => $meta[ $id ][2] ?? '',
				)
			);
		}

		/**
		 * Filters the platform registry. Each entry needs: id, name, category, type, icon, color.
		 * Optional: placeholder, help, default_url. `icon` is an Icons key or a raw <svg> string.
		 */
		self::$platforms = (array) apply_filters( 'linkora_platforms', $platforms );
		return self::$platforms;
	}

	public static function get( string $id ): ?array {
		$all = self::$platforms ?? null;
		if ( null === $all ) {
			// Before translations are needed (e.g. during sanitising on REST requests) all() is still fine.
			$all = self::all();
		}
		return $all[ $id ] ?? null;
	}

	public static function exists( string $id ): bool {
		return null !== self::get( $id );
	}

	/**
	 * Category of a predefined platform, readable without translations.
	 */
	public static function raw_get( string $id ): ?array {
		$raw = self::raw();
		return $raw[ $id ] ?? null;
	}
}
