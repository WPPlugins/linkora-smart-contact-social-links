<?php
/**
 * Activation, upgrade and deactivation routines.
 *
 * @package Linkora
 */

namespace Linkora\Core;

use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

final class Installer {

	public const DB_VERSION     = '1';
	public const OPTION_VERSION = 'linkora_version';
	public const OPTION_DB      = 'linkora_db_version';

	/**
	 * Activation hook.
	 */
	public static function activate(): void {
		self::install();
		set_transient( 'linkora_activated', 1, MINUTE_IN_SECONDS );
	}

	/**
	 * Deactivation hook. Data stays until the plugin is uninstalled.
	 */
	public static function deactivate(): void {
		/**
		 * Fires when Linkora is deactivated. Extensions stop their scheduled tasks here.
		 */
		do_action( 'linkora_deactivated' );
	}

	/**
	 * Runs on every load; installs or upgrades when the stored version differs.
	 * Covers network activation and sites created after activation.
	 */
	public static function maybe_upgrade(): void {
		if ( get_option( self::OPTION_VERSION ) !== LINKORA_VERSION || get_option( self::OPTION_DB ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Seeds default data. Linkora stores everything in options; it creates no tables.
	 */
	public static function install(): void {
		Store::seed();
		update_option( self::OPTION_VERSION, LINKORA_VERSION, true );
		update_option( self::OPTION_DB, self::DB_VERSION, true );
	}
}
