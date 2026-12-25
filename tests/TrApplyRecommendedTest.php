<?php

declare(strict_types=1);

namespace MHMTurkiyeRentalPack\Tests;

use MHMRentiva\Admin\Settings\Core\SettingsCore;
use MHMTurkiyeRentalPack\Suggestions;
use MHMTurkiyeRentalPack\TrApplyRecommended;
use MHMTurkiyeRentalPack\TrTab;
use WP_UnitTestCase;
use WPDieException;

/**
 * Suggested values reach the settings only through the owner's own ticks.
 */
final class TrApplyRecommendedTest extends WP_UnitTestCase {

	use ProfileState;

	private const SITE = array(
		'mhmrentiva_business_legal_name'      => 'Örnek Oto Kiralama Ltd. Şti.',
		'mhmrentiva_rental_agreement_text'    => "# Başlık\n\nSatır",
		'mhmrentiva_prepayment_notice_mode'   => 'text',
		'mhmrentiva_rental_agreement_enabled' => '0',
	);

	public function test_showing_the_tab_writes_nothing(): void {
		$this->choose_profile( self::SITE );
		$before = get_option( 'mhmrentiva_settings' );

		$html = $this->tab();

		$this->assertSame( $before, get_option( 'mhmrentiva_settings' ) );
		$this->assertFalse( get_option( 'mhmrentiva_tr_settings' ) );
		$this->assertSame( 4, substr_count( $html, 'name="keys[]"' ) );
		$this->assertStringNotContainsString( 'checked', $html, 'A suggestion must not come ticked.' );
	}

	public function test_apply_writes_only_what_was_ticked(): void {
		$this->choose_profile( self::SITE );
		$before = get_option( 'mhmrentiva_settings' );

		$applied = TrApplyRecommended::apply( array( 'mhmrentiva_prepayment_notice_mode', 'mhmrentiva_legal_retention_years' ) );

		$this->assertSame( array( 'mhmrentiva_prepayment_notice_mode', 'mhmrentiva_legal_retention_years' ), $applied );
		$this->assertSame( 'checkbox', SettingsCore::get( 'mhmrentiva_prepayment_notice_mode' ) );
		$this->assertSame( 5, (int) SettingsCore::get( 'mhmrentiva_legal_retention_years' ) );
		$this->assertSame( '0', SettingsCore::get( 'mhmrentiva_rental_agreement_enabled' ) );
		foreach ( array_diff_key( $before, array_flip( $applied ) ) as $key => $value ) {
			$this->assertSame( $value, get_option( 'mhmrentiva_settings' )[ $key ], $key );
		}
	}

	public function test_apply_leaves_every_other_setting_as_stored(): void {
		$this->choose_profile( self::SITE );
		$site = get_option( 'mhmrentiva_settings' );

		// The footer has line breaks on its own tab only; MHM Rentiva's
		// sanitizer makes it one line in any other save.
		$site['mhmrentiva_email_footer_text']                   = "Örnek Oto\nKonak / İzmir\n+90 232 555 01 01";
		$site['mhmrentiva_booking_cancellation_deadline_hours'] = 24;
		update_option( 'mhmrentiva_settings', $site );
		SettingsCore::init_settings_registration();

		TrApplyRecommended::apply( array( 'mhmrentiva_legal_retention_years' ) );

		$site['mhmrentiva_legal_retention_years'] = 5;
		$this->assertSame( $site, get_option( 'mhmrentiva_settings' ) );
	}

	public function test_a_setting_that_is_not_a_suggestion_cannot_be_written(): void {
		$this->choose_profile( self::SITE );
		$before = get_option( 'mhmrentiva_settings' );

		$this->assertSame( array(), TrApplyRecommended::apply( array( 'mhmrentiva_country_profile', 'mhmrentiva_business_incident_contact', 'siteurl' ) ) );
		$this->assertSame( $before, get_option( 'mhmrentiva_settings' ) );
	}

	public function test_a_longer_retention_is_not_shortened(): void {
		$this->choose_profile( array( 'mhmrentiva_legal_retention_years' => 8 ) );

		$this->assertSame( array(), TrApplyRecommended::apply( array( 'mhmrentiva_legal_retention_years' ) ) );
		$this->assertSame( 8, (int) SettingsCore::get( 'mhmrentiva_legal_retention_years' ) );
	}

