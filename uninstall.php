<?php
/**
 * Deletes AreaSwap's widget areas and settings, only when the owner asked for it.
 *
 * @package AreaSwap
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Cleans one site.
 */
function areaswap_uninstall_site() {
	// Derived data: rebuilt from the areas whenever it is missing.
	delete_option( 'areaswap_rules' );

	$settings = get_option( 'areaswap_settings', array() );
	if ( ! is_array( $settings ) || empty( $settings['delete_data'] ) ) {
		return;
	}

	// The widgets of these areas were moved to Inactive Widgets when the
	// plugin was deactivated; their old places are no longer needed.
	$area_ids = get_posts(
		array(
			'post_type'   => 'areaswap_area',
			'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft' ),
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	foreach ( $area_ids as $area_id ) {
		wp_delete_post( (int) $area_id, true );
	}

	delete_option( 'areaswap_rules' );
	delete_option( 'areaswap_settings' );
	delete_option( 'areaswap_import_log' );
	delete_option( 'areaswap_import_lock' );
	delete_option( 'areaswap_parked_widgets' );
	delete_transient( 'areaswap_ready_count' );
	delete_metadata( 'user', 0, 'areaswap_import_notice_dismissed', '', true );
}

if ( is_multisite() ) {
	$areaswap_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $areaswap_site_ids as $areaswap_site_id ) {
		switch_to_blog( (int) $areaswap_site_id );
		areaswap_uninstall_site();
		restore_current_blog();
	}
} else {
	areaswap_uninstall_site();
}
