<?php

declare(strict_types=1);

namespace MHMTurkiyeRentalPack\Tests;

use MHMRentiva\Admin\CountryProfile\Profiles;
use MHMRentiva\Admin\Settings\Groups\BookingSettings;
use MHMTurkiyeRentalPack\TrRecommendedBadge;

/**
 * Chooses the profile the way a site does (the setting), and undoes it. Hooks
 * themselves are restored by WP_UnitTestCase.
 */
trait ProfileState {

	public function set_up(): void {
		parent::set_up();
		Profiles::reset_for_tests();
		$GLOBALS['wp_settings_fields']   = array();
		$GLOBALS['wp_settings_sections'] = array();
	}

	public function tear_down(): void {
		Profiles::reset_for_tests();
		$GLOBALS['wp_settings_fields']   = array();
		$GLOBALS['wp_settings_sections'] = array();
		parent::tear_down();
	}

	/**
	 * @param array<string, mixed> $settings Other MHM Rentiva settings the site has.
	 */
	private function choose_profile( array $settings = array() ): void {
		update_option( 'mhmrentiva_settings', array( 'mhmrentiva_country_profile' => 'tr' ) + $settings );
		Profiles::boot();
	}

	/**
	 * The Booking tab as the settings page prints it.
	 */
	private function booking_tab(): string {
		$GLOBALS['wp_settings_fields']   = array();
		$GLOBALS['wp_settings_sections'] = array();
		BookingSettings::register();
		if ( null !== Profiles::active() ) {
			TrRecommendedBadge::attach();
		}
		ob_start();
		BookingSettings::render_settings_section();

		return (string) ob_get_clean();
	}
}
