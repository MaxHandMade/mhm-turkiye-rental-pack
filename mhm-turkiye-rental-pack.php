<?php
/*
 * Plugin Name:       MHM Türkiye Rental Pack
 * Description:       Adds a Türkiye profile to MHM Rentiva: business details for rental documents, suggested settings with the article each one comes from, and reminders for missing details on handover and return records.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      8.2
 * Requires Plugins:  mhm-rentiva
 * Author:            MHM Development Team
 * Author URI:        https://wpalemi.com/
 * License:           GPL v2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mhm-turkiye-rental-pack
 * Domain Path:       /languages
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MHMRENTIVA_TR_VERSION', '1.0.0' );
define( 'MHMRENTIVA_TR_FILE', __FILE__ );

/**
 * The oldest MHM Rentiva that has country profiles and handover records.
 */
define( 'MHMRENTIVA_TR_REQUIRES', '6.6.0' );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'MHMTurkiyeRentalPack\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Whether the active MHM Rentiva is new enough for this plugin.
 *
 * @param string|null $version Version to judge; the active one when null.
 */
function mhmrentiva_tr_host_ready( ?string $version = null ): bool {
	$version ??= defined( 'MHMRENTIVA_VERSION' ) ? (string) MHMRENTIVA_VERSION : '0';

	return version_compare( $version, MHMRENTIVA_TR_REQUIRES, '>=' )
		&& interface_exists( \MHMRentiva\Admin\CountryProfile\CountryProfile::class );
}

// Priority 20: MHM Rentiva loads at 10 and reads the profiles on `init`.
add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! mhmrentiva_tr_host_ready() ) {
			add_action( 'admin_notices', 'mhmrentiva_tr_render_host_notice' );
			return;
		}

		add_filter( 'mhmrentiva_country_profiles', array( \MHMTurkiyeRentalPack\TrProfile::class, 'add' ) );
	},
	20
);

/**
 * Says why the plugin does nothing when MHM Rentiva is missing or too old.
 */
function mhmrentiva_tr_render_host_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: %s: version number */
				__( 'MHM Türkiye Rental Pack needs MHM Rentiva %s or newer. Until MHM Rentiva is updated, the Türkiye profile is not available.', 'mhm-turkiye-rental-pack' ),
				MHMRENTIVA_TR_REQUIRES
			)
		)
	);
}
