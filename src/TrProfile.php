<?php
declare(strict_types=1);

namespace MHMTurkiyeRentalPack;

use MHMRentiva\Admin\CountryProfile\CountryProfile;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Türkiye country profile. MHM Rentiva calls register() only on a site
 * that chose it, so with the profile off this plugin shows nothing.
 */
final class TrProfile implements CountryProfile {

	public const ID = 'tr';

	/**
	 * Filters `mhmrentiva_country_profiles`.
	 *
	 * @param mixed $profiles
	 * @return array<string, mixed>
	 */
	public static function add( $profiles ): array {
		$profiles             = is_array( $profiles ) ? $profiles : array();
		$profiles[ self::ID ] = new self();

		return $profiles;
	}

	public function id(): string {
		return self::ID;
	}

	public function label(): string {
		return __( 'Türkiye', 'mhm-turkiye-rental-pack' );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function recommended(): array {
		return Suggestions::APPLICABLE;
	}

	/**
	 * @return array<string, array{label: string, description: string, type: string}>
	 */
	public function fields(): array {
		return array(
			'permit_number' => array(
				'label'       => __( 'Authorisation certificate number', 'mhm-turkiye-rental-pack' ),
				'description' => __( 'The number of your vehicle rental authorisation certificate (yetki belgesi). Leave empty until you have one.', 'mhm-turkiye-rental-pack' ),
				'type'        => 'text',
			),
			'registry_kind' => array(
				'label'       => __( 'Registry of the business', 'mhm-turkiye-rental-pack' ),
				'description' => __( 'Names the registry number from the Booking Management tab on documents. Companies and merchants are in MERSİS, tradespeople in ESBİS.', 'mhm-turkiye-rental-pack' ),
				'type'        => 'select',
			),
			'owner_name'    => array(
				'label'       => __( 'Name of the owner', 'mhm-turkiye-rental-pack' ),
				'description' => __( 'For a business registered in ESBİS: the first and last name of its owner.', 'mhm-turkiye-rental-pack' ),
				'type'        => 'text',
			),
		);
	}

	public function register(): void {
		// After MHM Rentiva Pro (10), which marks a vendor's vehicle.
		add_filter( 'mhmrentiva_business_identity', array( BusinessDetails::class, 'filter' ), 20 );
		add_filter( 'mhmrentiva_handover_validate', array( TrHandoverRules::class, 'validate' ), 10, 3 );
		add_filter( 'mhmrentiva_handover_notice', array( TrHandoverRules::class, 'notice' ), 10, 2 );

		add_action( 'admin_init', array( TrSettings::class, 'register_setting' ) );
		add_action( 'admin_init', array( TrRecommendedBadge::class, 'attach' ), 99 );
		add_action( 'mhmrentiva_settings_register_renderers', array( TrTab::class, 'add' ) );
		add_filter( 'mhmrentiva_settings_tabs_order', array( TrTab::class, 'order' ) );
		add_action( 'admin_post_' . TrApplyRecommended::ACTION, array( TrApplyRecommended::class, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( TrTab::class, 'enqueue' ) );
		add_filter( 'removable_query_args', array( TrTab::class, 'removable_args' ) );
	}
}
