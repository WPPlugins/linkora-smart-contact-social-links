<?php
/**
 * Admin REST endpoints (linkora/v1).
 *
 * @package Linkora
 */

namespace Linkora\Admin;

use Linkora\Core\Plugin;
use Linkora\Data\Store;
use Linkora\Frontend\Renderer;

defined( 'ABSPATH' ) || exit;

final class RestController {

	public const NS = 'linkora/v1';

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function can_manage(): bool {
		return current_user_can( Plugin::capability() );
	}

	public function routes(): void {
		register_rest_route(
			self::NS,
			'/links',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'permission_callback' => array( $this, 'can_manage' ),
					'callback'            => static fn() => rest_ensure_response( array( 'links' => Store::links() ) ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'permission_callback' => array( $this, 'can_manage' ),
					'callback'            => array( $this, 'save_links' ),
					'args'                => array(
						'links' => array(
							'type'     => 'array',
							'required' => true,
							'maxItems' => 500,
							'items'    => array( 'type' => 'object' ),
						),
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/preview',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'permission_callback' => array( $this, 'can_manage' ),
				'callback'            => array( $this, 'preview' ),
				'args'                => array(
					'widget' => array(
						'type'     => 'object',
						'required' => true,
					),
				),
			)
		);
	}

	public function save_links( \WP_REST_Request $request ) {
		// Each link is validated against the link schema in Store::sanitize_link().
		$links  = $request->get_param( 'links' );
		$result = Store::save_links( is_array( $links ) ? $links : array() );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response(
			array(
				'links' => Store::links(),
			)
		);
	}

	/**
	 * Renders unsaved widget settings for the live preview.
	 */
	public function preview( \WP_REST_Request $request ) {
		$posted = $request->get_param( 'widget' );
		$widget = Store::sanitize_widget( is_array( $posted ) ? $posted : array() );
		$widget['enabled'] = true;

		$html = Renderer::render( $widget, 'inline' === $widget['mode'] );
		return rest_ensure_response(
			array(
				'html'  => $html,
				'mode'  => $widget['mode'],
				'empty' => '' === $html,
			)
		);
	}
}
