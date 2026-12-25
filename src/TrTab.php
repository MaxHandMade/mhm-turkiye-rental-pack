<?php
declare(strict_types=1);

namespace MHMTurkiyeRentalPack;

use MHMRentiva\Admin\Settings\View\AbstractTabRenderer;
use MHMRentiva\Admin\Settings\View\TabRendererRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Türkiye tab of MHM Rentiva's settings: the profile's own details, and
 * the suggested settings beside the site's current ones.
 */
final class TrTab extends AbstractTabRenderer {

	public const SLUG = 'turkiye';

	private const SETTINGS_PAGE = 'mhm-rentiva-settings';

	public function __construct() {
		parent::__construct( __( 'Türkiye', 'mhm-turkiye-rental-pack' ), self::SLUG );
	}

	/**
	 * Adds the tab (`mhmrentiva_settings_register_renderers`).
	 */
	public static function add( TabRendererRegistry $registry ): void {
		$registry->register( new self() );
	}

	/**
	 * Puts the tab after Booking Management (`mhmrentiva_settings_tabs_order`).
	 *
	 * @param mixed $order
	 * @return string[]
	 */
	public static function order( $order ): array {
		$order = array_values( is_array( $order ) ? $order : array() );
		$at    = array_search( 'booking', $order, true );
		array_splice( $order, false === $at ? count( $order ) : (int) $at + 1, 0, array( self::SLUG ) );

		return $order;
	}

