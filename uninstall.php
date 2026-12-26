<?php
/**
 * Uninstall routine for EasyConverty Image Optimizer.
 *
 * Removes plugin options and post meta created by the plugin.
 *
 * @package EasyConverty_Image_Optimizer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove plugin data for the current site.
 *
 * @since 1.0.0
 * @return void
 */
function ecio_uninstall_site_data() {
	delete_option( 'ecio_settings' );

	$ecio_meta_keys = array(
		'_ecio_optimized',
		'_ecio_original_size',
		'_ecio_optimized_size',
		'_ecio_format',
		'_ecio_source_id',
	);

	foreach ( $ecio_meta_keys as $ecio_meta_key ) {
		delete_post_meta_by_key( $ecio_meta_key );
	}
}

if ( is_multisite() ) {
	$ecio_site_ids = get_sites(
		array(
			'fields' => 'ids',
		)
	);

	foreach ( $ecio_site_ids as $ecio_site_id ) {
		switch_to_blog( (int) $ecio_site_id );
		ecio_uninstall_site_data();
		restore_current_blog();
	}
} else {
	ecio_uninstall_site_data();
}
