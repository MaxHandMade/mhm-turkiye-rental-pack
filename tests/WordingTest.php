<?php

declare(strict_types=1);

namespace MHMTurkiyeRentalPack\Tests;

use MHMTurkiyeRentalPack\Articles;
use WP_UnitTestCase;

/**
 * What the plugin may say about the regulation: its exact words, and never
 * that using the plugin meets it.
 */
final class WordingTest extends WP_UnitTestCase {

	public function test_every_passage_is_word_for_word_from_the_regulation(): void {
		$text = self::squeeze( (string) file_get_contents( __DIR__ . '/fixtures/yonetmelik-rg-33341.txt' ) );

		$this->assertStringContainsString( 'MADDE 21-', $text );
		foreach ( Articles::all() as $article => $quote ) {
			$this->assertStringContainsString( self::squeeze( $quote ), $text, $article );
		}
	}

	public function test_every_passage_is_quoted_under_its_own_article(): void {
		$text = self::squeeze( (string) file_get_contents( __DIR__ . '/fixtures/yonetmelik-rg-33341.txt' ) );

		foreach ( Articles::all() as $article => $quote ) {
			$number = (int) $article;
			$from   = strpos( $text, 'MADDE ' . $number . '-' );
			$to     = strpos( $text, 'MADDE ' . ( $number + 1 ) . '-' );
			$this->assertIsInt( $from, $article );
			$this->assertIsInt( $to, $article );
			$this->assertStringContainsString( self::squeeze( $quote ), substr( $text, $from, $to - $from ), $article );
		}
	}

	public function test_no_shipped_text_claims_compliance(): void {
		$root  = dirname( __DIR__ );
		$files = array_merge(
			glob( $root . '/*.{php,txt,md}', GLOB_BRACE ),
			glob( $root . '/src/*.php' ),
			glob( $root . '/languages/*' )
		);
		$this->assertGreaterThan( 10, count( $files ) );
		foreach ( $files as $file ) {
			$this->assertDoesNotMatchRegularExpression( '/uyumlu|yönetmeliğe uygun|uyum sağla|compliant/iu', (string) @file_get_contents( $file ), basename( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
	}

	private static function squeeze( string $text ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}
}
