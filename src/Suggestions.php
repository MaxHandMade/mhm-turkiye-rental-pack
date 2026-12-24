<?php
declare(strict_types=1);

namespace MHMTurkiyeRentalPack;

use MHMRentiva\Admin\Settings\Core\SettingsCore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings the Türkiye profile suggests, and how the site's own values
 * compare with them. Reading only; TrApplyRecommended writes.
 */
final class Suggestions {

	/**
	 * Settings the owner can apply from the Türkiye tab.
	 */
	public const APPLICABLE = array(
		'mhmrentiva_prepayment_notice_enabled' => '1',
		'mhmrentiva_prepayment_notice_mode'    => 'checkbox',
		'mhmrentiva_rental_agreement_enabled'  => '1',
		'mhmrentiva_legal_retention_years'     => 5,
	);

	/**
	 * Setting => the article its suggestion comes from. The last two are
	 * compared only: a contact is the owner's to write, and a shorter
	 * cancellation period is a business decision.
	 */
	public const ARTICLES = array(
		'mhmrentiva_prepayment_notice_enabled'           => '11/3',
		'mhmrentiva_prepayment_notice_mode'              => '11/3',
		'mhmrentiva_rental_agreement_enabled'            => '10/3',
		'mhmrentiva_legal_retention_years'               => '21/1-c',
		'mhmrentiva_business_incident_contact'           => '16/3',
		'mhmrentiva_booking_cancellation_deadline_hours' => '11/7-a',
	);

	private const CANCELLATION_HOURS = 24;

	/**
	 * Whether the site's value is the suggested one, or already covers it: more
	 * years than suggested is not a difference, and neither is a shorter
	 * cancellation deadline.
	 */
	public static function matches( string $key ): bool {
		$value = self::current( $key );

		return match ( $key ) {
			'mhmrentiva_legal_retention_years' => self::APPLICABLE[ $key ] <= (int) $value,
			'mhmrentiva_business_incident_contact' => strlen( trim( $value ) ) > 0,
			'mhmrentiva_booking_cancellation_deadline_hours' => self::CANCELLATION_HOURS >= (int) $value,
			default => isset( self::APPLICABLE[ $key ] ) && (string) self::APPLICABLE[ $key ] === $value,
		};
	}

	/**
	 * Applicable settings whose value differs from the suggested one.
	 *
	 * @return string[]
	 */
	public static function differing(): array {
		return array_values( array_filter( array_keys( self::APPLICABLE ), static fn ( string $key ): bool => ! self::matches( $key ) ) );
	}

	/**
	 * The site's value, as MHM Rentiva reads it.
	 */
	public static function current( string $key ): string {
		$value = SettingsCore::get( $key, '' );
		if ( is_bool( $value ) ) {
			return $value ? '1' : '0';
		}

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * What the setting is called on this plugin's own screen.
	 */
	public static function label( string $key ): string {
		return match ( $key ) {
			'mhmrentiva_prepayment_notice_enabled' => __( 'Prepayment notice at checkout', 'mhm-turkiye-rental-pack' ),
			'mhmrentiva_prepayment_notice_mode' => __( 'How the customer confirms the notice', 'mhm-turkiye-rental-pack' ),
			'mhmrentiva_rental_agreement_enabled' => __( 'Rental agreement before booking', 'mhm-turkiye-rental-pack' ),
			'mhmrentiva_legal_retention_years' => __( 'Keep booking documents', 'mhm-turkiye-rental-pack' ),
			'mhmrentiva_business_incident_contact' => __( 'Breakdown and accident contact', 'mhm-turkiye-rental-pack' ),
			'mhmrentiva_booking_cancellation_deadline_hours' => __( 'Cancellation deadline', 'mhm-turkiye-rental-pack' ),
			default => $key,
		};
	}

	/**
	 * The site's value in words.
	 */
	public static function current_label( string $key ): string {
		return self::value_label( $key, self::current( $key ) );
	}

	/**
	 * The suggested value in words.
	 */
	public static function suggested_label( string $key ): string {
		return match ( $key ) {
			'mhmrentiva_business_incident_contact' => __( 'Filled in', 'mhm-turkiye-rental-pack' ),
			'mhmrentiva_booking_cancellation_deadline_hours' => sprintf(
				/* translators: %d: number of hours */
				_n( '%d hour at most', '%d hours at most', self::CANCELLATION_HOURS, 'mhm-turkiye-rental-pack' ),
				self::CANCELLATION_HOURS
			),
			default => self::value_label( $key, (string) ( self::APPLICABLE[ $key ] ?? '' ) ),
		};
	}

	private static function value_label( string $key, string $value ): string {
		return match ( $key ) {
			'mhmrentiva_prepayment_notice_mode' => 'checkbox' === $value
				? __( 'The customer ticks a box', 'mhm-turkiye-rental-pack' )
				: __( 'Shown as text', 'mhm-turkiye-rental-pack' ),
			'mhmrentiva_legal_retention_years' => 0 === (int) $value
				? __( 'Off', 'mhm-turkiye-rental-pack' )
				: sprintf(
					/* translators: %d: number of years */
					_n( '%d year', '%d years', (int) $value, 'mhm-turkiye-rental-pack' ),
					(int) $value
				),
			'mhmrentiva_business_incident_contact' => '' === trim( $value ) ? __( 'Empty', 'mhm-turkiye-rental-pack' ) : $value,
			'mhmrentiva_booking_cancellation_deadline_hours' => sprintf(
				/* translators: %d: number of hours */
				_n( '%d hour', '%d hours', (int) $value, 'mhm-turkiye-rental-pack' ),
				(int) $value
			),
			default => '1' === $value ? __( 'On', 'mhm-turkiye-rental-pack' ) : __( 'Off', 'mhm-turkiye-rental-pack' ),
		};
	}
}
