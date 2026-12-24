<?php

declare(strict_types=1);

namespace MHMTurkiyeRentalPack\Tests;

use MHMRentiva\Admin\Booking\Legal\BusinessIdentity;
use MHMTurkiyeRentalPack\TrSettings;
use WP_UnitTestCase;

/**
 * The profile's own details: saved apart from MHM Rentiva's settings, printed
 * with them.
 */
final class TrSettingsSaveTest extends WP_UnitTestCase {

	use ProfileState;

	private const DETAILS = array(
		'permit_number' => '34-000123',
		'registry_kind' => 'mersis',
		'owner_name'    => '',
	);

	public function test_tr_fields_saved_and_lite_settings_untouched(): void {
		$this->choose_profile( array( 'mhmrentiva_business_tax_id' => '1234567890' ) );
		TrSettings::register_setting();
		$before = get_option( 'mhmrentiva_settings' );

		// What options.php does with the posted group.
		$this->assertSame( array( TrSettings::OPTION ), get_registered_settings_of( TrSettings::GROUP ) );
		update_option( TrSettings::OPTION, self::DETAILS + array( 'mhmrentiva_business_tax_id' => 'x' ) );

		$this->assertSame( self::DETAILS, get_option( TrSettings::OPTION ) );
		$this->assertSame( $before, get_option( 'mhmrentiva_settings' ) );
	}

	public function test_saving_mhm_rentivas_settings_leaves_the_details_alone(): void {
		$this->choose_profile();
		TrSettings::register_setting();
		update_option( TrSettings::OPTION, self::DETAILS );

		$this->assertNotContains( TrSettings::OPTION, get_registered_settings_of( 'mhmrentiva_settings' ) );
	}

	public function test_input_is_cleaned(): void {
		$this->assertSame(
			array(
				'permit_number' => 'A1',
				'registry_kind' => '',
				'owner_name'    => str_repeat( 'ş', 150 ),
			),
			TrSettings::sanitize(
				array(
					'permit_number' => ' <b>A1</b> ',
					'registry_kind' => 'other',
					'owner_name'    => str_repeat( 'ş', 200 ),
				)
			)
		);
		$this->assertSame( array( '', '', '' ), array_values( TrSettings::sanitize( 'x' ) ) );
		$this->assertSame( array( '', '', '' ), array_values( TrSettings::sanitize( array( 'permit_number' => array( 'a' ) ) ) ) );
	}

	public function test_documents_carry_the_details_with_their_names(): void {
		$this->choose_profile(
			array(
				'mhmrentiva_business_legal_name'  => 'Örnek Oto Kiralama Ltd. Şti.',
				'mhmrentiva_business_tax_id'      => '1234567890',
				'mhmrentiva_business_registry_id' => '0123456789000015',
			)
		);
		update_option( TrSettings::OPTION, self::DETAILS );

		$identity = BusinessIdentity::for_booking( 0 );

		$this->assertSame( 'Örnek Oto Kiralama Ltd. Şti.', $identity['legal_name'] );
		$this->assertSame( 'Tax ID no. 1234567890', $identity['tax_id'] );
		$this->assertSame( 'MERSİS no. 0123456789000015, Authorisation certificate no. 34-000123', $identity['registry_id'] );
		$this->assertSame( '1234567890', $identity['extra']['tr']['tax_id'] );
		$this->assertSame( '34-000123', $identity['extra']['tr']['permit_number'] );
	}

	public function test_an_owner_registered_in_esbis_is_named_after_the_business(): void {
		$this->choose_profile( array( 'mhmrentiva_business_legal_name' => 'Örnek Rent a Car' ) );
		update_option(
			TrSettings::OPTION,
			array(
				'registry_kind' => 'esbis',
				'owner_name'    => 'Deniz Örnek',
			)
		);

		$identity = BusinessIdentity::for_booking( 0 );

		$this->assertSame( 'Örnek Rent a Car, Deniz Örnek', $identity['legal_name'] );
		$this->assertSame( '', $identity['registry_id'] );
		$this->assertSame( '', $identity['tax_id'] );
	}

	public function test_an_owner_is_not_named_twice_or_outside_esbis(): void {
		$this->choose_profile( array( 'mhmrentiva_business_legal_name' => 'Deniz Örnek' ) );

		foreach ( array( '', 'mersis', 'esbis' ) as $registry ) {
			update_option(
				TrSettings::OPTION,
				array(
					'registry_kind' => $registry,
					'owner_name'    => 'esbis' === $registry ? 'Deniz Örnek' : 'Başka Kişi',
				)
			);
			$this->assertSame( 'Deniz Örnek', BusinessIdentity::for_booking( 0 )['legal_name'], $registry );
		}
	}

	/**
	 * A sealed document keeps these words, so they follow the site's language,
	 * not the profile of the member of staff who issues it, nor the language a
	 * multilingual plugin gives the visitor's page.
	 *
	 * @dataProvider readers
	 */
	public function test_the_names_are_in_the_sites_language( bool $admin ): void {
		$languages = new \ReflectionProperty( \WP_Locale_Switcher::class, 'available_languages' );
		$languages->setAccessible( true );
		$languages->setValue( $GLOBALS['wp_locale_switcher'], array( 'en_US', 'tr_TR' ) );
		add_filter( 'pre_option_WPLANG', static fn (): string => 'tr_TR' );
		if ( $admin ) {
			wp_set_current_user( self::factory()->user->create( array( 'locale' => 'en_US' ) ) );
			set_current_screen( 'dashboard' );
		} else {
			add_filter( 'locale', static fn (): string => 'en_US', 1 );
		}
		$this->assertSame( 'en_US', determine_locale() );
		$this->choose_profile( array( 'mhmrentiva_business_tax_id' => '1234567890' ) );
		update_option( TrSettings::OPTION, self::DETAILS );

		$identity = BusinessIdentity::for_booking( 0 );

		$this->assertSame( 'Vergi kimlik no: 1234567890', $identity['tax_id'] );
		$this->assertSame( 'Yetki belgesi no: 34-000123', $identity['registry_id'] );
		$this->assertSame( 'en_US', determine_locale(), 'The screen goes on in the reader\'s language.' );
	}

	/**
	 * @return array<string, array{bool}>
	 */
	public static function readers(): array {
		return array(
			'staff with an English profile' => array( true ),
			'visitor on an English page'    => array( false ),
		);
	}

	public function test_a_vendor_note_already_on_the_details_survives(): void {
		$this->choose_profile();
		add_filter(
			'mhmrentiva_business_identity',
			static function ( array $identity ): array {
				$identity['source']               = 'site_fallback_for_vendor';
				$identity['extra']['vendor_note'] = 'Araç sahibi';
				$identity['warnings'][]           = 'vendor_identity_missing';
				return $identity;
			}
		);

		$identity = BusinessIdentity::for_booking( 0 );

		$this->assertSame( 'site_fallback_for_vendor', $identity['source'] );
		$this->assertSame( 'Araç sahibi', $identity['extra']['vendor_note'] );
		$this->assertSame( array( 'vendor_identity_missing' ), $identity['warnings'] );
	}
}

/**
 * Options options.php would save for a group.
 *
 * @return string[]
 */
function get_registered_settings_of( string $group ): array {
	global $new_allowed_options;

	return array_values( $new_allowed_options[ $group ] ?? array() );
}
