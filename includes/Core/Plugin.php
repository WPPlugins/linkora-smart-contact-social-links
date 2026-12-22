<?php
/**
 * Main plugin container.
 *
 * @package Linkora
 */

namespace Linkora\Core;

use Linkora\Admin\Admin;
use Linkora\Admin\Actions;
use Linkora\Admin\RestController;
use Linkora\Frontend\Frontend;
use Linkora\Frontend\Shortcode;
use Linkora\Integrations\Block;
use Linkora\Integrations\ClassicWidget;
use Linkora\Integrations\Elementor;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	private function __construct() {}

	/**
	 * Capability required to manage Linkora.
	 */
	public static function capability(): string {
		return (string) apply_filters( 'linkora_capability', 'manage_options' );
	}

	private function boot(): void {
		Installer::maybe_upgrade();

		( new RestController() )->register();
		( new Frontend() )->register();
		Shortcode::register();
		( new Block() )->register();
		ClassicWidget::register();
		( new Elementor() )->register();

		if ( is_admin() ) {
			( new Admin() )->register();
			( new Actions() )->register();
		}

		/**
		 * Fires after Linkora has loaded. Extensions hook here; checking for this action
		 * (or the LINKORA_VERSION constant) tells them Linkora is active.
		 *
		 * @param Plugin $plugin Plugin instance.
		 */
		do_action( 'linkora_loaded', $this );
	}
}