	public function test_everything_applied_leaves_nothing_to_apply(): void {
		$this->choose_profile( self::SITE );
		TrApplyRecommended::apply( array_keys( Suggestions::APPLICABLE ) );

		$this->assertSame( array(), Suggestions::differing() );
		$this->assertStringNotContainsString( 'name="keys[]"', $this->tab() );
	}

	public function test_the_form_needs_the_capability_and_the_nonce(): void {
		$this->choose_profile( self::SITE );
		$before        = get_option( 'mhmrentiva_settings' );
		$_POST['keys'] = array( 'mhmrentiva_legal_retention_years' );

		$refused = 0;
		foreach ( array( 'editor', 'administrator' ) as $role ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
			try {
				// The editor has a valid nonce, the administrator none.
				$_REQUEST['_wpnonce'] = 'editor' === $role ? wp_create_nonce( TrApplyRecommended::ACTION ) : 'bad';
				TrApplyRecommended::handle();
			} catch ( WPDieException $e ) {
				++$refused;
			}
		}
		unset( $_POST['keys'], $_REQUEST['_wpnonce'] );

		$this->assertSame( 2, $refused );
		$this->assertSame( $before, get_option( 'mhmrentiva_settings' ) );
	}

	public function test_the_confirmed_form_applies_and_returns_to_the_tab(): void {
		$this->choose_profile( self::SITE );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_POST['keys']        = array( 'mhmrentiva_legal_retention_years' );
		$_REQUEST['_wpnonce'] = wp_create_nonce( TrApplyRecommended::ACTION );

		$location = '';
		add_filter(
			'wp_redirect',
			static function ( string $to ) use ( &$location ): string {
				$location = $to;
				throw new \RuntimeException( 'redirected' );
			}
		);
		try {
			TrApplyRecommended::handle();
			$this->fail( 'No redirect.' );
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 'redirected', $e->getMessage() );
		}
		unset( $_POST['keys'], $_REQUEST['_wpnonce'] );

		$this->assertSame( 5, (int) SettingsCore::get( 'mhmrentiva_legal_retention_years' ) );
		$this->assertStringContainsString( 'tab=turkiye', $location );
		$this->assertStringContainsString( 'mhmrentiva_tr_applied=1', $location );

		wp_parse_str( (string) wp_parse_url( $location, PHP_URL_QUERY ), $query );
		$message = '1 setting changed to the suggested value.';
		$this->assertStringContainsString( $message, $this->tab_with( $query ) );
		$this->assertStringNotContainsString( $message, $this->tab_with( array_diff_key( $query, array( '_wpnonce' => '' ) ) ) );
		$this->assertStringNotContainsString( $message, $this->tab_with( array( '_wpnonce' => 'bad' ) + $query ) );

		// "Save details" returns to the address it was sent from.
		$this->assertStringNotContainsString( $message, $this->tab_with( $query + array( 'settings-updated' => 'true' ) ) );
		$this->assertContains( TrApplyRecommended::APPLIED, wp_removable_query_args() );
	}

	public function test_the_stylesheet_loads_on_the_settings_screen_only(): void {
		wp_dequeue_style( 'mhmrentiva-tr-admin' );
		TrTab::enqueue( 'index.php' );
		TrTab::enqueue( 'mhm-rentiva_page_mhm-rentiva-settings-other' );
		$this->assertFalse( wp_style_is( 'mhmrentiva-tr-admin' ) );

		foreach ( array( 'mhm-rentiva_page_mhm-rentiva-settings', 'kiralama_page_mhm-rentiva-settings' ) as $screen ) {
			TrTab::enqueue( $screen );
			$this->assertTrue( wp_style_is( 'mhmrentiva-tr-admin' ), $screen );
			wp_dequeue_style( 'mhmrentiva-tr-admin' );
		}
	}

	/**
	 * @param array<string, mixed> $query
	 */
	private function tab_with( array $query ): string {
		$before = $_GET;
		$_GET   = $query;
		$html   = $this->tab();
		$_GET   = $before;

		return $html;
	}

	private function tab(): string {
		ob_start();
		( new TrTab() )->render();

		return (string) ob_get_clean();
	}
}
