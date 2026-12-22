<?php
/**
 * Plugin Name:       Linkora – Smart Contact & Social Links
 * Description:       Show your contact, social, AI tool and business links as floating buttons, an expandable popup, a bottom bar or inline icons.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      8.1
 * Author:            LayoutForge
 * Author URI:        https://layoutforge.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       linkora-smart-contact-social-links
 * Domain Path:       /languages
 *
 * @package Linkora
 */

defined( 'ABSPATH' ) || exit;

define( 'LINKORA_VERSION', '1.0.0' );
define( 'LINKORA_FILE', __FILE__ );
define( 'LINKORA_DIR', plugin_dir_path( __FILE__ ) );
define( 'LINKORA_URL', plugin_dir_url( __FILE__ ) );
define( 'LINKORA_BASENAME', plugin_basename( __FILE__ ) );
define( 'LINKORA_MIN_PHP', '8.1' );

if ( version_compare( PHP_VERSION, LINKORA_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html(
				sprintf(
					/* translators: 1: required PHP version, 2: current PHP version */
					__( 'Linkora requires PHP %1$s or newer. Your server runs PHP %2$s, so the plugin has not been loaded.', 'linkora-smart-contact-social-links' ),
					LINKORA_MIN_PHP,
					PHP_VERSION
				)
			);
			echo '</p></div>';
		}
	);
	return;
}

/*
 * PSR-4 style autoloader: Linkora\Admin\Admin => includes/Admin/Admin.php
 */
spl_autoload_register(
	static function ( string $class ): void {
		if ( ! str_starts_with( $class, 'Linkora\\' ) ) {
			return;
		}
		$relative = substr( $class, strlen( 'Linkora\\' ) );
		$file     = LINKORA_DIR . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

require_once LINKORA_DIR . 'includes/functions.php';

register_activation_hook( __FILE__, array( \Linkora\Core\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \Linkora\Core\Installer::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( \Linkora\Core\Plugin::class, 'instance' ) );
