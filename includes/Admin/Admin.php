<?php
/**
 * Admin menu, pages and assets.
 *
 * @package Linkora
 */

namespace Linkora\Admin;

use Linkora\Core\Plugin;
use Linkora\Data\Countries;
use Linkora\Data\Icons;
use Linkora\Data\Platforms;
use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

final class Admin {

	public const SLUG = 'linkora';

	/**
	 * Page slug => [menu title, template file, widget editor tab].
	 */
	private array $pages = array();

	private array $hooks = array();

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . LINKORA_BASENAME, array( $this, 'action_links' ) );
		add_action( 'admin_init', array( $this, 'activation_redirect' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	private function page_list(): array {
		$pages = array(
			'linkora'             => array( __( 'Dashboard', 'linkora-smart-contact-social-links' ), 'dashboard', '' ),
			'linkora-links'       => array( __( 'Manage Links', 'linkora-smart-contact-social-links' ), 'links', '' ),
			'linkora-display'     => array( __( 'Display Settings', 'linkora-smart-contact-social-links' ), 'widget-editor', 'display' ),
			'linkora-design'      => array( __( 'Design', 'linkora-smart-contact-social-links' ), 'widget-editor', 'design' ),
			'linkora-visibility'  => array( __( 'Visibility Rules', 'linkora-smart-contact-social-links' ), 'widget-editor', 'visibility' ),
			'linkora-integration' => array( __( 'Shortcode & Integration', 'linkora-smart-contact-social-links' ), 'integration', '' ),
			'linkora-tools'       => array( __( 'Import / Export', 'linkora-smart-contact-social-links' ), 'tools', '' ),
			'linkora-settings'    => array( __( 'Settings', 'linkora-smart-contact-social-links' ), 'settings', '' ),
			'linkora-docs'        => array( __( 'Documentation', 'linkora-smart-contact-social-links' ), 'docs', '' ),
		);

		/**
		 * Filters Linkora's admin pages. An extension adds a page as
		 * 'slug' => array( menu title, absolute path to its template file, '' ).
		 * Slugs must start with "linkora-". Linkora's own pages cannot be replaced.
		 *
		 * @param array $pages Page slug => page definition.
		 */
		$extra = (array) apply_filters( 'linkora_admin_pages', array() );
		foreach ( $extra as $slug => $page ) {
			$slug = sanitize_key( (string) $slug );
			if ( isset( $pages[ $slug ] ) || ! str_starts_with( $slug, 'linkora-' ) || ! is_array( $page ) || count( $page ) < 2 ) {
				continue;
			}
			$pages[ $slug ] = array( (string) $page[0], (string) $page[1], '' );
		}
		return $pages;
	}

	public function menu(): void {
		$cap         = Plugin::capability();
		$this->pages = $this->page_list();

		$this->hooks[] = add_menu_page(
			__( 'Linkora', 'linkora-smart-contact-social-links' ),
			__( 'Linkora', 'linkora-smart-contact-social-links' ),
			$cap,
			self::SLUG,
			array( $this, 'render' ),
			Icons::menu_icon(),
			58.7
		);

		foreach ( $this->pages as $slug => $page ) {
			$this->hooks[] = add_submenu_page( self::SLUG, $page[0] . ' ‹ Linkora', $page[0], $cap, $slug, array( $this, 'render' ) );
		}
	}

	public function body_class( string $classes ): string {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->id, $this->hooks, true ) ) {
			$classes .= ' lkra-admin-page';
		}
		return $classes;
	}

	public function action_links( array $links ): array {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=linkora-links' ) ) . '">' . esc_html__( 'Manage links', 'linkora-smart-contact-social-links' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=linkora-docs' ) ) . '">' . esc_html__( 'Docs', 'linkora-smart-contact-social-links' ) . '</a>'
		);
		return $links;
	}

	public function activation_redirect(): void {
		if ( ! get_transient( 'linkora_activated' ) ) {
			return;
		}
		delete_transient( 'linkora_activated' );
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( Plugin::capability() ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check.
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=linkora&welcome=1' ) );
		exit;
	}

	public static function current_page(): string {
		return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : self::SLUG; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Routing only.
	}

	/**
	 * Widget being edited (from ?widget=, else the first widget). Null when no
	 * widget exists.
	 */
	public static function current_widget(): ?array {
		$id = isset( $_GET['widget'] ) ? absint( $_GET['widget'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Routing only.
		$w  = $id ? Store::widget( $id ) : null;
		return $w ?? Store::first_widget();
	}

	public function assets( string $hook ): void {
		if ( ! in_array( $hook, $this->hooks, true ) ) {
			return;
		}
		$page = self::current_page();

		wp_enqueue_style( 'linkora-admin', LINKORA_URL . 'assets/css/admin.css', array(), LINKORA_VERSION );

		$deps = array( 'wp-i18n' );
		if ( 'linkora-links' === $page ) {
			wp_enqueue_media();
		}
		wp_enqueue_script( 'linkora-admin', LINKORA_URL . 'assets/js/admin.js', $deps, LINKORA_VERSION, true );
		wp_set_script_translations( 'linkora-admin', 'linkora-smart-contact-social-links', LINKORA_DIR . 'languages' );

		$data = array(
			'page'       => $page,
			'rest'       => esc_url_raw( rest_url( 'linkora/v1/' ) ),
			'wpRest'     => esc_url_raw( rest_url( 'wp/v2/' ) ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'cssUrl'     => LINKORA_URL . 'assets/css/frontend.css?ver=' . LINKORA_VERSION,
			'jsUrl'      => LINKORA_URL . 'assets/js/frontend.js?ver=' . LINKORA_VERSION,
			'rtl'        => is_rtl(),
			/**
			 * Filters extra stylesheet URLs loaded into the widget editor's live preview,
			 * so an extension's front-end CSS is previewed too. Same-origin URLs only.
			 *
			 * @param string[] $urls Stylesheet URLs.
			 */
			'extraCss'   => array_values( array_filter( array_map( 'esc_url_raw', array_map( 'strval', (array) apply_filters( 'linkora_preview_styles', array() ) ) ) ) ),
			'categories' => Platforms::categories(),
		);

		if ( 'linkora-links' === $page ) {
			$platforms = array();
			foreach ( Platforms::all() as $id => $p ) {
				$platforms[ $id ] = array(
					'id'          => $id,
					'name'        => $p['name'],
					'category'    => $p['category'],
					'type'        => $p['type'],
					'color'       => $p['color'],
					'placeholder' => $p['placeholder'] ?? '',
					'help'        => $p['help'] ?? '',
					'default_url' => $p['default_url'] ?? '',
					'icon'        => \Linkora\Frontend\Renderer::icon(
						array_merge( Store::link_defaults(), array( 'platform' => $id ) ),
						$p
					),
				);
			}
			$data['links']      = Store::links();
			$data['platforms']  = $platforms;
			$data['countries']  = Countries::all();
			$data['customIcon'] = Icons::svg( 'link' );
			$data['mediaUrls']  = $this->media_urls( Store::links() );
		}

		wp_localize_script( 'linkora-admin', 'linkoraAdmin', $data );
	}

	private function media_urls( array $links ): array {
		$out = array();
		foreach ( $links as $l ) {
			if ( 'media' === $l['icon_type'] && $l['icon_media'] ) {
				$url = wp_get_attachment_image_url( (int) $l['icon_media'], 'thumbnail' );
				if ( $url ) {
					$out[ (int) $l['icon_media'] ] = $url;
				}
			}
		}
		return $out;
	}

	public function render(): void {
		if ( ! current_user_can( Plugin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'linkora-smart-contact-social-links' ) );
		}
		$this->pages = $this->pages ?: $this->page_list();
		$page        = self::current_page();
		$config      = $this->pages[ $page ] ?? $this->pages['linkora'];
		$template    = path_is_absolute( $config[1] )
			? $config[1] // Extension page: absolute path given by the extension.
			: LINKORA_DIR . 'templates/admin/' . $config[1] . '.php';
		$pages       = $this->pages;
		$tab         = $config[2];

		include LINKORA_DIR . 'templates/admin/header.php';
		if ( is_readable( $template ) ) {
			include $template;
		}
		include LINKORA_DIR . 'templates/admin/footer.php';
	}
}
