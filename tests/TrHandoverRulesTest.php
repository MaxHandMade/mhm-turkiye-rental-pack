<?php

declare(strict_types=1);

namespace MHMTurkiyeRentalPack\Tests;

use MHMRentiva\Admin\Booking\Handover\HandoverMetaBox;
use MHMRentiva\Admin\Booking\Handover\HandoverRecord;
use WP_UnitTestCase;

/**
 * The missing-detail rules, run on payloads MHM Rentiva itself builds.
 */
final class TrHandoverRulesTest extends WP_UnitTestCase {

	use ProfileState;

	private const BUSINESS = array(
		'mhmrentiva_business_legal_name' => 'Örnek Oto Kiralama Ltd. Şti.',
		'mhmrentiva_business_tax_id'     => '1234567890',
	);

	private const FULL = array(
		'odometer_km' => '0',
		'energy_pct'  => '0',
		'drivers'     => array(
			array(
				'name'         => 'Ayşe Yılmaz',
				'role'         => 'renter',
				'licence_seen' => '1',
			),
		),
	);

	public function test_an_empty_pickup_record_names_every_missing_detail(): void {
		$this->choose_profile();

		$this->assertSame(
			array( 'mhmrentiva_tr_odometer', 'mhmrentiva_tr_energy', 'mhmrentiva_tr_licence', 'mhmrentiva_tr_legal_name', 'mhmrentiva_tr_tax_id' ),
			$this->missing( HandoverRecord::PICKUP, array() )
		);
	}

	public function test_a_full_record_misses_nothing_and_zero_is_a_value(): void {
		$this->choose_profile( self::BUSINESS );

		$this->assertSame( array(), $this->missing( HandoverRecord::PICKUP, self::FULL ) );
		$this->assertSame( array(), $this->missing( HandoverRecord::RETURN, self::FULL ) );
	}

	public function test_a_driver_whose_licence_was_not_seen_does_not_count(): void {
		$this->choose_profile( self::BUSINESS );
		$input                               = self::FULL;
		$input['drivers'][0]['licence_seen'] = '0';

		$this->assertSame( array( 'mhmrentiva_tr_licence' ), $this->missing( HandoverRecord::PICKUP, $input ) );
	}

	public function test_a_return_record_does_not_ask_for_a_licence(): void {
		$this->choose_profile( self::BUSINESS );

		$this->assertSame( array( 'mhmrentiva_tr_odometer', 'mhmrentiva_tr_energy' ), $this->missing( HandoverRecord::RETURN, array() ) );
	}

	public function test_an_owner_name_does_not_stand_in_for_the_business_name(): void {
		$this->choose_profile( array( 'mhmrentiva_business_tax_id' => '1234567890' ) );
		update_option( 'mhmrentiva_tr_settings', array( 'owner_name' => 'Deniz Örnek' ) );

		$this->assertSame( array( 'mhmrentiva_tr_legal_name' ), $this->missing( HandoverRecord::PICKUP, self::FULL ) );
	}

	public function test_errors_another_plugin_added_stay(): void {
		$this->choose_profile( self::BUSINESS );
		add_filter(
			'mhmrentiva_handover_validate',
			static function ( \WP_Error $errors ): \WP_Error {
				$errors->add( 'other', 'Other' );
				return $errors;
			},
			5
		);

		$this->assertSame( array( 'other' ), $this->missing( HandoverRecord::PICKUP, self::FULL ) );
	}

	public function test_box_notes_carry_the_passage_after_the_note(): void {
		$plain = HandoverMetaBox::notice( 'no_pickup_doc', 0 );
		$other = HandoverMetaBox::notice( 'no_agreement', 0 );
		$this->choose_profile();

		$this->assertStringStartsWith( $plain . ' Article 16/6 provides: «', HandoverMetaBox::notice( 'no_pickup_doc', 0 ) );
		$this->assertStringContainsString( 'Article 12/4', HandoverMetaBox::notice( 'contactless_not_electronic', 0 ) );
		$this->assertStringContainsString( 'Article 12/5', HandoverMetaBox::notice( 'found_items', 0 ) );
		$this->assertSame( $other, HandoverMetaBox::notice( 'no_agreement', 0 ) );
	}

	/**
	 * @param array<string, mixed> $input
	 * @return array<int, int|string>
	 */
	private function missing( string $type, array $input ): array {
		$booking = self::factory()->post->create( array( 'post_type' => 'mhmrentiva_booking' ) );

		return HandoverRecord::validate( $type, HandoverRecord::build_payload( $booking, $type, $input ), $booking )->get_error_codes();
	}
}
