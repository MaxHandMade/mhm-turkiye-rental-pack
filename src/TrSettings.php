<?php
declare(strict_types=1);

namespace MHMTurkiyeRentalPack;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The profile's own business details: the authorisation certificate, the
 * registry the business is in and the owner's name. They live in an option of
 * their own, so MHM Rentiva's settings never change when they are saved.
 */
final class TrSettings {

	public const OPTION = 'mhmrentiva_tr_settings';

	/**
	 * Settings group. Not MHM Rentiva's: options.php saves every option of the
	 * posted group, and a form without these fields would empty them.
	 */
	public const GROUP = 'mhmrentiva_tr_settings';

	public const REGISTRIES = array(
		'mersis' => 'MERSİS',
		'esbis'  => 'ESBİS',
	);

	private const TEXT_MAX = 150;

	public static function register_setting(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * The stored details; a missing one is ''.
	 *
	 * @return array{permit_number:string,registry_kind:string,owner_name:string}
	 */
	public static function all(): array {
		return self::sanitize( get_option( self::OPTION, array() ) );
	}

	/**
	 * @param mixed $input What the form sent, or what is stored.
	 * @return array{permit_number:string,registry_kind:string,owner_name:string}
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$kind  = self::text( $input['registry_kind'] ?? '' );

		return array(
			'permit_number' => self::text( $input['permit_number'] ?? '' ),
			'registry_kind' => isset( self::REGISTRIES[ $kind ] ) ? $kind : '',
			'owner_name'    => self::text( $input['owner_name'] ?? '' ),
		);
	}

	/**
	 * @param mixed $value
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( mb_substr( sanitize_text_field( (string) $value ), 0, self::TEXT_MAX ) ) : '';
	}
}
