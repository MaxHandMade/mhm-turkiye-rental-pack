<?php
declare(strict_types=1);

namespace MHMTurkiyeRentalPack;

use MHMRentiva\Admin\Settings\Core\SettingsCore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes the suggested settings the owner ticked on the Türkiye tab, and
 * nothing else. There is no other path to these values in this plugin.
 */
final class TrApplyRecommended {

	public const ACTION = 'mhmrentiva_tr_apply';

	/**
	 * Nonce action of the address that reports how many settings changed.
	 */
	public const APPLIED = 'mhmrentiva_tr_applied';

	/**
	 * Handles the form of the Türkiye tab (admin-post.php).
	 */
	public static function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'mhm-turkiye-rental-pack' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );

		$keys    = isset( $_POST['keys'] ) && is_array( $_POST['keys'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['keys'] ) ) : array();
		$applied = self::apply( $keys );

		wp_safe_redirect(
			add_query_arg(
				array(
					'mhmrentiva_tr_applied' => count( $applied ),
					'_wpnonce'              => wp_create_nonce( self::APPLIED ),
				),
				TrTab::url()
			)
		);
		exit;
	}

	/**
	 * Applies the named suggestions; names that are not on the list are left
	 * out, and so is a setting that already covers its suggestion (seven years
	 * stay seven).
	 *
	 * @param string[] $keys
	 * @return string[] The settings that were written.
	 */
	public static function apply( array $keys ): array {
		$keys = array_values( array_intersect( Suggestions::differing(), $keys ) );
		if ( array() === $keys ) {
			return array();
		}

		$settings = get_option( SettingsCore::OPTION_NAME, array() );
		$settings = is_array( $settings ) ? $settings : array();
		foreach ( $keys as $key ) {
			$settings[ $key ] = Suggestions::APPLICABLE[ $key ];
		}

		// MHM Rentiva's sanitizer reads a whole settings array as a form and
		// would, for example, put a multi-line e-mail footer on one line. The
		// values written here are constants; the rest stays as it is stored.
		$as_stored = static fn ( $value, string $option, $original ) => $original === $settings ? $settings : $value;
		add_filter( 'sanitize_option_' . SettingsCore::OPTION_NAME, $as_stored, PHP_INT_MAX, 3 );
		update_option( SettingsCore::OPTION_NAME, $settings );
		remove_filter( 'sanitize_option_' . SettingsCore::OPTION_NAME, $as_stored, PHP_INT_MAX );

		return $keys;
	}
}
