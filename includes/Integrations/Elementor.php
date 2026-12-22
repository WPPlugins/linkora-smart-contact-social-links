<?php
/**
 * Elementor integration: registers a "Linkora Links" widget when Elementor is active.
 *
 * @package Linkora
 */

namespace Linkora\Integrations;

defined( 'ABSPATH' ) || exit;

final class Elementor {

	public function register(): void {
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	/**
	 * @param \Elementor\Widgets_Manager $manager Widgets manager.
	 */
	public function register_widget( $manager ): void {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}
		require_once __DIR__ . '/ElementorWidget.php';
		$manager->register( new ElementorWidget() );
	}
}
