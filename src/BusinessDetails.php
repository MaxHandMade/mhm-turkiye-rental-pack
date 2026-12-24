<?php
declare(strict_types=1);

namespace MHMTurkiyeRentalPack;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts the profile's details on the documents of a booking.
 *
 * MHM Rentiva prints the business as one line of values. Here each number gets
 * its name, and the certificate and the owner join the line. The bare values
 * travel in `extra.tr` of the sealed record. The names stay in a sealed
 * document, so they are written in the site's language, whatever language the
 * member of staff who seals it or the visitor who books uses.
 */
final class BusinessDetails {

	/**
	 * Filters `mhmrentiva_business_identity`.
	 *
	 * @param mixed $identity
	 * @return mixed
	 */
	public static function filter( $identity ) {
		if ( ! is_array( $identity ) ) {
			return $identity;
		}

		$switched = switch_to_locale( self::site_locale() );
		$identity = self::named( $identity );
		if ( $switched ) {
			restore_previous_locale();
		}

		return $identity;
	}

	/**
	 * @param array<string, mixed> $identity
	 * @return array<string, mixed>
	 */
	private static function named( array $identity ): array {
		$own = TrSettings::all();
		if ( 'esbis' !== $own['registry_kind'] ) {
			$own['owner_name'] = '';
		}
		$name     = self::value( $identity, 'legal_name' );
		$tax_id   = self::value( $identity, 'tax_id' );
		$registry = self::value( $identity, 'registry_id' );

		if ( '' !== $own['owner_name'] && $own['owner_name'] !== $name ) {
			$identity['legal_name'] = '' === $name ? $own['owner_name'] : $name . ', ' . $own['owner_name'];
		}

		if ( '' !== $tax_id ) {
			/* translators: %s: tax number */
			$identity['tax_id'] = sprintf( __( 'Tax ID no. %s', 'mhm-turkiye-rental-pack' ), $tax_id );
		}

		$numbers = array();
		if ( '' !== $registry ) {
			$numbers[] = '' === $own['registry_kind']
				? $registry
				: sprintf(
					/* translators: 1: registry name (MERSİS or ESBİS), 2: number in that registry */
					__( '%1$s no. %2$s', 'mhm-turkiye-rental-pack' ),
					TrSettings::REGISTRIES[ $own['registry_kind'] ],
					$registry
				);
		}
		if ( '' !== $own['permit_number'] ) {
			/* translators: %s: number of the authorisation certificate (yetki belgesi) */
			$numbers[] = sprintf( __( 'Authorisation certificate no. %s', 'mhm-turkiye-rental-pack' ), $own['permit_number'] );
		}
		$identity['registry_id'] = implode( ', ', $numbers );

		$identity['extra']       = is_array( $identity['extra'] ?? null ) ? $identity['extra'] : array();
		$identity['extra']['tr'] = $own + array(
			'legal_name'  => $name,
			'tax_id'      => $tax_id,
			'registry_id' => $registry,
		);

		return $identity;
	}

	/**
	 * The language in Settings > General. Not get_locale(): a multilingual
	 * plugin turns that into the visitor's language, and inside another
	 * switch_to_locale() it is the language of that switch.
	 */
	private static function site_locale(): string {
		$locale = get_option( 'WPLANG' );
		if ( ! is_string( $locale ) ) {
			return get_locale();
		}

		return '' === $locale ? 'en_US' : $locale;
	}

	/**
	 * @param array<string, mixed> $identity
	 */
	private static function value( array $identity, string $key ): string {
		return is_scalar( $identity[ $key ] ?? null ) ? trim( (string) $identity[ $key ] ) : '';
	}
}