	public static function url(): string {
		return add_query_arg(
			array(
				'page' => self::SETTINGS_PAGE,
				'tab'  => self::SLUG,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * @param string $hook_suffix The screen WordPress names, '<parent>_page_<slug>'.
	 */
	public static function enqueue( string $hook_suffix ): void {
		if ( str_ends_with( $hook_suffix, '_page_' . self::SETTINGS_PAGE ) ) {
			wp_enqueue_style( 'mhmrentiva-tr-admin', plugins_url( 'assets/admin.css', MHMRENTIVA_TR_FILE ), array(), MHMRENTIVA_TR_VERSION );
		}
	}

	/**
	 * Lets WordPress take the count out of the address bar, so that reloading
	 * the page does not repeat the message.
	 *
	 * @param string[] $args
	 * @return string[]
	 */
	public static function removable_args( array $args ): array {
		$args[] = TrApplyRecommended::APPLIED;

		return $args;
	}

	/**
	 * Two forms of its own, so not wrapped in MHM Rentiva's.
	 */
	public function should_wrap_with_form(): bool {
		return false;
	}

	/**
	 * No "Reset This Tab": that button resets MHM Rentiva's own settings.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_header_actions(): array {
		return array();
	}

	public function render(): void {
		$this->render_applied_notice();

		echo '<div class="mhm-settings-form-container mhmrentiva-tr">';
		echo '<p class="description mhmrentiva-tr__disclaimer">' . esc_html__( 'MHM Rentiva is software. These tools give you fields, settings and documents for your obligations under the Regulation on the Rental of Motor Vehicles (Motorlu Kara Taşıtlarının Kiralanması Hakkında Yönetmelik). The obligation is your business\'s. MHM Rentiva does not guarantee legal compliance and does not give legal advice. Templates and sample texts are a starting point; go over them with your lawyer.', 'mhm-turkiye-rental-pack' ) . '</p>';
		$this->render_details();
		$this->render_suggestions();
		echo '</div>';
	}

	private function render_details(): void {
		$values = TrSettings::all();

		echo '<h2>' . esc_html__( 'Business details for documents', 'mhm-turkiye-rental-pack' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Printed with the business details from the Booking Management tab on new agreements, handover records and return records. Records already sealed do not change.', 'mhm-turkiye-rental-pack' ) . '</p>';
		echo '<p class="description">' . esc_html( Articles::provides( '10/3-a' ) ) . '</p>';

		echo '<form method="post" action="options.php">';
		settings_fields( TrSettings::GROUP );
		echo '<table class="form-table" role="presentation">';
		foreach ( ( new TrProfile() )->fields() as $key => $field ) {
			$id   = 'mhmrentiva-tr-' . str_replace( '_', '-', $key );
			$name = TrSettings::OPTION . '[' . $key . ']';
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
			if ( 'select' === $field['type'] ) {
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" aria-describedby="' . esc_attr( $id ) . '-help">';
				foreach ( array( '' => __( 'Not chosen', 'mhm-turkiye-rental-pack' ) ) + TrSettings::REGISTRIES as $value => $text ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $values[ $key ], $value, false ), esc_html( $text ) );
				}
				echo '</select>';
			} else {
				printf( '<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s" maxlength="150" aria-describedby="%1$s-help"/>', esc_attr( $id ), esc_attr( $name ), esc_attr( $values[ $key ] ) );
			}
			echo '<p class="description" id="' . esc_attr( $id ) . '-help">' . esc_html( $field['description'] ) . '</p></td></tr>';
		}
		echo '</table>';
		submit_button( __( 'Save details', 'mhm-turkiye-rental-pack' ) );
		echo '</form>';
	}

	private function render_suggestions(): void {
		$differing = Suggestions::differing();

		echo '<h2>' . esc_html__( 'Suggested settings', 'mhm-turkiye-rental-pack' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Your settings beside the values this profile suggests. Nothing changes until you tick a setting and apply it.', 'mhm-turkiye-rental-pack' ) . '</p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( TrApplyRecommended::ACTION ) . '"/>';
		wp_nonce_field( TrApplyRecommended::ACTION );

		echo '<table class="widefat striped mhmrentiva-tr__table"><thead><tr>';
		foreach ( array( __( 'Setting', 'mhm-turkiye-rental-pack' ), __( 'Now', 'mhm-turkiye-rental-pack' ), __( 'Suggested', 'mhm-turkiye-rental-pack' ), __( 'Status', 'mhm-turkiye-rental-pack' ) ) as $heading ) {
			echo '<th scope="col">' . esc_html( $heading ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( Suggestions::ARTICLES as $key => $article ) {
			$this->render_suggestion( $key, $article, in_array( $key, $differing, true ) );
		}
		echo '</tbody></table>';

		if ( array() === $differing ) {
			echo '<p>' . esc_html__( 'There is nothing to apply: these settings already have the suggested values.', 'mhm-turkiye-rental-pack' ) . '</p>';
		} else {
			submit_button( __( 'Apply the ticked settings', 'mhm-turkiye-rental-pack' ) );
		}
		echo '</form>';
	}

	/**
	 * @param bool $can_apply Whether the row gets a tick box: an applicable setting that differs.
	 */
	private function render_suggestion( string $key, string $article, bool $can_apply ): void {
		$id    = 'mhmrentiva-tr-apply-' . str_replace( '_', '-', $key );
		$label = Suggestions::label( $key );
		$same  = Suggestions::matches( $key );

		echo '<tr><td data-label="' . esc_attr__( 'Setting', 'mhm-turkiye-rental-pack' ) . '">';
		if ( $can_apply ) {
			printf( '<label for="%1$s"><input type="checkbox" id="%1$s" name="keys[]" value="%2$s"/> <strong>%3$s</strong></label>', esc_attr( $id ), esc_attr( $key ), esc_html( $label ) );
		} else {
			echo '<strong>' . esc_html( $label ) . '</strong>';
		}
		echo '<p class="description">' . esc_html( Articles::provides( $article ) ) . '</p>';
		$note = self::note( $key );
		if ( '' !== $note ) {
			echo '<p class="description">' . esc_html( $note ) . '</p>';
		}
		echo '</td>';
		echo '<td data-label="' . esc_attr__( 'Now', 'mhm-turkiye-rental-pack' ) . '">' . esc_html( Suggestions::current_label( $key ) ) . '</td>';
		echo '<td data-label="' . esc_attr__( 'Suggested', 'mhm-turkiye-rental-pack' ) . '">' . esc_html( Suggestions::suggested_label( $key ) ) . '</td>';
		printf(
			'<td data-label="%s"><span class="mhmrentiva-tr-badge__state mhmrentiva-tr-badge__state--%s">%s</span></td></tr>',
			esc_attr__( 'Status', 'mhm-turkiye-rental-pack' ),
			$same ? 'same' : 'different',
			esc_html( TrRecommendedBadge::state( $key ) )
		);
	}

	/**
	 * What else to know before changing a setting, or ''.
	 */
	private static function note( string $key ): string {
		return match ( $key ) {
			'mhmrentiva_legal_retention_years' => __( 'While the lock lasts, a booking with documents cannot be deleted or anonymised.', 'mhm-turkiye-rental-pack' ),
			'mhmrentiva_business_incident_contact' => __( 'You enter this on the Booking Management tab.', 'mhm-turkiye-rental-pack' ),
			'mhmrentiva_booking_cancellation_deadline_hours' => __( 'How this passage applies to your cancellation terms is open to interpretation. You change the deadline on the Booking Management tab.', 'mhm-turkiye-rental-pack' ),
			default => '',
		};
	}

	private function render_applied_notice(): void {
		if ( ! isset( $_GET['_wpnonce'], $_GET['mhmrentiva_tr_applied'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), TrApplyRecommended::APPLIED ) ) {
			return;
		}
		// "Save details" comes back to the address it was sent from.
		if ( isset( $_GET['settings-updated'] ) ) {
			return;
		}
		$count = absint( wp_unslash( $_GET['mhmrentiva_tr_applied'] ) );

		printf(
			'<div class="notice notice-%s inline"><p>%s</p></div>',
			0 === $count ? 'info' : 'success',
			esc_html(
				0 === $count
					? __( 'No setting was ticked, so nothing changed.', 'mhm-turkiye-rental-pack' )
					: sprintf(
						/* translators: %d: number of settings */
						_n( '%d setting changed to the suggested value.', '%d settings changed to the suggested values.', $count, 'mhm-turkiye-rental-pack' ),
						$count
					)
			)
		);
	}
}
