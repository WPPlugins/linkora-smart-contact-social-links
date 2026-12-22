<?php
/**
 * Uninstall routine. Data is removed only when "Delete all Linkora data when the
 * plugin is deleted" is switched on in Linkora → Settings.
 *
 * @package Linkora
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes Linkora data for the current site.
 */
function linkora_uninstall_site(): void {
	$settings = get_option( 'linkora_settings', array() );
	if ( empty( $settings['delete_on_remove'] ) ) {
		return;
	}

	foreach ( array( 'linkora_links', 'linkora_widgets', 'linkora_settings', 'linkora_backups', 'linkora_version', 'linkora_db_version', 'linkora_widget_touched' ) as $option ) {
		delete_option( $option );
	}
	delete_transient( 'linkora_activated' );

	// Classic widget instances.
	delete_option( 'widget_linkora_widget' );
}

if ( is_multisite() ) {
	$linkora_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $linkora_sites as $linkora_site ) {
		switch_to_blog( (int) $linkora_site );
		linkora_uninstall_site();
		restore_current_blog();
	}
} else {
	linkora_uninstall_site();
}
