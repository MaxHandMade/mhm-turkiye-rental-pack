<?php
/**
 * Removes the one option this plugin owns. MHM Rentiva's settings, bookings
 * and sealed documents are not touched.
 *
 * @package MHMTurkiyeRentalPack
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$mhmrentiva_tr_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $mhmrentiva_tr_sites as $mhmrentiva_tr_site ) {
		delete_blog_option( (int) $mhmrentiva_tr_site, 'mhmrentiva_tr_settings' );
	}
} else {
	delete_option( 'mhmrentiva_tr_settings' );
}
