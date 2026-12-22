<?php
/**
 * Gutenberg block "Linkora Links" (dynamic, server rendered).
 *
 * @package Linkora
 */

namespace Linkora\Integrations;

use Linkora\Data\Platforms;
use Linkora\Data\Store;
use Linkora\Frontend\Shortcode;

defined( 'ABSPATH' ) || exit;

final class Block {

	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ), 20 );
	}

	public function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'linkora-block-editor',
			LINKORA_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			LINKORA_VERSION,
			true
		);
		wp_set_script_translations( 'linkora-block-editor', 'linkora-smart-contact-social-links', LINKORA_DIR . 'languages' );

		register_block_type(
			LINKORA_DIR . 'blocks/linkora',
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);

		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_data' ) );
	}

	public function editor_data(): void {
		$widgets = array();
		foreach ( Store::widgets() as $w ) {
			$widgets[] = array(
				'id'   => (int) $w['id'],
				'name' => $w['name'],
			);
		}
		$categories = array();
		foreach ( Platforms::categories() as $key => $label ) {
			$categories[] = array(
				'value' => $key,
				'label' => $label,
			);
		}
		wp_add_inline_script(
			'linkora-block-editor',
			'window.linkoraBlock = ' . wp_json_encode(
				array(
					'widgets'    => $widgets,
					'categories' => $categories,
					'adminUrl'   => admin_url( 'admin.php?page=linkora-links' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Render callback.
	 *
	 * @param array $attributes Block attributes.
	 */
	public function render( $attributes ): string {
		$a    = is_array( $attributes ) ? $attributes : array();
		$html = Shortcode::render(
			array(
				'id'       => (int) ( $a['widgetId'] ?? 0 ),
				'layout'   => (string) ( $a['layout'] ?? '' ),
				'display'  => (string) ( $a['display'] ?? '' ),
				'size'     => (string) ( $a['size'] ?? '' ),
				'style'    => (string) ( $a['iconStyle'] ?? '' ),
				'align'    => (string) ( $a['alignment'] ?? '' ),
				'title'    => ( $a['title'] ?? '' ) !== '' ? (string) $a['title'] : null,
				'category' => (string) ( $a['category'] ?? '' ),
			)
		);

		if ( '' === $html ) {
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' ) ) {
				return '<p class="linkora-block-empty">' . esc_html__( 'Linkora: no enabled links to show yet. Add and enable links in Linkora → Manage Links.', 'linkora-smart-contact-social-links' ) . '</p>';
			}
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
