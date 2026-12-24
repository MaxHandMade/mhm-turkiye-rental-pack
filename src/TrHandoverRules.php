<?php
declare(strict_types=1);

namespace MHMTurkiyeRentalPack;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the Türkiye profile looks for on a handover or return record, and the
 * passages it shows beside the notes of the handover box.
 *
 * Nothing here blocks a record: staff may issue it with a written reason,
 * which MHM Rentiva keeps on the record.
 */
final class TrHandoverRules {

	/**
	 * Handover box note => the article it is shown with.
	 */
	private const NOTICES = array(
		'no_pickup_doc'              => '16/6',
		'contactless_not_electronic' => '12/4',
		'found_items'                => '12/5',
	);

	/**
	 * Filters `mhmrentiva_handover_validate`: one error per missing detail.
	 *
	 * @param mixed  $errors
	 * @param string $type    'handover_pickup' or 'handover_return'.
	 * @param mixed  $payload
	 */
	public static function validate( $errors, string $type, $payload ): WP_Error {
		$errors   = $errors instanceof WP_Error ? $errors : new WP_Error();
		$payload  = is_array( $payload ) ? $payload : array();
		$business = is_array( $payload['business'] ?? null ) ? $payload['business'] : array();
		$own      = is_array( $business['extra']['tr'] ?? null ) ? $business['extra']['tr'] : $business;

		if ( ! is_numeric( $payload['odometer_km'] ?? null ) ) {
			$errors->add( 'mhmrentiva_tr_odometer', __( 'Odometer reading', 'mhm-turkiye-rental-pack' ) );
		}
		if ( ! is_numeric( $payload['energy']['level_pct'] ?? null ) ) {
			$errors->add( 'mhmrentiva_tr_energy', __( 'Fuel or charge level', 'mhm-turkiye-rental-pack' ) );
		}
		if ( 'handover_pickup' === $type && ! self::licence_seen( $payload['driver_checks'] ?? null ) ) {
			$errors->add( 'mhmrentiva_tr_licence', __( 'A driver whose licence was seen', 'mhm-turkiye-rental-pack' ) );
		}
		if ( ! self::filled( $own['legal_name'] ?? '' ) ) {
			$errors->add( 'mhmrentiva_tr_legal_name', __( 'Legal business name (Settings, Booking Management)', 'mhm-turkiye-rental-pack' ) );
		}
		if ( ! self::filled( $own['tax_id'] ?? '' ) ) {
			$errors->add( 'mhmrentiva_tr_tax_id', __( 'Tax number (Settings, Booking Management)', 'mhm-turkiye-rental-pack' ) );
		}

		return $errors;
	}

	/**
	 * Filters `mhmrentiva_handover_notice`: the note, then the passage.
	 *
	 * @param mixed  $text
	 * @param string $key
	 */
	public static function notice( $text, string $key ): string {
		$text = is_string( $text ) ? $text : '';

		return isset( self::NOTICES[ $key ] ) ? trim( $text . ' ' . Articles::provides( self::NOTICES[ $key ] ) ) : $text;
	}

	/**
	 * @param mixed $drivers
	 */
	private static function licence_seen( $drivers ): bool {
		foreach ( is_array( $drivers ) ? $drivers : array() as $driver ) {
			if ( is_array( $driver ) && true === ( $driver['licence_seen'] ?? false ) && self::filled( $driver['name'] ?? '' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param mixed $value
	 */
	private static function filled( $value ): bool {
		return is_scalar( $value ) && '' !== trim( (string) $value );
	}
}
