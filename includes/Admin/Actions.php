<?php
/**
 * Form handlers (admin-post.php). Every handler checks a nonce and the capability.
 *
 * @package Linkora
 */

namespace Linkora\Admin;

use Linkora\Core\Plugin;
use Linkora\Data\Store;

defined( 'ABSPATH' ) || exit;

final class Actions {

	private const ACTIONS = array(
		'linkora_save_widget'    => 'save_widget',
		'linkora_add_widget'     => 'add_widget',
		'linkora_delete_widget'  => 'delete_widget',
		'linkora_save_settings'  => 'save_settings',
		'linkora_export'         => 'export',
		'linkora_import'         => 'import',
		'linkora_restore_backup' => 'restore_backup',
		'linkora_reset'          => 'reset',
	);

	public function register(): void {
		foreach ( self::ACTIONS as $action => $method ) {
			add_action( 'admin_post_' . $action, array( $this, $method ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Notices
	 * ------------------------------------------------------------------- */

	public static function flash( string $type, string $message ): void {
		set_transient( 'linkora_notice_' . get_current_user_id(), array( $type, $message ), 60 );
	}

	public static function take_flash(): ?array {
		$key    = 'linkora_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( $notice ) {
			delete_transient( $key );
			return (array) $notice;
		}
		return null;
	}

	/**
	 * Stops the request unless the user may manage Linkora. Every handler calls this
	 * first and then verifies its own nonce with check_admin_referer().
	 */
	private function require_capability(): void {
		if ( ! current_user_can( Plugin::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'linkora-smart-contact-social-links' ), 403 );
		}
	}

	private function back( string $page, array $args = array() ): void {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private function return_page( string $fallback ): string {
		$page = isset( $_POST['_lkra_page'] ) ? sanitize_key( wp_unslash( $_POST['_lkra_page'] ) ) : $fallback; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_admin_referer() in the calling handler.
		return str_starts_with( $page, 'linkora' ) ? $page : $fallback;
	}

	/* ---------------------------------------------------------------------
	 * Widgets
	 * ------------------------------------------------------------------- */

	public function save_widget(): void {
		$this->require_capability();
		check_admin_referer( 'linkora_widget' );
		$page = $this->return_page( 'linkora-display' );

		// The form posts one array, w[...]. It is unslashed and validated against the
		// widget schema here, before anything else uses it: unknown keys are dropped
		// and every known key is checked for its own type (Store::sanitize_widget()).
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated field by field on the next line.
		$posted = isset( $_POST['w'] ) && is_array( $_POST['w'] ) ? wp_unslash( $_POST['w'] ) : array();
		$widget = Store::sanitize_widget( $posted );
		unset( $posted );

		if ( ! Store::widget( $widget['id'] ) ) {
			self::flash( 'error', __( 'This widget no longer exists.', 'linkora-smart-contact-social-links' ) );
			$this->back( $page );
		}
		$saved = Store::save_widget( $widget );
		self::flash( 'success', __( 'Widget settings saved.', 'linkora-smart-contact-social-links' ) );
		$this->back( $page, array( 'widget' => (int) $saved['id'] ) );
	}

	public function add_widget(): void {
		$this->require_capability();
		check_admin_referer( 'linkora_add_widget' );
		$widget = Store::add_widget();
		self::flash( 'success', __( 'New widget created. Choose its links and display mode below.', 'linkora-smart-contact-social-links' ) );
		$this->back( 'linkora-display', array( 'widget' => (int) $widget['id'] ) );
	}

	public function delete_widget(): void {
		$this->require_capability();
		check_admin_referer( 'linkora_delete_widget' );
		$id = isset( $_POST['widget'] ) ? absint( wp_unslash( $_POST['widget'] ) ) : 0;
		if ( $id && Store::delete_widget( $id ) ) {
			self::flash( 'success', __( 'Widget deleted.', 'linkora-smart-contact-social-links' ) );
		} else {
			self::flash( 'error', __( 'This widget no longer exists.', 'linkora-smart-contact-social-links' ) );
		}
		$this->back( 'linkora-display' );
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------- */

	public function save_settings(): void {
		$this->require_capability();
		check_admin_referer( 'linkora_settings' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated on the next line (two booleans; other keys are dropped).
		$posted   = isset( $_POST['s'] ) && is_array( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : array();
		$settings = Store::sanitize_settings( $posted );
		Store::save_settings( $settings );
		self::flash( 'success', __( 'Settings saved.', 'linkora-smart-contact-social-links' ) );
		$this->back( 'linkora-settings' );
	}

	/* ---------------------------------------------------------------------
	 * Import / export
	 * ------------------------------------------------------------------- */

	public function export(): void {
		$this->require_capability();
		check_admin_referer( 'linkora_export' );
		$json = wp_json_encode( Store::export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$name = 'linkora-' . sanitize_file_name( wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'site' ) . '-' . gmdate( 'Y-m-d' ) . '.json';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
		exit;
	}

	public function import(): void {
		$this->require_capability();
		check_admin_referer( 'linkora_import' );

		$data = $this->read_import_file();
		if ( is_wp_error( $data ) ) {
			self::flash( 'error', $data->get_error_message() );
			$this->back( 'linkora-tools' );
		}

		$mode   = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
		$result = Store::import( $data, 'merge' !== $mode );
		if ( is_wp_error( $result ) ) {
			self::flash( 'error', $result->get_error_message() );
		} else {
			self::flash( 'success', __( 'Import complete. A backup of your previous configuration was saved below.', 'linkora-smart-contact-social-links' ) );
		}
		$this->back( 'linkora-tools' );
	}

	/**
	 * Reads and decodes the uploaded export file. The file is checked and read in
	 * place; it is never moved, stored or included.
	 *
	 * @return array|\WP_Error Decoded JSON object.
	 */
	private function read_import_file() {
		$error = new \WP_Error( 'linkora_import_file', __( 'Please choose a Linkora export file (.json) smaller than 1 MB.', 'linkora-smart-contact-social-links' ) );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Nonce checked by check_admin_referer() in import(); each field is type-checked and validated below, and the name is passed through sanitize_file_name().
		$file = isset( $_FILES['linkora_file'] ) && is_array( $_FILES['linkora_file'] ) ? $_FILES['linkora_file'] : array();

		$upload_error = isset( $file['error'] ) && is_int( $file['error'] ) ? $file['error'] : -1;
		$tmp_name     = isset( $file['tmp_name'] ) && is_string( $file['tmp_name'] ) ? $file['tmp_name'] : '';
		$name         = isset( $file['name'] ) && is_string( $file['name'] ) ? sanitize_file_name( $file['name'] ) : '';
		$size         = isset( $file['size'] ) && is_int( $file['size'] ) ? $file['size'] : 0;

		if ( UPLOAD_ERR_OK !== $upload_error || '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			return $error;
		}
		if ( $size <= 0 || $size > MB_IN_BYTES || filesize( $tmp_name ) > MB_IN_BYTES ) {
			return $error;
		}
		$type = wp_check_filetype( $name, array( 'json' => 'application/json' ) );
		if ( 'json' !== $type['ext'] ) {
			return $error;
		}
		if ( function_exists( 'finfo_open' ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );
			$mime  = $finfo ? (string) finfo_file( $finfo, $tmp_name ) : '';
			if ( $finfo ) {
				finfo_close( $finfo );
			}
			if ( '' !== $mime && ! in_array( $mime, array( 'application/json', 'text/plain' ), true ) ) {
				return $error;
			}
		}

		$contents = file_get_contents( $tmp_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local, verified upload.
		if ( ! is_string( $contents ) || '' === $contents || ! wp_check_invalid_utf8( $contents ) ) {
			return $error;
		}
		$data = json_decode( $contents, true, 32 );
		if ( ! is_array( $data ) || array_values( $data ) === $data ) { // A JSON object is required, not a list.
			return new \WP_Error( 'linkora_import_json', __( 'The file could not be read as a Linkora export.', 'linkora-smart-contact-social-links' ) );
		}
		return $data;
	}

	public function restore_backup(): void {
		$this->require_capability();
		check_admin_referer( 'linkora_restore_backup' );
		$id = isset( $_POST['backup'] ) ? sanitize_key( wp_unslash( $_POST['backup'] ) ) : '';
		foreach ( Store::backups() as $backup ) {
			if ( '' !== $id && is_array( $backup ) && isset( $backup['id'] ) && is_string( $backup['id'] ) && sanitize_key( $backup['id'] ) === $id ) {
				// Backups go through the same validation as an uploaded file.
				$result = Store::import( isset( $backup['payload'] ) && is_array( $backup['payload'] ) ? $backup['payload'] : array(), true );
				if ( is_wp_error( $result ) ) {
					self::flash( 'error', $result->get_error_message() );
				} else {
					self::flash( 'success', __( 'Configuration restored.', 'linkora-smart-contact-social-links' ) );
				}
				$this->back( 'linkora-tools' );
			}
		}
		self::flash( 'error', __( 'Backup not found.', 'linkora-smart-contact-social-links' ) );
		$this->back( 'linkora-tools' );
	}

	public function reset(): void {
		$this->require_capability();
		check_admin_referer( 'linkora_reset' );
		Store::create_backup( __( 'Before reset', 'linkora-smart-contact-social-links' ) );
		delete_option( Store::OPT_LINKS );
		delete_option( Store::OPT_WIDGETS );
		delete_option( Store::OPT_SETTINGS );
		Store::seed();
		self::flash( 'success', __( 'Linkora was reset to its defaults. Your previous configuration is listed under Backups.', 'linkora-smart-contact-social-links' ) );
		$this->back( 'linkora-tools' );
	}
}
