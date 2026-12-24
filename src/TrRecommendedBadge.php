<?php
declare(strict_types=1);

namespace MHMTurkiyeRentalPack;

use MHMRentiva\Admin\Settings\Core\SettingsCore;
use MHMRentiva\Admin\Settings\Groups\BookingSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a line under the settings of the Booking tab the profile has something
 * to say about: whether the saved value is the suggested one, and the article
 * the suggestion comes from. A comparison, not a verdict.
 */
final class TrRecommendedBadge {

	private const AGREEMENT_TEXT = 'mhmrentiva_rental_agreement_text';

	private const PROFILE = 'mhmrentiva_country_profile';

	/**
	 * Runs on `admin_init` after MHM Rentiva has added its fields.
	 */
	public static function attach(): void {
		global $wp_settings_fields;

		$fields = isset( $wp_settings_fields[ SettingsCore::PAGE ] ) && is_array( $wp_settings_fields[ SettingsCore::PAGE ] ) ? $wp_settings_fields[ SettingsCore::PAGE ] : array();
		foreach ( $fields as $section => $entries ) {
			foreach ( (array) $entries as $id => $field ) {
				$id   = (string) $id;
				$note = self::note_for( $id );
				if ( null === $note || ! is_callable( $field['callback'] ?? null ) ) {
					continue;
				}
				$render = $field['callback'];
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The Settings API has no hook after a field; only the callback of the fields named here is replaced, by one that calls it first.
				$wp_settings_fields[ SettingsCore::PAGE ][ $section ][ $id ]['callback'] = static function ( $args = array() ) use ( $render, $note ): void {
					call_user_func( $render, $args );
					$note();
				};
			}
		}
	}

	/**
	 * What prints under a field, or null for a field the profile leaves alone.
	 */
	private static function note_for( string $id ): ?\Closure {
		if ( isset( Suggestions::ARTICLES[ $id ] ) ) {
			return static fn () => self::render( $id );
		}
		if ( self::AGREEMENT_TEXT === $id ) {
			return static fn () => self::render_template_note();
		}
		if ( self::PROFILE === $id ) {
			return static function (): void {
				printf(
					'<p class="description"><a href="%s">%s</a></p>',
					esc_url( TrTab::url() ),
					esc_html__( 'See what the Türkiye profile suggests and fill in its details', 'mhm-turkiye-rental-pack' )
				);
			};
		}

		return null;
	}

	/**
	 * The badge of one setting.
	 */
	public static function render( string $key ): void {
		$article = Suggestions::ARTICLES[ $key ] ?? '';
		$same    = Suggestions::matches( $key );
		if ( $same ) {
			/* translators: %s: article number, for example 11/3 */
			$source = sprintf( __( 'Article %s', 'mhm-turkiye-rental-pack' ), $article );
		} else {
			/* translators: 1: article number, for example 11/3, 2: the suggested value */
			$source = sprintf( __( 'Article %1$s · suggested: %2$s', 'mhm-turkiye-rental-pack' ), $article, Suggestions::suggested_label( $key ) );
		}

		if ( 'mhmrentiva_booking_cancellation_deadline_hours' === $key ) {
			// The passage is about prepaid bookings and has its own conditions.
			$source .= ' · ' . __( 'open to interpretation', 'mhm-turkiye-rental-pack' );
		}

		printf(
			'<p class="description mhmrentiva-tr-badge"><span class="mhmrentiva-tr-badge__state mhmrentiva-tr-badge__state--%1$s">%2$s</span> <span title="%3$s">%4$s</span></p>',
			$same ? 'same' : 'different',
			esc_html( self::state( $key ) ),
			esc_attr( Articles::provides( $article ) ),
			esc_html( $source )
		);
	}

	/**
	 * "Suggested value" or "Different".
	 */
	public static function state( string $key ): string {
		return Suggestions::matches( $key )
			? __( 'Suggested value', 'mhm-turkiye-rental-pack' )
			: __( 'Different', 'mhm-turkiye-rental-pack' );
	}

	/**
	 * A line under the agreement text while it is still MHM Rentiva's built-in
	 * template. An empty field shows that template, and saving the tab stores it.
	 */
	private static function render_template_note(): void {
		if ( self::words( Suggestions::current( self::AGREEMENT_TEXT ) ) !== self::words( BookingSettings::rental_agreement_template() ) ) {
			return;
		}

		printf(
			'<p class="description">%s %s</p>',
			esc_html__( 'The built-in template is a general starting text.', 'mhm-turkiye-rental-pack' ),
			esc_html( Articles::provides( '16/10' ) )
		);
	}

	private static function words( string $text ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}
}
