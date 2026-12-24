<?php

declare(strict_types=1);

namespace MHMTurkiyeRentalPack\Tests;

use MHMRentiva\Admin\Booking\Legal\BusinessIdentity;
use MHMRentiva\Admin\CountryProfile\Profiles;
use MHMRentiva\Admin\Settings\Groups\BookingSettings;
use MHMRentiva\Admin\Settings\View\TabRendererRegistry;
use MHMTurkiyeRentalPack\Articles;
use MHMTurkiyeRentalPack\Suggestions;
use MHMTurkiyeRentalPack\TrProfile;
use WP_UnitTestCase;

/**
 * The profile in MHM Rentiva's slot: offered always, at work only when chosen.
 */
final class TrProfileTest extends WP_UnitTestCase {

	use ProfileState;

	public function test_the_profile_is_offered_in_the_selector(): void {
		$this->assertSame( array( 'tr' => 'Türkiye' ), Profiles::labels() );
	}

	public function test_profile_off_shows_nothing(): void {
		Profiles::boot();

		$this->assertNull( Profiles::active() );
		$this->assertFalse( has_filter( 'mhmrentiva_handover_validate' ) );
		$this->assertFalse( has_filter( 'mhmrentiva_handover_notice' ) );
		$this->assertArrayNotHasKey( 'turkiye', ( new TabRendererRegistry() )->get_all() );
		$this->assertStringNotContainsString( 'mhmrentiva-tr', $this->booking_tab() );
		$this->assertArrayNotHasKey( 'tr', BusinessIdentity::for_booking( 0 )['extra'] );
	}

	public function test_profile_on_adds_the_tab_after_booking(): void {
		$this->choose_profile();

		$slugs = array_keys( ( new TabRendererRegistry() )->get_all() );
		$this->assertSame( array_search( 'booking', $slugs, true ) + 1, array_search( 'turkiye', $slugs, true ) );
	}

	public function test_recommended_and_fields_match_the_contract(): void {
		$profile = new TrProfile();

		$this->assertSame(
			array(
				'mhmrentiva_prepayment_notice_enabled' => '1',
				'mhmrentiva_prepayment_notice_mode'    => 'checkbox',
				'mhmrentiva_rental_agreement_enabled'  => '1',
				'mhmrentiva_legal_retention_years'     => 5,
			),
			$profile->recommended()
		);
		$this->assertSame( array( 'permit_number', 'registry_kind', 'owner_name' ), array_keys( $profile->fields() ) );
		foreach ( array_keys( Suggestions::ARTICLES ) as $key ) {
			$this->assertArrayHasKey( $key, \MHMRentiva\Admin\Settings\Core\SettingsCore::get_defaults(), 'MHM Rentiva has no such setting.' );
		}
	}

	public function test_badge_compares_only(): void {
		$this->choose_profile();
		$before = get_option( 'mhmrentiva_settings' );

		$html = $this->booking_tab();

		$this->assertSame( 6, substr_count( $html, 'mhmrentiva-tr-badge"' ) );
		$this->assertSame( 5, substr_count( $html, 'badge__state--different' ) );
		$this->assertSame( 1, substr_count( $html, 'badge__state--same' ) );
		$this->assertStringContainsString( Articles::all()['21/1-c'], html_entity_decode( $html ) );
		$this->assertSame( $before, get_option( 'mhmrentiva_settings' ) );
	}

	public function test_fields_keep_what_mhm_rentiva_prints_in_them(): void {
		$this->choose_profile( array( 'mhmrentiva_business_incident_contact' => '0850 000 00 00' ) );

		$html = $this->booking_tab();

		$this->assertStringContainsString( 'name="mhmrentiva_settings[mhmrentiva_business_incident_contact]"', $html );
		$this->assertStringContainsString( 'value="0850 000 00 00"', $html );
		$this->assertSame( 2, substr_count( $html, 'badge__state--same' ) );
	}

	public function test_a_value_that_covers_the_suggestion_is_not_a_difference(): void {
		$this->choose_profile(
			array(
				'mhmrentiva_legal_retention_years' => 7,
				'mhmrentiva_booking_cancellation_deadline_hours' => 12,
			)
		);
		$this->assertTrue( Suggestions::matches( 'mhmrentiva_legal_retention_years' ) );
		$this->assertTrue( Suggestions::matches( 'mhmrentiva_booking_cancellation_deadline_hours' ) );

		$this->choose_profile(
			array(
				'mhmrentiva_legal_retention_years' => 4,
				'mhmrentiva_booking_cancellation_deadline_hours' => 48,
			)
		);
		$this->assertFalse( Suggestions::matches( 'mhmrentiva_legal_retention_years' ) );
		$this->assertFalse( Suggestions::matches( 'mhmrentiva_booking_cancellation_deadline_hours' ) );
	}

	public function test_the_agreement_note_shows_only_for_the_built_in_template(): void {
		$this->choose_profile();
		$this->assertStringContainsString( 'The built-in template is a general starting text.', $this->booking_tab() );

		// Saving the tab stores the template the empty field showed.
		$this->choose_profile( array( 'mhmrentiva_rental_agreement_text' => str_replace( "\n", "\r\n", BookingSettings::rental_agreement_template() ) ) );
		$this->assertStringContainsString( 'The built-in template is a general starting text.', $this->booking_tab() );

		$this->choose_profile( array( 'mhmrentiva_rental_agreement_text' => '# Kira sözleşmesi' ) );
		$this->assertStringNotContainsString( 'The built-in template is a general starting text.', $this->booking_tab() );
	}

	public function test_an_older_mhm_rentiva_is_not_enough(): void {
		$this->assertFalse( mhmrentiva_tr_host_ready( '6.5.2' ) );
		$this->assertTrue( mhmrentiva_tr_host_ready( '6.6.0' ) );
		$this->assertTrue( mhmrentiva_tr_host_ready() );
	}
}
