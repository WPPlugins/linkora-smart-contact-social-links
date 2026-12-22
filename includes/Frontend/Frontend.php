<?php
/**
 * Frontend output: floating widgets, asset loading and automatic insertion.
 *
 * @package Linkora
 */

namespace Linkora\Frontend;

use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

final class Frontend {

	private static ?array $visible  = null;
	private static array $rendered  = array();
	private static bool $css_queued = false;
	private static bool $js_queued  = false;

	public function register(): void {
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_action( 'wp_footer', array( $this, 'render_footer' ), 20 );
		add_filter( 'the_content', array( $this, 'auto_insert' ), 20 );
	}

	public function register_assets(): void {
		wp_register_style( 'linkora', LINKORA_URL . 'assets/css/frontend.css', array(), LINKORA_VERSION );
		wp_register_script(
			'linkora',
			LINKORA_URL . 'assets/js/frontend.js',
			array(),
			LINKORA_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Whether Linkora outputs anything on this kind of request.
	 */
	private static function is_renderable_request(): bool {
		return ! ( is_admin() || is_feed() || is_robots() || is_trackback() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) );
	}

	/**
	 * Fixed (floating, expandable, bar) widgets visible on this request.
	 */
	public static function visible_widgets(): array {
		if ( null !== self::$visible ) {
			return self::$visible;
		}
		self::$visible = array();
		if ( ! self::is_renderable_request() ) {
			return self::$visible;
		}
		foreach ( Store::widgets() as $w ) {
			if ( 'inline' === $w['mode'] ) {
				continue;
			}
			$eff = Renderer::effective( $w );
			if ( Visibility::matches( $eff ) && Renderer::links_for( $eff ) ) {
				self::$visible[] = $eff;
			}
		}
		return self::$visible;
	}

	public function enqueue(): void {
		if ( ! self::is_renderable_request() ) {
			return;
		}

		$fixed    = self::visible_widgets();
		$need_css = (bool) $fixed || self::page_has_inline_widget();
		$need_js  = false;
		foreach ( $fixed as $w ) {
			if ( 'expandable' === $w['mode'] ) {
				$need_js = true;
			}
		}

		if ( $need_css ) {
			self::ensure_assets( $need_js );
		}
	}

	/**
	 * Enqueues CSS (and JS when needed). Safe to call late, e.g. from a shortcode.
	 */
	public static function ensure_assets( bool $js = false ): void {
		if ( ! wp_style_is( 'linkora', 'registered' ) ) {
			( new self() )->register_assets();
		}
		if ( ! self::$css_queued ) {
			wp_enqueue_style( 'linkora' );
			self::$css_queued = true;

			/**
			 * Fires once per request when Linkora's front-end assets are added to the page.
			 * Extensions enqueue their own styles and scripts here.
			 */
			do_action( 'linkora_enqueue_assets' );
		}

		if ( $js && ! self::$js_queued ) {
			wp_enqueue_script( 'linkora' );
			self::$js_queued = true;
		}
	}

	/**
	 * Detects shortcodes, blocks, classic widgets or auto-inserted widgets on this request.
	 */
	private static function page_has_inline_widget(): bool {
		if ( is_active_widget( false, false, 'linkora_widget', true ) ) {
			return true;
		}
		$post = get_queried_object();
		if ( is_singular() && $post instanceof \WP_Post ) {
			if ( has_shortcode( $post->post_content, 'linkora' ) || has_block( 'linkora/links', $post ) ) {
				return true;
			}
			foreach ( Store::widgets() as $w ) {
				if ( 'inline' === $w['mode'] && 'none' !== $w['auto_insert'] && Visibility::matches( Renderer::effective( $w ) ) ) {
					return true;
				}
			}
		}
		return (bool) apply_filters( 'linkora_force_assets', false );
	}

	public function render_footer(): void {
		foreach ( self::visible_widgets() as $w ) {
			$id = (int) $w['id'];
			if ( isset( self::$rendered[ $id ] ) ) {
				continue; // Never print the same fixed widget twice.
			}
			self::$rendered[ $id ] = true;
			echo Renderer::render( $w ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Renderer.
		}
	}

	/**
	 * Adds inline widgets before/after post content when configured.
	 */
	public function auto_insert( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || ! self::is_renderable_request() ) {
			return $content;
		}
		foreach ( Store::widgets() as $w ) {
			if ( 'inline' !== $w['mode'] || 'none' === $w['auto_insert'] ) {
				continue;
			}
			$eff = Renderer::effective( $w );
			if ( ! Visibility::matches( $eff ) ) {
				continue;
			}
			$html = Renderer::render( $eff, true );
			if ( '' === $html ) {
				continue;
			}
			self::ensure_assets();
			$content = 'before' === $w['auto_insert'] ? $html . $content : $content . $html;
		}
		return $content;
	}
}
